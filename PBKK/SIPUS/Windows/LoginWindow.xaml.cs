using System.Windows;
using System.Windows.Input;
using System.Windows.Media;
using SIPUS.Models;
using SIPUS.Repositories;

namespace SIPUS;

public partial class LoginWindow : Window
{
    private readonly AuthenticationRepository _authenticationRepository = new();
    private bool _hasConfiguredLogin;
    private bool _isPasswordVisible;

    public LoginWindow()
    {
        InitializeComponent();
    }

    private async void LoginWindow_Loaded(object sender, RoutedEventArgs e)
    {
        txtUsername.Focus();
        await RefreshAccountStateAsync();
    }

    private async Task RefreshAccountStateAsync()
    {
        btnSetupFirstStaff.IsEnabled = false;
        try
        {
            _hasConfiguredLogin = await _authenticationRepository.HasConfiguredLoginAsync();
            setupPanel.Visibility = _hasConfiguredLogin ? Visibility.Collapsed : Visibility.Visible;
            btnSetupFirstStaff.IsEnabled = !_hasConfiguredLogin;

            SetStatus(
                _hasConfiguredLogin
                    ? "Database terhubung. Silakan masuk menggunakan akun staff."
                    : "Database terhubung, tetapi belum ada akun login SIPUS yang dikonfigurasi.",
                _hasConfiguredLogin ? "#16875D" : "#986A0D");
        }
        catch (Exception ex)
        {
            _hasConfiguredLogin = false;
            setupPanel.Visibility = Visibility.Collapsed;
            SetStatus(
                "Status akun tidak dapat diperiksa. Pastikan SQL Server dan tabel dbo.Staff tersedia. Detail: " + ex.Message,
                "#B42318");
        }
    }

    private async void Login_Click(object sender, RoutedEventArgs e)
    {
        await TryLoginAsync();
    }

    private async void Password_KeyDown(object sender, KeyEventArgs e)
    {
        if (e.Key == Key.Enter)
        {
            e.Handled = true;
            await TryLoginAsync();
        }
    }

    private void TogglePasswordVisibility_Click(object sender, RoutedEventArgs e)
    {
        if (_isPasswordVisible)
        {
            // Copy the visible value back to PasswordBox before hiding it.
            pwdPassword.Password = txtPasswordVisible.Text;
            txtPasswordVisible.Visibility = Visibility.Collapsed;
            pwdPassword.Visibility = Visibility.Visible;
            btnTogglePassword.Content = "Tampilkan";
            _isPasswordVisible = false;
            pwdPassword.Focus();
        }
        else
        {
            // Copy the masked value to the TextBox before showing it.
            txtPasswordVisible.Text = pwdPassword.Password;
            pwdPassword.Visibility = Visibility.Collapsed;
            txtPasswordVisible.Visibility = Visibility.Visible;
            btnTogglePassword.Content = "Sembunyikan";
            _isPasswordVisible = true;
            txtPasswordVisible.Focus();
            txtPasswordVisible.CaretIndex = txtPasswordVisible.Text.Length;
        }
    }

    private async Task TryLoginAsync()
    {
        string username = txtUsername.Text.Trim();
        string password = _isPasswordVisible ? txtPasswordVisible.Text : pwdPassword.Password;

        if (string.IsNullOrWhiteSpace(username) || string.IsNullOrEmpty(password))
        {
            SetStatus("Masukkan username dan password terlebih dahulu.", "#B42318");
            return;
        }

        btnLogin.IsEnabled = false;
        btnLogin.Content = "Memverifikasi...";
        try
        {
            StaffSession? session = await _authenticationRepository.AuthenticateAsync(username, password);
            if (session is null)
            {
                pwdPassword.Clear();
                txtPasswordVisible.Clear();
                SetStatus("Username atau password tidak sesuai.", "#B42318");
                return;
            }

            OpenMainWindow(session);
        }
        catch (Exception ex)
        {
            SetStatus("Login gagal karena masalah database. Detail: " + ex.Message, "#B42318");
        }
        finally
        {
            btnLogin.IsEnabled = true;
            btnLogin.Content = "Masuk";
        }
    }

    private async void SetupFirstStaff_Click(object sender, RoutedEventArgs e)
    {
        if (_hasConfiguredLogin)
        {
            await RefreshAccountStateAsync();
            return;
        }

        btnSetupFirstStaff.IsEnabled = false;
        try
        {
            // Re-check before opening setup. The repository checks again inside a serializable transaction.
            _hasConfiguredLogin = await _authenticationRepository.HasConfiguredLoginAsync();
            if (_hasConfiguredLogin)
            {
                await RefreshAccountStateAsync();
                SetStatus("Akun login sudah tersedia. Silakan masuk.", "#16875D");
                return;
            }

            var setupWindow = new FirstStaffSetupWindow { Owner = this };
            if (setupWindow.ShowDialog() == true && setupWindow.CreatedSession is not null)
                OpenMainWindow(setupWindow.CreatedSession);
            else
                await RefreshAccountStateAsync();
        }
        catch (Exception ex)
        {
            SetStatus("Setup awal tidak dapat dijalankan. Detail: " + ex.Message, "#B42318");
        }
        finally
        {
            if (IsVisible)
                btnSetupFirstStaff.IsEnabled = !_hasConfiguredLogin;
        }
    }

    private void OpenMainWindow(StaffSession session)
    {
        var mainWindow = new MainWindow(session);
        Application.Current.MainWindow = mainWindow;
        mainWindow.Show();
        Close();
    }

    private void SetStatus(string message, string colorHex)
    {
        txtLoginStatus.Text = message;
        txtLoginStatus.Foreground = new SolidColorBrush((Color)ColorConverter.ConvertFromString(colorHex));
    }
}
