@extends('layouts.app')
@section('title', 'Data Pengeluaran')
@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 mb-3">
                <form action="{{ route('expense.index') }}" method="GET" class="d-flex gap-2" style="max-width: 380px; width: 100%;">
                    <input type="text" name="search" class="form-control" placeholder="Cari kategori atau keterangan..." value="{{ $search ?? '' }}">
                    <button type="submit" class="btn btn-outline-primary flex-shrink-0" title="Cari">
                        <i class="bi bi-search"></i>
                    </button>
                    @if (!empty($search))
                        <a href="{{ route('expense.index') }}" class="btn btn-outline-secondary flex-shrink-0" title="Reset">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </form>
                <a href="{{ route('expense.create') }}" class="btn btn-primary flex-shrink-0">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Pengeluaran
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="6%">No</th>
                            <th class="text-center">Tanggal</th>
                            <th class="text-center">Kategori</th>
                            <th>Keterangan</th>
                            <th class="text-end">Nominal (Rp)</th>
                            <th class="text-center" width="14%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($expenses as $index => $expense)
                            <tr>
                                <td class="text-center">{{ ($expenses->firstItem() ?? 1) + $index }}</td>
                                <td class="text-center">{{ \Carbon\Carbon::parse($expense->expense_date)->format('d M Y') }}</td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">{{ $expense->category }}</span>
                                </td>
                                <td>{{ $expense->description ?: '-' }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    <div class="table-actions">
                                        <a href="{{ route('expense.edit', $expense->id) }}" class="btn btn-warning btn-action-icon" title="Edit">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <a href="{{ route('expense.destroy', $expense->id) }}" class="btn btn-danger btn-action-icon"
                                            data-confirm-delete="true" title="Hapus">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-cash-stack fs-4 d-block mb-2"></i>
                                    Belum ada data pengeluaran.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($expenses->hasPages())
                <div class="mt-3 d-flex justify-content-end">
                    {{ $expenses->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection
