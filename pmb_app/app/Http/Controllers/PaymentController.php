<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\MidtransPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private readonly MidtransPaymentService $midtrans)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $riwayatPembayaran = Payment::where('user_id', $user->id)
            ->latest()
            ->get();

        $formulirLunas = $user->hasPaidFormulir();
        $daftarUlangLunas = $user->hasPaidDaftarUlang();

        $biayaFormulir = (int) env('MIDTRANS_BIAYA_FORMULIR', 250000);
        $biayaDaftarUlang = (int) env('MIDTRANS_BIAYA_DAFTAR_ULANG', 1500000);

        return view('pembayaran.index', [
            'user' => $user,
            'riwayatPembayaran' => $riwayatPembayaran,
            'formulirLunas' => $formulirLunas,
            'daftarUlangLunas' => $daftarUlangLunas,
            'biayaFormulir' => $biayaFormulir,
            'biayaDaftarUlang' => $biayaDaftarUlang,
            'activeSnapToken' => session('snap_token'),
            'activeOrderId' => session('active_order_id'),
            'clientKey' => (string) env('MIDTRANS_CLIENT_KEY', ''),
            'isProduction' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_pembayaran' => ['required', 'in:formulir,daftar_ulang'],
            'jalur_kode' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $jenis = $validated['jenis_pembayaran'];

        if ($jenis === 'formulir' && $user->hasPaidFormulir()) {
            return redirect()->route('pembayaran.index')
                ->with('status', 'Biaya formulir sudah lunas. Akses pengisian biodata & berkas sudah terbuka.');
        }

        if ($jenis === 'daftar_ulang' && $user->hasPaidDaftarUlang()) {
            return redirect()->route('pembayaran.index')
                ->with('status', 'Biaya daftar ulang sudah lunas. Status Anda telah Aktif / Terdaftar.');
        }

        $nominal = $jenis === 'daftar_ulang'
            ? (int) env('MIDTRANS_BIAYA_DAFTAR_ULANG', 1500000)
            : (int) env('MIDTRANS_BIAYA_FORMULIR', 250000);

        $prefix = $jenis === 'daftar_ulang' ? 'PMB-DU' : 'PMB-FRM';
        $orderId = "{$prefix}-{$user->id}-" . now()->format('YmdHis') . '-' . random_int(10, 99);

        $payment = Payment::create([
            'user_id' => $user->id,
            'order_id' => $orderId,
            'jenis_pembayaran' => $jenis,
            'jalur_kode' => $validated['jalur_kode'] ?? null,
            'nominal' => $nominal,
            'status' => 'pending',
        ]);

        try {
            $payment = $this->midtrans->createTransaction($payment, $user);
        } catch (Throwable $e) {
            return redirect()->route('pembayaran.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('pembayaran.index')
            ->with('status', "Tagihan {$orderId} berhasil dibuat. Silakan selesaikan pembayaran melalui Midtrans Snap.")
            ->with('snap_token', $payment->snap_token)
            ->with('active_order_id', $payment->order_id);
    }

    public function syncStatus(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->user_id === $request->user()->id, 403);

        try {
            $statusData = $this->midtrans->fetchStatus($payment->order_id);
            $updated = $this->midtrans->processNotification($statusData, true);

            return redirect()->route('pembayaran.index')
                ->with('status', "Status transaksi {$payment->order_id} diperbarui menjadi: " . strtoupper($updated?->status ?? $payment->status));
        } catch (Throwable $e) {
            return redirect()->route('pembayaran.index')
                ->with('error', $e->getMessage());
        }
    }

    public function callback(Request $request): JsonResponse
    {
        $payload = $request->all();
        $payment = $this->midtrans->processNotification($payload, false);

        if (! $payment) {
            return response()->json([
                'message' => 'Invalid signature or order not found',
            ], 403);
        }

        return response()->json([
            'message' => 'Webhook processed',
            'order_id' => $payment->order_id,
            'status' => $payment->status,
        ]);
    }
}
