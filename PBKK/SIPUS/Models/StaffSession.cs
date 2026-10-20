namespace SIPUS.Models;

/// <summary>Represents the staff identity authenticated for the current application session.</summary>
public sealed record StaffSession(int StaffID, string Username, string NamaLengkap);
