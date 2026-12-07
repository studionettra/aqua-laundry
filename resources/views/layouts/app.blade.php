<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    @php
        $appStoreName = $storeProfile['store_name'] ?? 'Aqua Laundry';
        $appFaviconUrl = \App\Models\Setting::storeFaviconUrl($storeProfile['store_logo'] ?? null);
    @endphp
    <title>@yield('title', 'Dashboard') - {{ $appStoreName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('template/dist/assets/compiled/css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('template/dist/assets/compiled/css/iconly.css') }}">
    <link rel="stylesheet" href="{{ asset('template/dist/assets/extensions/bootstrap-icons/font/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="shortcut icon" href="{{ $appFaviconUrl }}" type="image/x-icon">
    <link rel="icon" href="{{ $appFaviconUrl }}">

    <style>
        :root {
            --aqua-sidebar-w: 268px;
            --aqua-primary: #095cde;
            --aqua-primary-hover: #074ec0;
            --aqua-bg: #f1f5f9;
            --aqua-surface: #ffffff;
            --aqua-border: #e2e8f0;
            --aqua-ink: #0f172a;
            --aqua-muted: #64748b;
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background-color: var(--aqua-bg);
            color: var(--aqua-ink);
        }

        /* Layout & Main Content */
        #main {
            margin-left: var(--aqua-sidebar-w);
            padding: 1.5rem 2rem 2rem;
            min-height: 100vh;
            transition: margin-left 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @media screen and (max-width: 1199.98px) {
            #main {
                margin-left: 0 !important;
                padding: 1.15rem 1.15rem 1.75rem !important;
            }

            .sidebar-backdrop {
                position: fixed !important;
                inset: 0 !important;
                background: rgba(15, 23, 42, 0.48) !important;
                backdrop-filter: blur(4px) !important;
                -webkit-backdrop-filter: blur(4px) !important;
                z-index: 9998 !important;
            }
        }

        @media screen and (max-width: 575.98px) {
            #main {
                padding: 0.9rem 0.9rem 1.5rem !important;
            }

            .page-heading {
                margin-bottom: 1rem !important;
            }

            .page-heading h3 {
                font-size: 1.25rem !important;
            }

            .card-body {
                padding: 1rem !important;
            }

            .stats-icon {
                width: 2.6rem !important;
                height: 2.6rem !important;
            }

            .stats-icon i {
                font-size: 1.25rem !important;
            }
        }

        .page-heading {
            margin-bottom: 1.25rem;
        }

        .page-heading h3 {
            font-size: 1.4rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--aqua-ink);
            margin: 0;
        }

        /* Card & Surface Consistency */
        .card {
            border: 1px solid var(--aqua-border);
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        /* Mobile Topbar Navigation */
        .mobile-header-bar {
            background: var(--aqua-surface);
            border-radius: 12px;
            padding: 10px 14px;
            border: 1px solid var(--aqua-border);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        .btn-burger-touch {
            width: 38px;
            height: 38px;
            border-radius: 9px;
            background: #f8fafc;
            color: #1e293b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--aqua-border);
            transition: background-color 0.15s ease, color 0.15s ease;
            cursor: pointer;
            padding: 0;
        }

        .btn-burger-touch:hover,
        .btn-burger-touch:active {
            background: #e2e8f0;
            color: var(--aqua-primary);
        }

        /* Unified Table Action Buttons & Responsive Table */
        .table-responsive {
            -webkit-overflow-scrolling: touch;
            scrollbar-width: thin;
        }

        .table-responsive table th,
        .table-responsive table td {
            white-space: nowrap;
        }

        .table-actions {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-action-icon {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            font-size: 0.85rem;
        }

        .btn-action-icon i::before {
            vertical-align: 0;
        }

        /* Perbaikan global Bootstrap Icons terhadap override Mazer app.css (.bi { width: 1rem; height: 1rem; }) */
        .bi {
            width: auto;
            height: auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            vertical-align: -0.125em;
        }

        .bi.d-block {
            display: block !important;
            text-align: center;
        }

        .bi::before,
        [class^="bi-"]::before,
        [class*=" bi-"]::before {
            display: inline-block;
            line-height: 1 !important;
            vertical-align: 0 !important;
        }

        /* Flatpickr UI Date Format (dd-mm-yyyy) */
        .flatpickr-alt-input {
            background-color: #ffffff !important;
            cursor: pointer;
        }

        .flatpickr-day.selected,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange,
        .flatpickr-day.selected:hover,
        .flatpickr-day.startRange:hover,
        .flatpickr-day.endRange:hover {
            background: var(--aqua-primary);
            border-color: var(--aqua-primary);
        }
    </style>
</head>

<body>
    <div id="app">
        <!-- Sidebar Navigation -->
        @include('layouts.inc.sidebar')

        <!-- Main Content Area -->
        <div id="main">
            <!-- Header Navigasi Mobile & Tablet -->
            <header class="mb-3 mb-xl-0">
                <div class="mobile-header-bar d-flex align-items-center justify-content-between d-xl-none">
                    <!-- Tombol Toggle Sidebar & Brand Logo -->
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="burger-btn btn-burger-touch" aria-label="Buka Menu Sidebar">
                            <i class="bi bi-list fs-5"></i>
                        </button>
                        <div class="ms-1 lh-1">
                            <span class="fw-bold text-primary" style="font-size: 1.02rem; letter-spacing: -0.02em;">{{ $appStoreName }}</span>
                            <small class="d-block text-muted" style="font-size: 0.68rem;">Management System</small>
                        </div>
                    </div>

                    <!-- Profil Ringkas di Bar Mobile -->
                    @auth
                        @php
                            $mobileRole = Auth::user()->level->level_name ?? '';
                            $mobileBadgeClass = match ($mobileRole) {
                                'Administrator' => 'background:#e0f2fe;color:#0284c7;',
                                'Operator' => 'background:#d1fae5;color:#059669;',
                                'Pimpinan' => 'background:#fef3c7;color:#b45309;',
                                default => 'background:#f1f5f9;color:#475569;',
                            };
                        @endphp
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge px-2 py-1 rounded-pill fw-semibold" style="font-size: 0.72rem; {{ $mobileBadgeClass }}">
                                {{ $mobileRole }}
                            </span>
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-sm"
                                 style="width: 32px; height: 32px; font-size: 0.85rem; background: linear-gradient(135deg, #095CDE 0%, #0EA5E9 100%);">
                                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                            </div>
                        </div>
                    @endauth
                </div>
            </header>

            <!-- Judul Halaman -->
            <div class="page-heading">
                <h3>@yield('title')</h3>
            </div>

            <!-- Konten Halaman Dinamis -->
            <div class="page-content">
                <div class="row">
                    <div class="col-12">
                        @yield('content')
                    </div>
                </div>
            </div>

            <!-- Footer Aplikasi -->
            <footer class="mt-5 pt-3 border-top text-muted small">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                    <div>
                        <p class="mb-0">&copy; {{ date('Y') }} <strong>{{ $appStoreName }}</strong>. All rights reserved.</p>
                    </div>
                    <div>
                        <p class="mb-0">Sistem Manajemen Kasir &amp; Operasional Laundry</p>
                    </div>
                </div>
            </footer>
        </div>
    </div>

    <!-- Script Vendor & Theme -->
    <script src="{{ asset('template/dist/assets/extensions/perfect-scrollbar/perfect-scrollbar.min.js') }}"></script>
    <script src="{{ asset('template/dist/assets/compiled/js/app.js') }}"></script>
    <script src="{{ asset('template/dist/assets/extensions/apexcharts/apexcharts.min.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.flatpickr !== 'function') {
                return;
            }

            const dateInputs = document.querySelectorAll('.js-date-input');
            const pickersById = new Map();

            dateInputs.forEach(function (input) {
                const minDate = input.getAttribute('data-min-date') || undefined;
                const locale = (window.flatpickr.l10ns && window.flatpickr.l10ns.id) ? 'id' : 'default';

                const instance = window.flatpickr(input, {
                    dateFormat: 'Y-m-d',
                    altInput: true,
                    altFormat: 'd-m-Y',
                    altInputClass: input.className + ' flatpickr-alt-input',
                    allowInput: true,
                    disableMobile: true,
                    locale: locale,
                    minDate: minDate,
                });

                if (instance.altInput) {
                    if (input.hasAttribute('required')) {
                        instance.altInput.required = true;
                    }
                    if (!instance.altInput.getAttribute('placeholder')) {
                        instance.altInput.setAttribute('placeholder', 'dd-mm-yyyy');
                    }

                    const label = input.id ? document.querySelector('label[for="' + input.id + '"]') : null;
                    if (label) {
                        label.addEventListener('click', function (e) {
                            e.preventDefault();
                            instance.altInput.focus();
                        });
                    }
                }

                if (input.id) {
                    pickersById.set(input.id, instance);
                }
            });

            dateInputs.forEach(function (input) {
                const targetSelector = input.getAttribute('data-linked-end');
                if (!targetSelector || !input.id) {
                    return;
                }

                const startPicker = pickersById.get(input.id);
                const endEl = document.querySelector(targetSelector);
                const endPicker = (endEl && endEl.id) ? pickersById.get(endEl.id) : null;

                if (!startPicker || !endPicker) {
                    return;
                }

                const syncEndMinDate = function (selectedDateStr) {
                    if (!selectedDateStr) {
                        return;
                    }
                    endPicker.set('minDate', selectedDateStr);
                    if (endEl.value && endEl.value < selectedDateStr) {
                        endPicker.setDate(selectedDateStr, true);
                    }
                };

                if (input.value) {
                    syncEndMinDate(input.value);
                }

                startPicker.config.onChange.push(function (_selectedDates, dateStr) {
                    syncEndMinDate(dateStr);
                });
            });
        });
    </script>
    @include('sweetalert::alert')
</body>

</html>
