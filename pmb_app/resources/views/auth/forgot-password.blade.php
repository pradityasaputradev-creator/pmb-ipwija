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

        $shouldOpenOtpModal = (bool) session('otp_modal_open', true);
        $otpTargetEmail = old('email', session('otp_email', ''));
        $otpResendSeconds = (int) session('otp_resend_seconds', 60);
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

    <!-- Modal Lupa Password & Verifikasi OTP Email -->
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
                    <span class="inline-block text-[11px] font-semibold uppercase tracking-wider text-purple-700 bg-purple-50 border border-purple-200 px-2.5 py-0.5 rounded-full">
                        Verifikasi Email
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
                <div class="rounded-xl bg-purple-50 border border-purple-200 px-4 py-3 text-xs sm:text-sm font-medium text-purple-900">
                    {{ session('otp_status') }}
                </div>
            @endif

            <!-- STEP 1: Kirim OTP ke Email -->
            <div id="otpStepRequest" class="space-y-4">
                <div style="background-color: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 0.75rem; padding: 0.75rem 0.9rem;">
                    <p style="margin: 0; font-size: 0.78rem; font-weight: 700; color: #4c1d95;">
                        Keterangan Pemulihan Kata Sandi
                    </p>
                    <p style="margin: 0.25rem 0 0 0; font-size: 0.75rem; line-height: 1.45; color: #5b21b6;">
                        Masukkan alamat email akun PMB yang terdaftar, lalu tekan <strong>Enter</strong> atau klik <strong>Kirim Kode OTP ke Email</strong> untuk mengirimkan <strong>kode OTP 6 digit</strong>. Setelah kode OTP terverifikasi, Anda dapat mengatur kata sandi baru dan masuk kembali ke akun Anda.
                    </p>
                </div>

                <form id="otpRequestForm" method="POST" action="{{ route('password.otp.send') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="otp_request_email" class="block text-sm font-semibold text-slate-800 mb-1.5">
                            Alamat Email Terdaftar
                        </label>
                        <input
                            id="otp_request_email"
                            type="email"
                            name="email"
                            value="{{ $otpTargetEmail }}"
                            required
                            autocomplete="email"
                            placeholder="nama@email.com"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-500/20"
                        >
                        <p style="margin: 0.35rem 0 0 0; font-size: 0.72rem; line-height: 1.4; color: #64748b;">
                            Tekan <strong>Enter</strong> atau klik <strong>Kirim Kode OTP ke Email</strong> untuk mengirim kode ke email Anda.
                        </p>
                        @error('email')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        style="background-color: #6d28d9; color: #ffffff;"
                        class="w-full rounded-xl hover:opacity-95 font-semibold text-sm py-3 px-4 shadow-sm transition cursor-pointer"
                    >
                        Kirim Kode OTP ke Email
                    </button>
                </form>
            </div>

            <!-- STEP 2: Verifikasi OTP (6 Kotak) -->
            <div id="otpStepVerify" class="hidden space-y-4">
                <div style="background-color: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 0.75rem; padding: 0.7rem 0.9rem;">
                    <p style="margin: 0; font-size: 0.76rem; font-weight: 700; color: #4c1d95;">
                        Verifikasi Kode OTP Email
                    </p>
                    <p style="margin: 0.25rem 0 0 0; font-size: 0.75rem; line-height: 1.45; color: #5b21b6;">
                        Masukkan 6 digit kode OTP yang dikirimkan melalui <strong>Email</strong> ke <strong>{{ $otpTargetEmail ?: 'email kamu' }}</strong>.
                    </p>
                </div>

                <form id="otpVerifyForm" method="POST" action="{{ route('password.otp.verify') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="email" value="{{ $otpTargetEmail }}">
                    <input type="hidden" name="otp_code" id="otp_code_combined" value="{{ old('otp_code') }}">

                    <style>
                        .otp-digit-box-themed {
                            height: 2.85rem;
                            width: 100%;
                            text-align: center;
                            font-size: 1.1rem;
                            font-weight: 700;
                            border-radius: 0.7rem;
                            background-color: #f5f3ff;
                            border: 2px solid #c4b5fd;
                            color: #3b0764;
                            box-shadow: 0 1px 2px rgba(109, 40, 217, 0.08);
                            transition: all 0.15s ease;
                        }
                        .otp-digit-box-themed:focus {
                            background-color: #ffffff;
                            border-color: #6d28d9;
                            box-shadow: 0 0 0 3px rgba(109, 40, 217, 0.2);
                            outline: none;
                        }
                        .otp-digit-box-themed.has-value {
                            background-color: #ede9fe;
                            border-color: #7c3aed;
                            color: #2e1065;
                        }
                    </style>

                    <div id="otp-boxes-container" style="display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 0.45rem; width: 100%; max-width: 21.5rem; margin-left: auto; margin-right: auto;">
                        @for ($i = 0; $i < 6; $i++)
                            <input
                                id="{{ $i === 0 ? 'otp_code_input' : 'otp_digit_' . $i }}"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="1"
                                autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                                aria-label="Digit OTP {{ $i + 1 }}"
                                data-otp-index="{{ $i }}"
                                class="otp-digit-box otp-digit-box-themed"
                            >
                        @endfor
                    </div>

                    @error('otp_code')
                        <p class="text-xs font-medium text-rose-600 text-center">{{ $message }}</p>
                    @enderror

                    <div class="text-center text-xs sm:text-sm text-slate-600 pt-1">
                        <span>Tidak Menerima OTP?</span>
                        <button
                            type="button"
                            id="resendOtpBtn"
                            onclick="kirimUlangOtpEmail()"
                            disabled
                            style="color: #7c3aed;"
                            class="font-semibold opacity-60 cursor-not-allowed transition ml-1"
                        >
                            Kirim Ulang (<span id="otpCountdownText">01:00</span>)
                        </button>
                    </div>

                    <button
                        type="submit"
                        id="verifyOtpSubmitBtn"
                        style="background-color: #6d28d9; color: #ffffff;"
                        class="w-full rounded-xl hover:opacity-95 font-semibold text-sm py-3 px-4 shadow-sm transition cursor-pointer"
                    >
                        Verifikasi Kode OTP
                    </button>
                </form>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-between text-xs sm:text-sm">
                    <button
                        type="button"
                        onclick="setOtpModalStep('request_otp')"
                        class="font-medium text-slate-600 hover:text-slate-900 cursor-pointer"
                    >
                        &larr; Ganti Email
                    </button>
                </div>
            </div>

            <!-- STEP 3: Reset Password -->
            <div id="otpStepReset" class="hidden space-y-4">
                <form method="POST" action="{{ route('password.otp.reset') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="email" value="{{ $otpTargetEmail }}">

                    <div class="rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2 text-xs text-slate-600">
                        Akun Email: <span class="font-semibold text-slate-900">{{ $otpTargetEmail }}</span>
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
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-500/20"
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
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-500/20"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-purple-700 hover:bg-purple-800 text-white font-semibold text-sm py-3 px-4 shadow-sm transition cursor-pointer"
                    >
                        Simpan Password Baru
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        let tutupOtpTimer = null;
        let otpCountdownInterval = null;
        let remainingOtpSeconds = {{ max(0, $otpResendSeconds) }};

        function formatCountdown(totalSec) {
            const mins = Math.floor(totalSec / 60);
            const secs = totalSec % 60;
            return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
        }

        function startOtpCountdown(seconds = null) {
            if (typeof seconds === 'number') {
                remainingOtpSeconds = Math.max(0, seconds);
            }

            const btn = document.getElementById('resendOtpBtn');
            if (!btn) return;

            if (otpCountdownInterval) clearInterval(otpCountdownInterval);

            const updateView = () => {
                if (remainingOtpSeconds > 0) {
                    btn.disabled = true;
                    btn.className = 'font-semibold text-purple-300 cursor-not-allowed transition ml-1';
                    btn.innerHTML = `Kirim Ulang (<span id="otpCountdownText">${formatCountdown(remainingOtpSeconds)}</span>)`;
                } else {
                    btn.disabled = false;
                    btn.className = 'font-semibold text-purple-700 hover:text-purple-900 underline cursor-pointer transition ml-1';
                    btn.textContent = 'Kirim Ulang';
                    clearInterval(otpCountdownInterval);
                }
            };

            updateView();
            if (remainingOtpSeconds > 0) {
                otpCountdownInterval = setInterval(() => {
                    remainingOtpSeconds--;
                    updateView();
                }, 1000);
            }
        }

        function kirimUlangOtpEmail() {
            const emailInput = document.getElementById('otp_request_email');
            const emailVal = emailInput?.value || '{{ $otpTargetEmail }}';
            if (!emailVal) {
                setOtpModalStep('request_otp');
                return;
            }

            const reqForm = document.getElementById('otpRequestForm');
            if (reqForm) {
                if (emailInput) emailInput.value = emailVal;
                reqForm.submit();
            }
        }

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
                if (titleEl) titleEl.textContent = 'Verifikasi Email';
                if (subEl) subEl.textContent = 'Masukkan 6 digit kode OTP yang dikirim ke email Anda.';
                startOtpCountdown();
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

        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('otp-boxes-container');
            const hiddenInput = document.getElementById('otp_code_combined');
            const verifyBtn = document.getElementById('verifyOtpSubmitBtn');

            if (container && hiddenInput) {
                const boxes = Array.from(container.querySelectorAll('.otp-digit-box'));
                const form = container.closest('form');

                function syncOtpValue() {
                    const combined = boxes.map((b) => {
                        const clean = b.value.replace(/\D/g, '').slice(0, 1);
                        b.value = clean;
                        b.classList.toggle('has-value', clean.length > 0);
                        return clean;
                    }).join('');
                    hiddenInput.value = combined;

                    boxes.forEach((b) => {
                        if (b.value) {
                            b.classList.remove('border-slate-300');
                            b.classList.add('border-purple-600', 'bg-purple-50/30');
                        } else {
                            b.classList.remove('border-purple-600', 'bg-purple-50/30');
                            b.classList.add('border-slate-300');
                        }
                    });

                    if (verifyBtn) {
                        const isComplete = combined.length === 6;
                        verifyBtn.disabled = !isComplete;
                        verifyBtn.className = isComplete
                            ? 'w-full rounded-full bg-purple-700 hover:bg-purple-800 text-white font-semibold text-sm py-3 px-4 shadow-sm transition cursor-pointer'
                            : 'w-full rounded-full bg-purple-300 text-white font-semibold text-sm py-3 px-4 transition cursor-not-allowed';
                    }
                }

                const initialVal = (hiddenInput.value || '').replace(/\D/g, '').slice(0, 6);
                if (initialVal.length > 0) {
                    initialVal.split('').forEach((ch, idx) => {
                        if (boxes[idx]) boxes[idx].value = ch;
                    });
                }
                syncOtpValue();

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
            }

            @if ($shouldOpenOtpModal)
                bukaModalLupaPassword('{{ $initialOtpStep }}');
            @endif
        });
    </script>
</body>
</html>






