namespace SIPUS.Models;

public sealed class CategoryStat
{
    public string NamaKategori { get; set; } = string.Empty;
    public long JumlahBuku { get; set; }
    public string LabelCount { get; set; } = string.Empty;
    public double Percentage { get; set; }
}
