@extends('layouts.app')
@section('title', 'Kelola Kategori')
@section('skeleton', 'table')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <span class="eyebrow">PENGELOLAAN DATA</span>
        <h1 class="h2 fw-bold mt-1 mb-1">Kategori Pengaduan</h1>
        <p class="text-secondary mb-0">Tambah, ubah, dan aktif/nonaktifkan kategori laporan.</p>
    </div>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Kategori</a>
</div>

<div class="panel-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Pengaduan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td class="fw-semibold">{{ $category->name }}</td>
                        <td class="text-secondary">{{ \Illuminate\Support\Str::limit($category->description, 70) ?: '—' }}</td>
                        <td><span class="badge rounded-pill text-bg-light border">{{ $category->complaints_count }}</span></td>
                        <td>
                            <span class="status-badge {{ $category->is_active ? 'status-badge-success' : 'status-badge-secondary' }}">
                                <span class="status-dot {{ $category->is_active ? 'bg-success' : 'bg-secondary' }}"></span>
                                {{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-0">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="bi bi-tags"></i></div>
                                <div class="fw-bold text-dark mb-1">Belum ada kategori</div>
                                <p class="small mb-3">Tambahkan kategori agar pelapor dapat mengelompokkan pengaduan.</p>
                                <a href="{{ route('admin.categories.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Kategori</a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($categories->hasPages())
        <div class="p-3 border-top">{{ $categories->links() }}</div>
    @endif
</div>
@endsection
