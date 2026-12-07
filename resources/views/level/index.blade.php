@extends('layouts.app')
@section('title', 'Manajemen Level')
@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex justify-content-end mb-3">
                <a href="{{ route('level.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Tambah Level
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="8%">No</th>
                            <th>Nama Level</th>
                            <th class="text-center" width="18%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($levels as $index => $level)
                            <tr>
                                <td class="text-center">{{ $index + 1 }}</td>
                                <td class="fw-semibold">{{ $level->level_name ?? '' }}</td>
                                <td class="text-center">
                                    <div class="table-actions">
                                        <a href="{{ route('level.edit', $level->id) }}" class="btn btn-success btn-action-icon" title="Edit">
                                            <i class="bi bi-pencil-fill"></i>
                                        </a>
                                        @if (auth()->user()->id_level == $level->id || auth()->user()->level?->level_name === $level->level_name || strtolower($level->level_name) === 'administrator')
                                            <button type="button" class="btn btn-secondary btn-action-icon disabled" title="Level inti atau sedang Anda gunakan" disabled>
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        @else
                                            <a href="{{ route('level.destroy', $level->id) }}" class="btn btn-danger btn-action-icon"
                                                data-confirm-delete="true" title="Hapus">
                                                <i class="bi bi-trash-fill"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">Belum ada data level.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
