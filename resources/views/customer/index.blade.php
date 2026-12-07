@extends('layouts.app')
@section('title', 'Manajemen Customer')
@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 mb-3">
                <form action="{{ route('customer.index') }}" method="GET" class="d-flex gap-2" style="max-width: 380px; width: 100%;">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama, telepon, atau alamat..." value="{{ $search ?? '' }}">
                    <button type="submit" class="btn btn-outline-primary flex-shrink-0" title="Cari">
                        <i class="bi bi-search"></i>
                    </button>
                    @if (!empty($search))
                        <a href="{{ route('customer.index') }}" class="btn btn-outline-secondary flex-shrink-0" title="Reset">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </form>
                <a href="{{ route('customer.create') }}" class="btn btn-primary flex-shrink-0">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Customer
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="6%">No</th>
                            <th>Nama Customer</th>
                            <th class="text-center">Nomor Telepon</th>
                            <th>Alamat</th>
                            <th class="text-center" width="14%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $index => $customer)
                            <tr>
                                <td class="text-center">{{ ($customers->firstItem() ?? 1) + $index }}</td>
                                <td class="fw-semibold">{{ $customer->customer_name }}</td>
                                <td class="text-center">{{ $customer->phone }}</td>
                                <td>{{ $customer->address }}</td>
                                <td class="text-center">
                                    <div class="table-actions">
                                        <a href="{{ route('customer.edit', $customer->id) }}" class="btn btn-success btn-action-icon" title="Edit">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <a href="{{ route('customer.destroy', $customer->id) }}" class="btn btn-danger btn-action-icon"
                                            data-confirm-delete="true" title="Hapus">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="bi bi-people fs-4 d-block mb-2"></i>
                                    Belum ada data customer.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($customers->hasPages())
                <div class="mt-3 d-flex justify-content-end">
                    {{ $customers->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection
