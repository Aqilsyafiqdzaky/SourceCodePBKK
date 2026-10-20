using System.Windows;
using SIPUS.Models;

namespace SIPUS.Windows;

public partial class StaffEditorWindow : Window
{
    private readonly bool _isEdit;
    private readonly StaffRecord? _existingStaff;

    public StaffRecord? ResultStaff { get; private set; }
    public string? NewPassword { get; private set; }

    public StaffEditorWindow(StaffRecord? existingStaff = null)
    {
        InitializeComponent();
        _existingStaff = existingStaff;
        _isEdit = existingStaff is not null;

        if (!_isEdit)
        {
            txtTitle.Text = "Tambah Staff";
            txtPasswordSectionTitle.Text = "Password akun *";
            txtPasswordHelp.Text = "Password wajib diisi saat membuat akun dan minimal 10 karakter.";
        }
        else
        {
            txtTitle.Text = "Edit Staff";
            txtNamaLengkap.Text = existingStaff!.NamaLengkap;
            txtUsername.Text = existingStaff.Username;
            txtPasswordSectionTitle.Text = "Reset password (opsional)";
            txtPasswordHelp.Text = "Kosongkan kedua kolom password jika tidak ingin mengubah password. Jika diisi, password baru minimal 10 karakter.";
        }
    }

    private void Save_Click(object sender, RoutedEventArgs e)
    {
        string nama = txtNamaLengkap.Text.Trim();
        string username = txtUsername.Text.Trim();
        string password = pwdPassword.Password;
        string confirmation = pwdConfirmPassword.Password;

        if (string.IsNullOrWhiteSpace(nama))
        {
            ShowValidation("Nama lengkap wajib diisi.");
            txtNamaLengkap.Focus();
            return;
        }
        if (nama.Length > 100)
        {
            ShowValidation("Nama lengkap maksimal 100 karakter.");
            txtNamaLengkap.Focus();
            return;
        }
        if (string.IsNullOrWhiteSpace(username) || username.Length > 50 || username.Any(char.IsWhiteSpace))
        {
            ShowValidation("Username wajib diisi, maksimal 50 karakter, dan tidak boleh mengandung spasi.");
            txtUsername.Focus();
            return;
        }

        bool passwordProvided = password.Length > 0 || confirmation.Length > 0;
        if (!_isEdit && !passwordProvided)
        {
            ShowValidation("Password wajib diisi saat membuat akun baru.");
            pwdPassword.Focus();
            return;
        }
        if (passwordProvided)
        {
            if (password.Length < 10)
            {
                ShowValidation("Password minimal 10 karakter.");
                pwdPassword.Focus();
                return;
            }
            if (!string.Equals(password, confirmation, StringComparison.Ordinal))
            {
                ShowValidation("Konfirmasi password tidak sama.");
                pwdConfirmPassword.Focus();
                return;
            }
            NewPassword = password;
        }
        else
        {
            NewPassword = null;
        }

        ResultStaff = new StaffRecord
        {
            StaffID = _existingStaff?.StaffID ?? 0,
            NamaLengkap = nama,
            Username = username
        };
        DialogResult = true;
    }

    private void Cancel_Click(object sender, RoutedEventArgs e) => DialogResult = false;

    private void ShowValidation(string message) =>
        MessageBox.Show(this, message, "Periksa input", MessageBoxButton.OK, MessageBoxImage.Warning);
}
