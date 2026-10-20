namespace SIPUS.Models;

public sealed class LoanBookOption
{
    public int BukuID { get; set; }
    public string Judul { get; set; } = string.Empty;
    public string Penulis { get; set; } = string.Empty;
    public string NamaKategori { get; set; } = string.Empty;
    public int StokTersedia { get; set; }
}
