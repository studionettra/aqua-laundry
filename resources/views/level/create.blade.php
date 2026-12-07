@extends('layouts.app')
@section('title', 'Tambah Level Baru')

@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('level.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="level_name" class="form-label fw-semibold">Nama Level *</label>
                    <input type="text" id="level_name" class="form-control @error('level_name') is-invalid @enderror"
                        placeholder="Masukkan nama level" name="level_name" value="{{ old('level_name') }}" required>
                    @error('level_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary" type="submit">Simpan</button>
                    <a href="{{ route('level.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
