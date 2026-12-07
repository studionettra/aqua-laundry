@extends('layouts.app')
@section('title', 'Profil Toko')
@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <p class="text-muted small mb-4">
                Data profil toko di bawah ini akan ditampilkan pada header nota transaksi dan laporan cetak.
            </p>

            @if ($errors->any())
                <div class="alert alert-danger mb-3">
                    <ul class="mb-0 ps-3 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('store-profile.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="store_name" class="form-label fw-semibold">Nama Toko *</label>
                        <input type="text" id="store_name" name="store_name"
                            class="form-control @error('store_name') is-invalid @enderror"
                            value="{{ old('store_name', $profile['store_name']) }}"
                            placeholder="Contoh: Aqua Laundry" maxlength="100" required>
                        @error('store_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="store_phone" class="form-label fw-semibold">Nomor Telepon / WhatsApp *</label>
                        <input type="text" id="store_phone" name="store_phone"
                            class="form-control @error('store_phone') is-invalid @enderror"
                            value="{{ old('store_phone', $profile['store_phone']) }}"
                            placeholder="Contoh: 0812-1817-8150" maxlength="30" required>
                        @error('store_phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="store_city" class="form-label fw-semibold">Kota (untuk Tanda Tangan Laporan) *</label>
                        <input type="text" id="store_city" name="store_city"
                            class="form-control @error('store_city') is-invalid @enderror"
                            value="{{ old('store_city', $profile['store_city']) }}"
                            placeholder="Contoh: Jakarta" maxlength="100" required>
                        @error('store_city')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 mb-3">
                        <label for="store_address" class="form-label fw-semibold">Alamat Lengkap Toko *</label>
                        <textarea id="store_address" name="store_address" rows="3"
                            class="form-control @error('store_address') is-invalid @enderror"
                            placeholder="Masukkan alamat lengkap outlet" maxlength="500" required>{{ old('store_address', $profile['store_address']) }}</textarea>
                        @error('store_address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="mt-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
