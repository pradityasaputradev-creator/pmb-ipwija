<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $token = Str::random(64);

        $user = DB::transaction(function () use ($validated, $token): User {
            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'user',
                'is_active' => 'pending',
                'verification_token' => $token,
            ]);
        });

        event(new Registered($user));

        $verificationUrl = route('register.verify', ['token' => $token], absolute: true);
        $webhookUrl = config('services.n8n.webhook_url');

        if (!empty($webhookUrl)) {
            try {
                $response = Http::timeout(10)
                    ->acceptJson()
                    ->post($webhookUrl, [
                        'event' => 'user_registered',
                        'user_id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'verification_token' => $token,
                        'verification_url' => $verificationUrl,
                    ]);

                if ($response->failed()) {
                    Log::warning('Webhook n8n registrasi mengembalikan status gagal.', [
                        'user_id' => $user->id,
                        'email' => $user->email,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim webhook n8n saat registrasi.', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'error' => $e->getMessage(),
                ]);
            }
        } else {
            Log::warning('Konfigurasi services.n8n.webhook_url kosong; webhook tidak dikirim.');
        }

        return redirect()
            ->route('register.pending', ['email' => $user->email])
            ->with('status', 'Pendaftaran akun berhasil. Silakan cek email Anda untuk verifikasi.')
            ->with('email', $user->email);
    }

    public function pending(Request $request): View
    {
        $email = $request->session()->get('email') ?? $request->query('email');

        return view('auth.register-pending', [
            'email' => $email,
        ]);
    }

    public function verify(string $token): RedirectResponse
    {
        if (blank($token)) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Token verifikasi tidak valid.']);
        }

        $activated = DB::transaction(function () use ($token): bool {
            $user = User::where('verification_token', $token)
                ->lockForUpdate()
                ->first();

            if (!$user) {
                return false;
            }

            $user->forceFill([
                'is_active' => 'active',
                'email_verified_at' => $user->email_verified_at ?? now(),
                'verification_token' => null,
            ])->save();

            return true;
        });

        if (!$activated) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Tautan verifikasi tidak valid atau sudah kedaluwarsa.']);
        }

        return redirect()
            ->route('login')
            ->with('status', 'Akun Anda berhasil diaktifkan. Silakan masuk.');
    }

    public function verifyToken(string $token)
    {
        $user = \App\Models\User::where('verification_token', $token)->first();

        if (! $user) {
            return redirect()->route('login')->withErrors([
                'email' => 'Tautan verifikasi tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $user->forceFill([
            'is_active' => 'active',
            'email_verified_at' => now(),
            'verification_token' => null,
        ])->save();

        return redirect()->route('login')->with('status', 'Email Anda berhasil diverifikasi. Silakan login.');
    }
}