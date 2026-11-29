<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran PMB - Universitas IPWIJA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($clientKey !== '')
        <script src="{{ $isProduction ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ $clientKey }}"></script>
    @endif
</head>
<body class="min-h-screen bg-[#eef3f8] text-slate-800 antialiased">
    <header class="bg-[#08467d] text-white border-b border-white/10">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div>
                <div class="text-xs text-sky-200 font-semibold">Portal Pembayaran Otomatis (Midtrans Sandbox)</div>
                <div class="text-sm sm:text-base font-extrabold">PMB Universitas IPWIJA</div>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="rounded-lg bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-semibold text-white transition">Dashboard</a>
                <a href="{{ route('jalur-pendaftaran.index') }}" class="rounded-lg bg-white/10 hover:bg-white/20 px-3.5 py-2 text-xs font-semibold text-white transition">Jalur PMB</a>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs text-slate-500">Calon Mahasiswa</div>
                <div class="text-lg font-extrabold text-slate-900">{{ $user->name }} <span class="text-xs font-medium text-slate-500">({{ $user->email }})</span></div>
                <div class="text-xs text-slate-600 mt-1">Program Studi: <strong>{{ $user->pilihan_prodi ?: 'Belum dipilih' }}</strong></div>
            </div>
            <div class="text-right">
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-extrabold {{ $user->status_mahasiswa === 'Aktif / Terdaftar' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800' }}">
                    Status: {{ $user->status_mahasiswa ?? 'Calon Mahasiswa' }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs flex flex-col justify-between space-y-5">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#08467d]">Tahap 1 ? Formulir</span>
                        @if ($formulirLunas)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700">Lunas (Terbuka)</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">Menunggu Bayar</span>
                        @endif
                    </div>
                    <h2 class="text-lg font-extrabold text-slate-900">Biaya Pendaftaran Formulir</h2>
                    <p class="text-xs text-slate-600 leading-relaxed">Membuka akses pengisian biodata lengkap, keluarga, pendidikan, dan unggah berkas/foto calon mahasiswa.</p>
                    <div class="text-2xl font-extrabold text-slate-900 pt-1">Rp {{ number_format($biayaFormulir, 0, ',', '.') }}</div>
                </div>

                @if ($formulirLunas)
                    <a href="{{ route('dashboard') }}" class="w-full inline-flex items-center justify-center rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 text-xs sm:text-sm transition">
                        Lanjut Lengkapi Biodata &amp; Berkas &rarr;
                    </a>
                @else
                    <form method="POST" action="{{ route('pembayaran.store') }}">
                        @csrf
                        <input type="hidden" name="jenis_pembayaran" value="formulir">
                        <input type="hidden" name="jalur_kode" value="{{ request('jalur') }}">
                        <button type="submit" class="w-full rounded-xl bg-[#08467d] hover:bg-[#063560] text-white font-semibold py-2.5 px-4 text-xs sm:text-sm transition cursor-pointer">
                            Generate Tagihan &amp; Bayar via Midtrans
                        </button>
                    </form>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs flex flex-col justify-between space-y-5">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-indigo-700">Tahap 2 ? Registrasi</span>
                        @if ($daftarUlangLunas)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700">Lunas (Aktif)</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-700">Belum Dibayar</span>
                        @endif
                    </div>
                    <h2 class="text-lg font-extrabold text-slate-900">Biaya Daftar Ulang</h2>
                    <p class="text-xs text-slate-600 leading-relaxed">Setelah pembayaran terkonfirmasi via webhook Midtrans &amp; n8n, status mahasiswa otomatis menjadi <strong>Aktif / Terdaftar</strong>.</p>
                    <div class="text-2xl font-extrabold text-slate-900 pt-1">Rp {{ number_format($biayaDaftarUlang, 0, ',', '.') }}</div>
                </div>

                @if ($daftarUlangLunas)
                    <div class="w-full rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 font-semibold py-2.5 px-4 text-xs sm:text-sm text-center">
                        Status Mahasiswa: Aktif / Terdaftar
                    </div>
                @else
                    <form method="POST" action="{{ route('pembayaran.store') }}">
                        @csrf
                        <input type="hidden" name="jenis_pembayaran" value="daftar_ulang">
                        <input type="hidden" name="jalur_kode" value="{{ request('jalur') }}">
                        <button type="submit" class="w-full rounded-xl bg-indigo-700 hover:bg-indigo-800 text-white font-semibold py-2.5 px-4 text-xs sm:text-sm transition cursor-pointer">
                            Generate Tagihan Daftar Ulang
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
            <h3 class="text-base font-extrabold text-slate-900">Riwayat Tagihan &amp; Transaksi</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500">
                            <th class="py-2.5 pr-4">Order ID</th>
                            <th class="py-2.5 px-4">Jenis</th>
                            <th class="py-2.5 px-4">Nominal</th>
                            <th class="py-2.5 px-4">Metode</th>
                            <th class="py-2.5 px-4">Status</th>
                            <th class="py-2.5 pl-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($riwayatPembayaran as $item)
                            <tr>
                                <td class="py-3 pr-4 font-mono text-xs font-semibold text-slate-800">{{ $item->order_id }}</td>
                                <td class="py-3 px-4 capitalize">{{ str_replace('_', ' ', $item->jenis_pembayaran) }}</td>
                                <td class="py-3 px-4 font-semibold">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
                                <td class="py-3 px-4 text-slate-600">{{ $item->payment_type ?: '-' }}</td>
                                <td class="py-3 px-4">
                                    @if ($item->status === 'paid')
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700">paid</span>
                                    @elseif ($item->status === 'pending')
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">pending</span>
                                    @else
                                        <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-bold text-rose-700">{{ $item->status }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pl-4 text-right space-x-2">
                                    @if ($item->status === 'pending' && $item->snap_token)
                                        <button type="button" onclick="openSnapPopup('{{ $item->snap_token }}')" class="rounded-lg bg-[#08467d] hover:bg-[#063560] text-white px-3 py-1.5 text-xs font-semibold cursor-pointer">Bayar Snap</button>
                                    @endif
                                    <form method="POST" action="{{ route('pembayaran.sync', $item) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-slate-300 hover:bg-slate-50 text-slate-700 px-3 py-1.5 text-xs font-semibold cursor-pointer">Cek Status</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-500">Belum ada transaksi pembayaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        function openSnapPopup(token) {
            if (!window.snap) {
                alert('Midtrans Snap belum termuat. Pastikan MIDTRANS_CLIENT_KEY sudah diisi di .env.');
                return;
            }
            window.snap.pay(token, {
                onSuccess: function () { window.location.reload(); },
                onPending: function () { window.location.reload(); },
                onError: function () { window.location.reload(); },
                onClose: function () { window.location.reload(); }
            });
        }

        @if (!empty($activeSnapToken))
            document.addEventListener('DOMContentLoaded', function () {
                openSnapPopup('{{ $activeSnapToken }}');
            });
        @endif
    </script>
</body>
</html>
