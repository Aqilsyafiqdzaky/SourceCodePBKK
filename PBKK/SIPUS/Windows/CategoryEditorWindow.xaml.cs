using System.Windows;

namespace SIPUS.Windows;

public partial class CategoryEditorWindow : Window
{
    public string NamaKategori => txtNamaKategori.Text.Trim();

    public CategoryEditorWindow()
    {
        InitializeComponent();
        Loaded += (_, _) => txtNamaKategori.Focus();
    }

    private void Save_Click(object sender, RoutedEventArgs e)
    {
        if (string.IsNullOrWhiteSpace(NamaKategori))
        {
            MessageBox.Show(this, "Nama kategori wajib diisi.", "Periksa input", MessageBoxButton.OK, MessageBoxImage.Warning);
            txtNamaKategori.Focus();
            return;
        }
        DialogResult = true;
    }

    private void Cancel_Click(object sender, RoutedEventArgs e) => DialogResult = false;
}
