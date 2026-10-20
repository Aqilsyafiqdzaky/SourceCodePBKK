namespace SIPUS.Models;

/// <summary>One book-copy/detail row from a loan transaction.</summary>
public sealed class LoanDetailRecord
{
    public int DetailID { get; set; }
    public int PeminjamanID { get; set; }
    public string KodePeminjaman => $"PMJ-{PeminjamanID:0000}";
    public string NamaAnggota { get; set; } = string.Empty;
    public string NamaStaff { get; set; } = string.Empty;
    public string JudulBuku { get; set; } = string.Empty;
    public DateTime TanggalPinjam { get; set; }
    public DateTime TanggalJatuhTempo { get; set; }
    public DateTime? TanggalKembali { get; set; }
    public decimal Denda { get; set; }
    public string StatusTampilan { get; set; } = string.Empty;
}
