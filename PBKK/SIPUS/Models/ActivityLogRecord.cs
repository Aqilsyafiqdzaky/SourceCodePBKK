namespace SIPUS.Models;

/// <summary>Read-only view model for one row in dbo.LogAktivitas.</summary>
public sealed class ActivityLogRecord
{
    public long LogID { get; set; }
    public int? StaffID { get; set; }
    public string Username { get; set; } = string.Empty;
    public string NamaStaff { get; set; } = string.Empty;
    public string Aksi { get; set; } = string.Empty;
    public string Keterangan { get; set; } = string.Empty;
    public DateTime Waktu { get; set; }
}
