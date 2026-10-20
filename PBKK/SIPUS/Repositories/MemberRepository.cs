using System.Data;
using Microsoft.Data.SqlClient;
using SIPUS.Data;
using SIPUS.Models;

namespace SIPUS.Repositories;

/// <summary>ADO.NET operations for the dbo.Member table.</summary>
public sealed class MemberRepository
{
    public async Task<List<MemberRecord>> GetMembersAsync(string? keyword = null, CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT MemberID, NamaLengkap, NoTelepon
FROM dbo.Member
WHERE @Keyword = N''
   OR NamaLengkap LIKE N'%' + @Keyword + N'%'
   OR ISNULL(NoTelepon, N'') LIKE N'%' + @Keyword + N'%'
ORDER BY NamaLengkap, MemberID;";

        var members = new List<MemberRecord>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@Keyword", SqlDbType.NVarChar, 100).Value = (keyword ?? string.Empty).Trim();
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);

        while (await reader.ReadAsync(cancellationToken))
        {
            members.Add(new MemberRecord
            {
                MemberID = reader.GetInt32(0),
                NamaLengkap = reader.GetString(1),
                NoTelepon = reader.IsDBNull(2) ? null : reader.GetString(2)
            });
        }

        return members;
    }

    public async Task AddMemberAsync(MemberRecord member, CancellationToken cancellationToken = default)
    {
        const string sql = @"
INSERT INTO dbo.Member (NamaLengkap, NoTelepon)
VALUES (@NamaLengkap, @NoTelepon);";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        AddMemberParameters(command, member);
        await command.ExecuteNonQueryAsync(cancellationToken);
    }

    public async Task UpdateMemberAsync(MemberRecord member, CancellationToken cancellationToken = default)
    {
        const string sql = @"
UPDATE dbo.Member
SET NamaLengkap = @NamaLengkap,
    NoTelepon = @NoTelepon
WHERE MemberID = @MemberID;";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        AddMemberParameters(command, member);
        command.Parameters.Add("@MemberID", SqlDbType.Int).Value = member.MemberID;

        var rows = await command.ExecuteNonQueryAsync(cancellationToken);
        if (rows == 0)
            throw new InvalidOperationException("Data anggota tidak ditemukan. Muat ulang daftar lalu coba lagi.");
    }

    public async Task DeleteMemberAsync(int memberId, CancellationToken cancellationToken = default)
    {
        const string sql = "DELETE FROM dbo.Member WHERE MemberID = @MemberID;";

        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@MemberID", SqlDbType.Int).Value = memberId;

        var rows = await command.ExecuteNonQueryAsync(cancellationToken);
        if (rows == 0)
            throw new InvalidOperationException("Data anggota tidak ditemukan. Muat ulang daftar lalu coba lagi.");
    }

    private static void AddMemberParameters(SqlCommand command, MemberRecord member)
    {
        command.Parameters.Add("@NamaLengkap", SqlDbType.NVarChar, 100).Value = member.NamaLengkap.Trim();
        command.Parameters.Add("@NoTelepon", SqlDbType.NVarChar, 20).Value =
            string.IsNullOrWhiteSpace(member.NoTelepon) ? DBNull.Value : member.NoTelepon.Trim();
    }
}
