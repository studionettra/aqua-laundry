@php
    $levelName = Auth::user()->level->level_name ?? 'Staff';
    $userName = Auth::user()->name ?? 'User';
    $userInitial = strtoupper(substr($userName, 0, 1));
    $sidebarStoreName = $storeProfile['store_name'] ?? 'Aqua Laundry';
    $sidebarLogoPath = $storeProfile['store_logo'] ?? null;
    $sidebarHasCustomLogo = \App\Models\Setting::hasCustomLogo($sidebarLogoPath);
    $sidebarLogoUrl = \App\Models\Setting::storeLogoUrl($sidebarLogoPath);
@endphp

<div id="sidebar">
    <div class="sidebar-wrapper active d-flex flex-column">
        <!-- Header: Brand Logo & Mobile Close -->
        <div class="aqua-sidebar-header">
            <a href="{{ route('dashboard') }}" class="aqua-brand-link" aria-label="{{ $sidebarStoreName }} Dashboard">
                <span class="aqua-logo-frame {{ $sidebarHasCustomLogo ? 'is-custom-logo' : '' }}">
                    <img src="{{ $sidebarLogoUrl }}" alt="{{ $sidebarStoreName }} Logo">
                </span>
            </a>

            <button type="button" class="sidebar-hide aqua-sidebar-close d-xl-none" aria-label="Tutup Menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- Body: Navigation -->
        <nav class="aqua-sidebar-nav" aria-label="Navigasi Utama">
            <ul class="aqua-nav-list">
                <li class="aqua-nav-item">
                    <a href="{{ route('dashboard') }}" class="aqua-nav-link {{ request()->is('dashboard*') ? 'is-active' : '' }}">
                        <i class="bi bi-grid-fill"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
            </ul>

            @if ($levelName === 'Administrator')
                <div class="aqua-nav-section">
                    <div class="aqua-nav-label">Master Data</div>
                    <ul class="aqua-nav-list">
                        <li class="aqua-nav-item">
                            <a href="{{ route('level.index') }}" class="aqua-nav-link {{ request()->routeIs('level.*') ? 'is-active' : '' }}">
                                <i class="bi bi-layers-half"></i>
                                <span>Level</span>
                            </a>
                        </li>
                        <li class="aqua-nav-item">
                            <a href="{{ route('user.index') }}" class="aqua-nav-link {{ request()->routeIs('user.*') ? 'is-active' : '' }}">
                                <i class="bi bi-person-fill"></i>
                                <span>User</span>
                            </a>
                        </li>
                        <li class="aqua-nav-item">
                            <a href="{{ route('service.index') }}" class="aqua-nav-link {{ request()->routeIs('service.*') ? 'is-active' : '' }}">
                                <i class="bi bi-ui-checks"></i>
                                <span>Jenis Layanan</span>
                            </a>
                        </li>
                        <li class="aqua-nav-item">
                            <a href="{{ route('tax.index') }}" class="aqua-nav-link {{ request()->routeIs('tax.*') ? 'is-active' : '' }}">
                                <i class="bi bi-percent"></i>
                                <span>Pajak</span>
                            </a>
                        </li>
                        <li class="aqua-nav-item">
                            <a href="{{ route('store-profile.index') }}" class="aqua-nav-link {{ request()->routeIs('store-profile.*') ? 'is-active' : '' }}">
                                <i class="bi bi-shop"></i>
                                <span>Profil Toko</span>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif

            @if (in_array($levelName, ['Administrator', 'Operator']))
                <div class="aqua-nav-section">
                    <div class="aqua-nav-label">Transaksi</div>
                    <ul class="aqua-nav-list">
                        <li class="aqua-nav-item">
                            <a href="{{ route('customer.index') }}" class="aqua-nav-link {{ request()->routeIs('customer.*') ? 'is-active' : '' }}">
                                <i class="bi bi-people-fill"></i>
                                <span>Customer</span>
                            </a>
                        </li>
                        <li class="aqua-nav-item">
                            <a href="{{ route('transaction.index') }}" class="aqua-nav-link {{ request()->routeIs('transaction.*') ? 'is-active' : '' }}">
                                <i class="bi bi-cart-plus-fill"></i>
                                <span>Order</span>
                            </a>
                        </li>
                        <li class="aqua-nav-item">
                            <a href="{{ route('pickup.index') }}" class="aqua-nav-link {{ request()->routeIs('pickup.*') ? 'is-active' : '' }}">
                                <i class="bi bi-bag-check-fill"></i>
                                <span>Pengambilan</span>
                            </a>
                        </li>
                        <li class="aqua-nav-item">
                            <a href="{{ route('expense.index') }}" class="aqua-nav-link {{ request()->routeIs('expense.*') ? 'is-active' : '' }}">
                                <i class="bi bi-cash-stack"></i>
                                <span>Pengeluaran</span>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif

            @if (in_array($levelName, ['Administrator', 'Pimpinan']))
                <div class="aqua-nav-section">
                    <div class="aqua-nav-label">Laporan</div>
                    <ul class="aqua-nav-list">
                        <li class="aqua-nav-item">
                            <a href="{{ route('report.index') }}" class="aqua-nav-link {{ request()->routeIs('report.*') ? 'is-active' : '' }}">
                                <i class="bi bi-file-earmark-text-fill"></i>
                                <span>Detail Laporan</span>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif
        </nav>

        <!-- Footer: Flat Account Bar & Logout -->
        @auth
            <div class="aqua-sidebar-footer">
                <div class="aqua-account-bar">
                    <div class="aqua-account-identity">
                        <div class="aqua-account-avatar" aria-hidden="true">{{ $userInitial }}</div>
                        <div class="aqua-account-text">
                            <div class="aqua-account-name" title="{{ $userName }}">{{ $userName }}</div>
                            <div class="aqua-account-role">{{ $levelName }}</div>
                        </div>
                    </div>

                    <form id="sidebar-logout-form" action="{{ route('action-logout') }}" method="POST" class="m-0 flex-shrink-0">
                        @csrf
                        <button
                            type="button"
                            id="btn-sidebar-logout"
                            class="aqua-logout-btn"
                            onclick="openLogoutModal()"
                            title="Keluar Akun"
                            aria-label="Keluar Akun">
                            <i class="bi bi-box-arrow-right"></i>
                        </button>
                    </form>
                </div>
            </div>
        @endauth
    </div>
</div>

<!-- Modal Konfirmasi Keluar -->
<div id="logout-modal-backdrop" class="logout-modal-backdrop">
    <div class="logout-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="logout-modal-title">
        <button type="button" class="logout-modal-close" onclick="closeLogoutModal()" aria-label="Tutup">
            <i class="bi bi-x-lg"></i>
        </button>

        <div class="logout-icon-wrapper">
            <div class="logout-icon-badge">
                <i class="bi bi-box-arrow-right"></i>
            </div>
        </div>

        <div class="text-center mt-3 mb-4">
            <h5 id="logout-modal-title" class="fw-bold text-dark mb-2" style="font-size: 1.15rem; letter-spacing: -0.01em;">
                Konfirmasi Keluar
            </h5>
            <p class="text-muted small mb-0 px-1" style="line-height: 1.5; font-size: 0.86rem;">
                Apakah Anda yakin ingin mengakhiri sesi kerja ini? Pastikan seluruh pencatatan transaksi hari ini telah selesai.
            </p>
        </div>

        <div class="d-flex gap-2">
            <button type="button" id="btn-cancel-logout" class="btn btn-modal-cancel w-50" onclick="closeLogoutModal()">
                Batal
            </button>
            <button type="button" id="btn-confirm-logout" class="btn btn-modal-confirm w-50 d-flex align-items-center justify-content-center gap-2" onclick="submitLogoutForm()">
                <i class="bi bi-box-arrow-right"></i>
                <span>Ya, Keluar</span>
            </button>
        </div>
    </div>
</div>

<style>
    /* Sidebar Shell */
    #sidebar .sidebar-wrapper {
        width: var(--aqua-sidebar-w, 268px) !important;
        height: 100vh;
        height: 100dvh !important;
        max-height: 100dvh !important;
        background: #ffffff;
        border-right: 1px solid #e2e8f0;
        overflow: hidden !important;
        transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1), left 0.28s cubic-bezier(0.16, 1, 0.3, 1) !important;
    }

    #sidebar .ps__rail-x,
    #sidebar .ps__rail-y {
        display: none !important;
    }

    @media screen and (max-width: 1199.98px) {
        #sidebar:not(.active) .sidebar-wrapper {
            left: -300px !important;
            transform: translateX(-105%) !important;
            visibility: hidden !important;
            pointer-events: none !important;
            box-shadow: none !important;
        }

        #sidebar.active .sidebar-wrapper {
            left: 0 !important;
            transform: translateX(0) !important;
            visibility: visible !important;
            pointer-events: auto !important;
            width: 268px !important;
            max-width: 84vw !important;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18) !important;
            z-index: 99999 !important;
        }
    }

    @media screen and (min-width: 1200px) {
        #sidebar .sidebar-wrapper,
        #sidebar.active .sidebar-wrapper {
            left: 0 !important;
            transform: none !important;
            visibility: visible !important;
            pointer-events: auto !important;
            width: var(--aqua-sidebar-w, 268px) !important;
            z-index: 10 !important;
        }
    }

    /* Header Brand: sejajar dengan tepi kiri item menu */
    .aqua-sidebar-header {
        flex-shrink: 0;
        padding: 12px 16px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .aqua-brand-link {
        display: inline-flex;
        align-items: center;
        text-decoration: none;
        min-width: 0;
    }

    .aqua-logo-frame {
        height: 42px;
        display: flex;
        align-items: center;
        overflow: hidden;
    }

    .aqua-logo-frame img {
        height: 92px !important;
        width: auto !important;
        margin-left: -12px;
        display: block;
        object-fit: contain;
    }

    .aqua-logo-frame.is-custom-logo {
        height: 44px;
    }

    .aqua-logo-frame.is-custom-logo img {
        height: auto !important;
        max-height: 42px !important;
        max-width: 196px !important;
        width: auto !important;
        margin-left: 0;
    }

    .aqua-sidebar-close {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #475569;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .aqua-sidebar-close:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    /* Navigation Area: ritme vertikal rapat & rapi */
    .aqua-sidebar-nav {
        flex: 1 1 auto;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 12px 12px 14px;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .aqua-sidebar-nav::-webkit-scrollbar {
        width: 4px;
    }

    .aqua-sidebar-nav::-webkit-scrollbar-track {
        background: transparent;
    }

    .aqua-sidebar-nav::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }

    .aqua-nav-section {
        margin-top: 12px;
    }

    .aqua-nav-label {
        padding: 4px 10px 5px;
        font-size: 0.67rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #94a3b8;
    }

    .aqua-nav-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .aqua-nav-item {
        margin: 0;
        padding: 0;
    }

    .aqua-nav-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 7px 10px;
        border-radius: 8px;
        font-size: 0.845rem;
        font-weight: 500;
        line-height: 1.35;
        color: #475569;
        text-decoration: none;
        transition: background-color 0.14s ease, color 0.14s ease;
    }

    .aqua-nav-link i {
        width: 18px;
        height: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        line-height: 1;
        color: #64748b;
        flex-shrink: 0;
        transition: color 0.14s ease;
    }

    .aqua-nav-link i::before {
        vertical-align: 0;
    }

    .aqua-nav-link:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }

    .aqua-nav-link:hover i {
        color: #095cde;
    }

    .aqua-nav-link.is-active {
        background-color: #eff6ff;
        color: #095cde;
        font-weight: 600;
    }

    .aqua-nav-link.is-active i {
        color: #095cde;
    }

    .aqua-nav-link:focus-visible,
    .aqua-logout-btn:focus-visible,
    .aqua-sidebar-close:focus-visible {
        outline: 2px solid #095cde;
        outline-offset: 2px;
    }

    /* Footer Account Bar: satu baris datar, tanpa kotak bertumpuk */
    .aqua-sidebar-footer {
        flex-shrink: 0;
        padding: 10px 12px;
        background: #ffffff;
        border-top: 1px solid #e2e8f0;
    }

    .aqua-account-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 4px 2px;
    }

    .aqua-account-identity {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .aqua-account-avatar {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: #0f172a;
        color: #ffffff;
        font-weight: 700;
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .aqua-account-text {
        min-width: 0;
        line-height: 1.25;
    }

    .aqua-account-name {
        font-size: 0.825rem;
        font-weight: 600;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .aqua-account-role {
        font-size: 0.72rem;
        font-weight: 500;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .aqua-logout-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #64748b;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .aqua-logout-btn i::before {
        vertical-align: 0;
    }

    .aqua-logout-btn:hover {
        background-color: #fef2f2;
        border-color: #fecaca;
        color: #dc2626;
    }

    .aqua-logout-btn:active {
        background-color: #fee2e2;
    }

    /* Modal Konfirmasi Keluar */
    .logout-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
        z-index: 999999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.22s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.22s ease;
    }

    .logout-modal-backdrop.active {
        opacity: 1;
        visibility: visible;
    }

    .logout-modal-dialog {
        background: #ffffff;
        width: 100%;
        max-width: 390px;
        border-radius: 20px;
        padding: 26px 24px 22px;
        box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25), 0 0 0 1px rgba(226, 232, 240, 0.9);
        position: relative;
        transform: scale(0.92) translateY(8px);
        transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .logout-modal-backdrop.active .logout-modal-dialog {
        transform: scale(1) translateY(0);
    }

    .logout-modal-close {
        position: absolute;
        top: 14px;
        right: 14px;
        background: transparent;
        border: none;
        color: #94a3b8;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-size: 0.85rem;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .logout-modal-close:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    .logout-icon-wrapper {
        display: flex;
        justify-content: center;
    }

    .logout-icon-badge {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #dc2626;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        line-height: 1;
    }

    .logout-icon-badge i {
        width: auto !important;
        height: auto !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        vertical-align: 0 !important;
    }

    .btn-modal-cancel {
        background: #f8fafc;
        color: #475569;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 16px;
        font-weight: 600;
        font-size: 0.875rem;
    }

    .btn-modal-cancel:hover {
        background: #e2e8f0;
        color: #1e293b;
        border-color: #cbd5e1;
    }

    .btn-modal-confirm {
        background: #dc2626;
        color: #ffffff;
        border: 1px solid #dc2626;
        border-radius: 10px;
        padding: 10px 16px;
        font-weight: 600;
        font-size: 0.875rem;
    }

    .btn-modal-confirm:hover {
        background: #b91c1c;
        border-color: #b91c1c;
    }
</style>

<script>
    function openLogoutModal() {
        const modal = document.getElementById('logout-modal-backdrop');
        if (modal) {
            modal.classList.add('active');
            setTimeout(() => {
                const cancelBtn = document.getElementById('btn-cancel-logout');
                if (cancelBtn) cancelBtn.focus();
            }, 80);
            document.body.style.overflow = 'hidden';
        }
    }

    function closeLogoutModal() {
        const modal = document.getElementById('logout-modal-backdrop');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    function submitLogoutForm() {
        const confirmBtn = document.getElementById('btn-confirm-logout');
        const logoutForm = document.getElementById('sidebar-logout-form');

        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = `
                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                <span>Keluar...</span>
            `;
        }

        if (logoutForm) {
            logoutForm.submit();
        }
    }

    document.addEventListener('click', function (e) {
        const modal = document.getElementById('logout-modal-backdrop');
        if (e.target === modal) {
            closeLogoutModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('logout-modal-backdrop');
            if (modal && modal.classList.contains('active')) {
                closeLogoutModal();
            }
        }
    });

    if (window.innerWidth >= 1200) {
        document.getElementById('sidebar')?.classList.add('active', 'sidebar-desktop');
    } else {
        document.getElementById('sidebar')?.classList.remove('active', 'sidebar-desktop');
    }
</script>
