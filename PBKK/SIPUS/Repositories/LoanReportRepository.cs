using System.Data;
using Microsoft.Data.SqlClient;
using SIPUS.Data;
using SIPUS.Models;

namespace SIPUS.Repositories;

/// <summary>Read-only, parameterized queries for the loan history report.</summary>
public sealed class LoanReportRepository
{
    public async Task<List<LoanReportRecord>> GetReportsAsync(
        DateTime? startDate,
        DateTime? endDate,
        string? keyword,
        string status,
        CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT d.DetailID,
       p.PeminjamanID,
       m.NamaLengkap AS NamaAnggota,
       s.NamaLengkap AS NamaStaff,
       b.Judul AS JudulBuku,
       p.TanggalPinjam,
       p.TanggalJatuhTempo,
       d.TanggalKembali,
       d.Denda,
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
WHERE (@TanggalMulai IS NULL OR p.TanggalPinjam >= @TanggalMulai)
  AND (@TanggalAkhir IS NULL OR p.TanggalPinjam <= @TanggalAkhir)
  AND (
       @KataKunci = N''
       OR m.NamaLengkap LIKE @KataKunciLike
       OR s.NamaLengkap LIKE @KataKunciLike
       OR b.Judul LIKE @KataKunciLike
       OR CONVERT(NVARCHAR(20), p.PeminjamanID) LIKE @KataKunciLike
       OR CONVERT(NVARCHAR(20), d.DetailID) LIKE @KataKunciLike
  )
  AND (
       @Status = N'Semua'
       OR @Status = CASE
           WHEN d.TanggalKembali IS NOT NULL THEN N'Selesai'
           WHEN p.TanggalJatuhTempo < CAST(SYSDATETIME() AS DATE) THEN N'Terlambat'
           ELSE N'Dipinjam'
       END
  )
ORDER BY p.TanggalPinjam DESC, p.PeminjamanID DESC, d.DetailID DESC;";

        var records = new List<LoanReportRecord>();
        string normalizedKeyword = (keyword ?? string.Empty).Trim();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);

        command.Parameters.Add("@TanggalMulai", SqlDbType.Date).Value = (object?)startDate?.Date ?? DBNull.Value;
        command.Parameters.Add("@TanggalAkhir", SqlDbType.Date).Value = (object?)endDate?.Date ?? DBNull.Value;
        command.Parameters.Add("@KataKunci", SqlDbType.NVarChar, 200).Value = normalizedKeyword;
        command.Parameters.Add("@KataKunciLike", SqlDbType.NVarChar, 204).Value = $"%{normalizedKeyword}%";
        command.Parameters.Add("@Status", SqlDbType.NVarChar, 20).Value = string.IsNullOrWhiteSpace(status) ? "Semua" : status;

        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        while (await reader.ReadAsync(cancellationToken))
        {
            records.Add(new LoanReportRecord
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

        return records;
    }
}
