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
            $counts = [
                'total' => Complaint::count(),
                'submitted' => Complaint::whereHas('status', fn ($q) => $q->where('code', 'submitted'))->count(),
                'processing' => Complaint::whereHas('status', fn ($q) => $q->where('code', 'processing'))->count(),
                'completed' => Complaint::whereHas('status', fn ($q) => $q->where('code', 'completed'))->count(),
            ];
            $recentComplaints = Complaint::with(['user', 'category', 'status'])->latest()->take(8)->get();
            $statusSummary = Status::withCount('complaints')->orderBy('position')->get();

            return view('admin.dashboard', compact('counts', 'recentComplaints', 'statusSummary'));
        }

        $baseQuery = $user->complaints();
        $counts = [
            'total' => (clone $baseQuery)->count(),
            'submitted' => (clone $baseQuery)->whereHas('status', fn ($q) => $q->where('code', 'submitted'))->count(),
            'processing' => (clone $baseQuery)->whereHas('status', fn ($q) => $q->whereIn('code', ['verified', 'processing']))->count(),
            'completed' => (clone $baseQuery)->whereHas('status', fn ($q) => $q->where('code', 'completed'))->count(),
        ];
        $recentComplaints = $user->complaints()->with(['category', 'status'])->latest()->take(5)->get();

        return view('dashboard', compact('counts', 'recentComplaints'));
    }
}
