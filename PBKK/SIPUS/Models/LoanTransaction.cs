namespace SIPUS.Models;

public sealed class LoanTransaction
{
    public string Kode { get; set; } = string.Empty;
    public string NamaAnggota { get; set; } = string.Empty;
    public string JudulBuku { get; set; } = string.Empty;
    public string TanggalPinjam { get; set; } = string.Empty;
    public string JatuhTempo { get; set; } = string.Empty;
    public string Status { get; set; } = string.Empty;
}
