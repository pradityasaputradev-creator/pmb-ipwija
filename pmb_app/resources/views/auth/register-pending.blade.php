<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menunggu Verifikasi Email - PMB Universitas IPWIJA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-800 antialiased">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        <!-- Panel Kiri: Identitas PMB IPWIJA -->
        <div class="relative lg:col-span-7 flex flex-col justify-between p-8 sm:p-12 text-white overflow-hidden">
            <img
                src="{{ asset('images/gedung-ipwija.jpg') }}"
                alt="Gedung Universitas IPWIJA"
                class="absolute inset-0 h-full w-full object-cover"
            >
            <div class="absolute inset-0 bg-gradient-to-br from-slate-950/90 via-blue-950/80 to-slate-950/90"></div>

            <div class="relative z-10 flex items-center gap-3" style="display: flex; align-items: center; gap: 12px; position: relative; z-index: 10;">
                <div
                    class="h-12 w-12 rounded-full bg-white/95 p-1 shadow-md border border-white/40 flex items-center justify-center shrink-0 overflow-hidden"
                    style="width: 50px; height: 50px; padding: 4px; border-radius: 9999px; background: rgba(255, 255, 255, 0.95); display: flex; align-items: center; justify-content: center; flex-shrink: 0; overflow: hidden;"
                >
                    <img
                        src="{{ asset('images/logo-ipwija-header.png') }}"
                        alt="Logo Universitas IPWIJA"
                        class="h-full w-full object-contain rounded-full"
                        style="width: 100%; height: 100%; object-fit: contain; border-radius: 9999px; display: block;"
                    >
                </div>
                <div>
                    <p class="text-xs uppercase tracking-widest text-white font-semibold">Portal Penerimaan Mahasiswa Baru</p>
                    <h1 class="text-lg font-bold tracking-tight text-white">Universitas IPWIJA</h1>
                </div>
            </div>

            <div class="relative z-10 my-12 max-w-xl">
                <span class="inline-block rounded-full bg-white/15 border border-white/30 px-3.5 py-1 text-xs font-medium text-white mb-4">
                    Verifikasi Email Pendaftar
                </span>
                <h2 class="text-3xl sm:text-4xl font-bold leading-tight text-white">
                    Satu langkah lagi untuk mengaktifkan akun PMB Anda.
                </h2>
                <p class="mt-4 text-sm sm:text-base text-white/95 leading-relaxed">
                    Kami telah mengirimkan tautan aktivasi ke alamat email yang Anda daftarkan. Silakan periksa kotak masuk (atau folder spam/promosi) dan klik tautan tersebut sebelum masuk ke portal.
                </p>
            </div>

            <div class="relative z-10 text-xs text-white/90">
                &copy; {{ date('Y') }} PMB Universitas IPWIJA. Seluruh hak cipta dilindungi.
            </div>
        </div>

        <!-- Panel Kanan: Kartu Status Pending -->
        <div class="lg:col-span-5 flex items-center justify-center bg-slate-100 p-6 sm:p-10">
            <div class="w-full max-w-md rounded-2xl bg-white p-7 sm:p-8 shadow-xl border border-slate-200/80">
                <div class="inline-flex items-center gap-2 rounded-full bg-amber-50 border border-amber-200 px-3 py-1 text-xs font-semibold text-amber-800 mb-4">
                    <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                    Status Akun: Pending
                </div>

                <h2 class="text-2xl font-bold text-slate-900">Cek Email Verifikasi</h2>
                <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                    {{ session('status') ?? 'Pendaftaran akun berhasil. Tautan verifikasi telah dikirim ke email Anda.' }}
                </p>

                @php($targetEmail = $email ?? session('email'))
                @if ($targetEmail)
                    <div class="mt-4 rounded-xl bg-slate-50 border border-slate-200 px-4 py-3">
                        <div class="text-xs font-medium text-slate-500">Email Tujuan</div>
                        <div class="mt-0.5 text-sm font-semibold text-slate-900 break-all">{{ $targetEmail }}</div>
                    </div>
                @endif

                <p class="mt-4 text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Akun Anda saat ini berstatus <span class="font-semibold text-slate-900">pending</span>. Silakan buka email Anda dan klik tautan verifikasi untuk mengaktifkan akun sebelum login.
                </p>

                <div class="mt-6 flex flex-col gap-3">
                    <a
                        href="{{ route('login') }}"
                        class="w-full text-center rounded-xl bg-blue-900 hover:bg-blue-800 active:bg-blue-950 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition"
                    >
                        Kembali ke Halaman Login
                    </a>
                    <a
                        href="{{ route('register') }}"
                        class="w-full text-center rounded-xl border border-slate-300 bg-white hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700 transition"
                    >
                        Daftar dengan Email Lain
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>