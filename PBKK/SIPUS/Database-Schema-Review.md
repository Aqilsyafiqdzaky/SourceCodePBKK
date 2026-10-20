# Catatan integrasi skema PerpustakaanDB

## Entitas yang sudah tersedia

- Master: `KategoriBuku`, `StatusBuku`, `Staff`, `Member`, `Buku`.
- Transaksi: `Peminjaman`, `DetailPeminjaman`.
- Audit: `LogAktivitas`.
- Stored procedure: `sp_BuatPeminjaman`, `sp_TambahDetailPeminjaman`, `sp_KembalikanBuku`.

## Dampak pada UI

- Form Buku harus mengikuti kolom yang ada: `Judul`, `Penulis`, `KategoriID`, `StatusID`, `StokTotal`, `StokTersedia`. Skema saat ini belum memiliki ISBN, penerbit, tahun terbit, atau lokasi rak. Jangan menampilkan kolom tersebut sebagai data tersimpan kecuali skema diperluas oleh kelompok.
- Form anggota mengikuti `NamaLengkap` dan `NoTelepon`.
- Satu transaksi peminjaman bisa mempunyai banyak baris di `DetailPeminjaman`.
- Tanggal kembali disimpan pada setiap detail. Status `Peminjaman` menjadi `Selesai` ketika semua detail transaksi telah dikembalikan melalui procedure yang disediakan.
- `Denda` di skema adalah nilai uang per detail, bukan boolean/status. Procedure menghitung Rp1.000 per hari keterlambatan.

## Hal yang sebaiknya didiskusikan tim

1. **Data awal.** Script hanya mengisi `StatusBuku`. Untuk mencoba UI secara bermakna, siapkan beberapa kategori, akun staff dengan `PasswordHash` yang sesuai strategi autentikasi, anggota, dan buku.
2. **Login belum disediakan.** Kolom `Staff.PasswordHash` tersedia, tetapi script belum memiliki prosedur login atau aturan hashing. Jangan menyimpan password mentah. Pilih metode hash password yang sesuai sebelum fitur login dibuat.
3. **Validasi masa pinjam.** Tambahkan validasi agar `@LamaPinjamHari` di procedure `sp_BuatPeminjaman` harus positif. Pertimbangkan juga penanganan transaksi yang sudah dibuat tetapi gagal saat detail buku ditambahkan.
4. **Status buku agregat.** Satu baris `Buku` mewakili judul dengan jumlah stok, sementara `StatusID` berlaku ke seluruh judul. Pastikan ini memang sesuai kebutuhan; skema saat ini tidak mencatat status setiap eksemplar fisik secara individual.
5. **Validasi stok dan status.** Prosedur perlu dijadikan satu-satunya jalur perubahan stok pada proses pinjam/kembali agar stok, status, dan log tetap konsisten.
6. **Rerun script.** Script `CREATE TABLE` tidak idempotent; menjalankannya lagi pada database yang sudah terbentuk akan menghasilkan error objek sudah ada. Gunakan database development bersih atau siapkan migration/skrip reset yang disengaja.

Catatan ini tidak mengubah skema temanmu; gunakan sebagai daftar pertanyaan sebelum finalisasi.
