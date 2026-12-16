<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Models\ComplaintResponse;
use App\Models\ComplaintStatusHistory;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DummyComplaintSeeder extends Seeder
{
    public function run(): void
    {
        if (Status::count() === 0) {
            $this->call(StatusSeeder::class);
        }
        if (Category::count() === 0) {
            $this->call(CategorySeeder::class);
        }
        if (! User::where('role', User::ROLE_ADMIN)->exists()) {
            $this->call(AdminUserSeeder::class);
        }

        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $statuses = Status::all()->keyBy('code');
        $categories = Category::all()->keyBy('name');

        $reporters = $this->ensureReporters();
        $useDatabase = (env('EVIDENCE_STORAGE') ?: config('filesystems.evidence_storage', 'local')) === 'database';

        $items = $this->complaintTemplates();
        $statusPlan = $this->statusDistribution();

        foreach ($items as $index => $item) {
            $number = sprintf('ASP-DUMMY-%03d', $index + 1);
            if (Complaint::where('complaint_number', $number)->exists()) {
                continue;
            }

            $reporter = $reporters[$index % count($reporters)];
            $category = $categories->get($item['category']) ?? $categories->first();
            $targetCode = $statusPlan[$index];
            $targetStatus = $statuses->get($targetCode);

            $daysAgo = 30 - (int) floor(($index / 50) * 29);
            $submittedAt = Carbon::now()->subDays($daysAgo)->setTime(8 + ($index % 10), ($index * 7) % 60);

            DB::transaction(function () use (
                $number,
                $reporter,
                $admin,
                $category,
                $statuses,
                $targetCode,
                $targetStatus,
                $item,
                $index,
                $submittedAt,
                $useDatabase
            ): void {
                $complaint = new Complaint([
                    'complaint_number' => $number,
                    'user_id' => $reporter->id,
                    'category_id' => $category->id,
                    'status_id' => $targetStatus->id,
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'submitted_at' => $submittedAt,
                ]);
                $complaint->created_at = $submittedAt;
                $complaint->updated_at = $submittedAt;
                $complaint->save();

                // Bukti foto pelapor (1 foto per laporan, 2 foto setiap kelipatan 5)
                $evidenceCount = ($index + 1) % 5 === 0 ? 2 : 1;
                for ($e = 1; $e <= $evidenceCount; $e++) {
                    $png = $this->generatePng(
                        title: $number.' - BUKTI #'.$e,
                        subtitle: $category->name,
                        badge: 'BUKTI PELAPOR',
                        caption: Str::limit($item['title'], 44),
                        accentRgb: [36, 87, 214],
                        seed: ($index + 1) * 31 + $e,
                    );

                    $filename = strtolower($number)."-bukti-{$e}.png";
                    $path = $useDatabase
                        ? 'db://evidences/'.$complaint->id.'/'.Str::uuid()
                        : 'evidences/'.$complaint->id.'/'.$filename;

                    if (! $useDatabase) {
                        Storage::disk('local')->put($path, $png);
                    }

                    $ev = new ComplaintEvidence([
                        'complaint_id' => $complaint->id,
                        'file_path' => $path,
                        'original_name' => $filename,
                        'mime_type' => 'image/png',
                        'file_size' => strlen($png),
                        'file_content' => $useDatabase ? base64_encode($png) : null,
                    ]);
                    $ev->created_at = $submittedAt;
                    $ev->updated_at = $submittedAt;
                    $ev->save();
                }

                // Histori status awal: Dikirim
                $submittedId = $statuses->get('submitted')->id;
                $this->recordHistory(
                    complaintId: $complaint->id,
                    fromStatusId: null,
                    toStatusId: $submittedId,
                    changedBy: $reporter->id,
                    note: 'Pengaduan berhasil dikirim oleh pelapor.',
                    at: $submittedAt,
                );

                if ($targetCode === 'submitted') {
                    return;
                }

                if ($targetCode === 'rejected') {
                    $rejectedAt = (clone $submittedAt)->addHours(5);
                    $reason = $this->rejectionReason($index);
                    $this->recordHistory(
                        complaintId: $complaint->id,
                        fromStatusId: $submittedId,
                        toStatusId: $statuses->get('rejected')->id,
                        changedBy: $admin->id,
                        note: $reason,
                        at: $rejectedAt,
                    );
                    $this->recordResponse(
                        complaintId: $complaint->id,
                        adminId: $admin->id,
                        body: 'Mohon maaf, laporan belum dapat diproses lebih lanjut. '.$reason,
                        at: (clone $rejectedAt)->addMinutes(10),
                    );
                    $complaint->updated_at = $rejectedAt;
                    $complaint->save();

                    return;
                }

                // Tahap Diverifikasi
                $verifiedId = $statuses->get('verified')->id;
                $verifiedAt = (clone $submittedAt)->addHours(4);
                $this->recordHistory(
                    complaintId: $complaint->id,
                    fromStatusId: $submittedId,
                    toStatusId: $verifiedId,
                    changedBy: $admin->id,
                    note: 'Laporan telah diverifikasi dan diteruskan ke unit terkait.',
                    at: $verifiedAt,
                );
                $complaint->updated_at = $verifiedAt;
                $complaint->save();

                if ($targetCode === 'verified') {
                    return;
                }

                // Tahap Diproses
                $processingId = $statuses->get('processing')->id;
                $processingAt = (clone $submittedAt)->addDay();
                $attachProgressPhoto = $targetCode === 'processing' && ($index % 2 === 0);

                $progressEvidence = null;
                if ($attachProgressPhoto) {
                    $progressEvidence = $this->buildHistoryEvidence(
                        complaintId: $complaint->id,
                        number: $number,
                        categoryName: $category->name,
                        badge: 'PROGRES PENANGANAN',
                        caption: 'Petugas sedang menangani di lokasi',
                        accentRgb: [217, 119, 6],
                        filename: strtolower($number).'-progres.png',
                        seed: ($index + 1) * 53,
                        useDatabase: $useDatabase,
                    );
                }

                $this->recordHistory(
                    complaintId: $complaint->id,
                    fromStatusId: $verifiedId,
                    toStatusId: $processingId,
                    changedBy: $admin->id,
                    note: 'Tim lapangan sedang melakukan pengecekan dan tindak lanjut.',
                    at: $processingAt,
                    evidence: $progressEvidence,
                );
                $this->recordResponse(
                    complaintId: $complaint->id,
                    adminId: $admin->id,
                    body: 'Terima kasih atas laporannya. Petugas terkait sudah dijadwalkan untuk menindaklanjuti masalah ini.',
                    at: (clone $processingAt)->addMinutes(15),
                );
                $complaint->updated_at = $processingAt;
                $complaint->save();

                if ($targetCode === 'processing') {
                    return;
                }

                // Tahap Selesai (disertai bukti foto penyelesaian)
                $completedId = $statuses->get('completed')->id;
                $completedAt = (clone $submittedAt)->addDays(2)->addHours(3);
                $completionEvidence = $this->buildHistoryEvidence(
                    complaintId: $complaint->id,
                    number: $number,
                    categoryName: $category->name,
                    badge: 'BUKTI SELESAI',
                    caption: 'Penanganan selesai diverifikasi',
                    accentRgb: [22, 163, 74],
                    filename: strtolower($number).'-selesai.png',
                    seed: ($index + 1) * 79,
                    useDatabase: $useDatabase,
                );

                $this->recordHistory(
                    complaintId: $complaint->id,
                    fromStatusId: $processingId,
                    toStatusId: $completedId,
                    changedBy: $admin->id,
                    note: 'Penanganan telah selesai dilaksanakan dengan bukti foto terlampir.',
                    at: $completedAt,
                    evidence: $completionEvidence,
                );
                $this->recordResponse(
                    complaintId: $complaint->id,
                    adminId: $admin->id,
                    body: 'Laporan Anda telah selesai ditindaklanjuti. Silakan periksa foto bukti penyelesaian pada riwayat status.',
                    at: (clone $completedAt)->addMinutes(10),
                );
                $complaint->updated_at = $completedAt;
                $complaint->save();
            });
        }
    }

    /**
     * @return array<int, User>
     */
    private function ensureReporters(): array
    {
        $people = [
            ['name' => 'Budi Santoso', 'email' => 'budi.santoso@aspirasiku.test', 'phone' => '081234560001'],
            ['name' => 'Siti Rahmawati', 'email' => 'siti.rahmawati@aspirasiku.test', 'phone' => '081234560002'],
            ['name' => 'Ahmad Fauzi', 'email' => 'ahmad.fauzi@aspirasiku.test', 'phone' => '081234560003'],
            ['name' => 'Dewi Lestari', 'email' => 'dewi.lestari@aspirasiku.test', 'phone' => '081234560004'],
            ['name' => 'Rizky Pratama', 'email' => 'rizky.pratama@aspirasiku.test', 'phone' => '081234560005'],
            ['name' => 'Nadia Putri', 'email' => 'nadia.putri@aspirasiku.test', 'phone' => '081234560006'],
            ['name' => 'Hendra Wijaya', 'email' => 'hendra.wijaya@aspirasiku.test', 'phone' => '081234560007'],
            ['name' => 'Maya Kusuma', 'email' => 'maya.kusuma@aspirasiku.test', 'phone' => '081234560008'],
            ['name' => 'Fajar Nugroho', 'email' => 'fajar.nugroho@aspirasiku.test', 'phone' => '081234560009'],
            ['name' => 'Rina Oktaviani', 'email' => 'rina.oktaviani@aspirasiku.test', 'phone' => '081234560010'],
        ];

        $result = [];
        foreach ($people as $person) {
            $result[] = User::firstOrCreate(
                ['email' => $person['email']],
                [
                    'name' => $person['name'],
                    'phone' => $person['phone'],
                    'role' => User::ROLE_REPORTER,
                    'password' => 'password123',
                ],
            );
        }

        return $result;
    }

    /**
     * @return array<int, string>
     */
    private function statusDistribution(): array
    {
        $codes = array_merge(
            array_fill(0, 14, 'completed'),
            array_fill(0, 10, 'processing'),
            array_fill(0, 10, 'verified'),
            array_fill(0, 10, 'submitted'),
            array_fill(0, 6, 'rejected'),
        );

        // Campur deterministik agar urutan laporan terlihat natural
        $mixed = [];
        $buckets = [
            array_fill(0, 14, 'completed'),
            array_fill(0, 10, 'processing'),
            array_fill(0, 10, 'verified'),
            array_fill(0, 10, 'submitted'),
            array_fill(0, 6, 'rejected'),
        ];

        while (count($mixed) < 50) {
            foreach ($buckets as $k => $bucket) {
                if (! empty($buckets[$k])) {
                    $mixed[] = array_pop($buckets[$k]);
                }
            }
        }

        return $mixed ?: $codes;
    }

    private function rejectionReason(int $index): string
    {
        $reasons = [
            'Lokasi kejadian tidak spesifik dan di luar cakupan wilayah layanan.',
            'Laporan duplikat dengan tiket pengaduan sebelumnya yang sedang diproses.',
            'Informasi bukti dan kronologi belum cukup jelas untuk ditindaklanjuti.',
        ];

        return $reasons[$index % count($reasons)];
    }

    /**
     * @param  array<string, mixed>|null  $evidence
     */
    private function recordHistory(
        int $complaintId,
        ?int $fromStatusId,
        int $toStatusId,
        int $changedBy,
        ?string $note,
        Carbon $at,
        ?array $evidence = null
    ): void {
        $payload = [
            'complaint_id' => $complaintId,
            'from_status_id' => $fromStatusId,
            'to_status_id' => $toStatusId,
            'changed_by' => $changedBy,
            'note' => $note,
        ];

        if ($evidence !== null) {
            $payload = array_merge($payload, $evidence);
        }

        $history = new ComplaintStatusHistory($payload);
        $history->created_at = $at;
        $history->updated_at = $at;
        $history->save();
    }

    private function recordResponse(int $complaintId, int $adminId, string $body, Carbon $at): void
    {
        $response = new ComplaintResponse([
            'complaint_id' => $complaintId,
            'user_id' => $adminId,
            'body' => $body,
        ]);
        $response->created_at = $at;
        $response->updated_at = $at;
        $response->save();
    }

    /**
     * @param  array{int, int, int}  $accentRgb
     * @return array<string, mixed>
     */
    private function buildHistoryEvidence(
        int $complaintId,
        string $number,
        string $categoryName,
        string $badge,
        string $caption,
        array $accentRgb,
        string $filename,
        int $seed,
        bool $useDatabase
    ): array {
        $png = $this->generatePng(
            title: $number.' - '.$badge,
            subtitle: $categoryName,
            badge: $badge,
            caption: $caption,
            accentRgb: $accentRgb,
            seed: $seed,
        );

        $path = $useDatabase
            ? 'db://histories/'.$complaintId.'/'.Str::uuid()
            : 'evidences/histories/'.$complaintId.'/'.$filename;

        if (! $useDatabase) {
            Storage::disk('local')->put($path, $png);
        }

        return [
            'evidence_path' => $path,
            'evidence_original_name' => $filename,
            'evidence_mime_type' => 'image/png',
            'evidence_size' => strlen($png),
            'evidence_content' => $useDatabase ? base64_encode($png) : null,
        ];
    }

    /**
     * @param  array{int, int, int}  $accentRgb
     */
    private function generatePng(
        string $title,
        string $subtitle,
        string $badge,
        string $caption,
        array $accentRgb,
        int $seed
    ): string {
        $w = 640;
        $h = 380;
        $img = imagecreatetruecolor($w, $h);

        $bg = imagecolorallocate($img, 245, 248, 255);
        $card = imagecolorallocate($img, 255, 255, 255);
        $border = imagecolorallocate($img, 220, 228, 242);
        $accent = imagecolorallocate($img, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $accentSoft = imagecolorallocate(
            $img,
            min(255, (int) ($accentRgb[0] * 0.15 + 225)),
            min(255, (int) ($accentRgb[1] * 0.15 + 225)),
            min(255, (int) ($accentRgb[2] * 0.15 + 225)),
        );
        $ink = imagecolorallocate($img, 23, 35, 58);
        $muted = imagecolorallocate($img, 100, 116, 139);
        $white = imagecolorallocate($img, 255, 255, 255);

        imagefilledrectangle($img, 0, 0, $w, $h, $bg);
        imagefilledrectangle($img, 24, 24, $w - 24, $h - 24, $card);
        imagerectangle($img, 24, 24, $w - 24, $h - 24, $border);

        // Header strip
        imagefilledrectangle($img, 24, 24, $w - 24, 86, $accent);
        imagestring($img, 5, 44, 46, 'ASPIRASIKU | DOKUMENTASI FOTO', $white);

        // Badge pill
        imagefilledrectangle($img, 44, 108, 240, 138, $accentSoft);
        imagestring($img, 4, 54, 115, substr($badge, 0, 22), $accent);

        // Main visual placeholder geometry (photo frame simulation)
        imagefilledrectangle($img, 44, 156, 300, 326, $accentSoft);
        imagerectangle($img, 44, 156, 300, 326, $border);

        $barH = 35 + ($seed % 50);
        imagefilledrectangle($img, 70, 326 - $barH, 120, 326, $accent);
        imagefilledrectangle($img, 136, 326 - ($barH + 35), 186, 326, $accent);
        imagefilledrectangle($img, 202, 326 - ($barH + 15), 252, 326, $accent);
        imagefilledellipse($img, 250, 195, 34, 34, $accent);

        // Metadata text on right side
        imagestring($img, 5, 325, 164, substr($title, 0, 30), $ink);
        imagestring($img, 4, 325, 198, 'Kategori: '.substr($subtitle, 0, 24), $muted);
        imagestring($img, 3, 325, 232, substr($caption, 0, 42), $ink);
        imagestring($img, 2, 325, 268, 'Terverifikasi oleh sistem Aspirasiku', $muted);
        imagestring($img, 2, 325, 290, 'Format: PNG · Bukti Privat Terproteksi', $muted);

        ob_start();
        imagepng($img, null, 9);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    /**
     * @return array<int, array{category: string, title: string, description: string}>
     */
    private function complaintTemplates(): array
    {
        return [
            ['category' => 'Infrastruktur', 'title' => 'Lampu penerangan jalan mati di Jl. Melati', 'description' => 'Tiga titik lampu penerangan jalan umum di sepanjang Jl. Melati RT 04 padam sejak empat malam terakhir sehingga kondisi jalan sangat gelap dan rawan kecelakaan.'],
            ['category' => 'Kebersihan dan Lingkungan', 'title' => 'Penumpukan sampah di TPS Gang Kenanga', 'description' => 'Bak penampungan sampah di ujung Gang Kenanga sudah meluber ke badan jalan karena belum diangkut selama tiga hari dan menimbulkan bau menyengat bagi warga.'],
            ['category' => 'Pelayanan', 'title' => 'Antrean loket administrasi terlalu lama', 'description' => 'Loket pelayanan surat keterangan pada hari Senin pagi hanya membuka satu meja petugas sehingga antrean warga menumpuk hingga lebih dari dua jam.'],
            ['category' => 'Keamanan', 'title' => 'Portal gerbang perumahan rusak tidak bisa dikunci', 'description' => 'Engsel dan gembok portal pintu masuk blok C patah sehingga akses keluar masuk kendaraan pada malam hari tidak dapat dikendalikan petugas jaga.'],
            ['category' => 'Fasilitas Umum', 'title' => 'Kursi tunggu taman kota banyak yang patah', 'description' => 'Beberapa bangku kayu di area taman bermain anak kondisinya lapuk dan patah pada bagian sandaran sehingga membahayakan pengunjung yang duduk.'],
            ['category' => 'Lainnya', 'title' => 'Papan informasi jadwal kegiatan tidak diperbarui', 'description' => 'Papan pengumuman di depan balai warga masih menampilkan jadwal bulan lalu sehingga warga kesulitan mengetahui informasi kegiatan terbaru.'],
            ['category' => 'Infrastruktur', 'title' => 'Jalan berlubang cukup dalam di depan SD Harapan', 'description' => 'Aspal mengelupas membentuk lubang berdiameter sekitar 60 cm tepat di depan gerbang sekolah yang sering tergenang air dan membahayakan pengendara motor.'],
            ['category' => 'Kebersihan dan Lingkungan', 'title' => 'Saluran drainase tersumbat lumpur dan plastik', 'description' => 'Got di sisi timur Jl. Anggrek dipenuhi endapan lumpur serta sampah plastik sehingga setiap hujan deras air langsung meluap ke teras rumah warga.'],
            ['category' => 'Pelayanan', 'title' => 'Nomor telepon layanan informasi tidak aktif', 'description' => 'Warga mencoba menghubungi nomor hotline pengaduan pada jam kerja namun selalu terputus dan tidak ada balasan pesan resmi.'],
            ['category' => 'Keamanan', 'title' => 'Kamera CCTV simpang utama mati total', 'description' => 'Perangkat CCTV yang terpasang di tiang persimpangan pasar tidak menyala sejak pemadaman listrik pekan lalu dan perlu pengecekan ulang.'],
            ['category' => 'Fasilitas Umum', 'title' => 'Keran air tempat wudhu mushola bocor deras', 'description' => 'Dua keran air di sisi kiri mushola umum terus menetes dan bocor pada sambungan pipa sehingga air terbuang percuma dan lantai menjadi licin.'],
            ['category' => 'Lainnya', 'title' => 'Usulan penambahan tempat parkir sepeda di area publik', 'description' => 'Banyak pengunjung yang bersepeda ke area taman namun belum tersedia rak parkir sepeda yang aman sehingga sepeda disandarkan di pagar.'],
            ['category' => 'Infrastruktur', 'title' => 'Trotoar pejalan kaki amblas dekat halte', 'description' => 'Paving blok trotoar di sebelah halte utara amblas sedalam 15 cm akibat gerusan air hujan dan berisiko membuat pejalan kaki tersandung.'],
            ['category' => 'Kebersihan dan Lingkungan', 'title' => 'Pohon besar miring dan ranting menyentuh kabel', 'description' => 'Pohon angsana di tepi Jl. Flamboyan sudah miring ke arah jalan dan beberapa dahannya menempel pada kabel listrik sehingga perlu pemangkasan segera.'],
            ['category' => 'Pelayanan', 'title' => 'Formulir pengajuan layanan online sering gagal kirim', 'description' => 'Saat warga mengunggah dokumen persyaratan pada jam sibuk, halaman formulir memuat sangat lama dan muncul galat timeout.'],
            ['category' => 'Keamanan', 'title' => 'Minim penerangan di area parkir belakang gedung', 'description' => 'Area parkir kendaraan roda dua di bagian belakang gedung sangat gelap setelah pukul 18.00 karena dua lampu sorotnya padam.'],
            ['category' => 'Fasilitas Umum', 'title' => 'Toilet umum lapangan olahraga dalam kondisi terkunci', 'description' => 'Fasilitas toilet umum di sisi selatan lapangan olahraga tidak bisa digunakan warga sejak dua hari lalu dan keran bagian luar juga mati.'],
            ['category' => 'Lainnya', 'title' => 'Penunjuk arah menuju ruang layanan kurang jelas', 'description' => 'Pengunjung baru sering kebingungan mencari ruang arsip dan loket verifikasi karena rambu penunjuk arah di koridor utama sudah pudar.'],
            ['category' => 'Infrastruktur', 'title' => 'Penutup gorong-gorong besi hilang di Jl. Kamboja', 'description' => 'Grill besi penutup saluran air di pinggir Jl. Kamboja hilang sejak kemarin pagi sehingga menyisakan lubang terbuka yang berbahaya bagi pesepeda.'],
            ['category' => 'Kebersihan dan Lingkungan', 'title' => 'Bau tidak sedap dari saluran pembuangan pasar', 'description' => 'Saluran pembuangan di belakang kios sayur mengeluarkan bau menyengat akibat aliran air tersumbat dan tidak dibersihkan secara berkala.'],
            ['category' => 'Pelayanan', 'title' => 'Ketidaksesuaian jam buka layanan di papan informasi', 'description' => 'Di papan informasi tertulis layanan buka pukul 08.00 WIB, namun loket verifikasi berkas baru mulai melayani warga pada pukul 08.45 WIB.'],
            ['category' => 'Keamanan', 'title' => 'Cermin cembung tikungan jalan pecah', 'description' => 'Cermin lalu lintas di tikungan tajam Jl. Cemara retak parah sehingga pengendara dari kedua arah tidak bisa melihat kendaraan yang datang.'],
            ['category' => 'Fasilitas Umum', 'title' => 'Atap halte tunggu bocor saat hujan', 'description' => 'Bagian seng atap halte bus di depan kompleks perkantoran berlubang sehingga air hujan menetes tepat di atas bangku penumpang.'],
            ['category' => 'Lainnya', 'title' => 'Permintaan jadwal kerja bakti rutin akhir pekan', 'description' => 'Warga mengusulkan adanya pengumuman terpusat untuk jadwal kerja bakti bulanan agar partisipasi setiap RT bisa lebih terkoordinasi.'],
            ['category' => 'Infrastruktur', 'title' => 'Marka zebra cross depan puskesmas sudah pudar', 'description' => 'Garis penyeberangan pejalan kaki di depan puskesmas hampir tidak terlihat lagi sehingga kendaraan jarang memperlambat laju saat ada penyeberang.'],
            ['category' => 'Kebersihan dan Lingkungan', 'title' => 'Pembakaran sampah sembarangan di lahan kosong', 'description' => 'Hampir setiap sore terdapat pembakaran sampah plastik di lahan kosong sebelah blok E yang asapnya masuk ke rumah warga dan mengganggu pernapasan.'],
            ['category' => 'Pelayanan', 'title' => 'Kurangnya petugas pemandu untuk lansia dan disabilitas', 'description' => 'Pemohon lanjut usia kesulitan mengambil nomor antrean digital karena layar sentuh kurang responsif dan tidak ada petugas pendamping di lobi.'],
            ['category' => 'Keamanan', 'title' => 'Pagar pembatas jembatan berkarat dan goyang', 'description' => 'Pegangan besi pagar di sisi kanan jembatan penyeberangan sudah keropos pada pangkalnya dan goyang saat disentuh pejalan kaki.'],
            ['category' => 'Fasilitas Umum', 'title' => 'Koneksi Wi-Fi publik ruang baca sering terputus', 'description' => 'Jaringan internet gratis di ruang baca masyarakat tidak dapat tersambung sejak kemarin siang padahal banyak pelajar memanfaatkannya untuk belajar.'],
            ['category' => 'Lainnya', 'title' => 'Suara pengeras suara acara melebihi batas malam', 'description' => 'Kegiatan di gedung serbaguna berlangsung hingga pukul 23.30 WIB dengan volume audio cukup tinggi sehingga mengganggu waktu istirahat warga sekitar.'],
            ['category' => 'Infrastruktur', 'title' => 'Aspal bergelombang di tanjakan Jl. Merpati', 'description' => 'Permukaan aspal di tanjakan Jl. Merpati bergelombang akibat sering dilalui truk bermuatan berat sehingga rawan membuat motor tergelincir.'],
            ['category' => 'Kebersihan dan Lingkungan', 'title' => 'Genangan air permanen di depan klinik warga', 'description' => 'Meskipun tidak turun hujan, muncul genangan air keruh di bahu jalan depan klinik yang diduga berasal dari kebocoran pipa air bersih.'],
            ['category' => 'Pelayanan', 'title' => 'Keterlambatan penerbitan berkas legalisir', 'description' => 'Berkas pengajuan legalisir yang dijanjikan selesai dalam dua hari kerja hingga hari kelima belum tersedia dan tidak ada pemberitahuan status.'],
            ['category' => 'Keamanan', 'title' => 'Pos ronda RW 03 membutuhkan perbaikan atap', 'description' => 'Genteng pos keamanan lingkungan di perempatan RW 03 bergeser saat angin kencang sehingga air masuk ke meja piket saat hujan.'],
            ['category' => 'Fasilitas Umum', 'title' => 'Alat pemadam api ringan (APAR) ruang layanan kedaluwarsa', 'description' => 'Pada label inspeksi tabung APAR di lorong lantai satu tercatat masa berlaku sudah lewat empat bulan lalu dan perlu pengisian ulang.'],
            ['category' => 'Lainnya', 'title' => 'Usulan pemasangan kotak saran fisik di lobi', 'description' => 'Bagi warga lansia yang tidak memiliki ponsel pintar, mohon disediakan kotak aspirasi fisik di sebelah meja resepsionis.'],
            ['category' => 'Infrastruktur', 'title' => 'Jembatan kecil penghubung RT 02 dan RT 05 retak', 'description' => 'Terdapat retakan memanjang pada bagian beton pinggir jembatan penghubung antar RT yang perlu segera diperiksa kekuatannya.'],
            ['category' => 'Kebersihan dan Lingkungan', 'title' => 'Rumput liar menutupi rambu lalu lintas jalan', 'description' => 'Semak belukar di bahu jalan tumbuh tinggi hingga menutupi rambu batas kecepatan dan tikungan di pintu masuk kawasan perumahan.'],
            ['category' => 'Pelayanan', 'title' => 'Petugas meja pengaduan tidak berada di tempat saat jam kerja', 'description' => 'Pada pukul 10.30 WIB hari Rabu meja layanan informasi kosong selama hampir 40 menit tanpa ada keterangan petugas pengganti.'],
            ['category' => 'Keamanan', 'title' => 'Banyak kendaraan parkir liar di tikungan sempit', 'description' => 'Mobil boks sering parkir di bahu jalan tepat di tikungan keluar kompleks sehingga menghalangi jarak pandang pengendara lain.'],
            ['category' => 'Fasilitas Umum', 'title' => 'Pendingin udara ruang tunggu pasien tidak dingin', 'description' => 'Dua unit AC di ruang tunggu utama hanya menghembuskan angin panas dan membuat ruangan terasa pengap saat pengunjung ramai.'],
            ['category' => 'Lainnya', 'title' => 'Pemasangan spanduk komersial menutupi taman', 'description' => 'Banyak spanduk iklan dipasang sembarangan menggunakan paku di pohon pelindung taman kota sehingga merusak estetika dan pohon.'],
            ['category' => 'Infrastruktur', 'title' => 'Kabel jaringan udara menjuntai rendah di gang', 'description' => 'Ikatan kabel fiber optik di tiang ujung Gang Mawar kendur dan menjuntai setinggi kurang lebih 2,5 meter di atas jalan warga.'],
            ['category' => 'Kebersihan dan Lingkungan', 'title' => 'Tempat sampah pilah warna hijau dan kuning rusak', 'description' => 'Sepasang tempat sampah terpilah di jalur pedestrian pecah pada bagian tutupnya sehingga sampah mudah diacak-acak kucing liar.'],
            ['category' => 'Pelayanan', 'title' => 'Informasi syarat berkas di website berbeda dengan loket', 'description' => 'Daftar persyaratan pengurusan izin di situs web belum diperbarui sehingga pemohon diminta melengkapi dokumen tambahan saat tiba di loket.'],
            ['category' => 'Keamanan', 'title' => 'Pintu darurat gedung pertemuan terhalang barang', 'description' => 'Akses pintu keluar darurat di sisi timur gedung serbaguna tertutup tumpukan kursi cadangan yang seharusnya disimpan di gudang.'],
            ['category' => 'Fasilitas Umum', 'title' => 'Papan ring basket lapangan pemuda miring', 'description' => 'Baut penyangga papan pantul basket sebelah barat kendur sehingga papan miring dan berisiko jatuh saat digunakan berolahraga.'],
            ['category' => 'Lainnya', 'title' => 'Usulan kegiatan sosialisasi pencegahan demam berdarah', 'description' => 'Memasuki musim hujan, warga berharap adanya jadwal fogging dan sosialisasi pemberantasan sarang nyamuk di lingkungan RT 01 hingga RT 06.'],
            ['category' => 'Infrastruktur', 'title' => 'Tanggul penahan tanah saluran irigasi mulai tergerus', 'description' => 'Dinding pasangan batu kali di sepanjang saluran air sisi selatan mengalami pengikisan tanah di bagian bawahnya saat debit air naik.'],
            ['category' => 'Kebersihan dan Lingkungan', 'title' => 'Daun kering menumpuk menyumbat mulut selokan', 'description' => 'Guguran daun dari deretan pohon sepanjang jalan utama menumpuk di grill saluran air sehingga berpotensi memicu genangan saat hujan turun.'],
        ];
    }
}
