<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Status;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            $statusSummary = Status::withCount('complaints')->orderBy('position')->get();
            $byCode = $statusSummary->keyBy('code');
            $counts = [
                'total' => $statusSummary->sum('complaints_count'),
                'submitted' => (int) ($byCode->get('submitted')?->complaints_count ?? 0),
                'processing' => (int) ($byCode->get('processing')?->complaints_count ?? 0),
                'completed' => (int) ($byCode->get('completed')?->complaints_count ?? 0),
            ];
            $recentComplaints = Complaint::with(['user', 'category', 'status'])->latest()->take(8)->get();

            return view('admin.dashboard', compact('counts', 'recentComplaints', 'statusSummary'));
        }

        $grouped = $user->complaints()
            ->join('statuses', 'complaints.status_id', '=', 'statuses.id')
            ->selectRaw('statuses.code as code, COUNT(*) as total')
            ->groupBy('statuses.code')
            ->pluck('total', 'code');

        $counts = [
            'total' => (int) $grouped->sum(),
            'submitted' => (int) ($grouped->get('submitted') ?? 0),
            'processing' => (int) ($grouped->get('verified') ?? 0) + (int) ($grouped->get('processing') ?? 0),
            'completed' => (int) ($grouped->get('completed') ?? 0),
        ];
        $recentComplaints = $user->complaints()->with(['category', 'status'])->latest()->take(5)->get();

        return view('dashboard', compact('counts', 'recentComplaints'));
    }
}
