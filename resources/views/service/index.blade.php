@extends('layouts.app')
@section('title', 'Daftar Layanan')
@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex justify-content-end mb-3">
                <a href="{{ route('service.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Layanan
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="6%">No</th>
                            <th>Nama Layanan</th>
                            <th class="text-end">Harga</th>
                            <th>Deskripsi</th>
                            <th class="text-center" width="14%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($services as $index => $service)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $service->service_name }}</td>
                                <td class="text-end">Rp {{ number_format($service->price, 0, ',', '.') }}</td>
                                <td>{{ $service->description ?? '-' }}</td>
                                <td class="text-center">
                                    <div class="table-actions">
                                        <a href="{{ route('service.edit', $service->id) }}" class="btn btn-success btn-action-icon" title="Edit">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        <a href="{{ route('service.destroy', $service->id) }}" class="btn btn-danger btn-action-icon"
                                            data-confirm-delete="true" title="Hapus">
                                            <i class="bi bi-trash-fill"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="bi bi-ui-checks fs-4 d-block mb-2"></i>
                                    Belum ada data layanan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
