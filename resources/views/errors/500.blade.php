<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $errStoreName = $storeProfile['store_name'] ?? 'Aqua Laundry';
        $errFaviconUrl = \App\Models\Setting::storeFaviconUrl($storeProfile['store_logo'] ?? null);
    @endphp
    <title>500 - Kesalahan Server | {{ $errStoreName }}</title>
    <link rel="shortcut icon" href="{{ $errFaviconUrl }}" type="image/x-icon">
    <link rel="icon" href="{{ $errFaviconUrl }}">
    <link rel="stylesheet" href="{{ asset('template/dist/assets/compiled/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('template/dist/assets/extensions/bootstrap-icons/font/bootstrap-icons.css') }}">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card shadow-sm border-0 text-center p-4 p-md-5" style="max-width: 460px; width: 100%; border-radius: 16px;">
        <div class="mb-3 text-warning" style="font-size: 3rem;">
            <i class="bi bi-exclamation-triangle-fill"></i>
        </div>
        <h1 class="h3 fw-bold mb-2">500 - Terjadi Kesalahan</h1>
        <p class="text-muted mb-4">
            Maaf, terjadi gangguan pada sistem saat memproses permintaan Anda. Silakan coba beberapa saat lagi.
        </p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn btn-primary px-4">
                <i class="bi bi-house-door me-1"></i> Kembali ke {{ auth()->check() ? 'Dashboard' : 'Login' }}
            </a>
        </div>
    </div>
</body>
</html>
