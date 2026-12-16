<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\ComplaintEvidence;
use App\Models\ComplaintStatusHistory;
use App\Models\Status;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $complaints = $request->user()->complaints()
            ->with(['category', 'status'])
            ->when($request->filled('status'), fn ($query) => $query->whereHas('status', fn ($q) => $q->where('code', $request->string('status')->toString())))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->toString().'%';
                $query->where(fn ($q) => $q->where('complaint_number', 'like', $term)->orWhere('title', 'like', $term));
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statuses = Status::orderBy('position')->get();

        return view('complaints.index', compact('complaints', 'statuses'));
    }

    public function create(): View
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('complaints.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category_id' => ['required', Rule::exists('categories', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'evidences' => ['nullable', 'array', 'max:5'],
            'evidences.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $user = $request->user();
        $storedPaths = [];

        try {
            $complaint = DB::transaction(function () use ($request, $data, $user, &$storedPaths): Complaint {
                $submittedStatus = Status::where('code', 'submitted')->firstOrFail();

                $complaint = Complaint::create([
                    'complaint_number' => $this->generateComplaintNumber($user->id),
                    'user_id' => $user->id,
                    'category_id' => $data['category_id'],
                    'status_id' => $submittedStatus->id,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'submitted_at' => now(),
                ]);

                ComplaintStatusHistory::create([
                    'complaint_id' => $complaint->id,
                    'from_status_id' => null,
                    'to_status_id' => $submittedStatus->id,
                    'changed_by' => $user->id,
                    'note' => 'Pengaduan berhasil dikirim.',
                ]);

                foreach ($request->file('evidences', []) as $file) {
                    $useDatabase = (env('EVIDENCE_STORAGE') ?: config('filesystems.evidence_storage', 'local')) === 'database';
                    $mime = $file->getMimeType() ?? $file->getClientMimeType() ?? 'application/octet-stream';
                    $content = null;

                    if ($useDatabase) {
                        $path = 'db://evidences/'.$complaint->id.'/'.Str::uuid();
                        $content = base64_encode((string) file_get_contents($file->getRealPath()));
                    } else {
                        $path = $file->store('evidences/'.$complaint->id, 'local');
                        $storedPaths[] = $path;
                    }

                    ComplaintEvidence::create([
                        'complaint_id' => $complaint->id,
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $mime,
                        'file_size' => $file->getSize(),
                        'file_content' => $content,
                    ]);
                }

                return $complaint;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }

        return redirect()->route('complaints.show', $complaint)->with('success', 'Pengaduan berhasil dikirim.');
    }

    public function show(Request $request, Complaint $complaint): View
    {
        abort_unless((int) $complaint->user_id === (int) $request->user()->id, 403, 'Anda tidak memiliki akses ke pengaduan ini.');

        $complaint->load([
            'category',
            'status',
            'evidences',
            'statusHistories.fromStatus',
            'statusHistories.toStatus',
            'statusHistories.changer',
            'responses.author',
        ]);

        return view('complaints.show', compact('complaint'));
    }

    private function generateComplaintNumber(int $userId): string
    {
        do {
            $number = 'ASP-'.$userId.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
        } while (Complaint::where('complaint_number', $number)->exists());

        return $number;
    }
}
