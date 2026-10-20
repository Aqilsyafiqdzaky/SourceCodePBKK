namespace SIPUS.Models;

/// <summary>Represents one book title / stock record from dbo.Buku.</summary>
public sealed class BookRecord
{
    public int BukuID { get; set; }
    public string Judul { get; set; } = string.Empty;
    public string Penulis { get; set; } = string.Empty;
    public int KategoriID { get; set; }
    public string NamaKategori { get; set; } = string.Empty;
    public byte StatusID { get; set; }
    public string NamaStatus { get; set; } = string.Empty;
    public int StokTotal { get; set; } = 1;
    public int StokTersedia { get; set; } = 1;
}
