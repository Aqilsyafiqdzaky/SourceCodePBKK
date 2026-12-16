<?php

namespace App\Http\Controllers;

use App\Models\ComplaintEvidence;
use App\Models\ComplaintStatusHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class EvidenceController extends Controller
{
    public function download(Request $request, ComplaintEvidence $evidence): Response
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $evidence->complaint()->where('user_id', $user->id)->exists(), 403, 'Anda tidak memiliki akses ke file ini.');

        return $this->serveEvidence(
            $request,
            $evidence->file_path,
            $evidence->file_content,
            $evidence->original_name,
            $evidence->mime_type,
        );
    }

    public function historyEvidence(Request $request, ComplaintStatusHistory $history): Response
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $history->complaint()->where('user_id', $user->id)->exists(), 403, 'Anda tidak memiliki akses ke file ini.');

        return $this->serveEvidence(
            $request,
            $history->evidence_path,
            $history->evidence_content,
            $history->evidence_original_name ?: 'bukti-penanganan',
            $history->evidence_mime_type,
        );
    }

    private function serveEvidence(Request $request, ?string $path, ?string $base64Content, string $originalName, ?string $mimeType): Response
    {
        $inline = $request->boolean('inline');
        $resolvedMime = $mimeType ?: 'application/octet-stream';

        if (filled($path) && ! str_starts_with($path, 'db://') && Storage::disk('local')->exists($path)) {
            if ($inline) {
                return Storage::disk('local')->response($path, $originalName, ['Content-Type' => $resolvedMime]);
            }

            return Storage::disk('local')->download($path, $originalName);
        }

        if (filled($base64Content)) {
            $binary = base64_decode($base64Content, true);
            if ($binary === false) {
                abort(404, 'File bukti tidak valid.');
            }

            $disposition = $inline ? 'inline' : 'attachment';
            $safeFilename = str_replace(['"', '\\', "\r", "\n"], '_', $originalName);

            return response($binary, 200, [
                'Content-Type' => $resolvedMime,
                'Content-Disposition' => $disposition.'; filename="'.$safeFilename.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort(404, 'File bukti tidak ditemukan.');
    }
}
