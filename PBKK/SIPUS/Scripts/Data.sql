/*
    SIPUS - RESET DAN DATA DEMO
    Target database: PerpustakaanDB

    PERHATIAN:
    - Script ini MENGHAPUS seluruh data pada tabel DetailPeminjaman, Peminjaman,
      LogAktivitas, Buku, Member, Staff, dan KategoriBuku sebelum memasukkan data demo.
    - Script tidak menghapus database maupun definisi tabel/procedure.
    - Ganti @ConfirmReset menjadi 1 hanya setelah memastikan database target benar
      dan membuat backup jika data lama masih diperlukan.
    - Password demo Admin: Passwordnya1234
    - Gunakan akun ini hanya untuk demo/tugas, jangan untuk produksi.
*/

USE [PerpustakaanDB];
GO

SET NOCOUNT ON;

IF DB_NAME() <> N'PerpustakaanDB'
BEGIN
    THROW 51000, N'Script ini hanya boleh dijalankan pada database PerpustakaanDB.', 1;
END;

IF OBJECT_ID(N'dbo.KategoriBuku', N'U') IS NULL
   OR OBJECT_ID(N'dbo.StatusBuku', N'U') IS NULL
   OR OBJECT_ID(N'dbo.Staff', N'U') IS NULL
   OR OBJECT_ID(N'dbo.Member', N'U') IS NULL
   OR OBJECT_ID(N'dbo.Buku', N'U') IS NULL
   OR OBJECT_ID(N'dbo.Peminjaman', N'U') IS NULL
   OR OBJECT_ID(N'dbo.DetailPeminjaman', N'U') IS NULL
   OR OBJECT_ID(N'dbo.LogAktivitas', N'U') IS NULL
BEGIN
    THROW 51001, N'Struktur tabel SIPUS belum lengkap. Jalankan script skema database terlebih dahulu.', 1;
END;

-- Pengaman: ubah menjadi 1 setelah membaca peringatan di atas.
DECLARE @ConfirmReset BIT = 0;
IF @ConfirmReset <> 1
BEGIN
    PRINT N'BELUM DIJALANKAN: ubah @ConfirmReset dari 0 menjadi 1 setelah memastikan database target dan backup.';
    RETURN;
END;

BEGIN TRY
    SET XACT_ABORT ON;
    BEGIN TRANSACTION;

    /* Hapus data menurut urutan foreign key. */
    DELETE FROM dbo.DetailPeminjaman;
    DELETE FROM dbo.Peminjaman;
    DELETE FROM dbo.LogAktivitas;
    DELETE FROM dbo.Buku;
    DELETE FROM dbo.Member;
    DELETE FROM dbo.Staff;
    DELETE FROM dbo.KategoriBuku;

    /* Reset identity supaya ID data demo rapi dimulai dari 1. */
    DBCC CHECKIDENT (N'dbo.DetailPeminjaman', RESEED, 0) WITH NO_INFOMSGS;
    DBCC CHECKIDENT (N'dbo.Peminjaman', RESEED, 0) WITH NO_INFOMSGS;
    DBCC CHECKIDENT (N'dbo.LogAktivitas', RESEED, 0) WITH NO_INFOMSGS;
    DBCC CHECKIDENT (N'dbo.Buku', RESEED, 0) WITH NO_INFOMSGS;
    DBCC CHECKIDENT (N'dbo.Member', RESEED, 0) WITH NO_INFOMSGS;
    DBCC CHECKIDENT (N'dbo.Staff', RESEED, 0) WITH NO_INFOMSGS;
    DBCC CHECKIDENT (N'dbo.KategoriBuku', RESEED, 0) WITH NO_INFOMSGS;

    /* Pastikan lookup status buku tersedia. */
    UPDATE sb
       SET sb.NamaStatus = v.NamaStatus
    FROM dbo.StatusBuku AS sb
    JOIN (VALUES
        (CONVERT(TINYINT, 1), N'Tersedia'),
        (CONVERT(TINYINT, 2), N'Habis Dipinjam'),
        (CONVERT(TINYINT, 3), N'Rusak'),
        (CONVERT(TINYINT, 4), N'Hilang'),
        (CONVERT(TINYINT, 5), N'Tidak Aktif')
    ) AS v(StatusID, NamaStatus) ON v.StatusID = sb.StatusID;

    INSERT INTO dbo.StatusBuku (StatusID, NamaStatus)
    SELECT v.StatusID, v.NamaStatus
    FROM (VALUES
        (CONVERT(TINYINT, 1), N'Tersedia'),
        (CONVERT(TINYINT, 2), N'Habis Dipinjam'),
        (CONVERT(TINYINT, 3), N'Rusak'),
        (CONVERT(TINYINT, 4), N'Hilang'),
        (CONVERT(TINYINT, 5), N'Tidak Aktif')
    ) AS v(StatusID, NamaStatus)
    WHERE NOT EXISTS (
        SELECT 1 FROM dbo.StatusBuku AS sb WHERE sb.StatusID = v.StatusID
    );

    /* Kategori koleksi. */
    INSERT INTO dbo.KategoriBuku (NamaKategori)
    VALUES
        (N'Fiksi & Sastra'),
        (N'Teknologi & Komputer'),
        (N'Sains & Matematika'),
        (N'Sejarah & Budaya'),
        (N'Bisnis & Manajemen'),
        (N'Pengembangan Diri'),
        (N'Referensi & Akademik'),
        (N'Psikologi');

    /* Akun admin demo. PasswordHash sesuai format PasswordHasher SIPUS:
       PBKDF2-SHA256$iterasi$salt$derived-key (600.000 iterasi, salt 16 byte). */
    INSERT INTO dbo.Staff (Username, PasswordHash, NamaLengkap)
    VALUES (
        N'AdminKeren',
        N'PBKDF2-SHA256$600000$Da33TNODpY5x1MKHsgjj5A==$jaRTD01msClhGb95mbqK/vyEPwPeEm7zcW7vYPm7Cj4=',
        N'Aqil Syafiq Dzaky'
    );
    DECLARE @AdminStaffID INT = CONVERT(INT, SCOPE_IDENTITY());

    /* Anggota fiktif untuk demonstrasi. Nomor telepon adalah data contoh. */
    INSERT INTO dbo.Member (NamaLengkap, NoTelepon)
    VALUES
        (N'Alya Putri Ramadhani', N'0812-7000-1201'),
        (N'Bima Arya Pratama', N'0812-7000-1202'),
        (N'Citra Maharani', N'0812-7000-1203'),
        (N'Daffa Rizky Maulana', N'0812-7000-1204'),
        (N'Nadia Safira Putri', N'0812-7000-1205'),
        (N'Rafi Akbar Prakoso', N'0812-7000-1206'),
        (N'Salsa Nadhira Putri', N'0812-7000-1207'),
        (N'Fajar Ramadhan', N'0812-7000-1208'),
        (N'Keisya Anindya', N'0812-7000-1209'),
        (N'Aditya Mahendra', N'0812-7000-1210'),
        (N'Naufal Alfarizi', N'0812-7000-1211'),
        (N'Intan Permata Sari', N'0812-7000-1212'),
        (N'Rizky Dwi Saputra', N'0812-7000-1213'),
        (N'Putri Maharani', N'0812-7000-1214'),
        (N'Farhan Akmal Pratama', N'0812-7000-1215');

    /* Katalog buku: judul/penulis nyata untuk demo; stok disesuaikan setelah
       transaksi aktif dimasukkan. Data ini tidak menambah kolom di skema. */
    INSERT INTO dbo.Buku
        (Judul, Penulis, KategoriID, StatusID, StokTotal, StokTersedia)
    SELECT v.Judul, v.Penulis, k.KategoriID, v.StatusID, v.StokTotal, v.StokTersedia
    FROM (VALUES
        (N'Bumi', N'Tere Liye', N'Fiksi & Sastra', 1, 6, 6),
        (N'Laskar Pelangi', N'Andrea Hirata', N'Fiksi & Sastra', 1, 3, 3),
        (N'Laut Bercerita', N'Leila S. Chudori', N'Fiksi & Sastra', 1, 4, 4),
        (N'Negeri 5 Menara', N'Ahmad Fuadi', N'Fiksi & Sastra', 1, 3, 3),
        (N'Clean Code', N'Robert C. Martin', N'Teknologi & Komputer', 1, 3, 3),
        (N'The Pragmatic Programmer', N'Andrew Hunt dan David Thomas', N'Teknologi & Komputer', 1, 2, 2),
        (N'Computer Networking: A Top-Down Approach', N'James Kurose dan Keith Ross', N'Teknologi & Komputer', 1, 2, 2),
        (N'Introduction to Algorithms', N'Thomas H. Cormen dkk.', N'Teknologi & Komputer', 1, 2, 2),
        (N'Python Crash Course', N'Eric Matthes', N'Teknologi & Komputer', 1, 3, 3),
        (N'Data Science from Scratch', N'Joel Grus', N'Teknologi & Komputer', 1, 2, 2),
        (N'Design Patterns', N'Erich Gamma dkk.', N'Teknologi & Komputer', 3, 1, 0),
        (N'A Brief History of Time', N'Stephen Hawking', N'Sains & Matematika', 1, 3, 3),
        (N'The Selfish Gene', N'Richard Dawkins', N'Sains & Matematika', 1, 2, 2),
        (N'Freakonomics', N'Steven D. Levitt dan Stephen J. Dubner', N'Sains & Matematika', 1, 2, 2),
        (N'Sapiens', N'Yuval Noah Harari', N'Sejarah & Budaya', 1, 3, 3),
        (N'Sejarah Dunia yang Disembunyikan', N'Jonathan Black', N'Sejarah & Budaya', 1, 2, 2),
        (N'The Lean Startup', N'Eric Ries', N'Bisnis & Manajemen', 1, 3, 3),
        (N'Start with Why', N'Simon Sinek', N'Bisnis & Manajemen', 1, 2, 2),
        (N'Manajemen Pemasaran', N'Philip Kotler dan Kevin Lane Keller', N'Bisnis & Manajemen', 1, 2, 2),
        (N'Atomic Habits', N'James Clear', N'Pengembangan Diri', 1, 5, 5),
        (N'Filosofi Teras', N'Henry Manampiring', N'Pengembangan Diri', 1, 4, 4),
        (N'Mindset', N'Carol S. Dweck', N'Pengembangan Diri', 1, 2, 2),
        (N'Kamus Besar Bahasa Indonesia', N'Badan Pengembangan dan Pembinaan Bahasa', N'Referensi & Akademik', 1, 1, 1),
        (N'Statistik untuk Penelitian', N'Sugiyono', N'Referensi & Akademik', 1, 3, 3),
        (N'Atlas Dunia Edisi Referensi', N'Tim Kartografi Perpustakaan', N'Referensi & Akademik', 4, 1, 0),
        (N'The Psychology of Money', N'Morgan Housel', N'Psikologi', 1, 5, 5),
        (N'Thinking, Fast and Slow', N'Daniel Kahneman', N'Psikologi', 1, 2, 2),
        (N'Ensiklopedia Sains Edisi Lama', N'Tim Referensi Perpustakaan', N'Referensi & Akademik', 5, 0, 0)
    ) AS v(Judul, Penulis, NamaKategori, StatusID, StokTotal, StokTersedia)
    INNER JOIN dbo.KategoriBuku AS k ON k.NamaKategori = v.NamaKategori;

    DECLARE @Today DATE = CONVERT(DATE, SYSDATETIME());
    DECLARE @Now DATETIME2(0) = SYSDATETIME();
    DECLARE @Loan1 INT, @Loan2 INT, @Loan3 INT, @Loan4 INT, @Loan5 INT, @Loan6 INT;
    DECLARE @Loan7 INT, @Loan8 INT, @Loan9 INT, @Loan10 INT, @Loan11 INT, @Loan12 INT;

    /* Transaksi selesai - memberikan variasi riwayat serta denda yang wajar. */
    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Alya Putri Ramadhani'), @AdminStaffID,
            DATEADD(DAY,-45,@Today), DATEADD(DAY,-38,@Today), N'Selesai');
    SET @Loan1 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID, TanggalKembali, Denda)
    VALUES (@Loan1, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Clean Code'), DATEADD(DAY,-36,@Today), 2000.00);

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Bima Arya Pratama'), @AdminStaffID,
            DATEADD(DAY,-22,@Today), DATEADD(DAY,-15,@Today), N'Selesai');
    SET @Loan2 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID, TanggalKembali, Denda)
    VALUES (@Loan2, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Laskar Pelangi'), DATEADD(DAY,-16,@Today), 0.00);

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Citra Maharani'), @AdminStaffID,
            DATEADD(DAY,-60,@Today), DATEADD(DAY,-53,@Today), N'Selesai');
    SET @Loan3 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID, TanggalKembali, Denda)
    VALUES (@Loan3, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Python Crash Course'), DATEADD(DAY,-50,@Today), 3000.00);

    /* Peminjaman aktif: ada yang masih dalam tenggat, jatuh tempo hari ini,
       serta terlambat. Buku The Pragmatic Programmer sengaja dipinjam kedua
       eksemplarnya agar dashboard juga menampilkan kondisi Habis Dipinjam. */
    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Daffa Rizky Maulana'), @AdminStaffID,
            DATEADD(DAY,-2,@Today), DATEADD(DAY,5,@Today), N'Dipinjam');
    SET @Loan4 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID)
    VALUES
        (@Loan4, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'The Pragmatic Programmer')),
        (@Loan4, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Computer Networking: A Top-Down Approach'));

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Nadia Safira Putri'), @AdminStaffID,
            DATEADD(DAY,-10,@Today), DATEADD(DAY,-3,@Today), N'Dipinjam');
    SET @Loan5 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID)
    VALUES
        (@Loan5, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Atomic Habits')),
        (@Loan5, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Bumi'));

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Rafi Akbar Prakoso'), @AdminStaffID,
            DATEADD(DAY,-1,@Today), DATEADD(DAY,6,@Today), N'Dipinjam');
    SET @Loan6 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID)
    VALUES (@Loan6, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Filosofi Teras'));

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Salsa Nadhira Putri'), @AdminStaffID,
            DATEADD(DAY,-15,@Today), DATEADD(DAY,-8,@Today), N'Dipinjam');
    SET @Loan7 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID)
    VALUES (@Loan7, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'The Psychology of Money'));

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Fajar Ramadhan'), @AdminStaffID,
            DATEADD(DAY,-7,@Today), @Today, N'Dipinjam');
    SET @Loan8 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID)
    VALUES (@Loan8, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'The Pragmatic Programmer'));

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Keisya Anindya'), @AdminStaffID,
            DATEADD(DAY,-30,@Today), DATEADD(DAY,-23,@Today), N'Selesai');
    SET @Loan9 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID, TanggalKembali, Denda)
    VALUES
        (@Loan9, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Laut Bercerita'), DATEADD(DAY,-20,@Today), 3000.00),
        (@Loan9, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Start with Why'), DATEADD(DAY,-20,@Today), 3000.00);

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Aditya Mahendra'), @AdminStaffID,
            DATEADD(DAY,-80,@Today), DATEADD(DAY,-73,@Today), N'Selesai');
    SET @Loan10 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID, TanggalKembali, Denda)
    VALUES (@Loan10, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'A Brief History of Time'), DATEADD(DAY,-74,@Today), 0.00);

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Naufal Alfarizi'), @AdminStaffID,
            DATEADD(DAY,-4,@Today), DATEADD(DAY,3,@Today), N'Dipinjam');
    SET @Loan11 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID)
    VALUES
        (@Loan11, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'The Lean Startup')),
        (@Loan11, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'The Selfish Gene'));

    INSERT INTO dbo.Peminjaman (MemberID, StaffID, TanggalPinjam, TanggalJatuhTempo, StatusPeminjaman)
    VALUES ((SELECT MemberID FROM dbo.Member WHERE NamaLengkap=N'Intan Permata Sari'), @AdminStaffID,
            DATEADD(DAY,-25,@Today), DATEADD(DAY,-18,@Today), N'Selesai');
    SET @Loan12 = CONVERT(INT, SCOPE_IDENTITY());
    INSERT INTO dbo.DetailPeminjaman (PeminjamanID, BukuID, TanggalKembali, Denda)
    VALUES (@Loan12, (SELECT BukuID FROM dbo.Buku WHERE Judul=N'Sapiens'), DATEADD(DAY,-17,@Today), 1000.00);

    /* Hitung ulang stok dari buku yang belum dikembalikan. Status rusak/hilang/
       tidak aktif tidak diubah oleh perhitungan ini. */
    UPDATE b
       SET b.StokTersedia = b.StokTotal - x.JumlahBelumKembali,
           b.StatusID = CASE WHEN b.StokTotal - x.JumlahBelumKembali <= 0 THEN 2 ELSE 1 END
    FROM dbo.Buku AS b
    CROSS APPLY (
        SELECT COUNT(*) AS JumlahBelumKembali
        FROM dbo.DetailPeminjaman AS d
        WHERE d.BukuID = b.BukuID AND d.TanggalKembali IS NULL
    ) AS x
    WHERE b.StatusID IN (1, 2);

    /* Log demo yang masuk akal; transaksi seed memang dibuat sebagai data contoh. */
    INSERT INTO dbo.LogAktivitas (StaffID, Aksi, Keterangan, Waktu)
    VALUES
        (@AdminStaffID, N'LOGIN', N'Admin masuk ke aplikasi SIPUS.', DATEADD(MINUTE,-12,@Now)),
        (@AdminStaffID, N'TAMBAH_BUKU', N'Menambahkan koleksi Python Crash Course ke katalog.', DATEADD(DAY,-6,@Now)),
        (@AdminStaffID, N'TAMBAH_ANGGOTA', N'Mendaftarkan anggota Alya Putri Ramadhani.', DATEADD(DAY,-5,@Now)),
        (@AdminStaffID, N'PINJAM', CONCAT(N'Membuat transaksi peminjaman #', @Loan4, N' untuk Daffa Rizky Maulana.'), DATEADD(DAY,-2,@Now)),
        (@AdminStaffID, N'PINJAM', CONCAT(N'Membuat transaksi peminjaman #', @Loan5, N' untuk Nadia Safira Putri.'), DATEADD(DAY,-10,@Now)),
        (@AdminStaffID, N'KEMBALI', CONCAT(N'Menyelesaikan transaksi #', @Loan1, N'; denda tercatat Rp2.000.'), DATEADD(DAY,-36,@Now)),
        (@AdminStaffID, N'PINJAM', CONCAT(N'Membuat transaksi peminjaman #', @Loan7, N' untuk Salsa Nadhira Putri.'), DATEADD(DAY,-15,@Now)),
        (@AdminStaffID, N'KEMBALI', CONCAT(N'Menyelesaikan transaksi #', @Loan3, N'; denda tercatat Rp3.000.'), DATEADD(DAY,-50,@Now)),
        (@AdminStaffID, N'UBAH_BUKU', N'Memperbarui data katalog dan pemeriksaan kondisi koleksi.', DATEADD(DAY,-9,@Now)),
        (@AdminStaffID, N'TAMBAH_ANGGOTA', N'Mendaftarkan anggota baru untuk layanan peminjaman.', DATEADD(DAY,-8,@Now)),
        (@AdminStaffID, N'PINJAM', CONCAT(N'Membuat transaksi peminjaman #', @Loan11, N' untuk Naufal Alfarizi.'), DATEADD(DAY,-4,@Now)),
        (@AdminStaffID, N'KEMBALI', CONCAT(N'Menyelesaikan transaksi #', @Loan12, N'; denda tercatat Rp1.000.'), DATEADD(DAY,-17,@Now));

    COMMIT TRANSACTION;

    PRINT N'Reset dan seed data demo berhasil.';
    PRINT N'Login: AdminKeren';
    PRINT N'Password: Passwordnya1234';
    PRINT N'Verifikasi ringkasan data:';

    SELECT N'Kategori' AS Entitas, COUNT(*) AS Jumlah FROM dbo.KategoriBuku
    UNION ALL SELECT N'Buku', COUNT(*) FROM dbo.Buku
    UNION ALL SELECT N'Anggota', COUNT(*) FROM dbo.Member
    UNION ALL SELECT N'Staff', COUNT(*) FROM dbo.Staff
    UNION ALL SELECT N'Transaksi', COUNT(*) FROM dbo.Peminjaman
    UNION ALL SELECT N'Detail transaksi', COUNT(*) FROM dbo.DetailPeminjaman
    UNION ALL SELECT N'Log aktivitas', COUNT(*) FROM dbo.LogAktivitas;

    SELECT StaffID, Username, NamaLengkap FROM dbo.Staff;
END TRY
BEGIN CATCH
    IF XACT_STATE() <> 0
        ROLLBACK TRANSACTION;
    THROW;
END CATCH;
