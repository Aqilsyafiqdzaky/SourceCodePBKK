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
}
