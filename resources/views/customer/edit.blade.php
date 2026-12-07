@extends('layouts.app')
@section('title', 'Edit Pelanggan')

@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <form action="{{ route('customer.update', $edit->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="customer_name" class="form-label fw-semibold">Nama Customer *</label>
                    <input type="text" id="customer_name" class="form-control @error('customer_name') is-invalid @enderror"
                        placeholder="Masukkan nama customer" name="customer_name" required
                        value="{{ old('customer_name', $edit->customer_name) }}">
                    @error('customer_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="phone" class="form-label fw-semibold">Nomor Telepon *</label>
                    <input type="text" id="phone" class="form-control @error('phone') is-invalid @enderror"
                        placeholder="Masukkan nomor telepon" name="phone" required
                        value="{{ old('phone', $edit->phone) }}">
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="mb-3">
                    <label for="address" class="form-label fw-semibold">Alamat *</label>
                    <textarea id="address" class="form-control @error('address') is-invalid @enderror"
                        placeholder="Masukkan alamat lengkap" name="address" rows="3" required>{{ old('address', $edit->address) }}</textarea>
                    @error('address')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary" type="submit">Perbarui</button>
                    <a href="{{ route('customer.index') }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
