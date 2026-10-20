using System.Data;
using Microsoft.Data.SqlClient;
using SIPUS.Data;
using SIPUS.Models;

namespace SIPUS.Repositories;

/// <summary>ADO.NET data access for catalog books and their lookup tables.</summary>
public sealed class BookRepository
{
    public async Task<List<BookRecord>> GetBooksAsync(string? keyword = null, CancellationToken cancellationToken = default)
    {
        const string sql = @"
SELECT b.BukuID, b.Judul, b.Penulis, b.KategoriID, k.NamaKategori,
       b.StatusID, s.NamaStatus, b.StokTotal, b.StokTersedia
FROM dbo.Buku AS b
INNER JOIN dbo.KategoriBuku AS k ON k.KategoriID = b.KategoriID
INNER JOIN dbo.StatusBuku AS s ON s.StatusID = b.StatusID
WHERE @Keyword = N''
   OR b.Judul LIKE N'%' + @Keyword + N'%'
   OR b.Penulis LIKE N'%' + @Keyword + N'%'
   OR k.NamaKategori LIKE N'%' + @Keyword + N'%'
ORDER BY b.Judul, b.BukuID;";

        var books = new List<BookRecord>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@Keyword", SqlDbType.NVarChar, 200).Value = (keyword ?? string.Empty).Trim();
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);

        while (await reader.ReadAsync(cancellationToken))
        {
            books.Add(new BookRecord
            {
                BukuID = reader.GetInt32(0),
                Judul = reader.GetString(1),
                Penulis = reader.GetString(2),
                KategoriID = reader.GetInt32(3),
                NamaKategori = reader.GetString(4),
                StatusID = reader.GetByte(5),
                NamaStatus = reader.GetString(6),
                StokTotal = reader.GetInt32(7),
                StokTersedia = reader.GetInt32(8)
            });
        }

        return books;
    }

    public async Task<List<BookCategory>> GetCategoriesAsync(CancellationToken cancellationToken = default)
    {
        const string sql = "SELECT KategoriID, NamaKategori FROM dbo.KategoriBuku ORDER BY NamaKategori;";
        var categories = new List<BookCategory>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        while (await reader.ReadAsync(cancellationToken))
        {
            categories.Add(new BookCategory { KategoriID = reader.GetInt32(0), NamaKategori = reader.GetString(1) });
        }
        return categories;
    }

    public async Task<List<BookStatus>> GetStatusesAsync(CancellationToken cancellationToken = default)
    {
        const string sql = "SELECT StatusID, NamaStatus FROM dbo.StatusBuku ORDER BY StatusID;";
        var statuses = new List<BookStatus>();
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        await using var reader = await command.ExecuteReaderAsync(cancellationToken);
        while (await reader.ReadAsync(cancellationToken))
        {
            statuses.Add(new BookStatus { StatusID = reader.GetByte(0), NamaStatus = reader.GetString(1) });
        }
        return statuses;
    }

    public async Task AddCategoryAsync(string name, CancellationToken cancellationToken = default)
    {
        const string sql = "INSERT INTO dbo.KategoriBuku (NamaKategori) VALUES (@NamaKategori);";
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@NamaKategori", SqlDbType.NVarChar, 100).Value = name.Trim();
        await command.ExecuteNonQueryAsync(cancellationToken);
    }

    public async Task AddBookAsync(BookRecord book, CancellationToken cancellationToken = default)
    {
        const string sql = @"
INSERT INTO dbo.Buku (Judul, Penulis, KategoriID, StatusID, StokTotal, StokTersedia)
VALUES (@Judul, @Penulis, @KategoriID, @StatusID, @StokTotal, @StokTersedia);";
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        AddBookParameters(command, book);
        await command.ExecuteNonQueryAsync(cancellationToken);
    }

    public async Task UpdateBookAsync(BookRecord book, CancellationToken cancellationToken = default)
    {
        const string sql = @"
UPDATE dbo.Buku
SET Judul = @Judul,
    Penulis = @Penulis,
    KategoriID = @KategoriID,
    StatusID = @StatusID,
    StokTotal = @StokTotal,
    StokTersedia = @StokTersedia
WHERE BukuID = @BukuID;";
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        AddBookParameters(command, book);
        command.Parameters.Add("@BukuID", SqlDbType.Int).Value = book.BukuID;
        var rows = await command.ExecuteNonQueryAsync(cancellationToken);
        if (rows == 0)
            throw new InvalidOperationException("Data buku tidak ditemukan. Muat ulang katalog lalu coba lagi.");
    }

    public async Task DeleteBookAsync(int bookId, CancellationToken cancellationToken = default)
    {
        const string sql = "DELETE FROM dbo.Buku WHERE BukuID = @BukuID;";
        await using var connection = DatabaseConnection.CreateConnection();
        await connection.OpenAsync(cancellationToken);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@BukuID", SqlDbType.Int).Value = bookId;
        var rows = await command.ExecuteNonQueryAsync(cancellationToken);
        if (rows == 0)
            throw new InvalidOperationException("Data buku tidak ditemukan. Muat ulang katalog lalu coba lagi.");
    }

    private static void AddBookParameters(SqlCommand command, BookRecord book)
    {
        command.Parameters.Add("@Judul", SqlDbType.NVarChar, 200).Value = book.Judul.Trim();
        command.Parameters.Add("@Penulis", SqlDbType.NVarChar, 150).Value = book.Penulis.Trim();
        command.Parameters.Add("@KategoriID", SqlDbType.Int).Value = book.KategoriID;
        command.Parameters.Add("@StatusID", SqlDbType.TinyInt).Value = book.StatusID;
        command.Parameters.Add("@StokTotal", SqlDbType.Int).Value = book.StokTotal;
        command.Parameters.Add("@StokTersedia", SqlDbType.Int).Value = book.StokTersedia;
    }
}
