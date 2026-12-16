<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintStatusHistory;
use App\Models\ComplaintEvidence;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AspirasikuFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_registration_creates_a_reporter_account(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Budi Pelapor',
            'email' => 'budi@example.test',
            'phone' => '08123456789',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'budi@example.test', 'role' => 'pelapor']);
    }

    public function test_reporter_can_submit_complaint_and_initial_status_history(): void
    {
        $reporter = User::create([
            'name' => 'Siti Pelapor',
            'email' => 'siti@example.test',
            'role' => 'pelapor',
            'password' => 'password123',
        ]);
        $category = Category::firstOrFail();

        $response = $this->actingAs($reporter)->post(route('complaints.store'), [
            'category_id' => $category->id,
            'title' => 'Lampu jalan tidak berfungsi',
            'description' => 'Lampu penerangan di dekat gerbang sudah mati selama tiga hari.',
        ]);

        $response->assertRedirect();
        $complaint = Complaint::where('user_id', $reporter->id)->firstOrFail();
        $this->assertSame('submitted', $complaint->status->code);
        $this->assertDatabaseHas('complaint_status_histories', [
            'complaint_id' => $complaint->id,
            'to_status_id' => $complaint->status_id,
            'changed_by' => $reporter->id,
        ]);
    }

    public function test_uploaded_evidence_is_private_and_download_access_is_checked(): void
    {
        Storage::fake('local');
        $reporter = User::create(['name' => 'Pemilik Bukti', 'email' => 'evidence@example.test', 'role' => 'pelapor', 'password' => 'password123']);
        $other = User::create(['name' => 'Pengguna Lain', 'email' => 'other-evidence@example.test', 'role' => 'pelapor', 'password' => 'password123']);
        $category = Category::firstOrFail();

        $this->actingAs($reporter)->post(route('complaints.store'), [
            'category_id' => $category->id,
            'title' => 'Lampiran bukti laporan',
            'description' => 'File bukti dilampirkan sebagai informasi pendukung laporan.',
            'evidences' => [UploadedFile::fake()->image('bukti.jpg')],
        ])->assertRedirect();

        $evidence = ComplaintEvidence::firstOrFail();
        Storage::disk('local')->assertExists($evidence->file_path);
        $this->actingAs($other)->get(route('evidences.download', $evidence))->assertForbidden();
        $this->actingAs($reporter)->get(route('evidences.download', $evidence))->assertOk();
    }

    public function test_reporter_cannot_view_another_reporters_complaint(): void
    {
        $owner = User::create(['name' => 'Pemilik', 'email' => 'owner@example.test', 'role' => 'pelapor', 'password' => 'password123']);
        $other = User::create(['name' => 'Orang Lain', 'email' => 'other@example.test', 'role' => 'pelapor', 'password' => 'password123']);
        $complaint = Complaint::create([
            'complaint_number' => 'ASP-1-20261215-ABCDE',
            'user_id' => $owner->id,
            'category_id' => Category::firstOrFail()->id,
            'status_id' => Status::where('code', 'submitted')->firstOrFail()->id,
            'title' => 'Laporan pemilik',
            'description' => 'Deskripsi laporan milik pengguna yang lain.',
            'submitted_at' => now(),
        ]);

        $this->actingAs($other)->get(route('complaints.show', $complaint))->assertForbidden();
    }

    public function test_admin_can_change_status_and_add_a_response(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin-flow@example.test', 'role' => 'admin', 'password' => 'password123']);
        $reporter = User::create(['name' => 'Pelapor', 'email' => 'reporter-flow@example.test', 'role' => 'pelapor', 'password' => 'password123']);
        $complaint = Complaint::create([
            'complaint_number' => 'ASP-2-20261215-ABCDE',
            'user_id' => $reporter->id,
            'category_id' => Category::firstOrFail()->id,
            'status_id' => Status::where('code', 'submitted')->firstOrFail()->id,
            'title' => 'Masalah fasilitas',
            'description' => 'Deskripsi laporan fasilitas umum dengan detail yang cukup.',
            'submitted_at' => now(),
        ]);
        ComplaintStatusHistory::create([
            'complaint_id' => $complaint->id,
            'from_status_id' => null,
            'to_status_id' => $complaint->status_id,
            'changed_by' => $reporter->id,
            'note' => 'Pengaduan berhasil dikirim.',
        ]);
        $processing = Status::where('code', 'processing')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.complaints.update-status', $complaint), [
            'status_id' => $processing->id,
            'note' => 'Laporan telah diteruskan ke petugas terkait.',
        ])->assertRedirect();

        $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'status_id' => $processing->id]);
        $this->actingAs($admin)->post(route('admin.complaints.responses.store', $complaint), [
            'body' => 'Laporan Anda sedang kami tindak lanjuti.',
        ])->assertRedirect();
        $this->assertDatabaseHas('complaint_responses', ['complaint_id' => $complaint->id, 'user_id' => $admin->id]);
    }

    public function test_reporter_and_admin_can_view_their_dashboards(): void
    {
        $reporter = User::create([
            'name' => 'Pelapor Dashboard',
            'email' => 'reporter-dashboard@example.test',
            'role' => 'pelapor',
            'password' => 'password123',
        ]);
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();

        $this->actingAs($reporter)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-page-skeleton', false)
            ->assertSee('Dashboard Pelapor');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-page-skeleton', false)
            ->assertSee('Dashboard Admin');
    }

    public function test_registration_validation_errors_are_displayed_in_indonesian(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Budi Pelapor',
            'email' => 'budi-mismatch@example.test',
            'password' => 'password123',
            'password_confirmation' => 'berbeda123',
        ]);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors('password');
        $this->assertSame(
            'Konfirmasi password tidak cocok.',
            session('errors')->first('password')
        );
    }

    public function test_admin_can_attach_completion_photo_when_updating_status_and_access_is_protected(): void
    {
        Storage::fake('local');
        $admin = User::create(['name' => 'Admin Foto', 'email' => 'admin-photo@example.test', 'role' => 'admin', 'password' => 'password123']);
        $reporter = User::create(['name' => 'Pelapor Foto', 'email' => 'reporter-photo@example.test', 'role' => 'pelapor', 'password' => 'password123']);
        $other = User::create(['name' => 'Pelapor Lain', 'email' => 'other-photo@example.test', 'role' => 'pelapor', 'password' => 'password123']);

        $complaint = Complaint::create([
            'complaint_number' => 'ASP-3-20261216-PHOTO',
            'user_id' => $reporter->id,
            'category_id' => Category::firstOrFail()->id,
            'status_id' => Status::where('code', 'processing')->firstOrFail()->id,
            'title' => 'Perbaikan jalan berlubang',
            'description' => 'Jalan di depan kompleks berlubang cukup dalam dan membahayakan pengendara.',
            'submitted_at' => now(),
        ]);

        $completed = Status::where('code', 'completed')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.complaints.update-status', $complaint), [
            'status_id' => $completed->id,
            'note' => 'Jalan sudah ditambal dan dirapikan.',
            'evidence' => UploadedFile::fake()->image('selesai.jpg'),
        ])->assertRedirect();

        $history = ComplaintStatusHistory::where('complaint_id', $complaint->id)->latest('id')->firstOrFail();
        $this->assertTrue($history->hasEvidence());
        Storage::disk('local')->assertExists($history->evidence_path);

        $this->actingAs($other)->get(route('histories.evidence', $history))->assertForbidden();
        $this->actingAs($reporter)->get(route('histories.evidence', [$history, 'inline' => 1]))->assertOk();
        $this->actingAs($admin)->get(route('histories.evidence', $history))->assertOk();

        $this->actingAs($reporter)
            ->get(route('complaints.show', $complaint))
            ->assertOk()
            ->assertSee('TRACKING PENANGANAN')
            ->assertSee('Bukti Penyelesaian');
    }

    public function test_database_evidence_storage_works_for_serverless_deployment(): void
    {
        putenv('EVIDENCE_STORAGE=database');
        $_ENV['EVIDENCE_STORAGE'] = 'database';
        $_SERVER['EVIDENCE_STORAGE'] = 'database';

        try {
            $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
            $reporter = User::create(['name' => 'Serverless Pelapor', 'email' => 'serverless@example.test', 'role' => 'pelapor', 'password' => 'password123']);
            $category = Category::firstOrFail();

            $this->actingAs($reporter)->post(route('complaints.store'), [
                'category_id' => $category->id,
                'title' => 'Laporan mode database',
                'description' => 'Menguji penyimpanan bukti pengaduan langsung ke database untuk deployment serverless.',
                'evidences' => [UploadedFile::fake()->image('pelapor.png')],
            ])->assertRedirect();

            $complaint = Complaint::where('user_id', $reporter->id)->firstOrFail();
            $evidence = ComplaintEvidence::where('complaint_id', $complaint->id)->firstOrFail();
            $this->assertTrue(str_starts_with($evidence->file_path, 'db://'));
            $this->assertNotEmpty($evidence->file_content);

            $completed = Status::where('code', 'completed')->firstOrFail();
            $this->actingAs($admin)->patch(route('admin.complaints.update-status', $complaint), [
                'status_id' => $completed->id,
                'note' => 'Selesai ditindaklanjuti.',
                'evidence' => UploadedFile::fake()->image('admin-selesai.jpg'),
            ])->assertRedirect();

            $history = ComplaintStatusHistory::where('complaint_id', $complaint->id)
                ->where('to_status_id', $completed->id)
                ->firstOrFail();
            $this->assertTrue(str_starts_with((string) $history->evidence_path, 'db://'));
            $this->assertNotEmpty($history->evidence_content);

            $inlineResponse = $this->actingAs($reporter)->get(route('evidences.download', [$evidence, 'inline' => 1]));
            $inlineResponse->assertOk();
            $this->assertStringContainsString('inline', (string) $inlineResponse->headers->get('Content-Disposition'));

            $this->actingAs($reporter)->get(route('histories.evidence', $history))->assertOk();
        } finally {
            putenv('EVIDENCE_STORAGE');
            unset($_ENV['EVIDENCE_STORAGE'], $_SERVER['EVIDENCE_STORAGE']);
        }
    }
}
