# SIPUS — Panduan Menjalankan di Komputer Lain

Panduan singkat untuk menyiapkan database dan menjalankan aplikasi SIPUS pada komputer Windows lain.

## 1. Persiapan

Pastikan komputer tujuan memiliki:

- **SQL Server Express** (atau instance SQL Server kompatibel).
- **SQL Server Management Studio (SSMS)**.
- **Visual Studio** dengan workload **.NET desktop development** dan .NET SDK yang sesuai dengan target project SIPUS.
- Seluruh folder project SIPUS, termasuk folder `Scripts`.

## 2. Buat database dan tabel

1. Jalankan SQL Server dan buka SSMS.
2. Connect ke instance SQL Server yang akan digunakan. Contoh nama server untuk SQL Server Express lokal: `localhost\SQLEXPRESS` atau `.` jika instance default.
3. Di SSMS, pilih **New Query**.
4. Buka dan jalankan terlebih dahulu **script skema database** yang diberikan bersama project. Script ini adalah file yang berisi `CREATE DATABASE PerpustakaanDB`, `CREATE TABLE`, data awal `StatusBuku`, serta `CREATE PROCEDURE`.
5. Pastikan eksekusi selesai tanpa error. Database `PerpustakaanDB`, seluruh tabel, dan stored procedure harus sudah tersedia.

> Jalankan script skema pada database baru/kosong. Script pembuatan tabel bisa gagal jika tabel dengan nama yang sama sudah ada.

## 3. Masukkan data demo

1. Buka `Reset_And_Seed_PerPustakaanDB.sql` dari folder `Scripts` di SSMS.
2. Baca peringatan di awal file. Script ini menghapus data operasional yang sudah ada, lalu menggantinya dengan data demo.
3. Jika memang ingin mereset database demo, pastikan database target benar dan buat backup data yang masih diperlukan.
4. Dalam script, cari:

   ```sql
   DECLARE @ConfirmReset BIT = 0;
   ```

   Ubah menjadi `1` hanya setelah yakin ingin menghapus dan mengganti data.
5. Jalankan seluruh script dengan **Execute** (`F5`). Periksa tab **Messages** dan ringkasan hasil untuk memastikan proses berhasil.

**Peringatan:** jangan jalankan script reset pada database yang menyimpan data penting. Script ditujukan untuk database demo/pengembangan `PerpustakaanDB`.

## 4. Sesuaikan koneksi aplikasi

1. Buka project SIPUS di Visual Studio dengan membuka file `.sln` (jika tersedia) atau `SIPUS.csproj`.
2. Buka `Data/DatabaseConnection.cs`.
3. Periksa connection string. Untuk instance SQL Server Express lokal dengan Windows Authentication, format umumnya:

   ```text
   Server=localhost\SQLEXPRESS;Database=PerpustakaanDB;Trusted_Connection=True;TrustServerCertificate=True;
   ```

4. Ganti nilai `Server` dengan nama instance yang benar-benar digunakan di SSMS pada komputer tersebut. Jangan mengganti nama database jika tetap menggunakan `PerpustakaanDB`.
5. Pastikan akun Windows yang menjalankan aplikasi memiliki izin untuk mengakses database. `Trusted_Connection=True` menggunakan Windows Authentication.

## 5. Jalankan aplikasi

1. Di Visual Studio, tunggu proses pemuatan project dan restore paket NuGet selesai. Jika diperlukan, klik kanan solution lalu pilih **Restore NuGet Packages**.
2. Pilih **Build → Rebuild Solution**.
3. Jika build berhasil, tekan `F5` untuk menjalankan SIPUS.
4. Login dengan akun demo:

   - **Nama:** Aqil Syafiq Dzaky
   - **Username:** `AdminKeren`
   - **Password:** `Passwordnya1234`

Gunakan password tersebut hanya untuk demonstrasi tugas. Ganti dengan password yang berbeda jika aplikasi akan digunakan di luar lingkungan demo.

## 6. Jika terjadi masalah

- **Tidak bisa connect ke SQL Server:** pastikan service SQL Server berjalan dan nama instance di connection string sama dengan nama server di SSMS.
- **Database atau tabel tidak ditemukan:** jalankan script skema terlebih dahulu, baru script seed/reset.
- **Login gagal:** pastikan script `Reset_And_Seed_PerPustakaanDB.sql` berhasil dijalankan dan akun `AdminKeren` muncul pada tabel `Staff`. Jangan mengubah `PasswordHash` secara manual.
- **Build gagal karena paket:** jalankan **Restore NuGet Packages**, lalu **Rebuild Solution**.
- **Dashboard kosong:** pastikan koneksi aplikasi mengarah ke instance dan database `PerpustakaanDB` yang sama dengan tempat script dijalankan.

## Urutan singkat

1. Install SQL Server dan SSMS.
2. Jalankan script skema database.
3. Jalankan `Reset_And_Seed_PerPustakaanDB.sql` setelah mengubah `@ConfirmReset` menjadi `1`.
4. Sesuaikan `Data/DatabaseConnection.cs`.
5. Restore NuGet, Rebuild, lalu jalankan SIPUS.
6. Login dengan akun demo.
