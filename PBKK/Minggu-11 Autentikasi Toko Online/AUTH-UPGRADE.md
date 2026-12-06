# TokoKita — Auth Upgrade Patch

Patch ini untuk melanjutkan project TokoKita CodeIgniter 4 yang sudah dipakai pada tugas sebelumnya. Patch bukan project baru dan tidak menyertakan `vendor/`, `spark`, `public/index.php`, `.env`, maupun file framework.

## File yang diperbarui/ditambahkan

- Memisahkan filter `guest`, `auth`, dan `role`.
- Login: `password_verify()`, dummy bcrypt hash untuk email yang tidak ditemukan, dan maksimal 5 percobaan per menit per IP menggunakan Throttler.
- Model: hashing password terpusat melalui callback `UserModel`; hash tidak dimasukkan ke session.
- Session: regenerasi saat login/logout/ganti password, validasi ulang akun di database untuk request privat, dan header no-store.
- Registrasi: normalisasi email, validasi nomor HP opsional, password minimal 8 karakter dengan huruf dan angka, konfirmasi, persetujuan; role registrasi selalu `customer`.
- Otorisasi: akses role yang tidak cocok menghasilkan HTTP 403.
- Profil dan ganti password untuk semua role yang sudah login.
- Manajemen pengguna di `/admin/pengguna`, termasuk nonaktifkan/aktifkan akun; admin tidak bisa menonaktifkan dirinya atau admin aktif terakhir.
- Migration tambahan menambah `phone`, `is_active`, dan `last_login_at` ke tabel `users`.

## Cara memasang di Windows

1. Tutup `php spark serve` bila masih berjalan.
2. Backup folder `app/` dan export database `toko_online` melalui phpMyAdmin.
3. Ekstrak ZIP ini ke root folder project CodeIgniter (folder yang memiliki `spark` dan `app`). Pilih merge/replace untuk file yang diminta Windows.
4. Dari PowerShell di root project, jalankan:

   ```powershell
   php spark migrate
   ```

5. Jangan jalankan `php spark db:seed DemoSeeder` lagi pada database tugas minggu lalu. Database sudah berisi akun, produk, dan kemungkinan pesanan; migration baru hanya menambahkan tiga kolom pengguna dan menjaga data lama.
6. Periksa route:

   ```powershell
   php spark routes
   ```

7. Jalankan aplikasi:

   ```powershell
   php spark serve
   ```

8. Buka `http://localhost:8080`.

## Route tambahan

- `/profil` — edit nama, email, nomor HP.
- `/profil/password` (POST) — ganti password setelah verifikasi password sekarang.
- `/admin/pengguna` — daftar dan filter pengguna (admin).
- `/admin/pengguna/{id}/status` (POST) — aktifkan/nonaktifkan pengguna (admin).

## Akun demo yang tetap digunakan

- Admin: `admin@tokoku.test` / `Admin123!`
- Gudang: `gudang@tokoku.test` / `Gudang123!`
- Customer: `customer@tokoku.test` / `Customer123!`

Password demo sebaiknya diganti sebelum aplikasi dapat diakses dari jaringan publik.

## Checklist pengujian

1. Registrasi sukses menghasilkan role `customer`.
2. Email duplikat, nomor HP salah, password pendek/tanpa huruf-angka, konfirmasi salah, dan checkbox tidak dicentang ditolak.
3. Ketiga role dapat login dan logout.
4. Email tidak terdaftar dan password salah menghasilkan pesan yang sama.
5. Percobaan login lebih dari 5 kali dalam satu menit dari IP yang sama terkena throttle. Throttler CodeIgniter memerlukan cache handler yang tidak menggunakan `dummy`.
6. GET `/logout` tidak tersedia; logout POST harus membawa CSRF token.
7. Customer mencoba `/admin` dan `/gudang`; admin mencoba `/gudang`; gudang mencoba `/admin`: semua harus menerima HTTP 403.
8. Request privat tanpa login dialihkan ke `/login`.
9. Halaman `/login` dan `/register` saat sudah login dialihkan ke halaman awal role.
10. Profil dan ganti password berhasil; password lama yang salah ditolak.
11. Admin menonaktifkan akun lain; pemilik akun itu dikeluarkan saat request privat berikutnya.
12. Admin tidak dapat menonaktifkan akun sendiri atau admin aktif terakhir.

## Batas verifikasi

Seluruh file PHP dalam patch sudah diperiksa dengan `php -l`. Validasi end-to-end dengan database lokal belum dapat dilakukan dari lingkungan pembuatan patch; jalankan skenario di atas pada komputer project untuk memastikan konfigurasi lokal, cache, dan database sesuai.
