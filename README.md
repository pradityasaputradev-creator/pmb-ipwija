# PMB IPWIJA — Sistem Penerimaan Mahasiswa Baru & Otomasi Notifikasi

Sistem informasi **Penerimaan Mahasiswa Baru (PMB) Universitas IPWIJA** berbasis **Laravel** yang diorkestrasi dalam lingkungan multi-container **Docker** serta terintegrasi dengan **n8n** untuk otomasi pengiriman notifikasi email secara *real-time* (registrasi akun, kode OTP pemulihan kata sandi, verifikasi berkas, konfirmasi pembayaran, pengumuman hasil seleksi, hingga notifikasi alert admin).

---

## Tech Stack

### Frontend
- **Laravel Blade** — Template engine untuk rendering antarmuka halaman pendaftar dan autentikasi
- **Tailwind CSS** — Utility-first CSS framework untuk desain antarmuka responsif dan modal OTP 6 digit
- **JavaScript (Vanilla JS)** — Interaktivitas form, auto-focus input OTP, dan validasi sisi klien

### Backend
- **PHP 8.4 & Laravel** — Framework utama aplikasi untuk logika bisnis, autentikasi, dan manajemen alur PMB
- **MariaDB** — Basis data relasional untuk penyimpanan data pengguna, pendaftar, berkas, transaksi, dan OTP
- **Redis** — In-memory data store untuk manajemen *session* dan *caching*
- **Elasticsearch** — Mesin pencarian dan pengindeksan data

### Infrastruktur, Otomasi & Peralatan
- **Docker & Docker Compose** — Kontainerisasi dan orkestrasi layanan multi-container
- **n8n** — *Workflow automation engine* untuk orkestrasi webhook dan pengiriman email otomatis
- **Gmail API / SMTP Integration** — Distribusi notifikasi email ke calon mahasiswa dan administrator
- **Ngrok** — *Secure tunneling* untuk eksposur layanan lokal saat pengujian webhook
- **Git & GitHub** — Kontrol versi kode sumber dan manajemen kolaborasi

---

## Ringkasan Arsitektur & Layanan Docker

Seluruh komponen sistem berjalan secara terisolasi dan saling terhubung dalam jaringan internal Docker melalui `docker-compose.yml`:

| Layanan / Container | Stack / Image | Port Eksternal | Peran & Tanggung Jawab |
| :--- | :--- | :--- | :--- |
| **`pmb_app`** | PHP-Apache & Laravel | `4080:80` | Aplikasi inti PMB IPWIJA yang menangani antarmuka pendaftar, autentikasi, validasi berkas, dan alur *reset password* berbasis OTP |
| **`pmb_db`** | MariaDB | `33061:3306` | Basis data relasional utama untuk menyimpan data pengguna, calon mahasiswa, berkas pendaftaran, transaksi, dan kode verifikasi OTP |
| **`pmb_redis`** | Redis (`redis:7-alpine`) | `6379:6379` | Penyimpanan *cache* dan manajemen *session* berkecepatan tinggi guna menjaga responsivitas aplikasi |
| **`pmb_elastics`** | Elasticsearch | `9200:9200` | Mesin pengindeksan dan pencarian data skala besar |
| **`pmb_n8n`** | n8n (`n8nio/n8n`) | `5678:5678` | Mesin otomasi *workflow* yang menerima *webhook* dari Laravel dan mendistribusikan pengiriman email melalui integrasi Gmail |
| **`pmb_ngrok`** | Ngrok | `4040:4040` | *Secure tunneling* untuk mengekspos layanan lokal ke publik selama pengujian integrasi *webhook* eksternal |

---

## Struktur Direktori Proyek

```text
PMB-IPWIJA/
├── n8n_data/                       # Data persisten workflow dan konfigurasi n8n
├── pmb_app/                        # Direktori utama aplikasi Laravel
│   ├── app/
│   │   ├── Http/                   # Controllers, middleware, dan request HTTP
│   │   ├── Models/                 # Model Eloquent (user, pendaftar, berkas, pembayaran, dll.)
│   │   ├── Providers/              # Service provider aplikasi Laravel
│   │   ├── Services/               # Service layer / logika bisnis terpisah (notifikasi, OTP, dll.)
│   │   └── View/                   # Komponen Blade view
│   ├── bootstrap/                  # Inisialisasi aplikasi dan cache bootstrap
│   ├── config/                     # Konfigurasi aplikasi, database, auth, cache, mail, session, dll.
│   ├── database/
│   │   ├── factories/              # Factory data dummy / testing
│   │   ├── migrations/             # Skema tabel basis data PMB & migrasi kolom OTP pengguna
│   │   └── seeders/                # Seeder data awal aplikasi
│   ├── public/
│   │   ├── build/                  # Hasil kompilasi aset frontend (Vite)
│   │   ├── images/                 # Aset gambar publik aplikasi
│   │   └── index.php               # Entry point utama HTTP Laravel
│   ├── resources/
│   │   ├── css/                    # Stylesheet & konfigurasi Tailwind CSS
│   │   ├── js/                     # Skrip frontend & interaktivitas UI
│   │   └── views/                  # Template Blade (login, modal OTP 6 digit, halaman PMB)
│   ├── routes/
│   │   ├── auth.php                # Routing autentikasi & alur OTP
│   │   ├── console.php             # Perintah Artisan / console routes
│   │   └── web.php                 # Routing utama aplikasi web
│   ├── storage/                    # Log aplikasi, cache, session, dan file penyimpanan
│   ├── tests/                      # Unit & feature test
│   ├── artisan                     # CLI utama Laravel
│   ├── CATATAN_PMB.txt             # Catatan internal pengembangan proyek PMB
│   ├── composer.json               # Dependensi PHP / Laravel
│   ├── package.json                # Dependensi frontend & skrip build
│   ├── tailwind.config.js          # Konfigurasi Tailwind CSS
│   └── vite.config.js              # Konfigurasi bundler Vite
├── docker-compose.yml              # Orkestrasi seluruh container Docker
├── install.bat                     # Skrip utilitas setup / instalasi di Windows
├── package-lock.json               # Kunci versi dependensi root
└── README.md                       # Dokumentasi proyek
```

---

## Integrasi n8n & Alur Otomasi Email

Untuk menjaga pemisahan tanggung jawab (*separation of concerns*) dan memudahkan pemantauan log pengiriman email, aplikasi Laravel tidak mengeksekusi pengiriman SMTP secara langsung. Sebagai gantinya, sistem mengirimkan permintaan **HTTP POST** berformat **JSON** ke *endpoint* internal n8n:

```text
http://pmb_n8n:5678/webhook/pmb-email
```

### Diagram Alur Workflow

```mermaid
flowchart TD
    A["Aplikasi Laravel PMB IPWIJA (pmb_app)"] -->|HTTP POST JSON<br/>webhook/pmb-email| B["1. Node Webhook (POST Trigger)"]
    B --> C["2. Node Switch (Evaluasi body.event)"]

    C -->|user_registered| D1["3a. Gmail: Registrasi Akun"]
    C -->|reset_password_otp| D2["3b. Gmail: OTP Reset Kata Sandi"]
    C -->|berkas_status| D3["3c. Gmail: Status Berkas"]
    C -->|payment_confirmed| D4["3d. Gmail: Konfirmasi Pembayaran"]
    C -->|hasil_seleksi| D5["3e. Gmail: Pengumuman Kelulusan"]
    C -->|admin_alert| D6["3f. Gmail: Notifikasi Alert Admin"]

    D1 --> E["Inbox Calon Mahasiswa / Pengguna"]
    D2 --> E
    D3 --> E
    D4 --> E
    D5 --> E
    D6 --> F["Inbox Administrator PMB"]
```

### Mekanisme Eksekusi Workflow

1. **Pemicu Event di Laravel (`pmb_app`)**: Aktivitas pengguna atau sistem (seperti pendaftaran akun baru, permintaan kode OTP *reset password*, pembaruan status berkas, pembayaran, penetapan kelulusan, maupun peringatan operasional untuk admin) memicu layanan pengiriman notifikasi.
2. **Pengiriman Payload ke Webhook**: Laravel mengirimkan *HTTP POST* ke `http://pmb_n8n:5678/webhook/pmb-email` berisi struktur data JSON yang memuat jenis `event`, alamat `email` penerima, identitas pendaftar, serta parameter dinamis seperti kode OTP 6 digit.
3. **Penerimaan oleh Node Webhook**: Node **Webhook** di `pmb_n8n` menangkap *payload* yang masuk dan meneruskannya ke tahap perutean.
4. **Perutean Dinamis via Node Switch**: Node **Switch** memeriksa nilai `$json.body.event` untuk mengarahkan eksekusi ke salah satu dari 6 jalur email:
  - **`user_registered`**: Mengirimkan detail aktivasi dan informasi awal pendaftaran mahasiswa baru.
  - **`reset_password_otp`**: Mengirimkan kode verifikasi OTP 6 digit dengan masa berlaku terbatas untuk pemulihan kata sandi.
  - **`berkas_status`**: Memberikan notifikasi status kelengkapan dan hasil verifikasi dokumen pendaftar.
  - **`payment_confirmed`**: Mengirimkan bukti dan konfirmasi status pembayaran biaya pendaftaran.
  - **`hasil_seleksi`**: Menyampaikan pemberitahuan resmi hasil seleksi penerimaan mahasiswa baru.
  - **`admin_alert`**: Mengirimkan notifikasi peringatan atau laporan aktivitas penting ke email administrator.
5. **Distribusi Email via Gmail**: Node **Gmail** memformat templat pesan sesuai kategori *event* dan mengirimkannya langsung ke kotak masuk tujuan.

---

## Panduan Menjalankan Lingkungan Lokal

1. Pastikan **Docker Desktop** telah aktif dan terminal berada pada direktori utama `pmb-ipwija`.
2. Bangun dan jalankan seluruh layanan di latar belakang:
   ```bash
   docker compose up -d
   ```
3. Akses masing-masing layanan melalui peramban:
- **Aplikasi Web PMB IPWIJA**: `http://localhost:4080`
  - **Dashboard Workflow n8n**: `http://localhost:5678`
  - **Inspektor Tunnel Ngrok**: `http://localhost:4040`
