@extends('layouts.app')
@section('title', 'Manajemen User')
@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            @if (auth()->id() === 1)
                <div class="d-flex justify-content-end mb-3">
                    <a href="{{ route('user.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i> Tambah User
                    </a>
                </div>
            @endif
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="6%">No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th class="text-center">Level</th>
                            <th class="text-center" width="14%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $index => $user)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $user->name ?? '' }}</td>
                                <td>{{ $user->email ?? '' }}</td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">{{ $user->level->level_name ?? '-' }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="table-actions">
                                        @if ($user->id !== 1 || auth()->id() === 1)
                                            <a href="{{ route('user.edit', $user->id) }}" class="btn btn-success btn-action-icon" title="Edit">
                                                <i class="bi bi-pencil-fill"></i>
                                            </a>
                                        @endif
                                        @if ($user->id !== 1)
                                            <a href="{{ route('user.destroy', $user->id) }}" class="btn btn-danger btn-action-icon"
                                                data-confirm-delete="true" title="Hapus">
                                                <i class="bi bi-trash-fill"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada data user.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
