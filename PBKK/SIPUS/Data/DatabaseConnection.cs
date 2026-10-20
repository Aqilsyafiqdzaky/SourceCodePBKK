using Microsoft.Data.SqlClient;

namespace SIPUS.Data;

/// <summary>
/// Central point for the SQL Server connection string.
public static class DatabaseConnection
{
    private const string ServerName = @".\SQLEXPRESS";
    private const string DatabaseName = "PerpustakaanDB";

    private static readonly string ConnectionString =
        $"Server={ServerName};Database={DatabaseName};Integrated Security=True;Encrypt=True;TrustServerCertificate=True;";

    public static SqlConnection CreateConnection() => new(ConnectionString);
}