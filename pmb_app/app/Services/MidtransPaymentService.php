<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class MidtransPaymentService
{
    private function isProduction(): bool
    {
        return filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);
    }

    private function snapBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private function apiBaseUrl(): string
    {
        return $this->isProduction()
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    private function serverKey(): string
    {
        $key = (string) env('MIDTRANS_SERVER_KEY', '');
        if ($key === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum diatur di file .env.');
        }

        return $key;
    }

    public function createTransaction(Payment $payment, User $user): Payment
    {
        $itemName = $payment->jenis_pembayaran === 'daftar_ulang'
            ? 'Biaya Daftar Ulang PMB Universitas IPWIJA'
            : 'Biaya Pendaftaran Formulir PMB Universitas IPWIJA';

        $payload = [
            'transaction_details' => [
                'order_id' => $payment->order_id,
                'gross_amount' => (int) $payment->nominal,
            ],
            'item_details' => [
                [
                    'id' => strtoupper($payment->jenis_pembayaran),
                    'price' => (int) $payment->nominal,
                    'quantity' => 1,
                    'name' => $itemName,
                ],
            ],
            'customer_details' => [
                'first_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->no_hp ?: '081200000000',
            ],
            'callbacks' => [
                'finish' => route('pembayaran.index'),
            ],
        ];

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->snapBaseUrl(), $payload);

        if (! $response->successful()) {
            Log::error('Midtrans Snap Error', [
                'order_id' => $payment->order_id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new RuntimeException('Gagal membuat transaksi Midtrans: ' . $response->body());
        }

        $data = $response->json();

        $payment->update([
            'snap_token' => $data['token'] ?? null,
            'redirect_url' => $data['redirect_url'] ?? null,
            'midtrans_payload' => $data,
        ]);

        return $payment->fresh();
    }

    public function fetchStatus(string $orderId): array
    {
        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->timeout(15)
            ->get("{$this->apiBaseUrl()}/{$orderId}/status");

        if (! $response->successful()) {
            throw new RuntimeException('Gagal mengecek status transaksi di Midtrans.');
        }

        return $response->json();
    }

    public function verifySignature(array $notification): bool
    {
        $orderId = (string) ($notification['order_id'] ?? '');
        $statusCode = (string) ($notification['status_code'] ?? '');
        $grossAmount = (string) ($notification['gross_amount'] ?? '');
        $signatureKey = (string) ($notification['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey());

        return hash_equals($expected, $signatureKey);
    }

    public function processNotification(array $notification, bool $skipSignature = false): ?Payment
    {
        if (! $skipSignature && ! $this->verifySignature($notification)) {
            return null;
        }

        $orderId = (string) ($notification['order_id'] ?? '');
        if ($orderId === '') {
            return null;
        }

        $payment = Payment::with('user')->where('order_id', $orderId)->first();
        if (! $payment) {
            return null;
        }

        $transactionStatus = (string) ($notification['transaction_status'] ?? 'pending');
        $fraudStatus = (string) ($notification['fraud_status'] ?? 'accept');
        $paymentType = (string) ($notification['payment_type'] ?? ($payment->payment_type ?? 'midtrans'));

        $mappedStatus = 'pending';
        $isNowPaid = false;

        if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
            $mappedStatus = 'paid';
            $isNowPaid = $payment->status !== 'paid';
        } elseif (in_array($transactionStatus, ['expire', 'cancel'], true)) {
            $mappedStatus = 'expired';
        } elseif (in_array($transactionStatus, ['deny', 'failure'], true)) {
            $mappedStatus = 'failed';
        }

        $payment->update([
            'status' => $mappedStatus,
            'payment_type' => $paymentType,
            'paid_at' => $mappedStatus === 'paid' ? ($payment->paid_at ?? now()) : $payment->paid_at,
            'midtrans_payload' => $notification,
        ]);

        $payment = $payment->fresh(['user']);

        if ($isNowPaid && $payment->user) {
            $this->applyAutoUnlockAndNotify($payment);
        }

        return $payment;
    }

    public function applyAutoUnlockAndNotify(Payment $payment): void
    {
        $user = $payment->user;
        if (! $user) {
            return;
        }

        if ($payment->jenis_pembayaran === 'daftar_ulang') {
            $user->update([
                'status_mahasiswa' => 'Aktif / Terdaftar',
            ]);
        }

        $webhookUrl = (string) env('N8N_PAYMENT_WEBHOOK_URL', '');
        if ($webhookUrl === '') {
            return;
        }

        $payload = [
            'event' => 'payment.paid',
            'order_id' => $payment->order_id,
            'jenis_pembayaran' => $payment->jenis_pembayaran,
            'nominal' => (int) $payment->nominal,
            'payment_type' => $payment->payment_type,
            'paid_at' => optional($payment->paid_at)->toIso8601String(),
            'unlocked_stage' => $payment->jenis_pembayaran === 'daftar_ulang'
                ? 'mahasiswa_aktif_terdaftar'
                : 'biodata_dan_berkas_terbuka',
            'mahasiswa' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'no_hp' => $user->no_hp,
                'pilihan_prodi' => $user->pilihan_prodi,
                'status_mahasiswa' => $user->status_mahasiswa,
            ],
        ];

        try {
            $request = Http::acceptJson()->asJson()->timeout(8);
            $secret = (string) env('N8N_PAYMENT_WEBHOOK_SECRET', '');
            if ($secret !== '') {
                $request = $request->withHeaders(['X-N8N-Signature' => $secret]);
            }
            $request->post($webhookUrl, $payload);
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim webhook ke n8n: ' . $e->getMessage(), [
                'order_id' => $payment->order_id,
            ]);
        }
    }
}
