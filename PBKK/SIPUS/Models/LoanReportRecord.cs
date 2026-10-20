namespace SIPUS.Models;

/// <summary>One report row per book/detail within a borrowing transaction.</summary>
public sealed class LoanReportRecord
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
