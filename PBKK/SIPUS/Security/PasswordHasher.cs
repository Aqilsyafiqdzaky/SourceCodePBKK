using System.Security.Cryptography;

namespace SIPUS.Security;

/// <summary>
/// Password storage using PBKDF2-HMAC-SHA256 with a per-password random salt.
/// Format: PBKDF2-SHA256$iterations$base64-salt$base64-derived-key
/// </summary>
public static class PasswordHasher
{
    private const string AlgorithmTag = "PBKDF2-SHA256";
    private const int CurrentIterations = 600_000;
    private const int SaltSizeBytes = 16;
    private const int DerivedKeySizeBytes = 32;
    private const int MinimumAcceptedIterations = 100_000;
    private const int MaximumAcceptedIterations = 2_000_000;

    public static string HashPassword(string password)
    {
        ArgumentNullException.ThrowIfNull(password);

        byte[] salt = RandomNumberGenerator.GetBytes(SaltSizeBytes);
        byte[] derivedKey = Rfc2898DeriveBytes.Pbkdf2(
            password,
            salt,
            CurrentIterations,
            HashAlgorithmName.SHA256,
            DerivedKeySizeBytes);

        return string.Join('$',
            AlgorithmTag,
            CurrentIterations.ToString(System.Globalization.CultureInfo.InvariantCulture),
            Convert.ToBase64String(salt),
            Convert.ToBase64String(derivedKey));
    }

    public static bool IsEncodedHash(string? encodedHash)
    {
        return TryParse(encodedHash, out _, out _, out _, out _);
    }

    public static bool VerifyPassword(string password, string? encodedHash)
    {
        if (password is null || !TryParse(encodedHash, out int iterations, out byte[] salt, out byte[] expectedKey, out _))
            return false;

        byte[] actualKey = Rfc2898DeriveBytes.Pbkdf2(
            password,
            salt,
            iterations,
            HashAlgorithmName.SHA256,
            expectedKey.Length);

        return CryptographicOperations.FixedTimeEquals(actualKey, expectedKey);
    }

    private static bool TryParse(
        string? encodedHash,
        out int iterations,
        out byte[] salt,
        out byte[] derivedKey,
        out string algorithm)
    {
        iterations = 0;
        salt = Array.Empty<byte>();
        derivedKey = Array.Empty<byte>();
        algorithm = string.Empty;

        if (string.IsNullOrWhiteSpace(encodedHash))
            return false;

        string[] parts = encodedHash.Split('$');
        if (parts.Length != 4 || !string.Equals(parts[0], AlgorithmTag, StringComparison.Ordinal))
            return false;

        if (!int.TryParse(parts[1], System.Globalization.NumberStyles.None,
                System.Globalization.CultureInfo.InvariantCulture, out iterations) ||
            iterations < MinimumAcceptedIterations || iterations > MaximumAcceptedIterations)
            return false;

        try
        {
            salt = Convert.FromBase64String(parts[2]);
            derivedKey = Convert.FromBase64String(parts[3]);
        }
        catch (FormatException)
        {
            return false;
        }

        if (salt.Length != SaltSizeBytes || derivedKey.Length != DerivedKeySizeBytes)
            return false;

        algorithm = parts[0];
        return true;
    }
}
