<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Password - PMB Universitas IPWIJA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-900 text-slate-800 antialiased overflow-x-hidden">
    @php
        $initialOtpStep = session('otp_step', 'request_otp');
        if ($errors->has('otp_code')) {
            $initialOtpStep = 'verify_otp';
        } elseif ($errors->has('password') || $errors->has('password_confirmation')) {
            $initialOtpStep = 'reset_password';
        } elseif ($errors->has('email') && !session('otp_step')) {
            $initialOtpStep = 'request_otp';
        }
        $shouldOpenOtpModal = true;
        $otpTargetEmail = old('email', session('otp_email', ''));
    @endphp

    <div class="relative min-h-screen w-full flex flex-col justify-between">
        <img
            src="{{ asset('images/gedung-ipwija.jpg') }}"
            alt="Kampus Universitas IPWIJA"
            class="fixed inset-0 h-full w-full object-cover z-0"
        >
        <div class="fixed inset-0 bg-gradient-to-r from-slate-950/85 via-slate-900/75 to-slate-950/70 z-0"></div>

        <div class="relative z-10 w-full max-w-7xl mx-auto px-6 sm:px-10 lg:px-12 pt-8 pb-10 flex-1 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-10">
            <div class="w-full lg:w-7/12 text-white flex flex-col justify-between space-y-6">
                <div class="space-y-4">
                    <a href="{{ route('login') }}" class="inline-flex items-center group">
                        <div style="width: 50px; height: 50px; padding: 4px; border-radius: 9999px; background: rgba(255, 255, 255, 0.95); display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden;">
                            <img
                                src="{{ asset('images/logo-ipwija-header.png') }}"
                                alt="Logo Universitas IPWIJA"
                                class="h-full w-full object-contain rounded-full"
                                style="width: 100%; height: 100%; object-fit: contain; border-radius: 9999px; display: block;"
                            >
                        </div>
                    </a>

                    <div class="space-y-2">
                        <div class="flex flex-wrap items-baseline gap-2.5">
                            <span class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white">PMB</span>
                            <span class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white">Universitas IPWIJA</span>
                        </div>
                        <p class="text-base sm:text-lg font-medium text-white">
                            Pemulihan Akses Akun Calon Mahasiswa Baru
                        </p>
                        <p class="text-sm sm:text-base text-white/90 max-w-xl leading-relaxed">
                            Gunakan jendela Lupa Password untuk mengirim kode OTP 6 digit ke email terdaftar, memverifikasi OTP, dan mengatur ulang password.
                        </p>
                    </div>
                </div>
            </div>

            <div class="w-full max-w-md lg:w-5/12 bg-white/95 backdrop-blur-md rounded-2xl shadow-2xl border border-white/40 p-6 sm:p-8 space-y-5">
                <span class="inline-block text-xs font-semibold uppercase tracking-wider text-slate-800 bg-slate-200 px-2.5 py-1 rounded-full">
                    Lupa Password
                </span>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                    Pemulihan Kata Sandi OTP
                </h1>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Jendela modal Lupa Password siap digunakan untuk proses pengiriman OTP dan reset kata sandi.
                </p>
                <button
                    type="button"
                    onclick="bukaModalLupaPassword('{{ $initialOtpStep }}')"
                    class="w-full rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm py-3 px-4 shadow-md transition cursor-pointer"
                >
                    Buka Modal Lupa Password
                </button>
                <div class="pt-3 border-t border-slate-200/80 flex items-center justify-between text-xs sm:text-sm">
                    <a href="{{ route('login') }}" class="font-semibold text-slate-700 hover:text-slate-950 transition">
                        &larr; Kembali ke Halaman Masuk
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="font-semibold text-slate-800 hover:text-slate-950 underline underline-offset-2 transition">
                            Daftar Akun
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <footer class="relative z-10 w-full max-w-7xl mx-auto px-6 sm:px-10 lg:px-12 py-4 text-xs text-white/90 flex flex-col sm:flex-row items-center justify-between gap-2">
            <span>&copy; {{ date('Y') }} PMB Universitas IPWIJA</span>
            <span>Portal Penerimaan Mahasiswa Baru</span>
        </footer>
    </div>

    <!-- Modal (Pop-Up) Lupa Password & Validasi OTP (Step 1 - Step 4) -->
    <div
        id="modalLupaPassword"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/75 backdrop-blur-sm px-4 py-6 opacity-0 transition-opacity duration-200"
        onclick="tutupModalLupaPasswordBackdrop(event)"
    >
        <div
            id="modalLupaPasswordPanel"
            class="w-full max-w-md rounded-2xl bg-white text-slate-900 shadow-2xl border border-slate-200 p-6 sm:p-7 transform scale-95 opacity-0 transition-all duration-200 space-y-5"
        >
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-4">
                <div class="space-y-1">
                    <span class="inline-block text-[11px] font-semibold uppercase tracking-wider text-slate-700 bg-slate-100 border border-slate-200 px-2.5 py-0.5 rounded-full">
                        Lupa Password
                    </span>
                    <h2 id="otpModalTitle" class="text-xl font-bold text-slate-900 tracking-tight">
                        Lupa Password
                    </h2>
                    <p id="otpModalSubtitle" class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Masukkan email terdaftar untuk menerima kode OTP 6 digit.
                    </p>
                </div>
                <button
                    type="button"
                    onclick="tutupModalLupaPassword()"
                    aria-label="Tutup modal"
                    class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer"
                >
                    &times;
                </button>
            </div>

            @if (session('otp_status'))
                <div class="rounded-xl bg-slate-100 border border-slate-300 px-4 py-3 text-xs sm:text-sm font-medium text-slate-800">
                    {{ session('otp_status') }}
                </div>
            @endif

            <div id="otpStepRequest" class="space-y-4">
                <form method="POST" action="{{ route('password.otp.send') }}" class="space-y-4">
                    @csrf
                    <div class="space-y-2">
    <label class="block text-sm font-medium text-slate-700">Kode OTP (6 Digit)</label>
    <input type="hidden" name="otp_code" id="otp_code_combined" value="{{ old('otp_code') }}">
    <div id="otp-boxes-container" class="grid grid-cols-6 gap-2">
        @for ($i = 0; $i < 6; $i++)
            <input
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="1"
                autocomplete="one-time-code"
                aria-label="Digit OTP {{ $i + 1 }}"
                data-otp-index="{{ $i }}"
                class="otp-digit-box h-12 w-full rounded-xl border border-slate-300 bg-white text-center text-lg font-semibold text-slate-900 shadow-sm transition focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10"
            >
        @endfor
    </div>
    @error('otp_code')
        <p class="text-xs text-rose-600">{{ $message }}</p>
    @enderror
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('otp-boxes-container');
    const hiddenInput = document.getElementById('otp_code_combined');
    if (!container || !hiddenInput) return;

    const boxes = Array.from(container.querySelectorAll('.otp-digit-box'));
    const form = container.closest('form');

    function syncOtpValue() {
        hiddenInput.value = boxes.map(b => b.value.replace(/\D/g, '')).join('');
    }

    const initialVal = (hiddenInput.value || '').replace(/\D/g, '').slice(0, 6);
    if (initialVal.length > 0) {
        initialVal.split('').forEach((ch, idx) => {
            if (boxes[idx]) boxes[idx].value = ch;
        });
        syncOtpValue();
    }

    boxes.forEach((box, idx) => {
        box.addEventListener('input', function (e) {
            const digits = e.target.value.replace(/\D/g, '');
            if (digits.length > 1) {
                digits.slice(0, 6 - idx).split('').forEach((ch, offset) => {
                    if (boxes[idx + offset]) boxes[idx + offset].value = ch;
                });
                const nextIdx = Math.min(idx + digits.length, boxes.length - 1);
                boxes[nextIdx].focus();
            } else {
                e.target.value = digits;
                if (digits && idx < boxes.length - 1) {
                    boxes[idx + 1].focus();
                }
            }
            syncOtpValue();
        });

        box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !box.value && idx > 0) {
                boxes[idx - 1].value = '';
                boxes[idx - 1].focus();
                syncOtpValue();
            } else if (e.key === 'ArrowLeft' && idx > 0) {
                e.preventDefault();
                boxes[idx - 1].focus();
            } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
                e.preventDefault();
                boxes[idx + 1].focus();
            }
        });

        box.addEventListener('paste', function (e) {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!pasted) return;
            boxes.forEach((b, i) => {
                b.value = pasted[i] || '';
            });
            syncOtpValue();
            const focusIdx = Math.min(pasted.length, boxes.length - 1);
            boxes[focusIdx].focus();
        });
    });

    if (form) {
        form.addEventListener('submit', function () {
            syncOtpValue();
        });
    }
});
</script>

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm py-2.5 px-4 shadow-sm transition cursor-pointer"
                    >
                        Verifikasi Kode OTP
                    </button>
                </form>

                <div class="flex items-center justify-between text-xs pt-1">
                    <button
                        type="button"
                        onclick="setOtpModalStep('request_otp')"
                        class="font-medium text-slate-600 hover:text-slate-900 cursor-pointer"
                    >
                        &larr; Ganti Email / Kirim Ulang
                    </button>
                </div>
            </div>

            <div id="otpStepReset" class="hidden space-y-4">
                <form method="POST" action="{{ route('password.otp.reset') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="email" value="{{ $otpTargetEmail }}">

                    <div class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2 text-xs text-slate-600">
                        Akun: <span class="font-semibold text-slate-900">{{ $otpTargetEmail }}</span>
                    </div>

                    <div>
                        <label for="new_password_input" class="block text-sm font-semibold text-slate-800 mb-1.5">
                            Password Baru
                        </label>
                        <input
                            id="new_password_input"
                            type="password"
                            name="password"
                            required
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900/15"
                        >
                        @error('password')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="new_password_confirmation_input" class="block text-sm font-semibold text-slate-800 mb-1.5">
                            Konfirmasi Password Baru
                        </label>
                        <input
                            id="new_password_confirmation_input"
                            type="password"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                            placeholder="Ulangi password baru"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-900/15"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm py-2.5 px-4 shadow-sm transition cursor-pointer"
                    >
                        Simpan Password Baru
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        let tutupOtpTimer = null;

        function setOtpModalStep(step) {
            const stepReq = document.getElementById('otpStepRequest');
            const stepVer = document.getElementById('otpStepVerify');
            const stepRes = document.getElementById('otpStepReset');
            const titleEl = document.getElementById('otpModalTitle');
            const subEl = document.getElementById('otpModalSubtitle');

            if (!stepReq || !stepVer || !stepRes) return;

            stepReq.classList.add('hidden');
            stepVer.classList.add('hidden');
            stepRes.classList.add('hidden');

            if (step === 'verify_otp') {
                stepVer.classList.remove('hidden');
                if (titleEl) titleEl.textContent = 'Validasi Kode OTP';
                if (subEl) subEl.textContent = 'Masukkan 6 digit kode OTP yang telah dikirimkan ke email Anda.';
                setTimeout(() => document.getElementById('otp_code_input')?.focus(), 50);
            } else if (step === 'reset_password') {
                stepRes.classList.remove('hidden');
                if (titleEl) titleEl.textContent = 'Buat Password Baru';
                if (subEl) subEl.textContent = 'Masukkan password baru dan konfirmasi password untuk melanjutkan login.';
                setTimeout(() => document.getElementById('new_password_input')?.focus(), 50);
            } else {
                stepReq.classList.remove('hidden');
                if (titleEl) titleEl.textContent = 'Lupa Password';
                if (subEl) subEl.textContent = 'Masukkan email terdaftar untuk menerima kode OTP 6 digit.';
                setTimeout(() => document.getElementById('otp_request_email')?.focus(), 50);
            }
        }

        function bukaModalLupaPassword(step = 'request_otp') {
            const modal = document.getElementById('modalLupaPassword');
            const panel = document.getElementById('modalLupaPasswordPanel');
            if (!modal || !panel) return;

            if (tutupOtpTimer) clearTimeout(tutupOtpTimer);
            setOtpModalStep(step);

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            requestAnimationFrame(() => {
                modal.classList.remove('opacity-0');
                modal.classList.add('opacity-100');
                panel.classList.remove('scale-95', 'opacity-0');
                panel.classList.add('scale-100', 'opacity-100');
            });
        }

        function tutupModalLupaPassword() {
            const modal = document.getElementById('modalLupaPassword');
            const panel = document.getElementById('modalLupaPasswordPanel');
            if (!modal || !panel) return;

            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0');
            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');

            tutupOtpTimer = setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }, 200);
        }

        function tutupModalLupaPasswordBackdrop(event) {
            if (event.target.id === 'modalLupaPassword') {
                tutupModalLupaPassword();
            }
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                tutupModalLupaPassword();
            }
        });

        @if ($shouldOpenOtpModal)
            document.addEventListener('DOMContentLoaded', function () {
                bukaModalLupaPassword('{{ $initialOtpStep }}');
            });
        @endif
    </script>
</body>
</html>
