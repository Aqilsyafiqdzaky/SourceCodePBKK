IF DB_ID('PerpustakaanDB') IS NULL
    CREATE DATABASE PerpustakaanDB;
GO
USE PerpustakaanDB;
GO

-- TABEL

CREATE TABLE KategoriBuku (
    KategoriID   INT IDENTITY(1,1) PRIMARY KEY,
    NamaKategori NVARCHAR(100) NOT NULL
);

CREATE TABLE StatusBuku (
    StatusID   TINYINT PRIMARY KEY,
    NamaStatus NVARCHAR(30) NOT NULL
);

CREATE TABLE Staff (
    StaffID      INT IDENTITY(1,1) PRIMARY KEY,
    Username     NVARCHAR(50)  NOT NULL UNIQUE,
    PasswordHash NVARCHAR(255) NOT NULL,
    NamaLengkap  NVARCHAR(100) NOT NULL
);

CREATE TABLE Member (
    MemberID    INT IDENTITY(1,1) PRIMARY KEY,
    NamaLengkap NVARCHAR(100) NOT NULL,
    NoTelepon   NVARCHAR(20)  NULL
);

CREATE TABLE Buku (
    BukuID       INT IDENTITY(1,1) PRIMARY KEY,
    Judul        NVARCHAR(200) NOT NULL,
    Penulis      NVARCHAR(150) NOT NULL,
    KategoriID   INT NOT NULL REFERENCES KategoriBuku(KategoriID),
    StatusID     TINYINT NOT NULL DEFAULT 1 REFERENCES StatusBuku(StatusID),
    StokTotal    INT NOT NULL DEFAULT 1,
    StokTersedia INT NOT NULL DEFAULT 1,
    CHECK (StokTersedia >= 0 AND StokTersedia <= StokTotal)
);

CREATE TABLE Peminjaman (
    PeminjamanID      INT IDENTITY(1,1) PRIMARY KEY,
    MemberID          INT NOT NULL REFERENCES Member(MemberID),
    StaffID           INT NOT NULL REFERENCES Staff(StaffID),
    TanggalPinjam     DATE NOT NULL DEFAULT CAST(SYSDATETIME() AS DATE),
    TanggalJatuhTempo DATE NOT NULL,
    StatusPeminjaman  NVARCHAR(15) NOT NULL DEFAULT 'Dipinjam'
                      CHECK (StatusPeminjaman IN ('Dipinjam','Selesai'))
);

CREATE TABLE DetailPeminjaman (
    DetailID       INT IDENTITY(1,1) PRIMARY KEY,
    PeminjamanID   INT NOT NULL REFERENCES Peminjaman(PeminjamanID),
    BukuID         INT NOT NULL REFERENCES Buku(BukuID),
    TanggalKembali DATE NULL,
    Denda          DECIMAL(10,2) NOT NULL DEFAULT 0
);

CREATE TABLE LogAktivitas (
    LogID      BIGINT IDENTITY(1,1) PRIMARY KEY,
    StaffID    INT NULL REFERENCES Staff(StaffID),
    Aksi       NVARCHAR(30)  NOT NULL,
    Keterangan NVARCHAR(500) NULL,
    Waktu      DATETIME2(0) NOT NULL DEFAULT SYSDATETIME()
);
GO

-- DATA STATUS BUKU

INSERT INTO StatusBuku (StatusID, NamaStatus) VALUES
 (1,'Tersedia'), (2,'Habis Dipinjam'), (3,'Rusak'), (4,'Hilang'), (5,'Tidak Aktif');
GO

-- PINJAM: buat transaksi

CREATE PROCEDURE sp_BuatPeminjaman
    @MemberID INT,
    @StaffID INT,
    @LamaPinjamHari INT = 7,
    @PeminjamanID INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;

    INSERT INTO Peminjaman (MemberID, StaffID, TanggalJatuhTempo)
    VALUES (@MemberID, @StaffID, DATEADD(DAY, @LamaPinjamHari, CAST(SYSDATETIME() AS DATE)));

    SET @PeminjamanID = SCOPE_IDENTITY();

    INSERT INTO LogAktivitas (StaffID, Aksi, Keterangan)
    VALUES (@StaffID, 'PINJAM', CONCAT(N'Peminjaman baru #', @PeminjamanID));
END;
GO

-- PINJAM: tambah buku ke transaksi, stok berkurang

CREATE PROCEDURE sp_TambahDetailPeminjaman
    @PeminjamanID INT,
    @BukuID INT,
    @StaffID INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    BEGIN TRAN;

        UPDATE Buku
           SET StokTersedia = StokTersedia - 1,
               StatusID = CASE WHEN StokTersedia - 1 > 0 THEN 1 ELSE 2 END
         WHERE BukuID = @BukuID AND StatusID IN (1, 2) AND StokTersedia > 0;

        IF @@ROWCOUNT = 0
            THROW 50001, 'Buku tidak tersedia untuk dipinjam.', 1;

        INSERT INTO DetailPeminjaman (PeminjamanID, BukuID)
        VALUES (@PeminjamanID, @BukuID);

        INSERT INTO LogAktivitas (StaffID, Aksi, Keterangan)
        VALUES (@StaffID, 'PINJAM', CONCAT(N'Buku #', @BukuID, N' masuk peminjaman #', @PeminjamanID));

    COMMIT TRAN;
END;
GO

-- KEMBALI: stok bertambah, denda Rp1.000 per hari terlambat

CREATE PROCEDURE sp_KembalikanBuku
    @DetailID INT,
    @StaffID INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    BEGIN TRAN;

        DECLARE @PeminjamanID INT, @BukuID INT, @Hari INT;

        SELECT @PeminjamanID = d.PeminjamanID,
               @BukuID = d.BukuID,
               @Hari = DATEDIFF(DAY, p.TanggalJatuhTempo, CAST(SYSDATETIME() AS DATE))
          FROM DetailPeminjaman d
          JOIN Peminjaman p ON p.PeminjamanID = d.PeminjamanID
         WHERE d.DetailID = @DetailID AND d.TanggalKembali IS NULL;

        IF @PeminjamanID IS NULL
            THROW 50002, 'Detail peminjaman tidak ditemukan atau sudah dikembalikan.', 1;

        UPDATE DetailPeminjaman
           SET TanggalKembali = CAST(SYSDATETIME() AS DATE),
               Denda = CASE WHEN @Hari > 0 THEN @Hari * 1000 ELSE 0 END
         WHERE DetailID = @DetailID;

        UPDATE Buku
           SET StokTersedia = StokTersedia + 1,
               StatusID = CASE WHEN StatusID = 2 THEN 1 ELSE StatusID END
         WHERE BukuID = @BukuID;

        IF NOT EXISTS (SELECT 1 FROM DetailPeminjaman
                        WHERE PeminjamanID = @PeminjamanID AND TanggalKembali IS NULL)
            UPDATE Peminjaman SET StatusPeminjaman = 'Selesai' WHERE PeminjamanID = @PeminjamanID;

        INSERT INTO LogAktivitas (StaffID, Aksi, Keterangan)
        VALUES (@StaffID, 'KEMBALI', CONCAT(N'Detail #', @DetailID, N' dikembalikan'));

    COMMIT TRAN;
END;
GO
