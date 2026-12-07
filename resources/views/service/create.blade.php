@extends('layouts.app')
@section('title', 'Tambah Layanan Baru')

@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('service.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label for="service_name" class="form-label fw-semibold">Nama Layanan *</label>
                    <input type="text" id="service_name" class="form-control @error('service_name') is-invalid @enderror"
                        placeholder="Masukkan nama layanan (contoh: Cuci Kering)" name="service_name" required
                        value="{{ old('service_name') }}">
                    @error('service_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="price" class="form-label fw-semibold">Harga (Rp) *</label>
                    <input type="number" id="price" class="form-control @error('price') is-invalid @enderror"
                        placeholder="Masukkan harga" name="price" min="0" required value="{{ old('price') }}">
                    @error('price')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold">Deskripsi</label>
                    <textarea id="description" class="form-control @error('description') is-invalid @enderror"
                        placeholder="Masukkan deskripsi layanan (opsional)" name="description" rows="3">{{ old('description') }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary" type="submit">Simpan</button>
                    <a href="{{ route('service.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
