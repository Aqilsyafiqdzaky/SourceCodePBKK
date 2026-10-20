using System.Data;
using Microsoft.Data.SqlClient;
using SIPUS.Data;
using SIPUS.Models;
using SIPUS.Security;

namespace SIPUS.Repositories;

/// <summary>ADO.NET CRUD for dbo.Staff. Password hashes are never returned to the UI.</summary>
public sealed class StaffRepository
{
    public async Task<List<StaffRecord>> GetStaffAsync(string? search = null, CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT StaffID, Username, NamaLengkap
FROM dbo.Staff
WHERE (@SearchPattern IS NULL
       OR Username LIKE @SearchPattern
       OR NamaLengkap LIKE @SearchPattern)
ORDER BY NamaLengkap, Username, StaffID;";

        var rows = new List<StaffRecord>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        var trimmed = search?.Trim();
        command.Parameters.Add("@SearchPattern", SqlDbType.NVarChar, 252).Value =
            string.IsNullOrWhiteSpace(trimmed) ? (object)DBNull.Value : $"%{trimmed}%";

        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        while (await reader.ReadAsync(cancellationToken))
        {
            rows.Add(new StaffRecord
            {
                StaffID = reader.GetInt32(0),
                Username = reader.GetString(1),
                NamaLengkap = reader.GetString(2)
            });
        }

        return rows;
    }

    public async Task AddStaffAsync(StaffRecord staff, string password, CancellationToken cancellationToken = default)
    {
        ValidateStaff(staff);
        if (string.IsNullOrEmpty(password) || password.Length < 10)
            throw new ArgumentException("Password minimal 10 karakter.", nameof(password));

        const string sql = @"
INSERT INTO dbo.Staff (Username, PasswordHash, NamaLengkap)
VALUES (@Username, @PasswordHash, @NamaLengkap);";
        string passwordHash = PasswordHasher.HashPassword(password);

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        AddStaffParameters(command, staff);
        command.Parameters.Add("@PasswordHash", SqlDbType.NVarChar, 255).Value = passwordHash;
        await command.ExecuteNonQueryAsync(cancellationToken);
    }

    public async Task UpdateStaffAsync(StaffRecord staff, string? newPassword = null, CancellationToken cancellationToken = default)
    {
        ValidateStaff(staff);
        bool changePassword = !string.IsNullOrEmpty(newPassword);
        if (changePassword && newPassword!.Length < 10)
            throw new ArgumentException("Password minimal 10 karakter.", nameof(newPassword));

        string sql = changePassword
            ? @"UPDATE dbo.Staff
               SET Username = @Username, NamaLengkap = @NamaLengkap, PasswordHash = @PasswordHash
               WHERE StaffID = @StaffID;"
            : @"UPDATE dbo.Staff
               SET Username = @Username, NamaLengkap = @NamaLengkap
               WHERE StaffID = @StaffID;";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        AddStaffParameters(command, staff);
        command.Parameters.Add("@StaffID", SqlDbType.Int).Value = staff.StaffID;
        if (changePassword)
            command.Parameters.Add("@PasswordHash", SqlDbType.NVarChar, 255).Value = PasswordHasher.HashPassword(newPassword!);

        int affected = await command.ExecuteNonQueryAsync(cancellationToken);
        if (affected == 0)
            throw new InvalidOperationException("Akun staff tidak ditemukan. Muat ulang daftar lalu coba lagi.");
    }

    public async Task DeleteStaffAsync(int staffId, CancellationToken cancellationToken = default)
    {
        const string sql = @"
IF EXISTS (SELECT 1 FROM dbo.Peminjaman WHERE StaffID = @StaffID)
BEGIN
    THROW 51001, N'Akun staff memiliki riwayat peminjaman.', 1;
END;

IF EXISTS (SELECT 1 FROM dbo.LogAktivitas WHERE StaffID = @StaffID)
BEGIN
    THROW 51002, N'Akun staff memiliki log aktivitas.', 1;
END;

DELETE FROM dbo.Staff WHERE StaffID = @StaffID;
IF @@ROWCOUNT = 0
BEGIN
    THROW 51003, N'Akun staff tidak ditemukan.', 1;
END;";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@StaffID", SqlDbType.Int).Value = staffId;
        await command.ExecuteNonQueryAsync(cancellationToken);
    }

    private static void AddStaffParameters(SqlCommand command, StaffRecord staff)
    {
        command.Parameters.Add("@Username", SqlDbType.NVarChar, 50).Value = staff.Username.Trim();
        command.Parameters.Add("@NamaLengkap", SqlDbType.NVarChar, 100).Value = staff.NamaLengkap.Trim();
    }

    private static void ValidateStaff(StaffRecord staff)
    {
        ArgumentNullException.ThrowIfNull(staff);
        if (string.IsNullOrWhiteSpace(staff.Username) || staff.Username.Trim().Length > 50 || staff.Username.Any(char.IsWhiteSpace))
            throw new ArgumentException("Username wajib diisi, maksimal 50 karakter, dan tidak boleh mengandung spasi.", nameof(staff));
        if (string.IsNullOrWhiteSpace(staff.NamaLengkap) || staff.NamaLengkap.Trim().Length > 100)
            throw new ArgumentException("Nama lengkap wajib diisi dan maksimal 100 karakter.", nameof(staff));
    }
}
