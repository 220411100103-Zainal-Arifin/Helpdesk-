<p align="center">
  <img src="docs/banner.svg" alt="Helpdesk IT" width="100%">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
  <img src="https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/FastAPI-scikit--learn-009688?logo=fastapi&logoColor=white" alt="FastAPI">
</p>

Aplikasi web untuk mencatat, menugaskan, dan menyelesaikan kendala IT, dilengkapi inventaris aset, pemantauan perangkat, dan klasifikasi tiket otomatis.

## Daftar Isi

[Fitur](#fitur) · [Tampilan](#tampilan) · [Arsitektur](#arsitektur) · [Instalasi](#instalasi) · [Menjalankan](#menjalankan) · [Penggunaan](#penggunaan) · [API](#rest-api) · [Pengujian](#pengujian) · [Troubleshooting](#troubleshooting) · [Keterbatasan](#keterbatasan)

## Fitur

- **Tiket**: banyak lampiran gambar, komentar, riwayat, prioritas, pencarian, filter, dan penutupan otomatis
- **Tiga peran**: pelapor, teknisi, admin
- **Aset**: kode QR dan pembuatan tiket langsung dari aset
- **Monitoring**: ping berkala, tiket otomatis saat perangkat offline, riwayat uptime, notifikasi Discord
- **Notifikasi live**: panel lonceng dan daftar tiket diperbarui tanpa memuat ulang (Laravel Reverb)
- **Klasifikasi tiket**: TF-IDF + SVM
- **Laporan**: tampilan web dan ekspor CSV
- **REST API**: autentikasi token Laravel Sanctum
- **Keamanan**: policy per peran, rate limiting, header keamanan, lampiran privat

## Tampilan

| Antrean teknisi                              | Panel notifikasi                              |
| -------------------------------------------- | --------------------------------------------- |
| ![Antrean tiket](docs/screenshots/login.png) | ![Notifikasi](docs/screenshots/dashboard.png) |

## Arsitektur

```mermaid
flowchart LR
    U[Browser] -->|HTTP| L[Laravel]
    A[Klien API] -->|Token Sanctum| L
    L --> DB[(MySQL)]
    L -->|broadcast| R[Reverb]
    R -->|WebSocket| U
    L -->|teks tiket| ML[FastAPI + SVM]
    S[Scheduler] --> L
    L -->|ping| P[Perangkat]
    L -->|webhook| D[Discord]
```

### Alur Tiket

```mermaid
stateDiagram-v2
    [*] --> Baru
    Baru --> Diproses
    Diproses --> Menunggu
    Menunggu --> Diproses
    Diproses --> Selesai
    Selesai --> Ditutup
    Baru --> Dibatalkan
    Ditutup --> [*]
    Dibatalkan --> [*]
```

## Instalasi

### Prasyarat

| Perangkat lunak | Versi                                    |
| --------------- | ---------------------------------------- |
| PHP             | 8.3 atau lebih baru                      |
| Composer        | 2                                        |
| Node.js         | 22.12 atau lebih baru                    |
| MySQL           | 8                                        |
| Python          | 3.10 atau lebih baru (untuk klasifikasi) |

Di Windows, [Laragon](https://laragon.org) sudah menyediakan PHP dan MySQL.

### 1. Ambil kode

```powershell
git clone https://github.com/USERNAME/helpdesk.git
cd helpdesk
composer install
npm install
copy .env.example .env
php artisan key:generate
```

Linux/macOS: gunakan `cp` sebagai pengganti `copy`.

### 2. Buat database

```sql
CREATE DATABASE helpdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Atur `.env`

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdesk
DB_USERNAME=root
DB_PASSWORD=

BROADCAST_CONNECTION=reverb
REVERB_APP_ID=100001
REVERB_APP_KEY=ganti-dengan-key-acak
REVERB_APP_SECRET=ganti-dengan-secret-acak
REVERB_HOST=localhost
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"

# opsional
DISCORD_WEBHOOK=
CLASSIFIER_URL=http://127.0.0.1:8001
```

Setiap variabel hanya boleh ditulis satu kali.

**Webhook Discord** (opsional): buka _Server Settings → Integrations → Webhooks → New Webhook_, pilih channel, lalu _Copy Webhook URL_. Perlakukan URL ini seperti password.

### 4. Migrasi, data demo, dan aset

```powershell
php artisan migrate --seed
npm run build
```

### 5. Siapkan klasifikasi (opsional)

```powershell
cd ml
python -m venv .venv
.venv\Scripts\activate
pip install -r requirements.txt
python train.py
```

Linux/macOS: `source .venv/bin/activate`.

## Menjalankan

Setiap perintah dijalankan di terminal terpisah.

| Terminal | Perintah                                              | Fungsi                  | Wajib                |
| -------- | ----------------------------------------------------- | ----------------------- | -------------------- |
| 1        | `php artisan serve`                                   | Aplikasi web            | Ya                   |
| 2        | `php artisan reverb:start`                            | Notifikasi live         | Ya, untuk live       |
| 3        | `php artisan schedule:work`                           | Ping dan tutup otomatis | Untuk monitoring     |
| 4        | `cd ml`, aktifkan venv, `uvicorn app:app --port 8001` | Klasifikasi             | Opsional             |
| 5        | `npm run dev`                                         | Hot reload              | Saat mengubah CSS/JS |

Buka **http://127.0.0.1:8000**.

### Akses dari HP (jaringan yang sama)

```powershell
npm run build
php artisan serve --host=0.0.0.0
```

Pastikan berkas `public/hot` tidak ada, lalu buka `http://IP-KOMPUTER:8000`.

## Penggunaan

### Akun demo

| Peran   | Email                | Password |
| ------- | -------------------- | -------- |
| Admin   | admin@demo.test      | password |
| Teknisi | technician@demo.test | password |
| Pelapor | reporter@demo.test   | password |

> Hanya untuk pengembangan. Seeder menolak berjalan di lingkungan produksi.

### Hak akses

| Kemampuan                              | Pelapor |             Teknisi             | Admin |
| -------------------------------------- | :-----: | :-----------------------------: | :---: |
| Membuat tiket                          |    ✓    |                ✓                |   ✓   |
| Menangani tiket                        |         | ✓ (miliknya atau belum diambil) |   ✓   |
| Menugaskan teknisi                     |         |                                 |   ✓   |
| Mengelola aset                         |         |                ✓                |   ✓   |
| Pengguna, kategori, laporan, dashboard |         |                                 |   ✓   |

### Coba dalam 2 menit

1. Masuk sebagai teknisi di satu jendela.
2. Masuk sebagai pelapor di jendela _incognito_.
3. Buat tiket sebagai pelapor.
4. Lonceng dan daftar tiket teknisi diperbarui otomatis.

## REST API

Endpoint berada di bawah `/api` dan memakai header `Authorization: Bearer <token>`. Token diperoleh melalui endpoint login. Daftar lengkap:

```powershell
php artisan route:list --path=api
```

Cabut token yang tidak dipakai dan jangan menyimpannya di repositori.

## Pengujian

```powershell
php artisan test
```

## Struktur Proyek

```text
app/
├── Console/Commands   # monitor:ping, tickets:close-resolved
├── Enums              # Role, TicketStatus
├── Http               # controller dan middleware
├── Models
├── Policies           # aturan akses tiket
└── Services           # alur tiket, notifikasi Discord, klasifikasi
ml/                    # data latih, train.py, API FastAPI
resources/             # Blade, CSS, JavaScript
tests/Feature
```

## Troubleshooting

| Gejala                            | Solusi                                               |
| --------------------------------- | ---------------------------------------------------- |
| CSS/JS tidak muncul di HP         | Hapus `public/hot`, lalu `npm run build`             |
| Perubahan JS tidak terasa         | `npm run build`, lalu Ctrl+F5                        |
| `Class "Pusher\Pusher" not found` | `composer require pusher/pusher-php-server`          |
| `auth_key` bernilai null          | Lengkapi `REVERB_*`, lalu `php artisan config:clear` |
| Perangkat tidak pernah diperiksa  | Jalankan `php artisan schedule:work`                 |
| Kategori tidak terdeteksi         | Jalankan layanan di port 8001                        |

## Keterbatasan

- Model klasifikasi dilatih dari 150 kalimat **sintetis**. Akurasi validasi silang 5-fold sekitar 77%, sehingga belum mewakili data nyata.
- Riwayat uptime tidak mencatat periode saat scheduler mati, dan deteksi offline terlambat sekitar 3 menit.
- Perubahan status tiket belum diperbarui secara live.
- Akses melalui IP belum mendukung WebSocket dengan konfigurasi `localhost`; notifikasi diperbarui tiap 60 detik.
- Belum dikonfigurasi untuk produksi (HTTPS, process manager, backup).

## Pengembang

**Zainal Arifin (Wize)**, Teknik Informatika, Universitas Trunojoyo Madura · [LinkedIn](https://linkedin.com/in/zainal-arifin-9100a3429)
