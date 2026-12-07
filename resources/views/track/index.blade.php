<!DOCTYPE html>
<html lang="id" data-type="service">

<head>
    @php
        $store = $storeProfile ?? \App\Models\Setting::defaultStoreProfile();
        $storeName = $store['store_name'] ?? 'Aqua Laundry';
        $storeAddress = $store['store_address'] ?? '';
        $storePhone = $store['store_phone'] ?? '';
        $storeLogoPath = $store['store_logo'] ?? null;
        $hasCustomLogo = \App\Models\Setting::hasCustomLogo($storeLogoPath);
        $storeLogoUrl = \App\Models\Setting::storeLogoUrl($storeLogoPath);
        $storeFaviconUrl = \App\Models\Setting::storeFaviconUrl($storeLogoPath);

        $digitsOnlyPhone = preg_replace('/[^0-9]/', '', $storePhone) ?? '';
        if (str_starts_with($digitsOnlyPhone, '0')) {
            $digitsOnlyPhone = '62'.substr($digitsOnlyPhone, 1);
        }
        $storeWhatsappUrl = $digitsOnlyPhone !== '' ? 'https://wa.me/'.$digitsOnlyPhone : null;
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="page-type" content="service">
    <meta name="site-kind" content="other">
    <title>Lacak Status Cucian - {{ $storeName }}</title>
    <link rel="shortcut icon" href="{{ $storeFaviconUrl }}" type="image/x-icon">
    <link rel="icon" href="{{ $storeFaviconUrl }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('template/dist/assets/extensions/bootstrap-icons/font/bootstrap-icons.css') }}">

    <style>
        :root {
            --track-bg: #f1f5f9;
            --track-surface: #ffffff;
            --track-subtle: #f8fafc;
            --track-border: #e2e8f0;
            --track-border-strong: #cbd5e1;
            --track-ink: #0f172a;
            --track-ink-2: #334155;
            --track-muted: #64748b;
            --track-brand: #095cde;
            --track-brand-hover: #074ec0;
            --track-brand-soft: #eff6ff;
            --track-brand-ring: rgba(9, 92, 222, 0.14);
            --track-emerald: #059669;
            --track-emerald-soft: #ecfdf5;
            --track-emerald-border: #a7f3d0;
            --track-amber: #b45309;
            --track-amber-soft: #fffbeb;
            --track-amber-border: #fde68a;
            --track-danger: #dc2626;
            --track-danger-soft: #fef2f2;
            --track-danger-border: #fecaca;
            --track-radius: 14px;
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
            background-color: var(--track-bg);
            color: var(--track-ink);
            display: flex;
            flex-direction: column;
            -webkit-font-smoothing: antialiased;
        }

        .track-wrap {
            width: 100%;
            max-width: 880px;
            margin: 0 auto;
            padding: 1.5rem 1.25rem 2.5rem;
            flex: 1 0 auto;
        }

        /* Header bar — centered brand logo only */
        .track-topbar {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.35rem;
        }

        .track-brand {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }

        .track-brand-logo {
            height: 52px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .track-brand-logo img {
            height: 104px;
            width: auto;
            display: block;
            object-fit: contain;
        }

        .track-brand-logo.is-custom-logo {
            height: 52px;
        }

        .track-brand-logo.is-custom-logo img {
            height: auto;
            max-height: 50px;
            max-width: 220px;
        }

        /* Surfaces (max 2 boxes deep) */
        .track-card {
            background: var(--track-surface);
            border: 1px solid var(--track-border);
            border-radius: var(--track-radius);
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        .track-search-card {
            padding: 1.75rem;
            margin-bottom: 1.25rem;
        }

        .track-heading {
            font-size: 1.6rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            color: var(--track-ink);
            margin: 0 0 0.35rem;
        }

        .track-subtitle {
            font-size: 0.92rem;
            color: var(--track-muted);
            margin: 0 0 1.25rem;
            line-height: 1.5;
        }

        .track-form-row {
            display: flex;
            gap: 0.65rem;
            align-items: stretch;
        }

        .track-input-wrap {
            position: relative;
            flex: 1 1 auto;
            display: flex;
            align-items: center;
        }

        .track-input-icon {
            position: absolute;
            left: 14px;
            color: var(--track-muted);
            pointer-events: none;
            display: inline-flex;
            font-size: 1rem;
        }

        .track-input {
            width: 100%;
            min-height: 48px;
            padding: 0.7rem 2.5rem 0.7rem 2.6rem;
            border: 1px solid var(--track-border-strong);
            border-radius: 10px;
            font-size: 0.96rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: var(--track-ink);
            background: var(--track-surface);
            outline: none;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .track-input::placeholder {
            text-transform: none;
            font-weight: 400;
            letter-spacing: 0;
            color: #94a3b8;
        }

        .track-input:focus {
            border-color: var(--track-brand);
            box-shadow: 0 0 0 4px var(--track-brand-ring);
        }

        .btn-clear-input {
            position: absolute;
            right: 10px;
            border: 0;
            background: transparent;
            color: var(--track-muted);
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .btn-clear-input:hover {
            background: var(--track-bg);
            color: var(--track-ink);
        }

        .btn-track-submit {
            min-height: 48px;
            padding: 0 1.35rem;
            border: 0;
            border-radius: 10px;
            background: var(--track-brand);
            color: #ffffff;
            font-size: 0.94rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            white-space: nowrap;
            cursor: pointer;
            transition: transform 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
        }

        .btn-track-submit:hover:not(:disabled) {
            background: var(--track-brand-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(9, 92, 222, 0.22);
        }

        .btn-track-submit:active:not(:disabled) {
            transform: translateY(0);
        }

        .btn-track-submit:disabled {
            opacity: 0.72;
            cursor: not-allowed;
        }

        /* Result Card */
        .track-result-card {
            padding: 1.75rem;
        }

        .result-header {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--track-border);
        }

        .result-code-eyebrow {
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--track-muted);
            margin-bottom: 0.25rem;
        }

        .result-order-code {
            font-size: 1.3rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--track-ink);
            margin: 0;
        }

        .result-customer {
            font-size: 0.88rem;
            color: var(--track-ink-2);
            margin-top: 0.25rem;
            font-weight: 500;
        }

        .status-badges {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }

        .pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.4rem 0.78rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            border: 1px solid transparent;
        }

        .pill-status-primary {
            background: var(--track-brand-soft);
            color: var(--track-brand);
            border-color: #bfdbfe;
        }

        .pill-paid {
            background: var(--track-emerald-soft);
            color: var(--track-emerald);
            border-color: var(--track-emerald-border);
        }

        .pill-unpaid {
            background: var(--track-amber-soft);
            color: var(--track-amber);
            border-color: var(--track-amber-border);
        }

        /* Ready callout */
        .ready-callout {
            margin-top: 1.25rem;
            padding: 0.95rem 1.1rem;
            border-radius: 12px;
            background: var(--track-emerald-soft);
            border: 1px solid var(--track-emerald-border);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem;
        }

        .ready-callout-body {
            display: flex;
            align-items: flex-start;
            gap: 0.7rem;
            color: #065f46;
            font-size: 0.88rem;
            line-height: 1.45;
        }

        .ready-callout-body i {
            font-size: 1.15rem;
            color: var(--track-emerald);
            margin-top: 0.05rem;
        }

        .btn-callout-wa {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.48rem 0.88rem;
            border-radius: 9px;
            background: #16a34a;
            color: #ffffff;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            transition: transform 0.15s ease, background-color 0.15s ease;
        }

        .btn-callout-wa:hover {
            transform: translateY(-1px);
            background: #15803d;
            color: #ffffff;
        }

        /* 5-Step Progress Tracker */
        .stepper-section {
            padding: 1.5rem 0;
            border-bottom: 1px solid var(--track-border);
        }

        .section-label {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--track-muted);
            margin: 0 0 1rem;
        }

        .stepper-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.5rem;
            position: relative;
        }

        .step-item {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .step-item:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 17px;
            left: calc(50% + 20px);
            right: calc(-50% + 20px);
            height: 2px;
            background: var(--track-border);
            z-index: 0;
        }

        .step-item.is-reached:not(:last-child)::after {
            background: var(--track-brand);
        }

        .step-dot {
            width: 36px;
            height: 36px;
            border-radius: 999px;
            border: 2px solid var(--track-border-strong);
            background: var(--track-surface);
            color: var(--track-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            font-weight: 700;
            position: relative;
            z-index: 1;
            transition: border-color 0.15s ease, background-color 0.15s ease, color 0.15s ease;
        }

        .step-item.is-reached .step-dot {
            border-color: var(--track-brand);
            background: var(--track-brand);
            color: #ffffff;
        }

        .step-item.is-current .step-dot {
            box-shadow: 0 0 0 5px var(--track-brand-ring);
        }

        .step-title {
            margin-top: 0.55rem;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--track-muted);
        }

        .step-item.is-reached .step-title {
            color: var(--track-ink);
            font-weight: 700;
        }

        .step-item.is-current .step-title {
            color: var(--track-brand);
        }

        /* Dates metadata strip */
        .dates-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.9rem;
            padding: 1.25rem 0;
            border-bottom: 1px solid var(--track-border);
        }

        .date-box {
            padding: 0.8rem 0.95rem;
            border-radius: 10px;
            background: var(--track-subtle);
            border: 1px solid var(--track-border);
        }

        .date-box-label {
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--track-muted);
            margin-bottom: 0.2rem;
        }

        .date-box-value {
            font-size: 0.94rem;
            font-weight: 700;
            color: var(--track-ink);
        }

        /* Items table & summary */
        .items-section {
            padding-top: 1.25rem;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }

        .items-table th {
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--track-muted);
            padding: 0.65rem 0.5rem;
            border-bottom: 1px solid var(--track-border);
        }

        .items-table td {
            padding: 0.8rem 0.5rem;
            font-size: 0.9rem;
            color: var(--track-ink-2);
            border-bottom: 1px solid var(--track-border);
        }

        .items-table td:first-child {
            font-weight: 600;
            color: var(--track-ink);
        }

        .summary-list {
            max-width: 340px;
            margin-left: auto;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }

        .summary-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.88rem;
            color: var(--track-ink-2);
        }

        .summary-row.is-total {
            margin-top: 0.3rem;
            padding-top: 0.6rem;
            border-top: 1px solid var(--track-border);
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--track-ink);
        }

        /* Empty & Error cards */
        .state-card {
            padding: 2rem 1.5rem;
            text-align: center;
        }

        .state-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 0.75rem;
        }

        .state-icon.is-muted {
            background: var(--track-subtle);
            color: var(--track-brand);
            border: 1px solid var(--track-border);
        }

        .state-icon.is-error {
            background: var(--track-danger-soft);
            color: var(--track-danger);
            border: 1px solid var(--track-danger-border);
        }

        .state-title {
            font-size: 1.02rem;
            font-weight: 700;
            color: var(--track-ink);
            margin: 0 0 0.3rem;
        }

        .state-desc {
            font-size: 0.88rem;
            color: var(--track-muted);
            margin: 0 auto;
            max-width: 460px;
            line-height: 1.5;
        }

        /* Footer — equal edges & structured contact */
        .track-footer {
            width: 100%;
            max-width: 880px;
            margin: 0 auto;
            padding: 0 1.25rem 2rem;
        }

        .track-footer-inner {
            padding-top: 1.15rem;
            border-top: 1px solid var(--track-border);
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: start;
            gap: 0.75rem 1.5rem;
        }

        .track-footer-name {
            font-size: 0.84rem;
            font-weight: 700;
            color: var(--track-ink-2);
            margin-bottom: 0.2rem;
        }

        .track-footer-address {
            font-size: 0.8rem;
            color: var(--track-muted);
            line-height: 1.55;
            max-width: 580px;
        }

        .track-footer-contact {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.42rem 0.8rem;
            border-radius: 9px;
            background: var(--track-surface);
            border: 1px solid var(--track-border);
            color: var(--track-ink-2);
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
            text-decoration: none;
            transition: transform 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }

        a.track-footer-contact:hover {
            transform: translateY(-1px);
            border-color: var(--track-border-strong);
            color: var(--track-brand);
        }

        /* Responsive at 768px and 390px */
        @media (max-width: 767.98px) {
            .track-wrap {
                padding: 1.1rem 0.95rem 1.5rem;
            }

            .track-search-card,
            .track-result-card {
                padding: 1.25rem;
            }

            .track-heading {
                font-size: 1.35rem;
            }

            .track-form-row {
                flex-direction: column;
            }

            .btn-track-submit {
                width: 100%;
            }

            /* Vertical stepper on tablet/mobile */
            .stepper-grid {
                grid-template-columns: 1fr;
                gap: 0.85rem;
            }

            .step-item {
                flex-direction: row;
                align-items: center;
                text-align: left;
                gap: 0.85rem;
            }

            .step-item:not(:last-child)::after {
                top: 36px;
                bottom: -14px;
                left: 17px;
                right: auto;
                width: 2px;
                height: auto;
            }

            .step-title {
                margin-top: 0;
                font-size: 0.88rem;
            }

            .dates-grid {
                grid-template-columns: 1fr;
            }

            .summary-list {
                max-width: 100%;
            }

            .track-footer {
                padding: 0 0.95rem 1.75rem;
            }

            .track-footer-inner {
                grid-template-columns: 1fr;
                gap: 0.75rem;
            }

            .track-footer-contact {
                justify-self: start;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .track-input,
            .btn-track-submit,
            .btn-callout-wa,
            .track-footer-contact {
                transition: none;
            }

            .btn-track-submit:hover:not(:disabled),
            .btn-callout-wa:hover,
            a.track-footer-contact:hover {
                transform: none;
            }
        }
    </style>
</head>

<body>
    <div class="track-wrap">
        <header class="track-topbar">
            <a href="{{ route('track.index') }}" class="track-brand" aria-label="{{ $storeName }}">
                <span class="track-brand-logo {{ $hasCustomLogo ? 'is-custom-logo' : '' }}">
                    <img src="{{ $storeLogoUrl }}" alt="Logo {{ $storeName }}">
                </span>
            </a>
        </header>

        <main>
            <section class="track-card track-search-card" aria-labelledby="track-heading">
                <h1 id="track-heading" class="track-heading">Lacak Status Cucian</h1>
                <p class="track-subtitle">Masukkan kode nota order Anda untuk memantau proses cuci hingga siap diambil.</p>

                <form id="track-search-form" action="{{ route('track.index') }}" method="GET" novalidate>
                    <div class="track-form-row">
                        <div class="track-input-wrap">
                            <span class="track-input-icon"><i class="bi bi-search"></i></span>
                            <input
                                type="text"
                                id="track-code-input"
                                name="code"
                                class="track-input"
                                value="{{ $searchCode }}"
                                maxlength="50"
                                autocomplete="off"
                                spellcheck="false"
                                placeholder="Contoh: LAUNDRY-20261207-0093"
                                aria-label="Kode Order Laundry">
                            <button
                                type="button"
                                id="btn-clear-code"
                                class="btn-clear-input {{ $searchCode === '' ? 'd-none' : '' }}"
                                aria-label="Bersihkan kode order">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        <button type="submit" id="track-submit-btn" class="btn-track-submit">
                            <i class="bi bi-search"></i>
                            <span>Cek Pesanan</span>
                        </button>
                    </div>
                </form>
            </section>

            <section id="track-result-region" aria-live="polite">
                @php
                    $hasOrder = is_array($orderData);
                    $statusCode = (int) ($orderData['status']['code'] ?? 0);
                    $isPaid = (bool) ($orderData['payment']['is_paid'] ?? false);
                    $paymentMethod = $orderData['payment']['method'] ?? null;
                    $taxAmount = (int) ($orderData['summary']['tax_amount'] ?? 0);
                    $taxPercentage = (int) ($orderData['summary']['tax_percentage'] ?? 0);
                    $itemsSubtotal = (int) ($orderData['summary']['subtotal'] ?? 0);
                    $grandTotal = (int) ($orderData['summary']['total'] ?? 0);
                @endphp

                <div id="track-result-card" class="track-card track-result-card {{ $hasOrder ? '' : 'd-none' }}">
                    <div class="result-header">
                        <div>
                            <div class="result-code-eyebrow">Kode Order</div>
                            <h2 id="res-order-code" class="result-order-code">{{ $orderData['order_code'] ?? '' }}</h2>
                            <div id="res-customer" class="result-customer">
                                Atas nama: <strong id="res-customer-name">{{ $orderData['customer_name_masked'] ?? '' }}</strong>
                            </div>
                        </div>

                        <div class="status-badges">
                            <span id="res-status-badge" class="pill-badge pill-status-primary">
                                <i class="bi bi-arrow-repeat"></i>
                                <span id="res-status-label">{{ $orderData['status']['label'] ?? '' }}</span>
                            </span>
                            <span id="res-payment-badge" class="pill-badge {{ $isPaid ? 'pill-paid' : 'pill-unpaid' }}">
                                <i class="bi {{ $isPaid ? 'bi-check-circle-fill' : 'bi-clock-history' }}"></i>
                                <span id="res-payment-label">
                                    {{ $orderData['payment']['status_label'] ?? 'Belum Lunas' }}{{ $isPaid && $paymentMethod ? ' · '.$paymentMethod : '' }}
                                </span>
                            </span>
                        </div>
                    </div>

                    <div id="res-ready-callout" class="ready-callout {{ $hasOrder && $statusCode === 3 ? '' : 'd-none' }}">
                        <div class="ready-callout-body">
                            <i class="bi bi-bag-check-fill"></i>
                            <div>
                                <strong>Cucian Anda sudah selesai dan siap diambil!</strong><br>
                                <span>Silakan ambil di {{ $storeAddress ?: $storeName }}.</span>
                            </div>
                        </div>
                        @if ($storeWhatsappUrl)
                            <a href="{{ $storeWhatsappUrl }}" target="_blank" rel="noopener" class="btn-callout-wa">
                                <i class="bi bi-whatsapp"></i>
                                <span>Hubungi Outlet</span>
                            </a>
                        @endif
                    </div>

                    <div class="stepper-section">
                        <p class="section-label">Progres Pengerjaan</p>
                        <div id="res-timeline" class="stepper-grid">
                            @if ($hasOrder)
                                @foreach ($orderData['timeline'] as $step)
                                    <div class="step-item {{ $step['reached'] ? 'is-reached' : '' }} {{ $step['current'] ? 'is-current' : '' }}">
                                        <span class="step-dot">
                                            @if ($step['reached'])
                                                <i class="bi bi-check-lg"></i>
                                            @else
                                                {{ $step['code'] + 1 }}
                                            @endif
                                        </span>
                                        <span class="step-title">{{ $step['label'] }}</span>
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </div>

                    <div class="dates-grid">
                        <div class="date-box">
                            <div class="date-box-label">Tanggal Masuk</div>
                            <div id="res-date-in" class="date-box-value">{{ $orderData['dates']['order_date_formatted'] ?? '-' }}</div>
                        </div>
                        <div class="date-box">
                            <div class="date-box-label">Estimasi Selesai</div>
                            <div id="res-date-est" class="date-box-value">{{ $orderData['dates']['estimated_finish_date_formatted'] ?? '-' }}</div>
                        </div>
                        <div class="date-box">
                            <div class="date-box-label">Tanggal Diambil</div>
                            <div id="res-date-pickup" class="date-box-value">{{ $orderData['dates']['pickup_date_formatted'] ?? '-' }}</div>
                        </div>
                    </div>

                    <div class="items-section">
                        <p class="section-label">Rincian Layanan &amp; Tagihan</p>
                        <div class="table-responsive">
                            <table class="items-table">
                                <thead>
                                    <tr>
                                        <th>Layanan</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody id="res-items-body">
                                    @if ($hasOrder)
                                        @foreach ($orderData['items'] as $item)
                                            <tr>
                                                <td>{{ $item['service_name'] }}</td>
                                                <td class="text-center">{{ rtrim(rtrim(number_format((float) $item['qty'], 2, '.', ''), '0'), '.') }}</td>
                                                <td class="text-end">Rp {{ number_format((int) $item['subtotal'], 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        <div class="summary-list">
                            <div id="res-subtotal-row" class="summary-row {{ $taxAmount > 0 ? '' : 'd-none' }}">
                                <span>Subtotal Layanan</span>
                                <span id="res-subtotal">Rp {{ number_format($itemsSubtotal, 0, ',', '.') }}</span>
                            </div>
                            <div id="res-tax-row" class="summary-row {{ $taxAmount > 0 ? '' : 'd-none' }}">
                                <span id="res-tax-label">Pajak ({{ $taxPercentage }}%)</span>
                                <span id="res-tax-amount">Rp {{ number_format($taxAmount, 0, ',', '.') }}</span>
                            </div>
                            <div class="summary-row is-total">
                                <span>Total Tagihan</span>
                                <span id="res-total">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="track-error-card" class="track-card state-card {{ $notFound ? '' : 'd-none' }}">
                    <div class="state-icon is-error">
                        <i class="bi bi-exclamation-circle"></i>
                    </div>
                    <h2 id="track-error-title" class="state-title">Pesanan Tidak Ditemukan</h2>
                    <p id="track-error-desc" class="state-desc">
                        Kode order <strong>{{ $searchCode }}</strong> tidak ditemukan. Periksa kembali kode pada nota atau pesan WhatsApp Anda.
                    </p>
                </div>

                <div id="track-empty-card" class="track-card state-card {{ ! $hasOrder && ! $notFound ? '' : 'd-none' }}">
                    <div class="state-icon is-muted">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <h2 class="state-title">Siap Melacak Pesanan Anda</h2>
                    <p class="state-desc">
                        Kode order tercantum di bagian atas struk nota atau pada pesan WhatsApp konfirmasi dari {{ $storeName }}.
                    </p>
                </div>
            </section>
        </main>
    </div>

    <footer class="track-footer">
        <div class="track-footer-inner">
            <div>
                <div class="track-footer-name">{{ $storeName }}</div>
                @if ($storeAddress !== '')
                    <div class="track-footer-address">{{ $storeAddress }}</div>
                @endif
            </div>

            @if ($storePhone !== '')
                @if ($storeWhatsappUrl)
                    <a href="{{ $storeWhatsappUrl }}" target="_blank" rel="noopener" class="track-footer-contact">
                        <i class="bi bi-whatsapp"></i>
                        <span>Telp/WA: {{ $storePhone }}</span>
                    </a>
                @else
                    <span class="track-footer-contact">
                        <i class="bi bi-telephone"></i>
                        <span>Telp/WA: {{ $storePhone }}</span>
                    </span>
                @endif
            @endif
        </div>
    </footer>

    <script>
        (function () {
            const form = document.getElementById('track-search-form');
            const input = document.getElementById('track-code-input');
            const clearBtn = document.getElementById('btn-clear-code');
            const submitBtn = document.getElementById('track-submit-btn');

            const resultCard = document.getElementById('track-result-card');
            const errorCard = document.getElementById('track-error-card');
            const emptyCard = document.getElementById('track-empty-card');

            const errorTitle = document.getElementById('track-error-title');
            const errorDesc = document.getElementById('track-error-desc');

            const apiUrlTemplate = @json(route('api.v1.orders.track', ['order_code' => '__CODE__']));
            const trackBaseUrl = @json(route('track.index'));

            const formatRupiah = (amount) => 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
            const formatQty = (qty) => Number(qty || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });

            const toggleClearButton = () => {
                if (!clearBtn || !input) return;
                clearBtn.classList.toggle('d-none', input.value.trim() === '');
            };

            const setLoading = (isLoading) => {
                if (!submitBtn) return;
                submitBtn.disabled = isLoading;
                submitBtn.replaceChildren();

                const icon = document.createElement('i');
                icon.className = isLoading ? 'bi bi-hourglass-split' : 'bi bi-search';

                const label = document.createElement('span');
                label.textContent = isLoading ? 'Mencari...' : 'Cek Pesanan';

                submitBtn.append(icon, label);
            };

            const showState = (mode) => {
                resultCard.classList.toggle('d-none', mode !== 'result');
                errorCard.classList.toggle('d-none', mode !== 'error');
                emptyCard.classList.toggle('d-none', mode !== 'empty');
            };

            const renderError = (title, message) => {
                errorTitle.textContent = title;
                errorDesc.textContent = message;
                showState('error');
            };

            const renderOrder = (data) => {
                document.getElementById('res-order-code').textContent = data.order_code || '-';
                document.getElementById('res-customer-name').textContent = data.customer_name_masked || 'Pelanggan';
                document.getElementById('res-status-label').textContent = data.status?.label || '-';

                const isPaid = Boolean(data.payment?.is_paid);
                const paymentBadge = document.getElementById('res-payment-badge');
                const paymentLabel = document.getElementById('res-payment-label');
                const paymentMethod = data.payment?.method;

                paymentBadge.className = 'pill-badge ' + (isPaid ? 'pill-paid' : 'pill-unpaid');
                const paymentIcon = paymentBadge.querySelector('i');
                if (paymentIcon) {
                    paymentIcon.className = 'bi ' + (isPaid ? 'bi-check-circle-fill' : 'bi-clock-history');
                }
                paymentLabel.textContent = (data.payment?.status_label || 'Belum Lunas') + (isPaid && paymentMethod ? ' · ' + paymentMethod : '');

                const readyCallout = document.getElementById('res-ready-callout');
                readyCallout.classList.toggle('d-none', Number(data.status?.code) !== 3);

                const timelineEl = document.getElementById('res-timeline');
                timelineEl.replaceChildren();
                (data.timeline || []).forEach((step) => {
                    const item = document.createElement('div');
                    item.className = 'step-item' + (step.reached ? ' is-reached' : '') + (step.current ? ' is-current' : '');

                    const dot = document.createElement('span');
                    dot.className = 'step-dot';
                    if (step.reached) {
                        const check = document.createElement('i');
                        check.className = 'bi bi-check-lg';
                        dot.appendChild(check);
                    } else {
                        dot.textContent = String(Number(step.code) + 1);
                    }

                    const title = document.createElement('span');
                    title.className = 'step-title';
                    title.textContent = step.label;

                    item.append(dot, title);
                    timelineEl.appendChild(item);
                });

                document.getElementById('res-date-in').textContent = data.dates?.order_date_formatted || '-';
                document.getElementById('res-date-est').textContent = data.dates?.estimated_finish_date_formatted || '-';
                document.getElementById('res-date-pickup').textContent = data.dates?.pickup_date_formatted || '-';

                const itemsBody = document.getElementById('res-items-body');
                itemsBody.replaceChildren();
                (data.items || []).forEach((item) => {
                    const tr = document.createElement('tr');

                    const tdName = document.createElement('td');
                    tdName.textContent = item.service_name || 'Layanan Laundry';

                    const tdQty = document.createElement('td');
                    tdQty.className = 'text-center';
                    tdQty.textContent = formatQty(item.qty);

                    const tdSubtotal = document.createElement('td');
                    tdSubtotal.className = 'text-end';
                    tdSubtotal.textContent = formatRupiah(item.subtotal);

                    tr.append(tdName, tdQty, tdSubtotal);
                    itemsBody.appendChild(tr);
                });

                const taxAmount = Number(data.summary?.tax_amount || 0);
                const taxPct = Number(data.summary?.tax_percentage || 0);

                document.getElementById('res-subtotal-row').classList.toggle('d-none', taxAmount <= 0);
                document.getElementById('res-tax-row').classList.toggle('d-none', taxAmount <= 0);
                document.getElementById('res-subtotal').textContent = formatRupiah(data.summary?.subtotal || 0);
                document.getElementById('res-tax-label').textContent = 'Pajak (' + taxPct + '%)';
                document.getElementById('res-tax-amount').textContent = formatRupiah(taxAmount);
                document.getElementById('res-total').textContent = formatRupiah(data.summary?.total || 0);

                showState('result');
            };

            const lookupOrder = async (rawCode) => {
                const code = (rawCode || '').trim().toUpperCase();
                input.value = code;
                toggleClearButton();

                if (!code) {
                    window.history.replaceState({}, '', trackBaseUrl);
                    showState('empty');
                    return;
                }

                window.history.replaceState({}, '', trackBaseUrl + '?code=' + encodeURIComponent(code));

                if (!/^[A-Za-z0-9\-_]{3,50}$/.test(code)) {
                    renderError('Format Kode Tidak Valid', 'Kode order hanya boleh berisi huruf, angka, tanda hubung (-), atau underscore (_).');
                    return;
                }

                setLoading(true);
                try {
                    const endpoint = apiUrlTemplate.replace('__CODE__', encodeURIComponent(code));
                    const response = await fetch(endpoint, {
                        headers: {
                            'Accept': 'application/json',
                        },
                    });

                    if (response.status === 404) {
                        renderError('Pesanan Tidak Ditemukan', 'Kode order "' + code + '" tidak ditemukan. Periksa kembali kode pada nota atau pesan WhatsApp Anda.');
                        return;
                    }

                    if (response.status === 429) {
                        renderError('Terlalu Banyak Permintaan', 'Mohon tunggu sebentar sebelum mencoba melacak kode order kembali.');
                        return;
                    }

                    if (!response.ok) {
                        renderError('Gagal Memuat Data', 'Terjadi kendala saat mengambil status pesanan. Silakan coba lagi.');
                        return;
                    }

                    const payload = await response.json();
                    if (payload && payload.data) {
                        renderOrder(payload.data);
                    } else {
                        renderError('Pesanan Tidak Ditemukan', 'Data pesanan tidak tersedia.');
                    }
                } catch (err) {
                    renderError('Koneksi Bermasalah', 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda lalu coba lagi.');
                } finally {
                    setLoading(false);
                }
            };

            if (input) {
                input.addEventListener('input', toggleClearButton);
            }

            if (clearBtn) {
                clearBtn.addEventListener('click', () => {
                    input.value = '';
                    toggleClearButton();
                    window.history.replaceState({}, '', trackBaseUrl);
                    showState('empty');
                    input.focus();
                });
            }

            if (form) {
                form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    lookupOrder(input.value);
                });
            }
        })();
    </script>
</body>

</html>
