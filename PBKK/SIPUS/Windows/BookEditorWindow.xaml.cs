using System.Globalization;
using System.Windows;
using SIPUS.Models;

namespace SIPUS.Windows;

public partial class BookEditorWindow : Window
{
    public BookRecord? ResultBook { get; private set; }

    public BookEditorWindow(IReadOnlyCollection<BookCategory> categories,
                            IReadOnlyCollection<BookStatus> statuses,
                            BookRecord? existingBook = null)
    {
        InitializeComponent();
        cmbKategori.ItemsSource = categories;
        cmbStatus.ItemsSource = statuses;

        if (existingBook is null)
        {
            txtTitle.Text = "Tambah Buku";
            txtStokTotal.Text = "1";
            txtStokTersedia.Text = "1";
            cmbKategori.SelectedIndex = categories.Count > 0 ? 0 : -1;
            cmbStatus.SelectedItem = statuses.FirstOrDefault(s => s.StatusID == 1) ?? statuses.FirstOrDefault();
        }
        else
        {
            txtTitle.Text = "Edit Buku";
            txtJudul.Text = existingBook.Judul;
            txtPenulis.Text = existingBook.Penulis;
            txtStokTotal.Text = existingBook.StokTotal.ToString(CultureInfo.InvariantCulture);
            txtStokTersedia.Text = existingBook.StokTersedia.ToString(CultureInfo.InvariantCulture);
            cmbKategori.SelectedValue = existingBook.KategoriID;
            cmbStatus.SelectedValue = existingBook.StatusID;
        }
    }

    private void Save_Click(object sender, RoutedEventArgs e)
    {
        var judul = txtJudul.Text.Trim();
        var penulis = txtPenulis.Text.Trim();

        if (string.IsNullOrWhiteSpace(judul))
        {
            ShowValidation("Judul buku wajib diisi.");
            txtJudul.Focus();
            return;
        }
        if (string.IsNullOrWhiteSpace(penulis))
        {
            ShowValidation("Nama penulis wajib diisi.");
            txtPenulis.Focus();
            return;
        }
        if (cmbKategori.SelectedItem is not BookCategory category)
        {
            ShowValidation("Pilih kategori buku terlebih dahulu.");
            return;
        }
        if (cmbStatus.SelectedItem is not BookStatus status)
        {
            ShowValidation("Pilih status buku.");
            return;
        }
        if (!int.TryParse(txtStokTotal.Text.Trim(), NumberStyles.Integer, CultureInfo.InvariantCulture, out var stokTotal) || stokTotal < 1)
        {
            ShowValidation("Stok total harus berupa bilangan bulat minimal 1.");
            txtStokTotal.Focus();
            return;
        }
        if (!int.TryParse(txtStokTersedia.Text.Trim(), NumberStyles.Integer, CultureInfo.InvariantCulture, out var stokTersedia)
            || stokTersedia < 0 || stokTersedia > stokTotal)
        {
            ShowValidation("Stok tersedia harus berupa bilangan bulat dari 0 sampai stok total.");
            txtStokTersedia.Focus();
            return;
        }

        ResultBook = new BookRecord
        {
            Judul = judul,
            Penulis = penulis,
            KategoriID = category.KategoriID,
            NamaKategori = category.NamaKategori,
            StatusID = status.StatusID,
            NamaStatus = status.NamaStatus,
            StokTotal = stokTotal,
            StokTersedia = stokTersedia
        };
        DialogResult = true;
    }

    private void Cancel_Click(object sender, RoutedEventArgs e) => DialogResult = false;

    private void ShowValidation(string message) =>
        MessageBox.Show(this, message, "Periksa input", MessageBoxButton.OK, MessageBoxImage.Warning);
}
