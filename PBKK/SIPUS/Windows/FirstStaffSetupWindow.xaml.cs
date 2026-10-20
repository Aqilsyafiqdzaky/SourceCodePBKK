using System.Windows;
using SIPUS.Models;
using SIPUS.Repositories;
using System.Windows.Media;

namespace SIPUS;

public partial class FirstStaffSetupWindow : Window
{
    private readonly AuthenticationRepository _authenticationRepository = new();

    public StaffSession? CreatedSession { get; private set; }

    public FirstStaffSetupWindow()
    {
        InitializeComponent();
    }

    private async void CreateAccount_Click(object sender, RoutedEventArgs e)
    {
        string fullName = txtFullName.Text.Trim();
        string username = txtUsername.Text.Trim();
        string password = pwdPassword.Password;
        string confirmPassword = pwdConfirmPassword.Password;

        if (fullName.Length is < 2 or > 100)
        {
            ShowError("Nama lengkap harus berisi 2–100 karakter.");
            return;
        }

        if (username.Length is < 3 or > 50 || username.Any(char.IsWhiteSpace))
        {
            ShowError("Username harus berisi 3–50 karakter dan tidak boleh mengandung spasi.");
            return;
        }

        if (password.Length < 10)
        {
            ShowError("Password minimal harus 10 karakter.");
            return;
        }

        if (!string.Equals(password, confirmPassword, StringComparison.Ordinal))
        {
            ShowError("Password dan konfirmasi password tidak sama.");
            return;
        }

        btnCreateAccount.IsEnabled = false;
        btnCreateAccount.Content = "Membuat akun...";
        try
        {
            CreatedSession = await _authenticationRepository.CreateFirstAccountAsync(username, fullName, password);
            DialogResult = true;
        }
        catch (InvalidOperationException ex)
        {
            ShowError(ex.Message);
        }
        catch (Exception ex)
        {
            ShowError("Akun gagal dibuat. Periksa koneksi database dan aturan tabel Staff. Detail: " + ex.Message);
        }
        finally
        {
            if (IsVisible)
            {
                btnCreateAccount.IsEnabled = true;
                btnCreateAccount.Content = "Buat Akun";
            }
        }
    }

    private void Cancel_Click(object sender, RoutedEventArgs e) => DialogResult = false;

    private void ShowError(string message)
    {
        txtSetupStatus.Text = message;
        txtSetupStatus.Foreground = new SolidColorBrush(Color.FromRgb(180, 35, 24));
    }
}
