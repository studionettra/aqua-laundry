@extends('layouts.app')
@section('title', 'Antrian Pengambilan')
@section('content')
    <div class="card mb-0">
        <div class="card-body p-3 p-md-4">
            @if ($errors->any())
                <div class="alert alert-danger mb-3">
                    <ul class="mb-0 ps-3 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="d-flex justify-content-start mb-3">
                <form action="{{ route('pickup.index') }}" method="GET" class="d-flex gap-2" style="max-width: 380px; width: 100%;">
                    <input type="text" name="search" class="form-control" placeholder="Cari kode nota atau nama customer..." value="{{ $search ?? '' }}">
                    <button type="submit" class="btn btn-outline-primary flex-shrink-0" title="Cari">
                        <i class="bi bi-search"></i>
                    </button>
                    @if (!empty($search))
                        <a href="{{ route('pickup.index') }}" class="btn btn-outline-secondary flex-shrink-0" title="Reset">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" width="6%">No</th>
                            <th class="text-center">Kode Order</th>
                            <th>Customer</th>
                            <th class="text-center">Tanggal Order</th>
                            <th class="text-end">Total (Rp)</th>
                            <th class="text-center" width="20%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $index => $order)
                            @php
                                $needsPayment = is_null($order->order_pay) || $order->order_pay < $order->total;
                            @endphp
                            <tr>
                                <td class="text-center">{{ ($orders->firstItem() ?? 1) + $index }}</td>
                                <td class="text-center fw-semibold text-primary">{{ $order->order_code }}</td>
                                <td>{{ $order->customer->customer_name ?? 'Unknown' }}</td>
                                <td class="text-center">{{ \Carbon\Carbon::parse($order->order_date)->format('d M Y') }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($order->total ?? 0, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    <div class="table-actions">
                                        @if ($order->customer?->phone)
                                            @php
                                                $phone = preg_replace('/[^0-9]/', '', $order->customer->phone);
                                                if (str_starts_with($phone, '0')) {
                                                    $phone = '62' . substr($phone, 1);
                                                }
                                                $waMessage = "Halo kak *" . ($order->customer->customer_name ?? '') . "*, pesanan laundry dengan nomor nota *" . $order->order_code . "* sudah selesai dan *Siap Diambil*. Total tagihan: *Rp " . number_format($order->total, 0, ',', '.') . "*. Terima kasih.";
                                            @endphp
                                            <a href="https://wa.me/{{ $phone }}?text={{ urlencode($waMessage) }}" target="_blank" class="btn btn-sm btn-success" title="Kirim WA">
                                                <i class="bi bi-whatsapp"></i> WA
                                            </a>
                                        @endif

                                        @if ($needsPayment)
                                            <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                                                data-bs-target="#pickupModal{{ $order->id }}">
                                                <i class="bi bi-cash-coin me-1"></i> Tagihan
                                            </button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                                                data-bs-target="#pickupModal{{ $order->id }}">
                                                <i class="bi bi-bag-check me-1"></i> Ambil
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-bag-check fs-4 d-block mb-2"></i>
                                    Tidak ada antrean cucian yang siap diambil saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="mt-3 d-flex justify-content-end">
                    {{ $orders->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>

    <!-- Modal Pickup (di luar tabel agar HTML valid) -->
    @foreach ($orders as $order)
        @php
            $needsPayment = is_null($order->order_pay) || $order->order_pay < $order->total;
        @endphp
        <div class="modal fade pickup-modal" id="pickupModal{{ $order->id }}" tabindex="-1"
            aria-labelledby="pickupModalLabel{{ $order->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="{{ route('pickup.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="id_order" value="{{ $order->id }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="pickupModalLabel{{ $order->id }}">Konfirmasi Pengambilan - {{ $order->order_code }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">Customer: <strong>{{ $order->customer->customer_name ?? 'Unknown' }}</strong></p>
                            <p class="mb-3">Total Tagihan: <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong></p>

                            @if ($needsPayment)
                                <div class="alert alert-warning px-3 py-2 mb-3">
                                    <small><strong>Belum Lunas:</strong> Silakan selesaikan pembayaran terlebih dahulu.</small>
                                </div>
                                <div class="row">
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Metode Pembayaran *</label>
                                        <select name="payment_method" class="form-select" required>
                                            <option value="Cash">Cash</option>
                                            <option value="Transfer">Transfer</option>
                                            <option value="QRIS">QRIS</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Uang Bayar *</label>
                                        <input type="number" name="order_pay"
                                            class="form-control order-pay-input"
                                            data-total="{{ $order->total }}" required
                                            min="{{ $order->total }}">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Kembalian (Rp)</label>
                                        <input type="text"
                                            class="form-control bg-light order-change-input" readonly
                                            value="0">
                                    </div>
                                </div>
                            @endif

                            <div class="mb-0">
                                <label class="form-label">Catatan Pengambilan (opsional)</label>
                                <textarea name="notes" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit"
                                class="btn {{ $needsPayment ? 'btn-warning' : 'btn-success' }}">
                                {{ $needsPayment ? 'Bayar & Konfirmasi Ambil' : 'Konfirmasi Ambil' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const payInputs = document.querySelectorAll('.order-pay-input');

            payInputs.forEach(input => {
                input.addEventListener('input', function() {
                    const total = parseFloat(this.getAttribute('data-total') || 0);
                    const payAmount = parseFloat(this.value || 0);
                    const changeAmount = payAmount - total;
                    const modal = this.closest('.modal-content');
                    const changeInput = modal.querySelector('.order-change-input');
                    const submitBtn = modal.querySelector('button[type="submit"]');

                    if (!this.value) {
                        changeInput.value = '0';
                        changeInput.className = 'form-control bg-light order-change-input text-dark';
                        submitBtn.disabled = false;
                        return;
                    }

                    if (changeAmount < 0) {
                        changeInput.value = 'Uang Kurang';
                        changeInput.className = 'form-control bg-light order-change-input text-danger fw-bold';
                        submitBtn.disabled = true;
                    } else if (changeAmount === 0) {
                        changeInput.value = '0';
                        changeInput.className = 'form-control bg-light order-change-input text-dark fw-bold';
                        submitBtn.disabled = false;
                    } else {
                        changeInput.value = new Intl.NumberFormat('id-ID', {
                            maximumFractionDigits: 0
                        }).format(changeAmount);
                        changeInput.className = 'form-control bg-light order-change-input text-success fw-bold';
                        submitBtn.disabled = false;
                    }
                });
            });

            document.querySelectorAll('.pickup-modal').forEach(modalEl => {
                modalEl.addEventListener('hidden.bs.modal', function() {
                    const payInput = modalEl.querySelector('.order-pay-input');
                    const changeInput = modalEl.querySelector('.order-change-input');
                    const submitBtn = modalEl.querySelector('button[type="submit"]');
                    const notesInput = modalEl.querySelector('textarea[name="notes"]');

                    if (payInput) {
                        payInput.value = '';
                    }
                    if (changeInput) {
                        changeInput.value = '0';
                        changeInput.className = 'form-control bg-light order-change-input text-dark';
                    }
                    if (notesInput) {
                        notesInput.value = '';
                    }
                    if (submitBtn) {
                        submitBtn.disabled = false;
                    }
                });
            });
        });
    </script>
@endsection
