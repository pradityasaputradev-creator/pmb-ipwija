<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class OtpPasswordResetController extends Controller
{
    private const OTP_TTL_MINUTES = 10;

    private function otpCacheKey(string $email): string
    {
        return 'otp_reset_expires_' . sha1(strtolower(trim($email)));
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $normalizedEmail = strtolower(trim($request->email));
        $user = User::where('email', $normalizedEmail)->first();

        if (!$user) {
            return back()
                ->withInput(['email' => $request->email])
                ->with([
                    'otp_modal_open' => true,
                    'otp_step' => 'request_otp',
                ])
                ->withErrors(['email' => 'Email tidak terdaftar pada sistem PMB.']);
        }

        $otp = (string) random_int(100000, 999999);

        $request->session()->forget(['otp_verified_email', 'otp_verified_at']);

        $user->forceFill([
            'otp_code' => $otp,
        ])->save();

        Cache::put(
            $this->otpCacheKey($user->email),
            now()->addMinutes(self::OTP_TTL_MINUTES)->timestamp,
            now()->addMinutes(self::OTP_TTL_MINUTES)
        );

        $webhookUrl = config('services.n8n.otp_webhook_url') ?: env('N8N_OTP_WEBHOOK_URL');

        if ($webhookUrl) {
            try {
                Http::timeout(10)->post($webhookUrl, [
                    'event' => 'reset_password_otp',
                    'email' => $user->email,
                    'name' => $user->name,
                    'otp_code' => $otp,
                    'purpose' => 'reset_password',
                ]);
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim webhook OTP ke n8n: ' . $e->getMessage());
            }
        } else {
            Log::warning('N8N_OTP_WEBHOOK_URL belum dikonfigurasi. OTP tersimpan untuk: ' . $user->email);
        }

        return back()
            ->withInput(['email' => $user->email])
            ->with([
                'otp_modal_open' => true,
                'otp_step' => 'verify_otp',
                'otp_email' => $user->email,
                'otp_status' => 'Kode OTP 6 digit telah dikirim ke email Anda.',
            ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'otp_code' => ['required', 'digits:6'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'otp_code.required' => 'Kode OTP 6 digit wajib diisi.',
            'otp_code.digits' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        $normalizedEmail = strtolower(trim($request->email));
        $user = User::where('email', $normalizedEmail)->first();
        $expiresAt = $user ? Cache::get($this->otpCacheKey($user->email)) : null;

        if ($user && $user->otp_code && (!$expiresAt || now()->timestamp > (int) $expiresAt)) {
            $user->forceFill(['otp_code' => null])->save();
            Cache::forget($this->otpCacheKey($user->email));

            return back()
                ->withInput(['email' => $user->email])
                ->with([
                    'otp_modal_open' => true,
                    'otp_step' => 'verify_otp',
                    'otp_email' => $user->email,
                ])
                ->withErrors(['otp_code' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode OTP.']);
        }

        if (!$user || !$user->otp_code || !hash_equals((string) $user->otp_code, (string) $request->otp_code)) {
            return back()
                ->withInput(['email' => $request->email, 'otp_code' => $request->otp_code])
                ->with([
                    'otp_modal_open' => true,
                    'otp_step' => 'verify_otp',
                    'otp_email' => $request->email,
                ])
                ->withErrors(['otp_code' => 'Kode OTP tidak valid atau tidak sesuai.']);
        }

        $request->session()->put([
            'otp_verified_email' => strtolower($user->email),
            'otp_verified_at' => now()->timestamp,
        ]);

        return back()
            ->withInput(['email' => $user->email])
            ->with([
                'otp_modal_open' => true,
                'otp_step' => 'reset_password',
                'otp_email' => $user->email,
                'otp_status' => 'Kode OTP terverifikasi. Silakan masukkan kata sandi baru Anda.',
            ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed', Password::defaults()],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $normalizedEmail = strtolower(trim($request->email));
        $verifiedEmail = strtolower((string) $request->session()->get('otp_verified_email', ''));
        $verifiedAt = (int) $request->session()->get('otp_verified_at', 0);

        if (
            !$verifiedEmail ||
            !hash_equals($verifiedEmail, $normalizedEmail) ||
            !$verifiedAt ||
            (now()->timestamp - $verifiedAt) > (self::OTP_TTL_MINUTES * 60)
        ) {
            $request->session()->forget(['otp_verified_email', 'otp_verified_at']);

            return back()
                ->withInput(['email' => $request->email])
                ->with([
                    'otp_modal_open' => true,
                    'otp_step' => 'request_otp',
                    'otp_email' => $request->email,
                ])
                ->withErrors(['email' => 'Sesi verifikasi OTP belum valid atau sudah berakhir. Silakan minta kode OTP baru.']);
        }

        $user = User::where('email', $normalizedEmail)->first();

        if (!$user) {
            $request->session()->forget(['otp_verified_email', 'otp_verified_at']);

            return back()
                ->with([
                    'otp_modal_open' => true,
                    'otp_step' => 'request_otp',
                ])
                ->withErrors(['email' => 'Akun tidak ditemukan.']);
        }

        if (!$user->otp_code) {
            $request->session()->forget(['otp_verified_email', 'otp_verified_at']);

            return back()
                ->withInput(['email' => $user->email])
                ->with([
                    'otp_modal_open' => true,
                    'otp_step' => 'request_otp',
                    'otp_email' => $user->email,
                ])
                ->withErrors(['email' => 'Kode OTP sudah tidak aktif. Silakan minta kode OTP baru.']);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
            'otp_code' => null,
        ])->save();

        Cache::forget($this->otpCacheKey($user->email));
        $request->session()->forget(['otp_verified_email', 'otp_verified_at']);

        return redirect()
            ->route('login')
            ->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk menggunakan kata sandi baru Anda.');
    }
}
