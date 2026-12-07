@extends('layouts.app')
@section('title', 'Profil Toko')
@section('content')
    @php
        $hasCustomLogo = \App\Models\Setting::hasCustomLogo($profile['store_logo'] ?? null);
        $currentLogoUrl = \App\Models\Setting::storeLogoUrl($profile['store_logo'] ?? null);
        $defaultLogoUrl = asset(\App\Models\Setting::DEFAULT_LOGO_PATH);
    @endphp

    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            <p class="text-muted small mb-4">
                Data profil dan logo toko di bawah ini akan diterapkan pada seluruh halaman website, favicon browser, header nota transaksi, serta kop laporan cetak.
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

            <form action="{{ route('store-profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-12 mb-4">
                        <label for="store_logo" class="form-label fw-semibold">Logo Toko</label>
                        <div class="border rounded-3 p-3 bg-light-subtle">
                            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                                <div class="border rounded-3 bg-white d-flex align-items-center justify-content-center flex-shrink-0 p-2"
                                    style="width: 140px; height: 76px; overflow: hidden;">
                                    <img id="logo-preview-img"
                                        src="{{ $currentLogoUrl }}"
                                        alt="Preview Logo {{ $profile['store_name'] }}"
                                        data-current-src="{{ $currentLogoUrl }}"
                                        data-default-src="{{ $defaultLogoUrl }}"
                                        data-is-custom="{{ $hasCustomLogo ? '1' : '0' }}"
                                        style="{{ $hasCustomLogo ? 'max-height: 58px; max-width: 120px; width: auto; height: auto; object-fit: contain;' : 'height: 112px; width: auto; object-fit: contain;' }}">
                                </div>

                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span id="logo-status-badge"
                                            class="badge {{ $hasCustomLogo ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                            {{ $hasCustomLogo ? 'Logo Kustom Aktif' : 'Logo Default' }}
                                        </span>
                                    </div>

                                    <input type="file" id="store_logo" name="store_logo"
                                        accept=".png,.jpg,.jpeg,.webp,image/png,image/jpeg,image/webp"
                                        class="form-control form-control-sm @error('store_logo') is-invalid @enderror">
                                    @error('store_logo')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text small">
                                        Format yang didukung: PNG, JPG, JPEG, atau WEBP (maksimal 2 MB). Logo ini juga akan digunakan sebagai favicon tab browser, nota, dan kop laporan.
                                    </div>

                                    @if ($hasCustomLogo)
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" id="reset_logo" name="reset_logo" value="1"
                                                {{ old('reset_logo') ? 'checked' : '' }}>
                                            <label class="form-check-label small text-danger fw-medium" for="reset_logo">
                                                Kembalikan ke logo default
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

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

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const fileInput = document.getElementById('store_logo');
            const previewImg = document.getElementById('logo-preview-img');
            const resetCheckbox = document.getElementById('reset_logo');
            const statusBadge = document.getElementById('logo-status-badge');

            if (!fileInput || !previewImg) {
                return;
            }

            const applyPreviewStyle = (isCustomStyle) => {
                if (isCustomStyle) {
                    previewImg.style.maxHeight = '58px';
                    previewImg.style.maxWidth = '120px';
                    previewImg.style.width = 'auto';
                    previewImg.style.height = 'auto';
                } else {
                    previewImg.style.maxHeight = '';
                    previewImg.style.maxWidth = '';
                    previewImg.style.height = '112px';
                    previewImg.style.width = 'auto';
                }
            };

            fileInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (event) {
                        previewImg.src = event.target.result;
                        applyPreviewStyle(true);
                    };
                    reader.readAsDataURL(file);

                    if (resetCheckbox) {
                        resetCheckbox.checked = false;
                    }
                    if (statusBadge) {
                        statusBadge.className = 'badge bg-info-subtle text-info';
                        statusBadge.textContent = 'Preview Logo Baru (Belum Disimpan)';
                    }
                } else {
                    const isCustom = previewImg.dataset.isCustom === '1';
                    previewImg.src = previewImg.dataset.currentSrc;
                    applyPreviewStyle(isCustom);
                    if (statusBadge) {
                        statusBadge.className = isCustom ? 'badge bg-primary-subtle text-primary' : 'badge bg-secondary-subtle text-secondary';
                        statusBadge.textContent = isCustom ? 'Logo Kustom Aktif' : 'Logo Default';
                    }
                }
            });

            if (resetCheckbox) {
                resetCheckbox.addEventListener('change', function () {
                    if (this.checked) {
                        fileInput.value = '';
                        previewImg.src = previewImg.dataset.defaultSrc;
                        applyPreviewStyle(false);
                        if (statusBadge) {
                            statusBadge.className = 'badge bg-warning-subtle text-warning';
                            statusBadge.textContent = 'Akan Direset ke Default';
                        }
                    } else {
                        const isCustom = previewImg.dataset.isCustom === '1';
                        previewImg.src = previewImg.dataset.currentSrc;
                        applyPreviewStyle(isCustom);
                        if (statusBadge) {
                            statusBadge.className = isCustom ? 'badge bg-primary-subtle text-primary' : 'badge bg-secondary-subtle text-secondary';
                            statusBadge.textContent = isCustom ? 'Logo Kustom Aktif' : 'Logo Default';
                        }
                    }
                });
            }
        });
    </script>
@endsection
