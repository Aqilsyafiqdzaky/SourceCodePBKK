@extends('layouts.app')
@section('title', 'Pengaduan Saya')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><span class="eyebrow">AREA PELAPOR</span><h1 class="h2 fw-bold mt-1 mb-1">Pengaduan Saya</h1><p class="text-secondary mb-0">Daftar laporan dan status penanganannya.</p></div><a href="{{ route('complaints.create') }}" class="btn btn-primary">+ Buat Pengaduan</a></div>
<div class="panel-card mb-3"><form method="GET" class="row g-2 p-3"><div class="col-md-7"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nomor pengaduan atau judul..."></div><div class="col-md-3"><select class="form-select" name="status"><option value="">Semua Status</option>@foreach($statuses as $status)<option value="{{ $status->code }}" @selected(request('status')===$status->code)>{{ $status->name }}</option>@endforeach</select></div><div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filter</button></div></form></div>
<div class="panel-card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Pengaduan</th><th>Kategori</th><th>Status</th><th>Dikirim</th><th></th></tr></thead><tbody>
@forelse($complaints as $complaint)
<tr><td><div class="fw-semibold">{{ $complaint->title }}</div><div class="small text-secondary">{{ $complaint->complaint_number }}</div></td><td>{{ $complaint->category->name }}</td><td><span class="badge text-bg-{{ $complaint->status->color }}">{{ $complaint->status->name }}</span></td><td>{{ $complaint->submitted_at->format('d M Y') }}</td><td><a class="btn btn-sm btn-light" href="{{ route('complaints.show', $complaint) }}">Detail</a></td></tr>
@empty<tr><td colspan="5" class="text-center py-5 text-secondary">Tidak ada pengaduan yang cocok.</td></tr>@endforelse
</tbody></table></div><div class="p-3">{{ $complaints->links() }}</div></div>
@endsection
