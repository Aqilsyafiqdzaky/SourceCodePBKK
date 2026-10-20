namespace SIPUS.Models;

/// <summary>Represents one row from dbo.Member.</summary>
public sealed class MemberRecord
{
    public int MemberID { get; set; }
    public string NamaLengkap { get; set; } = string.Empty;
    public string? NoTelepon { get; set; }
}
