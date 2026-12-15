@extends('layouts.app')
@section('title', 'Dashboard Pelapor')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><span class="eyebrow">AREA PELAPOR</span><h1 class="h2 fw-bold mt-1 mb-1">Halo, {{ auth()->user()->name }}</h1><p class="text-secondary mb-0">Pantau pengaduan dan tindak lanjutnya di sini.</p></div><a href="{{ route('complaints.create') }}" class="btn btn-primary">+ Buat Pengaduan</a></div>
<div class="row g-3 mb-4">
    @foreach([['total','Total Pengaduan','primary'],['submitted','Menunggu Verifikasi','secondary'],['processing','Dalam Penanganan','warning'],['completed','Selesai','success']] as $stat)
        <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-label">{{ $stat[1] }}</div><div class="stat-value">{{ $counts[$stat[0]] }}</div><span class="stat-accent bg-{{ $stat[2] }}"></span></div></div>
    @endforeach
</div>
<div class="panel-card"><div class="d-flex justify-content-between align-items-center p-3 p-md-4 border-bottom"><div><h2 class="h5 fw-bold mb-1">Pengaduan Terbaru</h2><p class="small text-secondary mb-0">Lima pengaduan terakhir yang Anda kirim.</p></div><a href="{{ route('complaints.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua</a></div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Nomor / Judul</th><th>Kategori</th><th>Status</th><th>Tanggal</th><th></th></tr></thead><tbody>
@forelse($recentComplaints as $complaint)
<tr><td><div class="fw-semibold">{{ $complaint->title }}</div><div class="small text-secondary">{{ $complaint->complaint_number }}</div></td><td>{{ $complaint->category->name }}</td><td><span class="badge text-bg-{{ $complaint->status->color }}">{{ $complaint->status->name }}</span></td><td>{{ $complaint->created_at->format('d/m/Y') }}</td><td><a class="btn btn-sm btn-light" href="{{ route('complaints.show', $complaint) }}">Detail</a></td></tr>
@empty<tr><td colspan="5" class="text-center py-5 text-secondary">Belum ada pengaduan. Mulai dengan membuat pengaduan pertama Anda.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
