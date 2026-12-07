@extends('layouts.app')
@section('title', 'Tambah User Baru')

@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('user.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="id_level" class="form-label fw-semibold">Level *</label>
                    <select name="id_level" id="id_level" class="form-select @error('id_level') is-invalid @enderror" required>
                        <option value="">Pilih Salah Satu</option>
                        @foreach ($levels as $level)
                            <option value="{{ $level->id }}" {{ old('id_level') == $level->id ? 'selected' : '' }}>
                                {{ $level->level_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_level')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold">Nama *</label>
                    <input type="text" id="name" class="form-control @error('name') is-invalid @enderror"
                        placeholder="Masukkan nama lengkap" name="name" value="{{ old('name') }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email *</label>
                    <input type="email" id="email" class="form-control @error('email') is-invalid @enderror"
                        placeholder="contoh@email.com" name="email" value="{{ old('email') }}" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Kata Sandi *</label>
                    <input type="password" id="password" class="form-control @error('password') is-invalid @enderror"
                        placeholder="Minimal 6 karakter" name="password" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary" type="submit">Simpan</button>
                    <a href="{{ route('user.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
