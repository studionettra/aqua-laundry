<!DOCTYPE html>
<html lang="id">

<head>
    @php
        $store = $storeProfile ?? \App\Models\Setting::defaultStoreProfile();
        $storeLogoPath = $store['store_logo'] ?? null;
        $hasCustomLogo = \App\Models\Setting::hasCustomLogo($storeLogoPath);
        $storeLogoUrl = \App\Models\Setting::storeLogoUrl($storeLogoPath);
        $storeFaviconUrl = \App\Models\Setting::storeFaviconUrl($storeLogoPath);
    @endphp
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Cetak Nota' }} - {{ $order->order_code }}</title>
    <link rel="shortcut icon" href="{{ $storeFaviconUrl }}" type="image/x-icon">
    <link rel="icon" href="{{ $storeFaviconUrl }}">
    <!-- Kita pakai bootstrap dari CDN untuk pencetakan murni -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            color: #000;
            background-color: #fff;
        }

        .nota-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }

        @media print {
            @page {
                size: A4 portrait;
                /* auto is the initial value */
                margin: 0;
                /* this affects the margin in the printer settings */
            }

            body {
                margin: 1.6cm;
                /* margin you want for the content */
            }

            .no-print {
                display: none !important;
            }
        }

        .status-stamp {
            display: inline-block;
            padding: 5px 10px;
            border: 2px dashed #000;
            font-size: 20px;
            font-weight: bold;
            margin-top: 10px;
            text-transform: uppercase;
        }

        .nota-logo-wrap {
            height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 6px;
        }

        .nota-logo-wrap img {
            height: 92px;
            width: auto;
            display: block;
            object-fit: contain;
        }

        .nota-logo-wrap.is-custom-logo {
            height: auto;
            max-height: 58px;
            margin-bottom: 8px;
        }

        .nota-logo-wrap.is-custom-logo img {
            height: auto;
            max-height: 54px;
            max-width: 180px;
        }

        .nota-tracking-box {
            margin-top: 18px;
            padding: 12px 14px;
            border: 1px dashed #000;
            display: inline-flex;
            align-items: center;
            gap: 14px;
            text-align: left;
        }

        .nota-qr-box {
            width: 84px;
            height: 84px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
        }

        .nota-qr-box svg {
            width: 84px;
            height: 84px;
            display: block;
        }

        .nota-tracking-url {
            font-size: 11px;
            word-break: break-all;
        }
    </style>
</head>

<body>

    <div class="nota-container">
        <!-- Tombol Kembali (Tidak akan tercetak) -->
        <div class="mb-4 no-print text-center">
            <button onclick="window.close()" class="btn btn-secondary">Tutup Halaman</button>
            <button onclick="window.print()" class="btn btn-primary">Cetak Ulang</button>
        </div>

        <div class="text-center mb-4">
            <div class="nota-logo-wrap {{ $hasCustomLogo ? 'is-custom-logo' : '' }}">
                <img src="{{ $storeLogoUrl }}" alt="Logo {{ $store['store_name'] }}">
            </div>
            <h2>NOTA {{ strtoupper($store['store_name']) }}</h2>
            <p class="mb-0">{{ $store['store_address'] }}</p>
            <p>Telp: {{ $store['store_phone'] }}</p>
            <hr style="border: 1px dashed #000;">
        </div>

        <div class="row mb-4">
            <div class="col-6">
                <strong>Informasi Pelanggan:</strong><br>
                Nama: {{ $order->customer->customer_name ?? '-' }}<br>
                Telp: {{ $order->customer->phone ?? '-' }}<br>
                Alamat: {{ $order->customer->address ?? '-' }}
            </div>
            <div class="col-6 text-end">
                <strong>Informasi Nota:</strong><br>
                No. Nota: <strong>{{ $order->order_code }}</strong><br>
                Kasir: {{ auth()->check() ? auth()->user()->name : 'Sistem' }}<br>
                Tanggal Masuk: {{ \Carbon\Carbon::parse($order->order_date)->format('d-m-Y') }}<br>
                Estimasi Selesai:
                {{ $order->order_end_date ? \Carbon\Carbon::parse($order->order_end_date)->format('d-m-Y') : '-' }}<br>
                {{-- Pembayaran:
                {{ !is_null($order->order_pay) && $order->order_pay >= $order->total ? 'LUNAS' : 'BELUM LUNAS' }}<br> --}}
                Pengambilan: {{ $order->order_status == 4 ? 'Diambil' : 'Diproses' }}
                @if ($order->order_status == 4 && $order->pickup)
                    <br>Tanggal Ambil: {{ \Carbon\Carbon::parse($order->pickup->pickup_date)->format('d-m-Y') }}
                    @php
                        $cleanNotes = trim(str_replace('(Lunas dibayar saat Pickup)', '', $order->pickup->notes ?? ''));
                    @endphp
                    @if($cleanNotes)
                        <br>Catatan Ambil: {{ $cleanNotes }}
                    @endif
                @endif
            </div>
        </div>

        <table class="table table-sm table-borderless"
            style="border-top: 1px dashed #000; border-bottom: 1px dashed #000;">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Layanan</th>
                    <th>Harga</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $regularDetails = $order->details;
                    $loopIndex = 1;
                @endphp
                @foreach ($regularDetails as $detail)
                    <tr>
                        <td>{{ $loopIndex++ }}</td>
                        <td>{{ $detail->service->service_name ?? 'Layanan dihapus' }}
                            @if ($detail->notes)
                                <br><small><i>({{ $detail->notes }})</i></small>
                            @endif
                        </td>
                        <td>Rp {{ number_format($detail->service?->price ?? ($detail->qty > 0 ? $detail->subtotal / $detail->qty : 0), 0, ',', '.') }}</td>
                        <td class="text-center">{{ $detail->qty }}</td>
                        <td class="text-end">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="row">
            <div class="col-6">
                <p class="mt-4"><strong>Catatan:</strong><br>
                    1. Pengambilan cucian harus membawa nota ini.<br>
                    2. Cucian yang tidak diambil lebih dari 30 hari bukan tanggung jawab kami.</p>
            </div>
            <div class="col-6 text-end">
                <table class="table table-sm table-borderless">
                    @php
                        $itemsSubtotal = $order->details->isNotEmpty() ? $order->details->sum('subtotal') : ($order->total - $order->tax_amount);
                    @endphp
                    @if($order->tax_amount > 0)
                    <tr>
                        <td class="text-end">Subtotal :</td>
                        <td class="text-end">Rp {{ number_format($itemsSubtotal, 0, ',', '.') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="text-end">Pajak PPN ({{ $order->tax_percentage }}%) :</td>
                        <td class="text-end">Rp {{ number_format($order->tax_amount, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <th class="text-end">Grand Total :</th>
                        <th class="text-end">Rp {{ number_format($order->total, 0, ',', '.') }}</th>
                    </tr>
                    @if (!is_null($order->order_pay))
                        <tr>
                            <td class="text-end">Dibayar :</td>
                            <td class="text-end">Rp {{ number_format($order->order_pay, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="text-end">Kembali :</td>
                            <td class="text-end">Rp {{ number_format($order->order_change ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                </table>
            </div>
        </div>

        <div class="text-center mt-4">
            @if (!is_null($order->order_pay) && $order->order_pay >= $order->total)
                <div class="status-stamp" style="border-color: green; color: green;">LUNAS {{ $order->payment_method ? '('.$order->payment_method.')' : '' }}</div>
            @else
                <div class="status-stamp" style="border-color: red; color: red;">BELUM LUNAS</div>
            @endif

            @php
                $trackUrl = route('track.index', ['code' => $order->order_code]);
            @endphp

            <div>
                <div class="nota-tracking-box">
                    <div id="nota-qr-code" class="nota-qr-box" data-track-url="{{ $trackUrl }}" aria-label="QR Code Pelacakan Order"></div>
                    <div>
                        <strong>Lacak Status Cucian Online</strong><br>
                        <small>Scan QR atau kunjungi tautan berikut:</small><br>
                        <span class="nota-tracking-url">{{ $trackUrl }}</span>
                    </div>
                </div>
            </div>

            <p class="mt-4">*** TERIMA KASIH ATAS KEPERCAYAAN ANDA ***</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script>
        window.addEventListener('load', function () {
            try {
                const qrContainer = document.getElementById('nota-qr-code');
                if (qrContainer && typeof window.qrcode === 'function') {
                    const trackUrl = qrContainer.getAttribute('data-track-url') || '';
                    if (trackUrl !== '') {
                        const qr = window.qrcode(0, 'M');
                        qr.addData(trackUrl);
                        qr.make();
                        qrContainer.innerHTML = qr.createSvgTag(3, 1);
                    }
                }
            } catch (e) {
                // Pastikan cetak nota tetap berjalan meskipun CDN QR gagal dimuat
            }

            window.print();
        });
    </script>
</body>

</html>
