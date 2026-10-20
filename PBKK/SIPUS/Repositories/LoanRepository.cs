using System.Data;
using Microsoft.Data.SqlClient;
using SIPUS.Data;
using SIPUS.Models;

namespace SIPUS.Repositories;

/// <summary>
/// ADO.NET operations for loan and return transactions. Transaction creation calls the
/// team's stored procedures inside an outer SQL transaction so the header and its details
/// are committed together.
/// </summary>
public sealed class LoanRepository
{
    public async Task<List<LoanMemberOption>> GetMembersForLoanAsync(CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT MemberID, NamaLengkap, NoTelepon
FROM dbo.Member
ORDER BY NamaLengkap, MemberID;";

        var rows = new List<LoanMemberOption>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        while (await reader.ReadAsync(cancellationToken))
        {
            rows.Add(new LoanMemberOption
            {
                MemberID = reader.GetInt32(0),
                NamaLengkap = reader.GetString(1),
                NoTelepon = reader.IsDBNull(2) ? null : reader.GetString(2)
            });
        }
        return rows;
    }

    public async Task<List<LoanStaffOption>> GetStaffAsync(CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT StaffID, NamaLengkap
FROM dbo.Staff
ORDER BY NamaLengkap, StaffID;";

        var rows = new List<LoanStaffOption>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        while (await reader.ReadAsync(cancellationToken))
        {
            rows.Add(new LoanStaffOption
            {
                StaffID = reader.GetInt32(0),
                NamaLengkap = reader.GetString(1)
            });
        }
        return rows;
    }

    public async Task<List<LoanBookOption>> GetAvailableBooksAsync(CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT b.BukuID, b.Judul, b.Penulis, k.NamaKategori, b.StokTersedia
FROM dbo.Buku AS b
INNER JOIN dbo.KategoriBuku AS k ON k.KategoriID = b.KategoriID
WHERE b.StatusID IN (1, 2)
  AND b.StokTersedia > 0
ORDER BY b.Judul, b.BukuID;";

        var rows = new List<LoanBookOption>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        while (await reader.ReadAsync(cancellationToken))
        {
            rows.Add(new LoanBookOption
            {
                BukuID = reader.GetInt32(0),
                Judul = reader.GetString(1),
                Penulis = reader.GetString(2),
                NamaKategori = reader.GetString(3),
                StokTersedia = reader.GetInt32(4)
            });
        }
        return rows;
    }

    public async Task<List<LoanDetailRecord>> GetAllLoanDetailsAsync(CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT d.DetailID, p.PeminjamanID, m.NamaLengkap, s.NamaLengkap AS NamaStaff,
       b.Judul, p.TanggalPinjam, p.TanggalJatuhTempo, d.TanggalKembali, d.Denda,
       CASE
          WHEN d.TanggalKembali IS NOT NULL THEN N'Selesai'
          WHEN p.TanggalJatuhTempo < CAST(SYSDATETIME() AS DATE) THEN N'Terlambat'
          ELSE N'Dipinjam'
       END AS StatusTampilan
FROM dbo.DetailPeminjaman AS d
INNER JOIN dbo.Peminjaman AS p ON p.PeminjamanID = d.PeminjamanID
INNER JOIN dbo.Member AS m ON m.MemberID = p.MemberID
INNER JOIN dbo.Staff AS s ON s.StaffID = p.StaffID
INNER JOIN dbo.Buku AS b ON b.BukuID = d.BukuID
ORDER BY p.TanggalPinjam DESC, p.PeminjamanID DESC, d.DetailID DESC;";

        return await ReadLoanDetailsAsync(sql, cancellationToken);
    }

    public async Task<List<LoanDetailRecord>> GetActiveLoanDetailsAsync(CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT d.DetailID, p.PeminjamanID, m.NamaLengkap, s.NamaLengkap AS NamaStaff,
       b.Judul, p.TanggalPinjam, p.TanggalJatuhTempo, d.TanggalKembali, d.Denda,
       CASE
          WHEN p.TanggalJatuhTempo < CAST(SYSDATETIME() AS DATE) THEN N'Terlambat'
          ELSE N'Dipinjam'
       END AS StatusTampilan
FROM dbo.DetailPeminjaman AS d
INNER JOIN dbo.Peminjaman AS p ON p.PeminjamanID = d.PeminjamanID
INNER JOIN dbo.Member AS m ON m.MemberID = p.MemberID
INNER JOIN dbo.Staff AS s ON s.StaffID = p.StaffID
INNER JOIN dbo.Buku AS b ON b.BukuID = d.BukuID
WHERE d.TanggalKembali IS NULL
ORDER BY p.TanggalJatuhTempo, p.PeminjamanID, d.DetailID;";

        return await ReadLoanDetailsAsync(sql, cancellationToken);
    }

    private static async Task<List<LoanDetailRecord>> ReadLoanDetailsAsync(string sql, CancellationToken cancellationToken)
    {
        var rows = new List<LoanDetailRecord>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);

        while (await reader.ReadAsync(cancellationToken))
        {
            rows.Add(new LoanDetailRecord
            {
                DetailID = reader.GetInt32(0),
                PeminjamanID = reader.GetInt32(1),
                NamaAnggota = reader.GetString(2),
                NamaStaff = reader.GetString(3),
                JudulBuku = reader.GetString(4),
                TanggalPinjam = reader.GetDateTime(5),
                TanggalJatuhTempo = reader.GetDateTime(6),
                TanggalKembali = reader.IsDBNull(7) ? null : reader.GetDateTime(7),
                Denda = reader.GetDecimal(8),
                StatusTampilan = reader.GetString(9)
            });
        }
        return rows;
    }

    public async Task<int> CreateLoanAsync(int memberId, int staffId, int loanDays,
        IReadOnlyCollection<int> bookIds, CancellationToken cancellationToken = default)
    {
        if (memberId <= 0) throw new ArgumentOutOfRangeException(nameof(memberId));
        if (staffId <= 0) throw new ArgumentOutOfRangeException(nameof(staffId));
        if (loanDays is < 1 or > 30) throw new ArgumentOutOfRangeException(nameof(loanDays), "Lama pinjam harus 1 sampai 30 hari.");
        if (bookIds is null || bookIds.Count == 0) throw new ArgumentException("Pilih minimal satu buku.", nameof(bookIds));

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        using var transaction = connection.BeginTransaction();

        try
        {
            int loanId;
            await using (var command = new SqlCommand("dbo.sp_BuatPeminjaman", connection, transaction))
            {
                command.CommandType = CommandType.StoredProcedure;
                command.Parameters.Add("@MemberID", SqlDbType.Int).Value = memberId;
                command.Parameters.Add("@StaffID", SqlDbType.Int).Value = staffId;
                command.Parameters.Add("@LamaPinjamHari", SqlDbType.Int).Value = loanDays;
                var output = command.Parameters.Add("@PeminjamanID", SqlDbType.Int);
                output.Direction = ParameterDirection.Output;
                await command.ExecuteNonQueryAsync(cancellationToken);
                loanId = Convert.ToInt32(output.Value);
            }

            foreach (int bookId in bookIds.Distinct())
            {
                await using var detailCommand = new SqlCommand("dbo.sp_TambahDetailPeminjaman", connection, transaction)
                {
                    CommandType = CommandType.StoredProcedure
                };
                detailCommand.Parameters.Add("@PeminjamanID", SqlDbType.Int).Value = loanId;
                detailCommand.Parameters.Add("@BukuID", SqlDbType.Int).Value = bookId;
                detailCommand.Parameters.Add("@StaffID", SqlDbType.Int).Value = staffId;
                await detailCommand.ExecuteNonQueryAsync(cancellationToken);
            }

            transaction.Commit();
            return loanId;
        }
        catch
        {
            // SQL Server may have already aborted the transaction due to XACT_ABORT in the procedure.
            try { transaction.Rollback(); } catch { /* retain the original SQL exception */ }
            throw;
        }
    }

    public async Task<decimal> ReturnBookAsync(int detailId, int? staffId, CancellationToken cancellationToken = default)
    {
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using (var command = new SqlCommand("dbo.sp_KembalikanBuku", connection))
        {
            command.CommandType = CommandType.StoredProcedure;
            command.Parameters.Add("@DetailID", SqlDbType.Int).Value = detailId;
            command.Parameters.Add("@StaffID", SqlDbType.Int).Value = (object?)staffId ?? DBNull.Value;
            await command.ExecuteNonQueryAsync(cancellationToken);
        }

        const string sql = "SELECT Denda FROM dbo.DetailPeminjaman WHERE DetailID = @DetailID;";
        await using var amountCommand = new SqlCommand(sql, connection);
        amountCommand.Parameters.Add("@DetailID", SqlDbType.Int).Value = detailId;
        var result = await amountCommand.ExecuteScalarAsync(cancellationToken);
        if (result is null || result is DBNull)
            throw new InvalidOperationException("Pengembalian diproses, tetapi nilai denda tidak dapat dibaca kembali.");
        return Convert.ToDecimal(result);
    }
}
