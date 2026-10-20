namespace SIPUS.Models;

/// <summary>Non-secret representation of a staff account for display and editing.</summary>
public sealed class StaffRecord
{
    public int StaffID { get; set; }
    public string Username { get; set; } = string.Empty;
    public string NamaLengkap { get; set; } = string.Empty;
}
