@extends('layouts.app')
@section('title', 'Edit Layanan')

@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('service.update', $edit->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="service_name" class="form-label fw-semibold">Nama Layanan *</label>
                    <input type="text" id="service_name" class="form-control @error('service_name') is-invalid @enderror"
                        placeholder="Masukkan nama layanan" name="service_name" required
                        value="{{ old('service_name', $edit->service_name) }}">
                    @error('service_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="price" class="form-label fw-semibold">Harga (Rp) *</label>
                    <input type="number" id="price" class="form-control @error('price') is-invalid @enderror"
                        placeholder="Masukkan harga" name="price" min="0" required
                        value="{{ old('price', $edit->price) }}">
                    @error('price')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold">Deskripsi</label>
                    <textarea id="description" class="form-control @error('description') is-invalid @enderror"
                        placeholder="Masukkan deskripsi layanan (opsional)" name="description" rows="3">{{ old('description', $edit->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary" type="submit">Perbarui</button>
                    <a href="{{ route('service.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
