<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rules\Password;

class OtpPasswordResetController extends Controller
{
    public function sendOtp(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $user = User::where('email', $request->email)->first();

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

        $user->forceFill([
            'otp_code' => $otp,
        ])->save();

        $webhookUrl = config('services.n8n.otp_webhook_url') ?: env('N8N_OTP_WEBHOOK_URL');

        if ($webhookUrl) {
            try {
                Http::timeout(10)->post($webhookUrl, [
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

        $user = User::where('email', $request->email)->first();

        if (!$user || !$user->otp_code || !hash_equals((string) $user->otp_code, (string) $request->otp_code)) {
            return back()
                ->withInput(['email' => $request->email, 'otp_code' => $request->otp_code])
                ->with([
                    'otp_modal_open' => true,
                    'otp_step' => 'verify_otp',
                    'otp_email' => $request->email,
                ])
                ->withErrors(['otp_code' => 'Kode OTP tidak valid atau sudah tidak sesuai.']);
        }

        return back()
            ->withInput(['email' => $user->email])
            ->with([
                'otp_modal_open' => true,
                'otp_step' => 'reset_password',
                'otp_email' => $user->email,
                'otp_status' => 'Kode OTP terverifikasi. Silakan masukkan password baru Anda.',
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
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()
                ->with([
                    'otp_modal_open' => true,
                    'otp_step' => 'request_otp',
                ])
                ->withErrors(['email' => 'Akun tidak ditemukan.']);
        }

        if (!$user->otp_code) {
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

        return redirect()
            ->route('login')
            ->with('status', 'Password berhasil diperbarui. Silakan masuk menggunakan password baru Anda.');
    }
}