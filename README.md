# PMB IPWIJA — Sistem Penerimaan Mahasiswa Baru & Otomasi Notifikasi

Aplikasi web **Penerimaan Mahasiswa Baru (PMB) Universitas IPWIJA** berbasis **Laravel** yang dijalankan dalam lingkungan multi-container **Docker** dan terintegrasi dengan **n8n** untuk otomasi pengiriman email (registrasi, OTP *reset password*, berkas, pembayaran, hingga hasil kelulusan).

---

## Arsitektur & Layanan Docker

Seluruh layanan dijalankan melalui `docker-compose.yml` dalam stack `pmb-ipwija`:

| Container / Service | Image / Stack | Port | Fungsi Utama |
| :--- | :--- | :--- | :--- |
| `pmb_app` | PHP-Apache + Laravel | `4080:80` | Aplikasi utama PMB IPWIJA, autentikasi, alur pendaftaran, dan pemulihan sandi OTP |
| `pmb_db` | MariaDB | `33061:3306` | Penyimpanan data utama aplikasi (pengguna, pendaftar, berkas, transaksi, token/OTP) |
| `pmb_redis` | Redis (`redis:7-alpine`) | `6379:6379` | *Session driver*, *cache store*, dan percepatan performa aplikasi |
| `pmb_elastics` | Elasticsearch | `9200:9200` | Mesin pencarian dan indeks data |
| `pmb_n8n` | n8n (`n8nio/n8n`) | `5678:5678` | *Workflow automation engine* penerima *webhook* dari Laravel dan pengirim email via Gmail |
| `pmb_ngrok` | Ngrok | `4040:4040` | *Tunneling* akses lokal ke publik saat pengujian *webhook* / integrasi eksternal |

---

## Struktur Proyek

```text
pmb-ipwija/
├── pmb_app/                  # Aplikasi Laravel utama (routes, controllers, views Blade, migrations)
│   ├── app/
│   │   └── Http/Controllers/ # Termasuk alur autentikasi & OtpPasswordResetController
│   ├── database/
│   │   └── migrations/       # Skema database termasuk kolom/data OTP pengguna
│   ├── resources/views/      # Tampilan Blade (login, modal lupa kata sandi OTP 6 digit, dashboard, dll.)
│   └── routes/               # Definisi rute web & auth (termasuk rute OTP send, verify, reset)
├── docker-compose.yml        # Orkestrasi container pmb_app, pmb_db, pmb_redis, pmb_elastics, pmb_n8n, pmb_ngrok
├── install.bat               # Skrip bantu instalasi / setup di Windows
├── package-lock.json         # Dependensi frontend Node/NPM
└── README.md                 # Dokumentasi proyek
