namespace SIPUS.Models;

public sealed class DashboardSummary
{
    public long TotalEksemplar { get; set; }
    public int TotalAnggota { get; set; }
    public int PeminjamanAktif { get; set; }
    public int PeminjamanTerlambat { get; set; }
}
