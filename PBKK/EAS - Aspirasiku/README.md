# Aspirasiku — Final Project PBKK

Aplikasi web untuk mengirim, mengelola, dan memantau pengaduan/aspirasi. Aplikasi menggunakan Laravel 13, PHP, MySQL, Blade, Bootstrap 5, dan JavaScript.

## 1. Fitur

### Pelapor
- Registrasi dan login.
- Membuat pengaduan dengan kategori, judul, deskripsi, dan maksimal lima file bukti.
- Melihat daftar serta detail pengaduan miliknya.
- Melacak status dan riwayat penanganan.
- Membaca tanggapan admin.

### Admin
- Login ke dashboard administrator.
- Melihat seluruh pengaduan dan ringkasan status.
- Mengelola kategori (tambah, ubah, hapus, aktif/nonaktif).
- Memeriksa detail dan bukti pengaduan.
- Mengubah status serta menambahkan catatan/alasan penolakan.
- Mengirim tanggapan yang dapat dibaca pelapor.

Status bawaan: **Dikirim → Diverifikasi → Diproses → Selesai**. Admin juga dapat memilih **Ditolak**; alasan penolakan wajib diisi.

## 2. Teknologi dan prasyarat

- PHP **8.3 atau lebih baru**.
- Composer 2.
- MySQL 8+ atau MariaDB yang kompatibel.
- Ekstensi PHP yang diperlukan Laravel, terutama `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `json`, `tokenizer`, `xml`, dan `curl`.
- Browser modern dan koneksi internet untuk memuat Bootstrap 5 dari CDN.

Laravel 13 membutuhkan PHP minimal 8.3. Dokumentasi resmi: <https://laravel.com/docs/13.x/deployment>.

## 3. Instalasi di Windows

Buka PowerShell pada folder proyek `aspirasiku-laravel`, lalu jalankan:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Buat database MySQL bernama `aspirasiku` melalui phpMyAdmin atau MySQL client. Kemudian buka `.env` dan pastikan konfigurasi database sesuai komputer:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=aspirasiku
DB_USERNAME=root
DB_PASSWORD=
```

Siapkan tabel, data status, kategori awal, dan akun admin:

```powershell
php artisan migrate --seed
php artisan serve
```

Buka <http://127.0.0.1:8000>.

> Lampiran pengaduan disimpan di disk `local` (privat). Tidak diperlukan `php artisan storage:link` untuk fitur bukti. Aplikasi mengirim file melalui route yang memeriksa akses pemilik pengaduan atau admin.

## 4. Akun awal

Seeder membuat akun admin lokal berikut:

| Email | Password |
|---|---|
| `admin@aspirasiku.test` | `password123` |

Segera ganti password tersebut untuk penggunaan di luar komputer lokal. Kredensial seed dapat diubah sebelum menjalankan `php artisan migrate --seed` melalui `.env`:

```env
ASPIRASIKU_ADMIN_EMAIL=admin@contoh.test
ASPIRASIKU_ADMIN_NAME=Administrator
ASPIRASIKU_ADMIN_PASSWORD=password-yang-kuat
```

Akun pelapor dibuat melalui menu **Daftar**. Form registrasi tidak menyediakan pilihan role admin; role pelapor ditetapkan oleh server.

## 5. Database dan ERD

Aplikasi menggunakan tujuh tabel utama:

1. `users` — akun pelapor dan admin.
2. `categories` — kategori pengaduan.
3. `statuses` — master status.
4. `complaints` — data pengaduan dan status terkini.
5. `complaint_evidences` — metadata file bukti.
6. `complaint_status_histories` — histori perpindahan status dan catatan.
7. `complaint_responses` — tanggapan admin.

ERD ringkas:

```mermaid
erDiagram
    USERS ||--o{ COMPLAINTS : membuat
    CATEGORIES ||--o{ COMPLAINTS : mengelompokkan
    STATUSES ||--o{ COMPLAINTS : status_terkini
    COMPLAINTS ||--o{ COMPLAINT_EVIDENCES : memiliki
    COMPLAINTS ||--o{ COMPLAINT_STATUS_HISTORIES : mencatat
    STATUSES ||--o{ COMPLAINT_STATUS_HISTORIES : status_tujuan
    STATUSES o|--o{ COMPLAINT_STATUS_HISTORIES : status_awal
    USERS ||--o{ COMPLAINT_STATUS_HISTORIES : mengubah
    COMPLAINTS ||--o{ COMPLAINT_RESPONSES : memiliki
    USERS ||--o{ COMPLAINT_RESPONSES : menulis
```

File `database/aspirasiku_schema.sql` menyediakan DDL MySQL serta data master status dan kategori. Untuk instalasi Laravel, disarankan memakai `php artisan migrate --seed` agar tabel dan seeder terkelola oleh migration. **Jangan impor SQL tersebut lalu menjalankan migration pada database yang sama**, karena tabelnya akan dibuat dua kali. Jika memilih impor SQL, jalankan `php artisan db:seed --class=AdminUserSeeder` setelah impor untuk membuat akun admin.

Untuk menghasilkan file dump database sesudah aplikasi digunakan:

```bash
mysqldump -u root -p aspirasiku > aspirasiku.sql
```

## 6. Pengamanan dan validasi

- Password disimpan melalui hashing bawaan Laravel.
- Middleware membatasi halaman admin dan pelapor.
- Pelapor hanya dapat membuka pengaduan miliknya.
- File bukti dibatasi maksimal lima file; setiap file maksimal 5 MB dan hanya JPG, JPEG, PNG, atau PDF.
- File bukti disimpan secara privat dan hanya dapat diunduh oleh pemilik pengaduan atau admin.
- Form menggunakan CSRF protection dan validasi server-side.
- Kategori yang sudah dipakai pengaduan tidak dapat dihapus; admin dapat menonaktifkannya.
- Alasan wajib diisi saat admin mengubah status menjadi Ditolak.

## 7. Pengujian

Jalankan:

```powershell
php artisan test
```

Feature test mencakup registrasi pelapor, pembuatan pengaduan dan histori awal, pembatasan akses pengaduan milik pengguna lain, serta perubahan status dan tanggapan admin.

## 8. Struktur folder penting

```text
app/
  Http/Controllers/       # Auth, pelapor, admin, unduh bukti
  Http/Middleware/        # RoleMiddleware
  Models/                 # Tujuh model Eloquent
bootstrap/                # Bootstrap aplikasi Laravel
config/                   # Konfigurasi aplikasi, auth, database, storage
database/
  migrations/              # Skema tujuh tabel
  seeders/                 # Status, kategori, akun admin
  aspirasiku_schema.sql    # DDL MySQL
resources/views/           # Blade templates
routes/web.php              # Web routes
public/css/app.css          # Styling tambahan
tests/Feature/              # Feature tests
api/index.php               # Entry point serverless Vercel
vercel.json                 # Konfigurasi runtime PHP & routing Vercel
```

## 9. Deploy ke Vercel (Laravel + Cloud SQL)

Proyek ini sudah dilengkapi `api/index.php`, `vercel.json`, `.vercelignore`, dukungan koneksi `mysql` maupun `pgsql`, serta mode penyimpanan bukti `EVIDENCE_STORAGE=database` agar file lampiran dan bukti penyelesaian foto tetap persisten di lingkungan serverless read-only.

1. Siapkan database SQL cloud (misalnya Neon/Supabase PostgreSQL atau cloud MySQL seperti Aiven/PlanetScale/TiDB).
2. Atur Environment Variables di project Vercel:
   - `APP_KEY` (salin dari `php artisan key:generate --show`)
   - `APP_URL` (URL domain `.vercel.app` Anda)
   - `DB_CONNECTION` (`pgsql` atau `mysql`)
   - `DB_URL` (atau isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, dan `DB_SSLMODE=require` untuk PostgreSQL cloud)
   - `ASPIRASIKU_ADMIN_EMAIL`, `ASPIRASIKU_ADMIN_NAME`, `ASPIRASIKU_ADMIN_PASSWORD`
3. Jalankan migrasi & seeder ke database cloud dari lokal sekali sebelum/sesudah deploy:
   ```powershell
   php artisan migrate --seed --force
   ```
4. Push ke GitHub lalu deploy via Vercel Dashboard atau `vercel --prod`.


