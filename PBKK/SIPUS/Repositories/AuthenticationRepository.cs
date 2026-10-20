using System.Data;
using Microsoft.Data.SqlClient;
using SIPUS.Data;
using SIPUS.Models;
using SIPUS.Security;

namespace SIPUS.Repositories;

/// <summary>ADO.NET authentication and one-time initial staff account provisioning.</summary>
public sealed class AuthenticationRepository
{
    public async Task<bool> HasConfiguredLoginAsync(CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT PasswordHash
FROM dbo.Staff
WHERE PasswordHash LIKE N'PBKDF2-SHA256$%';";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);

        while (await reader.ReadAsync(cancellationToken))
        {
            if (!reader.IsDBNull(0) && PasswordHasher.IsEncodedHash(reader.GetString(0)))
                return true;
        }

        return false;
    }

    public async Task<StaffSession?> AuthenticateAsync(
        string username,
        string password,
        CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT TOP (1) StaffID, Username, PasswordHash, NamaLengkap
FROM dbo.Staff
WHERE Username = @Username;";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@Username", SqlDbType.NVarChar, 50).Value = username.Trim();

        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        if (!await reader.ReadAsync(cancellationToken))
            return null;

        int staffId = reader.GetInt32(0);
        string savedUsername = reader.GetString(1);
        string passwordHash = reader.GetString(2);
        string fullName = reader.GetString(3);

        if (!PasswordHasher.VerifyPassword(password, passwordHash))
            return null;

        return new StaffSession(staffId, savedUsername, fullName);
    }

    /// <summary>
    /// Creates the first application login as a new Staff row only if no recognized SIPUS password hashes exist.
    /// Existing Staff rows are deliberately preserved and never silently overwritten by initial setup.
    /// </summary>
    public async Task<StaffSession> CreateFirstAccountAsync(
        string username,
        string fullName,
        string password,
        CancellationToken cancellationToken = default)
    {
        string passwordHash = PasswordHasher.HashPassword(password);

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        using var transaction = connection.BeginTransaction(IsolationLevel.Serializable);

        try
        {
            const string lockAndReadSql = @"
SELECT PasswordHash
FROM dbo.Staff WITH (UPDLOCK, HOLDLOCK);";
            await using (var checkCommand = new SqlCommand(lockAndReadSql, connection, transaction))
            await using (var reader = await checkCommand.ExecuteReaderAsync(cancellationToken))
            {
                while (await reader.ReadAsync(cancellationToken))
                {
                    if (!reader.IsDBNull(0) && PasswordHasher.IsEncodedHash(reader.GetString(0)))
                    {
                        throw new InvalidOperationException(
                            "Akun login SIPUS sudah pernah dikonfigurasi. Gunakan halaman login; setup awal tidak bisa dijalankan lagi.");
                    }
                }
            }

            const string usernameExistsSql = @"
SELECT COUNT(1)
FROM dbo.Staff WITH (UPDLOCK, HOLDLOCK)
WHERE Username = @Username;";
            await using (var existsCommand = new SqlCommand(usernameExistsSql, connection, transaction))
            {
                existsCommand.Parameters.Add("@Username", SqlDbType.NVarChar, 50).Value = username;
                int exists = Convert.ToInt32(await existsCommand.ExecuteScalarAsync(cancellationToken));
                if (exists > 0)
                {
                    throw new InvalidOperationException(
                        "Username tersebut sudah digunakan oleh record Staff yang ada. Pilih username baru; setup awal tidak akan mengubah record lama.");
                }
            }

            const string insertSql = @"
INSERT INTO dbo.Staff (Username, PasswordHash, NamaLengkap)
OUTPUT INSERTED.StaffID
VALUES (@Username, @PasswordHash, @NamaLengkap);";

            int staffId;
            await using (var insertCommand = new SqlCommand(insertSql, connection, transaction))
            {
                insertCommand.Parameters.Add("@Username", SqlDbType.NVarChar, 50).Value = username;
                insertCommand.Parameters.Add("@PasswordHash", SqlDbType.NVarChar, 255).Value = passwordHash;
                insertCommand.Parameters.Add("@NamaLengkap", SqlDbType.NVarChar, 100).Value = fullName;
                staffId = Convert.ToInt32(await insertCommand.ExecuteScalarAsync(cancellationToken));
            }

            transaction.Commit();
            return new StaffSession(staffId, username, fullName);
        }
        catch
        {
            try { transaction.Rollback(); } catch { /* Keep the original exception. */ }
            throw;
        }
    }
}
