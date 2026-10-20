using System.Windows;
using SIPUS.Models;

namespace SIPUS.Windows;

public partial class MemberEditorWindow : Window
{
    public MemberRecord? ResultMember { get; private set; }

    public MemberEditorWindow(MemberRecord? existingMember = null)
    {
        InitializeComponent();

        if (existingMember is null)
        {
            txtTitle.Text = "Tambah Anggota";
        }
        else
        {
            txtTitle.Text = "Edit Anggota";
            txtNamaLengkap.Text = existingMember.NamaLengkap;
            txtNoTelepon.Text = existingMember.NoTelepon ?? string.Empty;
        }
    }

    private void Save_Click(object sender, RoutedEventArgs e)
    {
        var nama = txtNamaLengkap.Text.Trim();
        var noTelepon = txtNoTelepon.Text.Trim();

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

        if (noTelepon.Length > 20)
        {
            ShowValidation("Nomor telepon maksimal 20 karakter.");
            txtNoTelepon.Focus();
            return;
        }

        ResultMember = new MemberRecord
        {
            NamaLengkap = nama,
            NoTelepon = string.IsNullOrWhiteSpace(noTelepon) ? null : noTelepon
        };

        DialogResult = true;
    }

    private void Cancel_Click(object sender, RoutedEventArgs e) => DialogResult = false;

    private void ShowValidation(string message) =>
        MessageBox.Show(this, message, "Periksa input", MessageBoxButton.OK, MessageBoxImage.Warning);
}
