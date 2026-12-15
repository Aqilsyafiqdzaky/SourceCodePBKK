<?php

namespace App\Http\Controllers;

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
            'category_id' => ['required', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'evidences' => ['nullable', 'array', 'max:5'],
            'evidences.*' => ['file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ], [
            'description.min' => 'Deskripsi pengaduan minimal 20 karakter.',
            'evidences.max' => 'Maksimal 5 file bukti yang dapat diunggah.',
            'evidences.*.mimes' => 'Bukti harus berupa JPG, PNG, atau PDF.',
            'evidences.*.max' => 'Ukuran setiap file maksimal 5 MB.',
        ]);

        $category = Category::whereKey($data['category_id'])->where('is_active', true)->first();
        if (! $category) {
            return back()->withErrors(['category_id' => 'Kategori ini sudah tidak aktif.'])->withInput();
        }

        $status = Status::where('code', 'submitted')->firstOrFail();
        $storedPaths = [];

        try {
            $complaint = DB::transaction(function () use ($request, $data, $status, &$storedPaths): Complaint {
                do {
                    $number = 'ASP-'.$request->user()->id.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
                } while (Complaint::where('complaint_number', $number)->exists());

                $complaint = Complaint::create([
                    'complaint_number' => $number,
                    'user_id' => $request->user()->id,
                    'category_id' => $data['category_id'],
                    'status_id' => $status->id,
                    'title' => $data['title'],
                    'description' => $data['description'],
                    'submitted_at' => now(),
                ]);

                foreach ($request->file('evidences', []) as $file) {
                    $path = $file->store('complaint-evidence', 'local');
                    $storedPaths[] = $path;
                    $complaint->evidences()->create([
                        'file_path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
                        'file_size' => $file->getSize(),
                    ]);
                }

                ComplaintStatusHistory::create([
                    'complaint_id' => $complaint->id,
                    'from_status_id' => null,
                    'to_status_id' => $status->id,
                    'changed_by' => $request->user()->id,
                    'note' => 'Pengaduan berhasil dikirim.',
                ]);

                return $complaint;
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('complaints.show', $complaint)->with('success', 'Pengaduan berhasil dikirim. Simpan nomor pengaduan untuk memudahkan pelacakan.');
    }

    public function show(Complaint $complaint): View
    {
        abort_unless($complaint->user_id === auth()->id(), 403, 'Anda hanya dapat melihat pengaduan milik sendiri.');

        $complaint->load(['category', 'status', 'evidences', 'statusHistories.fromStatus', 'statusHistories.toStatus', 'statusHistories.changer', 'responses.author']);

        return view('complaints.show', compact('complaint'));
    }
}
