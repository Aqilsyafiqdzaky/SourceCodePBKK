<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintStatusHistory;
use App\Models\Status;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $complaints = Complaint::with(['user', 'category', 'status'])
            ->when($request->filled('status'), fn ($query) => $query->whereHas('status', fn ($q) => $q->where('code', $request->string('status')->toString())))
            ->when($request->filled('category'), fn ($query) => $query->where('category_id', $request->integer('category')))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(fn ($q) => $q->where('complaint_number', 'like', $term)->orWhere('title', 'like', $term)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $statuses = Status::orderBy('position')->get();
        $categories = Category::orderBy('name')->get();
        return view('admin.complaints.index', compact('complaints', 'statuses', 'categories'));
    }

    public function show(Complaint $complaint): View
    {
        $complaint->load(['user', 'category', 'status', 'evidences', 'statusHistories.fromStatus', 'statusHistories.toStatus', 'statusHistories.changer', 'responses.author']);
        $statuses = Status::orderBy('position')->get();
        return view('admin.complaints.show', compact('complaint', 'statuses'));
    }

    public function updateStatus(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'status_id' => ['required', 'exists:statuses,id'],
            'note' => ['nullable', 'string', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $newStatus = Status::findOrFail($data['status_id']);
        if ((int) $complaint->status_id === (int) $newStatus->id) {
            return back()->with('error', 'Status pengaduan tidak berubah.');
        }
        if ($newStatus->code === 'rejected' && blank($data['note'] ?? null)) {
            return back()->withErrors(['note' => 'Alasan penolakan wajib diisi.'])->withInput();
        }

        $storedDiskPath = null;

        try {
            DB::transaction(function () use ($request, $complaint, $newStatus, $data, &$storedDiskPath): void {
                $oldStatusId = $complaint->status_id;
                $complaint->update(['status_id' => $newStatus->id]);

                $historyData = [
                    'complaint_id' => $complaint->id,
                    'from_status_id' => $oldStatusId,
                    'to_status_id' => $newStatus->id,
                    'changed_by' => $request->user()->id,
                    'note' => $data['note'] ?? null,
                ];

                if ($request->hasFile('evidence')) {
                    $file = $request->file('evidence');
                    $useDatabase = (env('EVIDENCE_STORAGE') ?: config('filesystems.evidence_storage', 'local')) === 'database';
                    $mime = $file->getMimeType() ?? $file->getClientMimeType() ?? 'application/octet-stream';

                    if ($useDatabase) {
                        $historyData['evidence_path'] = 'db://histories/'.$complaint->id.'/'.Str::uuid();
                        $historyData['evidence_content'] = base64_encode((string) file_get_contents($file->getRealPath()));
                    } else {
                        $storedDiskPath = $file->store('evidences/histories/'.$complaint->id, 'local');
                        $historyData['evidence_path'] = $storedDiskPath;
                    }

                    $historyData['evidence_original_name'] = $file->getClientOriginalName();
                    $historyData['evidence_mime_type'] = $mime;
                    $historyData['evidence_size'] = $file->getSize();
                }

                ComplaintStatusHistory::create($historyData);
            });
        } catch (Throwable $exception) {
            if ($storedDiskPath !== null) {
                Storage::disk('local')->delete($storedDiskPath);
            }

            throw $exception;
        }

        return back()->with('success', 'Status pengaduan berhasil diperbarui.');
    }

    public function storeResponse(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'min:5', 'max:5000']]);
        $complaint->responses()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        return back()->with('success', 'Tanggapan berhasil dikirim kepada pelapor.');
    }
}
