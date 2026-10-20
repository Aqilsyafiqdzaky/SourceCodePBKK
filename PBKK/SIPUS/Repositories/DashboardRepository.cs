using System.Globalization;
using Microsoft.Data.SqlClient;
using SIPUS.Data;
using SIPUS.Models;

namespace SIPUS.Repositories;

/// <summary>ADO.NET queries that match the table names in the team's PerpustakaanDB schema.</summary>
public sealed class DashboardRepository
{
    public async Task<DashboardSummary> GetSummaryAsync(CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT
    (SELECT COALESCE(SUM(CONVERT(BIGINT, StokTotal)), 0) FROM dbo.Buku) AS TotalEksemplar,
    (SELECT COUNT(*) FROM dbo.Member) AS TotalAnggota,
    (SELECT COUNT(DISTINCT p.PeminjamanID)
       FROM dbo.Peminjaman p
      WHERE p.StatusPeminjaman = N'Dipinjam'
        AND EXISTS (SELECT 1 FROM dbo.DetailPeminjaman d
                     WHERE d.PeminjamanID = p.PeminjamanID AND d.TanggalKembali IS NULL)) AS PeminjamanAktif,
    (SELECT COUNT(DISTINCT p.PeminjamanID)
       FROM dbo.Peminjaman p
      WHERE p.StatusPeminjaman = N'Dipinjam'
        AND p.TanggalJatuhTempo < CAST(SYSDATETIME() AS DATE)
        AND EXISTS (SELECT 1 FROM dbo.DetailPeminjaman d
                     WHERE d.PeminjamanID = p.PeminjamanID AND d.TanggalKembali IS NULL)) AS PeminjamanTerlambat;
";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);

        if (!await reader.ReadAsync(cancellationToken))
            return new DashboardSummary();

        return new DashboardSummary
        {
            TotalEksemplar = reader.GetInt64(0),
            TotalAnggota = reader.GetInt32(1),
            PeminjamanAktif = reader.GetInt32(2),
            PeminjamanTerlambat = reader.GetInt32(3)
        };
    }

    public async Task<List<CategoryStat>> GetCategoryStatsAsync(CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT k.NamaKategori, COALESCE(SUM(CONVERT(BIGINT, b.StokTotal)), 0) AS JumlahBuku
FROM dbo.KategoriBuku AS k
LEFT JOIN dbo.Buku AS b ON b.KategoriID = k.KategoriID
GROUP BY k.KategoriID, k.NamaKategori
ORDER BY JumlahBuku DESC, k.NamaKategori;
";

        var categories = new List<CategoryStat>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);

        while (await reader.ReadAsync(cancellationToken))
        {
            categories.Add(new CategoryStat
            {
                NamaKategori = reader.GetString(0),
                JumlahBuku = reader.GetInt64(1)
            });
        }

        long totalCopies = categories.Sum(c => c.JumlahBuku);
        var culture = CultureInfo.GetCultureInfo("id-ID");
        foreach (var category in categories)
        {
            category.LabelCount = $"{category.JumlahBuku.ToString("N0", culture)} eksemplar";
            // Progress bars show each category's share of all collection copies, not relative to the largest category.
            category.Percentage = totalCopies == 0 ? 0 : (double)category.JumlahBuku / totalCopies * 100.0;
        }

        return categories;
    }

    public async Task<List<LoanTransaction>> GetRecentLoansAsync(int take = 5, CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT TOP (@Take)
    p.PeminjamanID,
    m.NamaLengkap,
    COALESCE(STRING_AGG(CONVERT(NVARCHAR(MAX), b.Judul), N', '), N'-') AS JudulBuku,
    p.TanggalPinjam,
    p.TanggalJatuhTempo,
    CASE
      WHEN p.StatusPeminjaman = N'Selesai' THEN N'Selesai'
      WHEN p.TanggalJatuhTempo < CAST(SYSDATETIME() AS DATE)
       AND COUNT(CASE WHEN d.DetailID IS NOT NULL AND d.TanggalKembali IS NULL THEN 1 END) > 0 THEN N'Terlambat'
      ELSE p.StatusPeminjaman
    END AS StatusTampilan
FROM dbo.Peminjaman AS p
INNER JOIN dbo.Member AS m ON m.MemberID = p.MemberID
LEFT JOIN dbo.DetailPeminjaman AS d ON d.PeminjamanID = p.PeminjamanID
LEFT JOIN dbo.Buku AS b ON b.BukuID = d.BukuID
GROUP BY p.PeminjamanID, m.NamaLengkap, p.TanggalPinjam, p.TanggalJatuhTempo, p.StatusPeminjaman
ORDER BY p.TanggalPinjam DESC, p.PeminjamanID DESC;
";

        var transactions = new List<LoanTransaction>();
        var culture = CultureInfo.GetCultureInfo("id-ID");
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.AddWithValue("@Take", Math.Clamp(take, 1, 100));
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);

        while (await reader.ReadAsync(cancellationToken))
        {
            var id = reader.GetInt32(0);
            var tanggalPinjam = reader.GetDateTime(3);
            var jatuhTempo = reader.GetDateTime(4);
            transactions.Add(new LoanTransaction
            {
                Kode = $"PMJ-{id:0000}",
                NamaAnggota = reader.GetString(1),
                JudulBuku = reader.GetString(2),
                TanggalPinjam = tanggalPinjam.ToString("dd MMM yyyy", culture),
                JatuhTempo = jatuhTempo.ToString("dd MMM yyyy", culture),
                Status = reader.GetString(5)
            });
        }

        return transactions;
    }
}
