using System.Windows;
using System.Windows.Controls;
using SIPUS.Models;

namespace SIPUS.Windows;

public partial class LoanEditorWindow : Window
{
    public int SelectedMemberID { get; private set; }
    public int LoanDays { get; private set; } = 7;
    public IReadOnlyList<int> SelectedBookIDs { get; private set; } = Array.Empty<int>();

    public LoanEditorWindow(
        IReadOnlyList<LoanMemberOption> members,
        IReadOnlyList<LoanBookOption> books,
        StaffSession currentStaff)
    {
        InitializeComponent();
        cmbMember.ItemsSource = members;
        gridAvailableBooks.ItemsSource = books;
        txtActiveStaff.Text = $"{currentStaff.NamaLengkap} (@{currentStaff.Username})";
        if (members.Count > 0) cmbMember.SelectedIndex = 0;
        cmbLoanDays.SelectedIndex = 0;
    }

    private void Save_Click(object sender, RoutedEventArgs e)
    {
        if (cmbMember.SelectedItem is not LoanMemberOption member)
        {
            MessageBox.Show(this, "Pilih anggota terlebih dahulu.", "Data anggota belum tersedia", MessageBoxButton.OK, MessageBoxImage.Warning);
            return;
        }

        var selectedBooks = gridAvailableBooks.SelectedItems.OfType<LoanBookOption>().ToList();
        if (selectedBooks.Count == 0)
        {
            MessageBox.Show(this, "Pilih minimal satu buku yang stoknya tersedia.", "Buku belum dipilih", MessageBoxButton.OK, MessageBoxImage.Warning);
            return;
        }

        if (cmbLoanDays.SelectedItem is not ComboBoxItem duration || !int.TryParse(duration.Tag?.ToString(), out int days))
        {
            MessageBox.Show(this, "Pilih durasi peminjaman yang valid.", "Durasi tidak valid", MessageBoxButton.OK, MessageBoxImage.Warning);
            return;
        }

        SelectedMemberID = member.MemberID;
        LoanDays = days;
        SelectedBookIDs = selectedBooks.Select(b => b.BukuID).Distinct().ToList();
        DialogResult = true;
    }

    private void Cancel_Click(object sender, RoutedEventArgs e) => DialogResult = false;
}
