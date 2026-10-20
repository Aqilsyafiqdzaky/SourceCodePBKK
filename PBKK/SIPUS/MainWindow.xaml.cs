using System.Collections.ObjectModel;
using System.Globalization;
using System.IO;
using System.Text;
using Microsoft.Win32;
using System.Windows;
using System.Windows.Controls;
using System.Windows.Media;
using Microsoft.Data.SqlClient;
using SIPUS.Models;
using SIPUS.Repositories;
using SIPUS.Windows;

namespace SIPUS;

public partial class MainWindow : Window
{
    public ObservableCollection<LoanTransaction> Transactions { get; } = new();
    public ObservableCollection<CategoryStat> CategoryStats { get; } = new();
    public ObservableCollection<BookRecord> Books { get; } = new();
    public ObservableCollection<MemberRecord> Members { get; } = new();
    public ObservableCollection<LoanDetailRecord> LoanDetails { get; } = new();
    public ObservableCollection<LoanDetailRecord> ActiveLoanDetails { get; } = new();
    public ObservableCollection<LoanReportRecord> ReportRows { get; } = new();
    public ObservableCollection<ActivityLogRecord> ActivityLogs { get; } = new();
    public ObservableCollection<ActivityLogRecord> RecentActivities { get; } = new();
    public ObservableCollection<StaffRecord> StaffMembers { get; } = new();

    private readonly StaffSession _currentStaff;
    private readonly DashboardRepository _dashboardRepository = new();
    private readonly BookRepository _bookRepository = new();
    private readonly MemberRepository _memberRepository = new();
    private readonly LoanRepository _loanRepository = new();
    private readonly LoanReportRepository _loanReportRepository = new();
    private readonly ActivityLogRepository _activityLogRepository = new();
    private readonly StaffRepository _staffRepository = new();
    private static readonly CultureInfo IndonesianCulture = CultureInfo.GetCultureInfo("id-ID");

    // Parameterless constructor is retained for the WPF designer. The real app starts through LoginWindow.
    public MainWindow() : this(new StaffSession(0, "preview", "Pratinjau"))
    {
    }

    public MainWindow(StaffSession currentStaff)
    {
        _currentStaff = currentStaff ?? throw new ArgumentNullException(nameof(currentStaff));
        InitializeComponent();
        SetCurrentStaffHeader();
        DataContext = this;
    }

    private void SetCurrentStaffHeader()
    {
        txtCurrentStaffName.Text = _currentStaff.NamaLengkap;
        txtCurrentStaffUsername.Text = $"@{_currentStaff.Username}";

        var initials = string.Concat(_currentStaff.NamaLengkap
            .Split(' ', StringSplitOptions.RemoveEmptyEntries)
            .Take(2)
            .Select(part => char.ToUpperInvariant(part[0])));
        txtStaffInitials.Text = string.IsNullOrWhiteSpace(initials) ? "S" : initials;
        txtReturnStaffContext.Text = $"{_currentStaff.NamaLengkap} (@{_currentStaff.Username})";
    }

    private async Task TryRecordActivityAsync(string action, string details)
    {
        // The parameterless constructor is only for the WPF designer; never write its placeholder StaffID=0.
        if (_currentStaff.StaffID <= 0)
            return;

        try
        {
            await _activityLogRepository.AddAsync(_currentStaff.StaffID, action, details);
        }
        catch (Exception ex)
        {
            // The primary operation has already completed, so report audit failure without pretending it rolled back.
            MessageBox.Show(this,
                $"Operasi berhasil, tetapi log aktivitas tidak berhasil disimpan.\n\nDetail: {ex.Message}",
                "Peringatan pencatatan aktivitas", MessageBoxButton.OK, MessageBoxImage.Warning);
        }
    }

    private async void Logout_Click(object sender, RoutedEventArgs e)
    {
        var answer = MessageBox.Show(this,
            "Keluar dari sesi SIPUS dan kembali ke halaman login?",
            "Konfirmasi logout", MessageBoxButton.YesNo, MessageBoxImage.Question);
        if (answer != MessageBoxResult.Yes)
            return;

        await TryRecordActivityAsync("LOGOUT", $"Staff {_currentStaff.Username} keluar dari aplikasi.");
        var loginWindow = new LoginWindow();
        Application.Current.MainWindow = loginWindow;
        loginWindow.Show();
        Close();
    }

    private async void MainWindow_Loaded(object sender, RoutedEventArgs e)
    {
        await TryRecordActivityAsync("LOGIN", $"Staff {_currentStaff.Username} membuka sesi SIPUS.");
        await RefreshDashboardAsync();
    }

    private async Task RefreshDashboardAsync()
    {
        try
        {
            // Dashboard figures and tables are always read from SQL Server. No fabricated demo metrics are shown.
            var summary = await _dashboardRepository.GetSummaryAsync();
            var categories = await _dashboardRepository.GetCategoryStatsAsync();
            var transactions = await _dashboardRepository.GetRecentLoansAsync();

            lblTotalBooks.Text = summary.TotalEksemplar.ToString("N0", IndonesianCulture);
            lblTotalMembers.Text = summary.TotalAnggota.ToString("N0", IndonesianCulture);
            lblActiveLoans.Text = summary.PeminjamanAktif.ToString("N0", IndonesianCulture);
            lblOverdueLoans.Text = summary.PeminjamanTerlambat.ToString("N0", IndonesianCulture);

            CategoryStats.Clear();
            foreach (var category in categories)
                CategoryStats.Add(category);

            Transactions.Clear();
            foreach (var transaction in transactions)
                Transactions.Add(transaction);

            txtNoCategoryData.Visibility = categories.Count == 0 ? Visibility.Visible : Visibility.Collapsed;
            txtNoTransactionsData.Visibility = transactions.Count == 0 ? Visibility.Visible : Visibility.Collapsed;
            txtTransactionCount.Text = $"{transactions.Count:N0} transaksi";

            txtDataMode.Text = "  DATABASE AKTIF";
            dataModeBadge.Background = BrushFromHex("#E2F7EE");
            txtDataMode.Foreground = BrushFromHex("#16875D");
            txtConnectionStatus.Text = "Terhubung ke PerpustakaanDB";
            txtConnectionStatus.ToolTip = "Koneksi berhasil.";
            txtFooterStatus.Text = "SIPUS • Statistik dan riwayat dibaca dari SQL Server";

            var isEmptyDatabase = summary.TotalEksemplar == 0 && summary.TotalAnggota == 0 &&
                                  summary.PeminjamanAktif == 0 && categories.Count == 0 && transactions.Count == 0;
            txtDataNotice.Text = isEmptyDatabase
                ? "Database terhubung, tetapi belum ada kategori, buku, anggota, atau transaksi."
                : "Ringkasan, koleksi, dan peminjaman terbaru dimuat dari PerpustakaanDB.";

            // Activity history is useful on the dashboard, but a log-table issue should not hide the core stats.
            await RefreshDashboardRecentActivitiesAsync();
        }
        catch (Exception ex)
        {
            // Do not leave dummy or stale values in place if a database query fails.
            lblTotalBooks.Text = "—";
            lblTotalMembers.Text = "—";
            lblActiveLoans.Text = "—";
            lblOverdueLoans.Text = "—";

            CategoryStats.Clear();
            Transactions.Clear();
            RecentActivities.Clear();
            txtTransactionCount.Text = "0 transaksi";
            txtNoCategoryData.Text = "Data kategori tidak tersedia karena dashboard gagal dimuat.";
            txtNoCategoryData.Visibility = Visibility.Visible;
            txtNoTransactionsData.Text = "Riwayat transaksi tidak tersedia karena dashboard gagal dimuat.";
            txtNoTransactionsData.Visibility = Visibility.Visible;
            txtDashboardActivityNotice.Text = "Aktivitas tidak tersedia karena dashboard gagal dimuat.";
            txtDashboardActivityNotice.Visibility = Visibility.Visible;

            txtDataMode.Text = "  KONEKSI GAGAL";
            dataModeBadge.Background = BrushFromHex("#FFE9E8");
            txtDataMode.Foreground = BrushFromHex("#B42318");
            txtDataNotice.Text = "Data dashboard tidak tersedia. Periksa koneksi, nama database, dan struktur tabel.";
            txtConnectionStatus.Text = "Database tidak tersedia";
            txtConnectionStatus.ToolTip = ex.Message;
            txtFooterStatus.Text = "SIPUS • Dashboard gagal dimuat • Periksa SQL Server";
        }
    }

    private async Task RefreshDashboardRecentActivitiesAsync()
    {
        try
        {
            var activities = await _activityLogRepository.GetRecentLogsAsync(6);
            RecentActivities.Clear();
            foreach (var activity in activities)
                RecentActivities.Add(activity);

            txtDashboardActivityNotice.Text = "Belum ada aktivitas yang tercatat.";
            txtDashboardActivityNotice.Visibility = activities.Count == 0 ? Visibility.Visible : Visibility.Collapsed;
        }
        catch
        {
            RecentActivities.Clear();
            txtDashboardActivityNotice.Text = "Aktivitas terbaru belum dapat dimuat. Periksa tabel dbo.LogAktivitas.";
            txtDashboardActivityNotice.Visibility = Visibility.Visible;
        }
    }

    private async void RefreshDashboard_Click(object sender, RoutedEventArgs e)
    {
        await RefreshDashboardAsync();
    }

    private void OpenActivityFromDashboard_Click(object sender, RoutedEventArgs e)
    {
        ActivityNav_Click(sender, e);
    }

    private async void DashboardNav_Click(object sender, RoutedEventArgs e)
    {
        DashboardContent.Visibility = Visibility.Visible;
        BooksContent.Visibility = Visibility.Collapsed;
        MembersContent.Visibility = Visibility.Collapsed;
        LoansContent.Visibility = Visibility.Collapsed;
        ReturnsContent.Visibility = Visibility.Collapsed;
        ReportsContent.Visibility = Visibility.Collapsed;
        StaffContent.Visibility = Visibility.Collapsed;
        ActivityContent.Visibility = Visibility.Collapsed;
        SetActiveNavigation(btnDashboardNav);
        await RefreshDashboardAsync();
    }

    private async void BooksNav_Click(object sender, RoutedEventArgs e)
    {
        DashboardContent.Visibility = Visibility.Collapsed;
        BooksContent.Visibility = Visibility.Visible;
        MembersContent.Visibility = Visibility.Collapsed;
        LoansContent.Visibility = Visibility.Collapsed;
        ReturnsContent.Visibility = Visibility.Collapsed;
        ReportsContent.Visibility = Visibility.Collapsed;
        StaffContent.Visibility = Visibility.Collapsed;
        ActivityContent.Visibility = Visibility.Collapsed;
        SetActiveNavigation(btnBooksNav);
        await LoadBooksAsync();
    }

    private async void MembersNav_Click(object sender, RoutedEventArgs e)
    {
        DashboardContent.Visibility = Visibility.Collapsed;
        BooksContent.Visibility = Visibility.Collapsed;
        MembersContent.Visibility = Visibility.Visible;
        LoansContent.Visibility = Visibility.Collapsed;
        ReturnsContent.Visibility = Visibility.Collapsed;
        ReportsContent.Visibility = Visibility.Collapsed;
        StaffContent.Visibility = Visibility.Collapsed;
        ActivityContent.Visibility = Visibility.Collapsed;
        SetActiveNavigation(btnMembersNav);
        await LoadMembersAsync();
    }

    private async void LoansNav_Click(object sender, RoutedEventArgs e)
    {
        DashboardContent.Visibility = Visibility.Collapsed;
        BooksContent.Visibility = Visibility.Collapsed;
        MembersContent.Visibility = Visibility.Collapsed;
        LoansContent.Visibility = Visibility.Visible;
        ReturnsContent.Visibility = Visibility.Collapsed;
        ReportsContent.Visibility = Visibility.Collapsed;
        StaffContent.Visibility = Visibility.Collapsed;
        ActivityContent.Visibility = Visibility.Collapsed;
        SetActiveNavigation(btnLoansNav);
        await LoadLoanDetailsAsync();
    }

    private async void ReturnsNav_Click(object sender, RoutedEventArgs e)
    {
        DashboardContent.Visibility = Visibility.Collapsed;
        BooksContent.Visibility = Visibility.Collapsed;
        MembersContent.Visibility = Visibility.Collapsed;
        LoansContent.Visibility = Visibility.Collapsed;
        ReturnsContent.Visibility = Visibility.Visible;
        ReportsContent.Visibility = Visibility.Collapsed;
        StaffContent.Visibility = Visibility.Collapsed;
        ActivityContent.Visibility = Visibility.Collapsed;
        SetActiveNavigation(btnReturnsNav);
        await LoadActiveLoanDetailsAsync();
    }

    private async void ReportsNav_Click(object sender, RoutedEventArgs e)
    {
        DashboardContent.Visibility = Visibility.Collapsed;
        BooksContent.Visibility = Visibility.Collapsed;
        MembersContent.Visibility = Visibility.Collapsed;
        LoansContent.Visibility = Visibility.Collapsed;
        ReturnsContent.Visibility = Visibility.Collapsed;
        ReportsContent.Visibility = Visibility.Visible;
        StaffContent.Visibility = Visibility.Collapsed;
        ActivityContent.Visibility = Visibility.Collapsed;
        SetActiveNavigation(btnReportsNav);
        await LoadReportsAsync();
    }

    private async void ActivityNav_Click(object sender, RoutedEventArgs e)
    {
        DashboardContent.Visibility = Visibility.Collapsed;
        BooksContent.Visibility = Visibility.Collapsed;
        MembersContent.Visibility = Visibility.Collapsed;
        LoansContent.Visibility = Visibility.Collapsed;
        ReturnsContent.Visibility = Visibility.Collapsed;
        ReportsContent.Visibility = Visibility.Collapsed;
        StaffContent.Visibility = Visibility.Collapsed;
        ActivityContent.Visibility = Visibility.Visible;
        SetActiveNavigation(btnActivityNav);
        await LoadActivityLogsAsync();
    }

    private async void StaffNav_Click(object sender, RoutedEventArgs e)
    {
        DashboardContent.Visibility = Visibility.Collapsed;
        BooksContent.Visibility = Visibility.Collapsed;
        MembersContent.Visibility = Visibility.Collapsed;
        LoansContent.Visibility = Visibility.Collapsed;
        ReturnsContent.Visibility = Visibility.Collapsed;
        ReportsContent.Visibility = Visibility.Collapsed;
        ActivityContent.Visibility = Visibility.Collapsed;
        StaffContent.Visibility = Visibility.Visible;
        SetActiveNavigation(btnStaffNav);
        await LoadStaffAsync();
    }

    private void SetActiveNavigation(Button activeButton)
    {
        btnDashboardNav.Background = Brushes.Transparent;
        btnDashboardNav.Foreground = BrushFromHex("#D3DBE9");
        btnBooksNav.Background = Brushes.Transparent;
        btnBooksNav.Foreground = BrushFromHex("#D3DBE9");
        btnMembersNav.Background = Brushes.Transparent;
        btnMembersNav.Foreground = BrushFromHex("#D3DBE9");
        btnLoansNav.Background = Brushes.Transparent;
        btnLoansNav.Foreground = BrushFromHex("#D3DBE9");
        btnReturnsNav.Background = Brushes.Transparent;
        btnReturnsNav.Foreground = BrushFromHex("#D3DBE9");
        btnReportsNav.Background = Brushes.Transparent;
        btnReportsNav.Foreground = BrushFromHex("#D3DBE9");
        btnActivityNav.Background = Brushes.Transparent;
        btnActivityNav.Foreground = BrushFromHex("#D3DBE9");
        btnStaffNav.Background = Brushes.Transparent;
        btnStaffNav.Foreground = BrushFromHex("#D3DBE9");
        activeButton.Background = BrushFromHex("#344264");
        activeButton.Foreground = Brushes.White;
    }

    private async Task LoadActivityLogsAsync()
    {
        if (dpActivityStart.SelectedDate is DateTime startDate &&
            dpActivityEnd.SelectedDate is DateTime endDate &&
            startDate.Date > endDate.Date)
        {
            ActivityLogs.Clear();
            txtActivityNotice.Text = "Tanggal awal tidak boleh lebih besar daripada tanggal akhir.";
            txtActivityTotal.Text = "0";
            txtActivityStaffCount.Text = "0";
            txtActivityLatest.Text = "—";
            txtActivityCount.Text = "0 aktivitas";
            return;
        }

        try
        {
            var selectedAction = (cmbActivityAction.SelectedItem as ComboBoxItem)?.Content?.ToString();
            string? action = string.IsNullOrWhiteSpace(selectedAction) || selectedAction == "Semua"
                ? null
                : selectedAction;

            var rows = await _activityLogRepository.GetLogsAsync(
                dpActivityStart.SelectedDate,
                dpActivityEnd.SelectedDate,
                action,
                txtActivitySearch.Text);

            ActivityLogs.Clear();
            foreach (var row in rows)
                ActivityLogs.Add(row);

            txtActivityTotal.Text = rows.Count.ToString("N0", IndonesianCulture);
            txtActivityStaffCount.Text = rows
                .Where(row => row.StaffID.HasValue)
                .Select(row => row.StaffID!.Value)
                .Distinct()
                .Count()
                .ToString("N0", IndonesianCulture);
            txtActivityLatest.Text = rows.Count == 0
                ? "—"
                : rows[0].Waktu.ToString("dd MMM yyyy HH:mm", IndonesianCulture);
            txtActivityCount.Text = $"{rows.Count:N0} aktivitas";
            txtActivityNotice.Text = rows.Count == 0
                ? "Tidak ada aktivitas yang sesuai dengan filter. Aktivitas akan muncul setelah tindakan dicatat di database."
                : $"Menampilkan {rows.Count:N0} log terbaru sesuai filter. Data dibaca dari dbo.LogAktivitas.";
        }
        catch (Exception ex)
        {
            ActivityLogs.Clear();
            txtActivityTotal.Text = "0";
            txtActivityStaffCount.Text = "0";
            txtActivityLatest.Text = "—";
            txtActivityCount.Text = "0 aktivitas";
            txtActivityNotice.Text = "Log aktivitas gagal dimuat. Periksa koneksi dan struktur database.";
            MessageBox.Show(this,
                $"Log aktivitas tidak dapat dimuat.\n\nDetail: {ex.Message}",
                "Kesalahan log aktivitas", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void SearchActivityLogs_Click(object sender, RoutedEventArgs e) => await LoadActivityLogsAsync();

    private async void RefreshActivityLogs_Click(object sender, RoutedEventArgs e) => await LoadActivityLogsAsync();

    private async void ResetActivityLogs_Click(object sender, RoutedEventArgs e)
    {
        dpActivityStart.SelectedDate = null;
        dpActivityEnd.SelectedDate = null;
        txtActivitySearch.Clear();
        cmbActivityAction.SelectedIndex = 0;
        await LoadActivityLogsAsync();
    }

    private async Task LoadBooksAsync()
    {
        try
        {
            var rows = await _bookRepository.GetBooksAsync(txtBookSearch.Text);
            Books.Clear();
            foreach (var book in rows)
                Books.Add(book);

            txtBookCount.Text = $"{Books.Count} buku";
            txtBooksNotice.Text = Books.Count == 0
                ? "Belum ada data buku yang cocok. Tambahkan kategori terlebih dahulu, lalu tambahkan buku."
                : $"Menampilkan {Books.Count} data buku dari PerpustakaanDB.";
        }
        catch (Exception ex)
        {
            txtBooksNotice.Text = "Gagal memuat katalog. Periksa koneksi dan struktur database.";
            MessageBox.Show(this,
                $"Katalog buku tidak dapat dimuat.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void BookSearch_Click(object sender, RoutedEventArgs e) => await LoadBooksAsync();

    private async void ResetBookSearch_Click(object sender, RoutedEventArgs e)
    {
        txtBookSearch.Clear();
        await LoadBooksAsync();
    }

    private async void RefreshBooks_Click(object sender, RoutedEventArgs e) => await LoadBooksAsync();

    private async void AddCategory_Click(object sender, RoutedEventArgs e)
    {
        var dialog = new CategoryEditorWindow { Owner = this };
        if (dialog.ShowDialog() != true)
            return;

        try
        {
            await _bookRepository.AddCategoryAsync(dialog.NamaKategori);
            await TryRecordActivityAsync("TAMBAH_KATEGORI", $"Kategori '{dialog.NamaKategori}' ditambahkan.");
            MessageBox.Show(this, "Kategori berhasil ditambahkan.", "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
            await LoadBooksAsync();
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Kategori gagal disimpan.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void AddBook_Click(object sender, RoutedEventArgs e)
    {
        try
        {
            var categories = await _bookRepository.GetCategoriesAsync();
            var statuses = await _bookRepository.GetStatusesAsync();

            if (categories.Count == 0)
            {
                MessageBox.Show(this, "Belum ada kategori buku. Klik '+ Kategori' untuk menambahkan kategori terlebih dahulu.",
                    "Kategori belum tersedia", MessageBoxButton.OK, MessageBoxImage.Information);
                return;
            }
            if (statuses.Count == 0)
            {
                MessageBox.Show(this, "Tabel StatusBuku masih kosong. Jalankan bagian INSERT StatusBuku dari script database temanmu terlebih dahulu.",
                    "Status buku belum tersedia", MessageBoxButton.OK, MessageBoxImage.Warning);
                return;
            }

            var dialog = new BookEditorWindow(categories, statuses) { Owner = this };
            if (dialog.ShowDialog() != true || dialog.ResultBook is not { } book)
                return;

            await _bookRepository.AddBookAsync(book);
            await TryRecordActivityAsync("TAMBAH_BUKU", $"Buku '{book.Judul}' ditambahkan ke katalog.");
            await LoadBooksAsync();
            await RefreshDashboardAsync();
            MessageBox.Show(this, "Buku berhasil ditambahkan ke katalog.", "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Buku gagal ditambahkan.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void EditBook_Click(object sender, RoutedEventArgs e)
    {
        if (gridBooks.SelectedItem is not BookRecord selectedBook)
        {
            MessageBox.Show(this, "Pilih satu buku dari tabel yang ingin diedit.", "Belum ada buku dipilih",
                MessageBoxButton.OK, MessageBoxImage.Information);
            return;
        }

        try
        {
            var categories = await _bookRepository.GetCategoriesAsync();
            var statuses = await _bookRepository.GetStatusesAsync();
            var dialog = new BookEditorWindow(categories, statuses, selectedBook) { Owner = this };
            if (dialog.ShowDialog() != true || dialog.ResultBook is not { } updatedBook)
                return;

            updatedBook.BukuID = selectedBook.BukuID;
            await _bookRepository.UpdateBookAsync(updatedBook);
            await TryRecordActivityAsync("UBAH_BUKU", $"Data buku ID {updatedBook.BukuID} ('{updatedBook.Judul}') diperbarui.");
            await LoadBooksAsync();
            await RefreshDashboardAsync();
            MessageBox.Show(this, "Data buku berhasil diperbarui.", "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Data buku gagal diperbarui.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void DeleteBook_Click(object sender, RoutedEventArgs e)
    {
        if (gridBooks.SelectedItem is not BookRecord selectedBook)
        {
            MessageBox.Show(this, "Pilih satu buku dari tabel yang ingin dihapus.", "Belum ada buku dipilih",
                MessageBoxButton.OK, MessageBoxImage.Information);
            return;
        }

        var confirmation = MessageBox.Show(this,
            $"Hapus buku '{selectedBook.Judul}' dari katalog?\n\nTindakan ini tidak dapat dibatalkan.",
            "Konfirmasi hapus", MessageBoxButton.YesNo, MessageBoxImage.Warning);
        if (confirmation != MessageBoxResult.Yes)
            return;

        try
        {
            await _bookRepository.DeleteBookAsync(selectedBook.BukuID);
            await TryRecordActivityAsync("HAPUS_BUKU", $"Buku ID {selectedBook.BukuID} ('{selectedBook.Judul}') dihapus dari katalog.");
            await LoadBooksAsync();
            await RefreshDashboardAsync();
            MessageBox.Show(this, "Buku berhasil dihapus.", "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (SqlException ex) when (ex.Number == 547)
        {
            MessageBox.Show(this,
                "Buku ini sudah terhubung dengan detail transaksi peminjaman sehingga tidak dapat dihapus. Pertahankan catatan historisnya; bila perlu, ubah status buku menjadi 'Tidak Aktif'.",
                "Buku memiliki riwayat transaksi", MessageBoxButton.OK, MessageBoxImage.Warning);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Buku gagal dihapus.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async Task LoadMembersAsync()
    {
        try
        {
            var rows = await _memberRepository.GetMembersAsync(txtMemberSearch.Text);
            Members.Clear();
            foreach (var member in rows)
                Members.Add(member);

            txtMemberCount.Text = $"{Members.Count} anggota";
            txtMembersNotice.Text = Members.Count == 0
                ? "Belum ada data anggota yang cocok. Klik '+ Tambah Anggota' untuk membuat data pertama."
                : $"Menampilkan {Members.Count} data anggota dari PerpustakaanDB.";
        }
        catch (Exception ex)
        {
            txtMembersNotice.Text = "Gagal memuat anggota. Periksa koneksi dan struktur database.";
            MessageBox.Show(this,
                $"Data anggota tidak dapat dimuat.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void MemberSearch_Click(object sender, RoutedEventArgs e) => await LoadMembersAsync();

    private async void ResetMemberSearch_Click(object sender, RoutedEventArgs e)
    {
        txtMemberSearch.Clear();
        await LoadMembersAsync();
    }

    private async void RefreshMembers_Click(object sender, RoutedEventArgs e) => await LoadMembersAsync();

    private async void AddMember_Click(object sender, RoutedEventArgs e)
    {
        var dialog = new MemberEditorWindow { Owner = this };
        if (dialog.ShowDialog() != true || dialog.ResultMember is not { } member)
            return;

        try
        {
            await _memberRepository.AddMemberAsync(member);
            await TryRecordActivityAsync("TAMBAH_ANGGOTA", $"Anggota '{member.NamaLengkap}' ditambahkan.");
            await LoadMembersAsync();
            await RefreshDashboardAsync();
            MessageBox.Show(this, "Anggota berhasil ditambahkan.", "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Anggota gagal ditambahkan.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void EditMember_Click(object sender, RoutedEventArgs e)
    {
        if (gridMembers.SelectedItem is not MemberRecord selectedMember)
        {
            MessageBox.Show(this, "Pilih satu anggota dari tabel yang ingin diedit.", "Belum ada anggota dipilih",
                MessageBoxButton.OK, MessageBoxImage.Information);
            return;
        }

        var dialog = new MemberEditorWindow(selectedMember) { Owner = this };
        if (dialog.ShowDialog() != true || dialog.ResultMember is not { } updatedMember)
            return;

        try
        {
            updatedMember.MemberID = selectedMember.MemberID;
            await _memberRepository.UpdateMemberAsync(updatedMember);
            await TryRecordActivityAsync("UBAH_ANGGOTA", $"Data anggota ID {updatedMember.MemberID} ('{updatedMember.NamaLengkap}') diperbarui.");
            await LoadMembersAsync();
            await RefreshDashboardAsync();
            MessageBox.Show(this, "Data anggota berhasil diperbarui.", "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Data anggota gagal diperbarui.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void DeleteMember_Click(object sender, RoutedEventArgs e)
    {
        if (gridMembers.SelectedItem is not MemberRecord selectedMember)
        {
            MessageBox.Show(this, "Pilih satu anggota dari tabel yang ingin dihapus.", "Belum ada anggota dipilih",
                MessageBoxButton.OK, MessageBoxImage.Information);
            return;
        }

        var confirmation = MessageBox.Show(this,
            $"Hapus anggota '{selectedMember.NamaLengkap}' dari database?\n\nAnggota yang memiliki riwayat peminjaman tidak dapat dihapus.",
            "Konfirmasi hapus", MessageBoxButton.YesNo, MessageBoxImage.Warning);
        if (confirmation != MessageBoxResult.Yes)
            return;

        try
        {
            await _memberRepository.DeleteMemberAsync(selectedMember.MemberID);
            await TryRecordActivityAsync("HAPUS_ANGGOTA", $"Anggota ID {selectedMember.MemberID} ('{selectedMember.NamaLengkap}') dihapus.");
            await LoadMembersAsync();
            await RefreshDashboardAsync();
            MessageBox.Show(this, "Anggota berhasil dihapus.", "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (SqlException ex) when (ex.Number == 547)
        {
            MessageBox.Show(this,
                "Anggota ini sudah terhubung dengan transaksi peminjaman sehingga tidak dapat dihapus. Pertahankan data historis tersebut.",
                "Anggota memiliki riwayat transaksi", MessageBoxButton.OK, MessageBoxImage.Warning);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Anggota gagal dihapus.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async Task LoadStaffAsync()
    {
        try
        {
            var rows = await _staffRepository.GetStaffAsync(txtStaffSearch.Text);
            StaffMembers.Clear();
            foreach (var staff in rows)
                StaffMembers.Add(staff);

            txtStaffCount.Text = $"{StaffMembers.Count} staff";
            txtStaffNotice.Text = StaffMembers.Count == 0
                ? "Belum ada akun staff yang cocok. Klik '+ Tambah Staff' untuk membuat akun baru."
                : $"Menampilkan {StaffMembers.Count} akun staff dari PerpustakaanDB. Password dan hash tidak ditampilkan.";
        }
        catch (Exception ex)
        {
            txtStaffNotice.Text = "Gagal memuat akun staff. Periksa koneksi dan struktur database.";
            MessageBox.Show(this,
                $"Daftar staff tidak dapat dimuat.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void StaffSearch_Click(object sender, RoutedEventArgs e) => await LoadStaffAsync();

    private async void ResetStaffSearch_Click(object sender, RoutedEventArgs e)
    {
        txtStaffSearch.Clear();
        await LoadStaffAsync();
    }

    private async void RefreshStaff_Click(object sender, RoutedEventArgs e) => await LoadStaffAsync();

    private async void AddStaff_Click(object sender, RoutedEventArgs e)
    {
        var dialog = new StaffEditorWindow { Owner = this };
        if (dialog.ShowDialog() != true || dialog.ResultStaff is not { } staff || string.IsNullOrEmpty(dialog.NewPassword))
            return;

        try
        {
            await _staffRepository.AddStaffAsync(staff, dialog.NewPassword);
            await TryRecordActivityAsync("TAMBAH_STAFF", $"Akun staff '{staff.Username}' ditambahkan.");
            await LoadStaffAsync();
            await RefreshDashboardRecentActivitiesAsync();
            MessageBox.Show(this, "Akun staff berhasil ditambahkan.", "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (SqlException ex) when (ex.Number is 2601 or 2627)
        {
            MessageBox.Show(this, "Username tersebut sudah digunakan. Gunakan username lain.",
                "Username duplikat", MessageBoxButton.OK, MessageBoxImage.Warning);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Akun staff gagal ditambahkan.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void EditStaff_Click(object sender, RoutedEventArgs e)
    {
        if (gridStaff.SelectedItem is not StaffRecord selectedStaff)
        {
            MessageBox.Show(this, "Pilih satu akun staff dari tabel yang ingin diedit.", "Belum ada staff dipilih",
                MessageBoxButton.OK, MessageBoxImage.Information);
            return;
        }

        var dialog = new StaffEditorWindow(selectedStaff) { Owner = this };
        if (dialog.ShowDialog() != true || dialog.ResultStaff is not { } updatedStaff)
            return;

        try
        {
            updatedStaff.StaffID = selectedStaff.StaffID;
            await _staffRepository.UpdateStaffAsync(updatedStaff, dialog.NewPassword);
            await TryRecordActivityAsync("UBAH_STAFF", $"Data staff ID {updatedStaff.StaffID} ('{updatedStaff.Username}') diperbarui.");
            if (!string.IsNullOrWhiteSpace(dialog.NewPassword))
                await TryRecordActivityAsync("RESET_PASSWORD", $"Password akun staff ID {updatedStaff.StaffID} diperbarui.");

            await LoadStaffAsync();
            await RefreshDashboardRecentActivitiesAsync();
            var message = selectedStaff.StaffID == _currentStaff.StaffID
                ? "Data akun berhasil diperbarui. Jika nama atau username berubah, header akan mengikuti identitas baru setelah login berikutnya."
                : "Data akun staff berhasil diperbarui.";
            MessageBox.Show(this, message, "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (SqlException ex) when (ex.Number is 2601 or 2627)
        {
            MessageBox.Show(this, "Username tersebut sudah digunakan. Gunakan username lain.",
                "Username duplikat", MessageBoxButton.OK, MessageBoxImage.Warning);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Data staff gagal diperbarui.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void DeleteStaff_Click(object sender, RoutedEventArgs e)
    {
        if (gridStaff.SelectedItem is not StaffRecord selectedStaff)
        {
            MessageBox.Show(this, "Pilih satu akun staff dari tabel yang ingin dihapus.", "Belum ada staff dipilih",
                MessageBoxButton.OK, MessageBoxImage.Information);
            return;
        }

        if (selectedStaff.StaffID == _currentStaff.StaffID)
        {
            MessageBox.Show(this,
                "Akun yang sedang digunakan tidak dapat dihapus. Login menggunakan akun lain terlebih dahulu.",
                "Tidak dapat menghapus akun aktif", MessageBoxButton.OK, MessageBoxImage.Warning);
            return;
        }

        var confirmation = MessageBox.Show(this,
            $"Hapus akun staff '{selectedStaff.Username}'?\n\nAkun yang memiliki riwayat peminjaman atau log aktivitas tidak dapat dihapus agar histori tetap utuh.",
            "Konfirmasi hapus staff", MessageBoxButton.YesNo, MessageBoxImage.Warning);
        if (confirmation != MessageBoxResult.Yes)
            return;

        try
        {
            await _staffRepository.DeleteStaffAsync(selectedStaff.StaffID);
            await TryRecordActivityAsync("HAPUS_STAFF", $"Akun staff ID {selectedStaff.StaffID} ('{selectedStaff.Username}') dihapus.");
            await LoadStaffAsync();
            await RefreshDashboardRecentActivitiesAsync();
            MessageBox.Show(this, "Akun staff berhasil dihapus.", "Berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (SqlException ex) when (ex.Number is 51001 or 51002 or 547)
        {
            var message = ex.Number switch
            {
                51001 => "Akun ini memiliki riwayat peminjaman dan tidak dapat dihapus.",
                51002 => "Akun ini memiliki log aktivitas dan tidak dapat dihapus. Riwayat audit harus dipertahankan.",
                _ => "Akun staff terhubung dengan data historis lain sehingga tidak dapat dihapus."
            };
            MessageBox.Show(this, message, "Akun memiliki riwayat", MessageBoxButton.OK, MessageBoxImage.Warning);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Akun staff gagal dihapus.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async Task LoadLoanDetailsAsync()
    {
        try
        {
            var rows = await _loanRepository.GetAllLoanDetailsAsync();
            LoanDetails.Clear();
            foreach (var row in rows)
                LoanDetails.Add(row);

            txtLoanCount.Text = $"{LoanDetails.Count} detail";
            txtLoansNotice.Text = LoanDetails.Count == 0
                ? "Belum ada transaksi peminjaman. Klik '+ Buat Peminjaman' untuk memulai transaksi pertama."
                : $"Menampilkan {LoanDetails.Count} detail buku dari database PerpustakaanDB.";
        }
        catch (Exception ex)
        {
            txtLoansNotice.Text = "Gagal memuat riwayat peminjaman. Periksa koneksi dan stored procedure database.";
            MessageBox.Show(this,
                $"Riwayat peminjaman tidak dapat dimuat.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async Task LoadActiveLoanDetailsAsync()
    {
        try
        {
            var rows = await _loanRepository.GetActiveLoanDetailsAsync();
            ActiveLoanDetails.Clear();
            foreach (var row in rows)
                ActiveLoanDetails.Add(row);

            txtActiveLoanCount.Text = $"{ActiveLoanDetails.Count} buku";
            txtReturnsNotice.Text = ActiveLoanDetails.Count == 0
                ? "Tidak ada buku yang sedang dipinjam. Transaksi baru akan muncul setelah dibuat di menu Peminjaman."
                : $"{ActiveLoanDetails.Count} detail buku menunggu pengembalian.";
        }
        catch (Exception ex)
        {
            txtReturnsNotice.Text = "Gagal memuat daftar pengembalian. Periksa koneksi dan stored procedure database.";
            MessageBox.Show(this,
                $"Daftar buku yang belum dikembalikan tidak dapat dimuat.\n\nDetail: {ex.Message}",
                "Kesalahan database", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void RefreshLoans_Click(object sender, RoutedEventArgs e) => await LoadLoanDetailsAsync();

    private async void RefreshReturns_Click(object sender, RoutedEventArgs e)
    {
        await LoadActiveLoanDetailsAsync();
    }

    private async void CreateLoan_Click(object sender, RoutedEventArgs e)
    {
        try
        {
            var members = await _loanRepository.GetMembersForLoanAsync();
            if (members.Count == 0)
            {
                MessageBox.Show(this, "Belum ada data anggota. Tambahkan anggota terlebih dahulu melalui menu Data Anggota.",
                    "Anggota belum tersedia", MessageBoxButton.OK, MessageBoxImage.Information);
                return;
            }

            if (_currentStaff.StaffID <= 0)
            {
                MessageBox.Show(this, "Sesi staff tidak valid. Keluar dan login kembali sebelum membuat transaksi.",
                    "Sesi tidak valid", MessageBoxButton.OK, MessageBoxImage.Warning);
                return;
            }

            var books = await _loanRepository.GetAvailableBooksAsync();
            if (books.Count == 0)
            {
                MessageBox.Show(this, "Tidak ada buku yang dapat dipinjam. Pastikan ada buku dengan stok tersedia lebih dari nol dan status Tersedia/Habis Dipinjam.",
                    "Stok buku tidak tersedia", MessageBoxButton.OK, MessageBoxImage.Information);
                return;
            }

            var dialog = new LoanEditorWindow(members, books, _currentStaff) { Owner = this };
            if (dialog.ShowDialog() != true)
                return;

            int loanId = await _loanRepository.CreateLoanAsync(
                dialog.SelectedMemberID,
                _currentStaff.StaffID,
                dialog.LoanDays,
                dialog.SelectedBookIDs);

            await LoadLoanDetailsAsync();
            await LoadActiveLoanDetailsAsync();
            await RefreshDashboardAsync();

            MessageBox.Show(this,
                $"Peminjaman berhasil dibuat.\nKode transaksi: PMJ-{loanId:0000}\nJumlah judul/eksemplar yang diproses: {dialog.SelectedBookIDs.Count}.",
                "Peminjaman berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (SqlException ex) when (ex.Number == 50001)
        {
            MessageBox.Show(this,
                "Salah satu buku sudah tidak tersedia ketika transaksi diproses. Tidak ada bagian transaksi yang seharusnya tersimpan karena proses menggunakan transaksi SQL. Muat ulang data dan coba lagi.\n\nDetail: " + ex.Message,
                "Stok berubah", MessageBoxButton.OK, MessageBoxImage.Warning);
        }
        catch (SqlException ex) when (ex.Number == 547)
        {
            MessageBox.Show(this,
                "Transaksi gagal karena anggota, petugas, atau buku tidak valid untuk database saat ini. Muat ulang data dan coba lagi.\n\nDetail: " + ex.Message,
                "Relasi database tidak valid", MessageBoxButton.OK, MessageBoxImage.Warning);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Peminjaman gagal dibuat. Periksa bahwa stored procedure sp_BuatPeminjaman dan sp_TambahDetailPeminjaman sudah dibuat pada PerpustakaanDB.\n\nDetail: {ex.Message}",
                "Kesalahan peminjaman", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void ReturnSelected_Click(object sender, RoutedEventArgs e)
    {
        if (gridActiveLoans.SelectedItem is not LoanDetailRecord selectedDetail)
        {
            MessageBox.Show(this, "Pilih satu buku dari daftar yang belum dikembalikan.",
                "Belum ada buku dipilih", MessageBoxButton.OK, MessageBoxImage.Information);
            return;
        }

        var confirmation = MessageBox.Show(this,
            $"Proses pengembalian buku '{selectedDetail.JudulBuku}' atas nama {selectedDetail.NamaAnggota}?\n\nDenda akan dihitung oleh stored procedure berdasarkan tanggal jatuh tempo.",
            "Konfirmasi pengembalian", MessageBoxButton.YesNo, MessageBoxImage.Question);
        if (confirmation != MessageBoxResult.Yes)
            return;

        try
        {
            if (_currentStaff.StaffID <= 0)
                throw new InvalidOperationException("Sesi staff tidak valid. Login kembali sebelum memproses pengembalian.");

            decimal fine = await _loanRepository.ReturnBookAsync(selectedDetail.DetailID, _currentStaff.StaffID);
            await LoadActiveLoanDetailsAsync();
            await LoadLoanDetailsAsync();
            await RefreshDashboardAsync();

            MessageBox.Show(this,
                $"Pengembalian berhasil diproses.\nBuku: {selectedDetail.JudulBuku}\nDenda: Rp {fine.ToString("N0", IndonesianCulture)}",
                "Pengembalian berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (SqlException ex) when (ex.Number == 50002)
        {
            MessageBox.Show(this, "Detail peminjaman tidak ditemukan atau sudah dikembalikan. Muat ulang daftar untuk mendapatkan status terbaru.",
                "Pengembalian tidak dapat diproses", MessageBoxButton.OK, MessageBoxImage.Warning);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this,
                $"Pengembalian gagal diproses. Pastikan stored procedure sp_KembalikanBuku tersedia dan masih sesuai dengan skema database.\n\nDetail: {ex.Message}",
                "Kesalahan pengembalian", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async Task LoadReportsAsync()
    {
        DateTime? startDate = dpReportStart.SelectedDate?.Date;
        DateTime? endDate = dpReportEnd.SelectedDate?.Date;
        if (startDate.HasValue && endDate.HasValue && startDate.Value > endDate.Value)
        {
            MessageBox.Show(this, "Tanggal awal tidak boleh melewati tanggal akhir.",
                "Rentang tanggal tidak valid", MessageBoxButton.OK, MessageBoxImage.Warning);
            return;
        }

        string status = (cmbReportStatus.SelectedItem as ComboBoxItem)?.Content?.ToString() ?? "Semua";
        try
        {
            var rows = await _loanReportRepository.GetReportsAsync(
                startDate, endDate, txtReportSearch.Text, status);

            ReportRows.Clear();
            foreach (var row in rows)
                ReportRows.Add(row);

            int active = rows.Count(r => r.StatusTampilan == "Dipinjam");
            int overdue = rows.Count(r => r.StatusTampilan == "Terlambat");
            int returned = rows.Count(r => r.StatusTampilan == "Selesai");
            decimal recordedFine = rows.Sum(r => r.Denda);

            txtReportTotal.Text = rows.Count.ToString("N0", IndonesianCulture);
            txtReportActive.Text = active.ToString("N0", IndonesianCulture);
            txtReportOverdue.Text = overdue.ToString("N0", IndonesianCulture);
            txtReportFine.Text = "Rp " + recordedFine.ToString("N0", IndonesianCulture);
            txtReportCount.Text = $"{rows.Count} baris";
            txtReportsNotice.Text = rows.Count == 0
                ? "Tidak ada data yang sesuai dengan filter. Jika database masih baru, tambahkan transaksi melalui menu Peminjaman."
                : $"Menampilkan {rows.Count} detail buku: {active} masih dipinjam, {overdue} terlambat, dan {returned} selesai.";
        }
        catch (Exception ex)
        {
            ReportRows.Clear();
            txtReportTotal.Text = "0";
            txtReportActive.Text = "0";
            txtReportOverdue.Text = "0";
            txtReportFine.Text = "Rp 0";
            txtReportCount.Text = "0 baris";
            txtReportsNotice.Text = "Laporan gagal dimuat. Periksa koneksi dan struktur database.";
            MessageBox.Show(this,
                $"Laporan peminjaman tidak dapat dimuat.\n\nDetail: {ex.Message}",
                "Kesalahan laporan", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private async void SearchReport_Click(object sender, RoutedEventArgs e) => await LoadReportsAsync();

    private async void RefreshReport_Click(object sender, RoutedEventArgs e) => await LoadReportsAsync();

    private async void ResetReport_Click(object sender, RoutedEventArgs e)
    {
        dpReportStart.SelectedDate = null;
        dpReportEnd.SelectedDate = null;
        txtReportSearch.Clear();
        cmbReportStatus.SelectedIndex = 0;
        await LoadReportsAsync();
    }

    private void ExportReport_Click(object sender, RoutedEventArgs e)
    {
        if (ReportRows.Count == 0)
        {
            MessageBox.Show(this, "Tidak ada data laporan untuk diekspor. Terapkan filter yang menghasilkan data terlebih dahulu.",
                "Laporan kosong", MessageBoxButton.OK, MessageBoxImage.Information);
            return;
        }

        var dialog = new SaveFileDialog
        {
            Title = "Ekspor Laporan Peminjaman",
            Filter = "CSV UTF-8 (*.csv)|*.csv",
            FileName = $"Laporan-Peminjaman-{DateTime.Now:yyyyMMdd-HHmm}.csv",
            AddExtension = true,
            DefaultExt = ".csv"
        };

        if (dialog.ShowDialog(this) != true)
            return;

        var lines = new List<string>
        {
            "DetailID,KodePeminjaman,NamaAnggota,JudulBuku,NamaStaff,TanggalPinjam,TanggalJatuhTempo,TanggalKembali,Status,Denda"
        };
        foreach (var row in ReportRows)
        {
            lines.Add(string.Join(",", new[]
            {
                row.DetailID.ToString(CultureInfo.InvariantCulture),
                CsvEscape(row.KodePeminjaman),
                CsvEscape(row.NamaAnggota),
                CsvEscape(row.JudulBuku),
                CsvEscape(row.NamaStaff),
                row.TanggalPinjam.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture),
                row.TanggalJatuhTempo.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture),
                row.TanggalKembali?.ToString("yyyy-MM-dd", CultureInfo.InvariantCulture) ?? string.Empty,
                CsvEscape(row.StatusTampilan),
                row.Denda.ToString("0.00", CultureInfo.InvariantCulture)
            }));
        }

        try
        {
            File.WriteAllText(dialog.FileName, string.Join(Environment.NewLine, lines), new UTF8Encoding(encoderShouldEmitUTF8Identifier: true));
            MessageBox.Show(this, $"Laporan berhasil diekspor ke:\n{dialog.FileName}",
                "Ekspor berhasil", MessageBoxButton.OK, MessageBoxImage.Information);
        }
        catch (Exception ex)
        {
            MessageBox.Show(this, $"File laporan gagal disimpan.\n\nDetail: {ex.Message}",
                "Ekspor gagal", MessageBoxButton.OK, MessageBoxImage.Error);
        }
    }

    private static string CsvEscape(string? value)
    {
        value ??= string.Empty;
        return "\"" + value.Replace("\"", "\"\"") + "\"";
    }

    private static SolidColorBrush BrushFromHex(string color) =>
        (SolidColorBrush)new BrushConverter().ConvertFromString(color)!;
}
