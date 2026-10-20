using System.Data;
using Microsoft.Data.SqlClient;
using SIPUS.Data;
using SIPUS.Models;

namespace SIPUS.Repositories;

/// <summary>Writes audit entries associated with the authenticated staff member.</summary>
public sealed class ActivityLogRepository
{
    public async Task<List<ActivityLogRecord>> GetLogsAsync(
        DateTime? startDate,
        DateTime? endDate,
        string? action,
        string? search,
        CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT TOP (1000)
    l.LogID,
    l.StaffID,
    COALESCE(s.Username, N'(tidak diketahui)') AS Username,
    COALESCE(s.NamaLengkap, N'(staff tidak ditemukan)') AS NamaStaff,
    l.Aksi,
    COALESCE(l.Keterangan, N'') AS Keterangan,
    l.Waktu
FROM dbo.LogAktivitas AS l
LEFT JOIN dbo.Staff AS s ON s.StaffID = l.StaffID
WHERE (@StartDate IS NULL OR l.Waktu >= @StartDate)
  AND (@EndDateExclusive IS NULL OR l.Waktu < @EndDateExclusive)
  AND (@Action IS NULL OR l.Aksi = @Action)
  AND (
      @SearchPattern IS NULL
      OR CONVERT(NVARCHAR(30), l.LogID) LIKE @SearchPattern
      OR COALESCE(s.Username, N'') LIKE @SearchPattern
      OR COALESCE(s.NamaLengkap, N'') LIKE @SearchPattern
      OR l.Aksi LIKE @SearchPattern
      OR COALESCE(l.Keterangan, N'') LIKE @SearchPattern
  )
ORDER BY l.Waktu DESC, l.LogID DESC;";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);

        command.Parameters.Add("@StartDate", SqlDbType.DateTime2).Value =
            startDate.HasValue ? (object)startDate.Value.Date : DBNull.Value;
        command.Parameters.Add("@EndDateExclusive", SqlDbType.DateTime2).Value =
            endDate.HasValue ? (object)endDate.Value.Date.AddDays(1) : DBNull.Value;
        command.Parameters.Add("@Action", SqlDbType.NVarChar, 30).Value =
            string.IsNullOrWhiteSpace(action) ? (object)DBNull.Value : action.Trim();

        var trimmedSearch = search?.Trim();
        command.Parameters.Add("@SearchPattern", SqlDbType.NVarChar, 252).Value =
            string.IsNullOrWhiteSpace(trimmedSearch) ? (object)DBNull.Value : $"%{trimmedSearch}%";

        var rows = new List<ActivityLogRecord>();
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        while (await reader.ReadAsync(cancellationToken))
        {
            rows.Add(new ActivityLogRecord
            {
                LogID = reader.GetInt64(0),
                StaffID = reader.IsDBNull(1) ? null : reader.GetInt32(1),
                Username = reader.GetString(2),
                NamaStaff = reader.GetString(3),
                Aksi = reader.GetString(4),
                Keterangan = reader.GetString(5),
                Waktu = reader.GetDateTime(6)
            });
        }

        return rows;
    }

    public async Task<List<ActivityLogRecord>> GetRecentLogsAsync(int take = 6, CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT TOP (@Take)
    l.LogID,
    l.StaffID,
    COALESCE(s.Username, N'(tidak diketahui)') AS Username,
    COALESCE(s.NamaLengkap, N'(staff tidak ditemukan)') AS NamaStaff,
    l.Aksi,
    COALESCE(l.Keterangan, N'') AS Keterangan,
    l.Waktu
FROM dbo.LogAktivitas AS l
LEFT JOIN dbo.Staff AS s ON s.StaffID = l.StaffID
ORDER BY l.Waktu DESC, l.LogID DESC;";

        var rows = new List<ActivityLogRecord>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@Take", SqlDbType.Int).Value = Math.Clamp(take, 1, 20);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);

        while (await reader.ReadAsync(cancellationToken))
        {
            rows.Add(new ActivityLogRecord
            {
                LogID = reader.GetInt64(0),
                StaffID = reader.IsDBNull(1) ? null : reader.GetInt32(1),
                Username = reader.GetString(2),
                NamaStaff = reader.GetString(3),
                Aksi = reader.GetString(4),
                Keterangan = reader.GetString(5),
                Waktu = reader.GetDateTime(6)
            });
        }

        return rows;
    }

    public async Task AddAsync(int staffId, string action, string? details, CancellationToken cancellationToken = default)
    {
        if (staffId <= 0)
            throw new ArgumentOutOfRangeException(nameof(staffId), "StaffID harus berasal dari sesi login yang valid.");

        if (string.IsNullOrWhiteSpace(action) || action.Length > 30)
            throw new ArgumentException("Aksi wajib diisi dan maksimal 30 karakter.", nameof(action));

        const string sql = @"
INSERT INTO dbo.LogAktivitas (StaffID, Aksi, Keterangan)
VALUES (@StaffID, @Aksi, @Keterangan);";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@StaffID", SqlDbType.Int).Value = staffId;
        command.Parameters.Add("@Aksi", SqlDbType.NVarChar, 30).Value = action;
        command.Parameters.Add("@Keterangan", SqlDbType.NVarChar, 500).Value =
            string.IsNullOrWhiteSpace(details) ? (object)DBNull.Value : details.Trim();
        await command.ExecuteNonQueryAsync(cancellationToken);
    }
}
