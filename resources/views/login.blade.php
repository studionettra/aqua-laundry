<!DOCTYPE html>
<html lang="id">

<head>
    @php
        $loginStoreName = $storeProfile['store_name'] ?? 'Aqua Laundry';
        $loginLogoPath = $storeProfile['store_logo'] ?? null;
        $loginHasCustomLogo = \App\Models\Setting::hasCustomLogo($loginLogoPath);
        $loginLogoUrl = \App\Models\Setting::storeLogoUrl($loginLogoPath);
        $loginFaviconUrl = \App\Models\Setting::storeFaviconUrl($loginLogoPath);
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ $loginStoreName }} Dashboard</title>
    <link rel="shortcut icon" href="{{ $loginFaviconUrl }}" type="image/x-icon">
    <link rel="icon" href="{{ $loginFaviconUrl }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('template/dist/assets/extensions/bootstrap-icons/font/bootstrap-icons.css') }}">
    <style>
        :root {
            --bg-page: #f1f5f9;
            --surface: #ffffff;
            --surface-subtle: #f8fafc;
            --ink: #0f172a;
            --ink-secondary: #334155;
            --muted: #64748b;
            --border: #e2e8f0;
            --border-strong: #cbd5e1;
            --brand: #095cde;
            --brand-hover: #074ec0;
            --brand-soft: #eff6ff;
            --brand-ring: rgba(9, 92, 222, 0.14);
            --emerald: #059669;
            --emerald-soft: #ecfdf5;
            --emerald-border: #a7f3d0;
            --amber: #d97706;
            --amber-soft: #fffbeb;
            --amber-border: #fde68a;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            color: var(--ink);
            background-color: var(--bg-page);
            background-image:
                radial-gradient(900px 480px at 8% 0%, rgba(9, 92, 222, 0.06), transparent 65%),
                radial-gradient(800px 460px at 92% 100%, rgba(14, 165, 233, 0.06), transparent 65%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            -webkit-font-smoothing: antialiased;
        }

        .auth-shell {
            width: 100%;
            max-width: 920px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow:
                0 20px 44px -18px rgba(15, 23, 42, 0.12),
                0 4px 14px -4px rgba(15, 23, 42, 0.05);
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            overflow: hidden;
        }

        .auth-shell.auth-shell--single {
            max-width: 440px;
            grid-template-columns: 1fr;
        }

        .auth-form-pane {
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand-logo-wrap {
            height: 52px;
            display: flex;
            align-items: center;
            overflow: hidden;
            margin-bottom: 20px;
        }

        .brand-logo-wrap a {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }

        .brand-logo-wrap img {
            height: 104px;
            width: auto;
            margin-left: -14px;
            display: block;
            object-fit: contain;
        }

        .brand-logo-wrap.is-custom-logo img {
            height: auto;
            max-height: 50px;
            max-width: 240px;
            width: auto;
            margin-left: 0;
        }

        .auth-title {
            font-size: 1.45rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            line-height: 1.25;
            color: var(--ink);
            margin: 0 0 6px;
        }

        .auth-subtitle {
            font-size: 0.875rem;
            line-height: 1.5;
            color: var(--muted);
            margin: 0 0 24px;
        }

        .auth-alert {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 0.825rem;
            margin-bottom: 18px;
        }

        .auth-alert-item {
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .auth-alert-item + .auth-alert-item {
            margin-top: 4px;
        }

        .field-group {
            margin-bottom: 16px;
        }

        .field-label {
            display: block;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--ink-secondary);
            margin-bottom: 6px;
        }

        .input-shell {
            display: flex;
            align-items: center;
            height: 44px;
            padding: 0 12px;
            border: 1px solid var(--border-strong);
            border-radius: 10px;
            background: var(--surface);
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .input-shell:focus-within {
            border-color: var(--brand);
            box-shadow: 0 0 0 3px var(--brand-ring);
        }

        .input-leading-icon {
            color: var(--muted);
            font-size: 0.95rem;
            margin-right: 10px;
            display: inline-flex;
            align-items: center;
            flex-shrink: 0;
        }

        .input-control {
            width: 100%;
            border: 0;
            outline: none;
            background: transparent;
            font-size: 0.9rem;
            color: var(--ink);
            font-family: inherit;
            padding: 0;
        }

        .input-control::placeholder {
            color: #94a3b8;
        }

        .btn-toggle-pass {
            border: 0;
            background: transparent;
            color: var(--muted);
            padding: 4px;
            margin-left: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            cursor: pointer;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .btn-toggle-pass:hover {
            color: var(--ink);
            background: var(--bg-page);
        }

        .btn-login-submit {
            margin-top: 8px;
            width: 100%;
            height: 44px;
            border: 0;
            border-radius: 10px;
            background: var(--brand);
            color: #ffffff;
            font-size: 0.9rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 6px 16px -6px rgba(9, 92, 222, 0.55);
            transition: background-color 0.18s ease, transform 0.18s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.18s ease;
        }

        .btn-login-submit:hover:not(:disabled) {
            background: var(--brand-hover);
            transform: translateY(-1px);
            box-shadow: 0 10px 20px -8px rgba(9, 92, 222, 0.6);
        }

        .btn-login-submit:active:not(:disabled) {
            transform: translateY(0);
        }

        .btn-login-submit:disabled {
            opacity: 0.85;
            cursor: not-allowed;
        }

        .auth-roles-pane {
            padding: 40px;
            background: var(--surface-subtle);
            border-left: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 20px;
        }

        .roles-eyebrow {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--brand);
            margin: 0 0 6px;
        }

        .roles-subtitle {
            font-size: 0.825rem;
            line-height: 1.5;
            color: var(--muted);
            margin: 0 0 18px;
        }

        .roles-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .role-card {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 14px 16px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            text-align: left;
            cursor: pointer;
            transition:
                transform 0.18s cubic-bezier(0.16, 1, 0.3, 1),
                border-color 0.18s ease,
                box-shadow 0.18s ease,
                background-color 0.18s ease;
        }

        .role-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -10px rgba(15, 23, 42, 0.14);
        }

        .role-card:active {
            transform: translateY(0);
        }

        .role-card:focus-visible,
        .btn-login-submit:focus-visible,
        .btn-toggle-pass:focus-visible {
            outline: 2px solid var(--brand);
            outline-offset: 2px;
        }

        .role-card-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .role-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .role-meta {
            min-width: 0;
        }

        .role-name {
            font-size: 0.875rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.3;
            margin-bottom: 2px;
        }

        .role-desc {
            font-size: 0.76rem;
            color: var(--muted);
            line-height: 1.35;
        }

        .role-arrow {
            color: #94a3b8;
            font-size: 0.9rem;
            flex-shrink: 0;
            transition: transform 0.18s ease, color 0.18s ease;
        }

        .bi {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .bi::before,
        [class^="bi-"]::before,
        [class*=" bi-"]::before {
            line-height: 1 !important;
            vertical-align: 0 !important;
        }

        .role-card:hover .role-arrow {
            transform: translateX(2px);
        }

        /* Role color variants */
        .role-admin .role-icon {
            background: var(--brand-soft);
            color: var(--brand);
        }

        .role-admin:hover {
            border-color: #93c5fd;
            background: #f8fbff;
        }

        .role-admin:hover .role-arrow {
            color: var(--brand);
        }

        .role-kasir .role-icon {
            background: var(--emerald-soft);
            color: var(--emerald);
        }

        .role-kasir:hover {
            border-color: var(--emerald-border);
            background: #f5fdf9;
        }

        .role-kasir:hover .role-arrow {
            color: var(--emerald);
        }

        .role-pimpinan .role-icon {
            background: var(--amber-soft);
            color: var(--amber);
        }

        .role-pimpinan:hover {
            border-color: var(--amber-border);
            background: #fffdf5;
        }

        .role-pimpinan:hover .role-arrow {
            color: var(--amber);
        }

        .auth-track-link {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 0.84rem;
            color: var(--muted);
        }

        .auth-track-link a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--brand);
            font-weight: 700;
            text-decoration: none;
        }

        .auth-track-link a:hover {
            color: var(--brand-hover);
            text-decoration: underline;
        }

        @media (max-width: 899.98px) {
            .auth-shell {
                max-width: 480px;
                grid-template-columns: 1fr;
            }

            .auth-form-pane,
            .auth-roles-pane {
                padding: 32px 28px;
            }

            .auth-roles-pane {
                border-left: 0;
                border-top: 1px solid var(--border);
            }
        }

        @media (max-width: 479.98px) {
            body {
                padding: 16px 12px;
            }

            .auth-shell {
                border-radius: 16px;
            }

            .auth-form-pane,
            .auth-roles-pane {
                padding: 24px 20px;
            }

            .role-card {
                padding: 12px 14px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .input-shell,
            .btn-toggle-pass,
            .btn-login-submit,
            .role-card,
            .role-arrow {
                transition: none;
            }

            .btn-login-submit:hover:not(:disabled),
            .role-card:hover,
            .role-card:hover .role-arrow {
                transform: none;
            }
        }
    </style>
</head>

<body>
    @php
        $isDemoMode = (bool) config('app.demo_mode');
    @endphp
    <main class="auth-shell {{ $isDemoMode ? '' : 'auth-shell--single' }}">
        <!-- Panel Kiri: Brand & Form Login -->
        <section class="auth-form-pane" aria-labelledby="login-heading">
            <div class="brand-logo-wrap {{ $loginHasCustomLogo ? 'is-custom-logo' : '' }}">
                <a href="{{ route('login') }}" aria-label="{{ $loginStoreName }}">
                    <img src="{{ $loginLogoUrl }}" alt="{{ $loginStoreName }} Logo">
                </a>
            </div>

            <h1 id="login-heading" class="auth-title">Masuk ke Dashboard</h1>
            <p class="auth-subtitle">Sistem Manajemen &amp; Operasional Kasir Laundry</p>

            @if ($errors->any())
                <div class="auth-alert" role="alert">
                    @foreach ($errors->all() as $error)
                        <div class="auth-alert-item">
                            <i class="bi bi-exclamation-circle-fill mt-1"></i>
                            <span>{{ $error }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            <form id="form-login" action="{{ route('action-login') }}" method="POST">
                @csrf
                <div class="field-group">
                    <label for="input-email" class="field-label">Email Pengguna</label>
                    <div class="input-shell">
                        <span class="input-leading-icon"><i class="bi bi-envelope"></i></span>
                        <input
                            type="email"
                            id="input-email"
                            name="email"
                            class="input-control"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="{{ $isDemoMode ? 'contoh: admin@gmail.com' : 'nama@email.com' }}">
                    </div>
                </div>

                <div class="field-group">
                    <label for="input-password" class="field-label">Kata Sandi</label>
                    <div class="input-shell">
                        <span class="input-leading-icon"><i class="bi bi-key"></i></span>
                        <input
                            type="password"
                            id="input-password"
                            name="password"
                            class="input-control"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••">
                        <button
                            type="button"
                            id="btn-toggle-password"
                            class="btn-toggle-pass"
                            aria-label="Tampilkan kata sandi"
                            onclick="togglePassword()">
                            <i class="bi bi-eye" id="toggle-password-icon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" id="btn-submit" class="btn-login-submit">
                    <i class="bi bi-box-arrow-in-right"></i>
                    <span>Masuk ke Dashboard</span>
                </button>
            </form>

            <div class="auth-track-link">
                <span>Pelanggan ingin cek cucian?</span>
                <a href="{{ route('track.index') }}">
                    <span>Lacak Status Cucian</span>
                    <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </section>

        @if ($isDemoMode)
            <!-- Panel Kanan: Akses Cepat Login -->
            <aside class="auth-roles-pane" aria-label="Akses Cepat Login">
                <div>
                    <p class="roles-eyebrow">Akses Cepat Login</p>
                    <p class="roles-subtitle">Klik salah satu role di bawah untuk langsung masuk tanpa mengetik kata sandi.</p>

                    <div class="roles-list">
                        <button
                            type="button"
                            class="role-card role-admin"
                            onclick="quickLogin('admin@gmail.com', '12345678', 'Administrator')">
                            <div class="role-card-left">
                                <span class="role-icon"><i class="bi bi-shield-check"></i></span>
                                <div class="role-meta">
                                    <div class="role-name">Administrator</div>
                                    <div class="role-desc">Full Akses Master Data, Layanan &amp; User</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-right role-arrow"></i>
                        </button>

                        <button
                            type="button"
                            class="role-card role-kasir"
                            onclick="quickLogin('operator@gmail.com', '12345678', 'Operator Kasir')">
                            <div class="role-card-left">
                                <span class="role-icon"><i class="bi bi-cart3"></i></span>
                                <div class="role-meta">
                                    <div class="role-name">Operator Kasir</div>
                                    <div class="role-desc">Input Order Cucian, Pelanggan &amp; Pengambilan</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-right role-arrow"></i>
                        </button>

                        <button
                            type="button"
                            class="role-card role-pimpinan"
                            onclick="quickLogin('pimpinan@gmail.com', '12345678', 'Pimpinan')">
                            <div class="role-card-left">
                                <span class="role-icon"><i class="bi bi-graph-up-arrow"></i></span>
                                <div class="role-meta">
                                    <div class="role-name">Pimpinan (Owner)</div>
                                    <div class="role-desc">Grafik Omset, Laporan Keuangan &amp; Pengeluaran</div>
                                </div>
                            </div>
                            <i class="bi bi-chevron-right role-arrow"></i>
                        </button>
                    </div>
                </div>
            </aside>
        @endif
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @include('sweetalert::alert', ['cdn' => 'https://cdn.jsdelivr.net/npm/sweetalert2@9'])

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('input-password');
            const icon = document.getElementById('toggle-password-icon');
            const toggleBtn = document.getElementById('btn-toggle-password');

            if (!passwordInput || !icon || !toggleBtn) {
                return;
            }

            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            toggleBtn.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        }

        @if ($isDemoMode)
            /**
             * Mengisi form otomatis dan langsung mengirimkan login request.
             */
            function quickLogin(email, password, roleName) {
                const emailInput = document.getElementById('input-email');
                const passwordInput = document.getElementById('input-password');
                const submitBtn = document.getElementById('btn-submit');
                const loginForm = document.getElementById('form-login');

                if (emailInput && passwordInput && loginForm && submitBtn) {
                    emailInput.value = email;
                    passwordInput.value = password;

                    submitBtn.disabled = true;
                    submitBtn.innerHTML = `
                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                        <span>Menghubungkan sbg ${roleName}...</span>
                    `;

                    setTimeout(() => {
                        loginForm.submit();
                    }, 150);
                }
            }
        @endif
    </script>
</body>

</html>
