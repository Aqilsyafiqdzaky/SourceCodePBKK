<?php

namespace App\Http\Controllers;

use App\Models\ComplaintEvidence;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EvidenceController extends Controller
{
    public function download(ComplaintEvidence $evidence): StreamedResponse
    {
        $user = request()->user();
        abort_unless($user->isAdmin() || $evidence->complaint()->where('user_id', $user->id)->exists(), 403, 'Anda tidak memiliki akses ke file ini.');
        abort_unless(Storage::disk('local')->exists($evidence->file_path), 404, 'File bukti tidak ditemukan.');

        return Storage::disk('local')->download($evidence->file_path, $evidence->original_name);
    }
}
