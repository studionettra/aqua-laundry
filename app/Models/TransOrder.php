<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransOrder extends Model
{
    use SoftDeletes;

    protected $table = 'trans_order';

    protected $fillable = [
        'id_customer',
        'order_code',
        'order_date',
        'order_end_date',
        'order_status',
        'order_pay',
        'order_change',
        'payment_method',
        'tax_percentage',
        'tax_amount',
        'total',
    ];

    // Penjelasan: Relasi ke tabel customer (Satu pesanan dimiliki oleh satu pelanggan)
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'id_customer')->withTrashed();
    }

    public function details(): HasMany
    {
        return $this->hasMany(TransOrderDetail::class, 'id_order');
    }

    // Penjelasan: Relasi one-to-one ke tabel pengambilan (Satu pesanan hanya diambil satu kali)
    public function pickup(): HasOne
    {
        return $this->hasOne(TransLaundryPickup::class, 'id_order');
    }

    /**
     * Find an order by exact order code for public tracking without exposing soft-deleted records.
     */
    public static function findForPublicTracking(string $orderCode): ?self
    {
        $normalized = strtoupper(trim($orderCode));

        if ($normalized === '' || ! preg_match('/^[A-Za-z0-9\-_]{3,50}$/', $normalized)) {
            return null;
        }

        return static::query()
            ->with(['customer', 'details.service', 'pickup'])
            ->where('order_code', $normalized)
            ->first();
    }

    /**
     * Mask the customer name so public tracking hides personal identity (e.g., "Rian Hidayat" -> "R*** H******").
     */
    public function maskedCustomerName(): string
    {
        $name = trim((string) ($this->customer?->customer_name ?? ''));
        if ($name === '') {
            return 'Pelanggan';
        }

        $words = preg_split('/\s+/', $name) ?: [];
        $masked = array_map(static function (string $word): string {
            $length = mb_strlen($word, 'UTF-8');
            $first = mb_substr($word, 0, 1, 'UTF-8');

            if ($length <= 1) {
                return $first.'*';
            }

            return $first.str_repeat('*', $length - 1);
        }, $words);

        return implode(' ', $masked);
    }

    /**
     * Return structured metadata for the current order status (0..4).
     *
     * @return array{code: int, key: string, label: string, step: int, total_steps: int, is_completed: bool}
     */
    public function statusMeta(): array
    {
        $code = (int) $this->order_status;

        return match ($code) {
            1 => [
                'code' => 1,
                'key' => 'washing',
                'label' => 'Dicuci',
                'step' => 2,
                'total_steps' => 5,
                'is_completed' => false,
            ],
            2 => [
                'code' => 2,
                'key' => 'ironing',
                'label' => 'Disetrika',
                'step' => 3,
                'total_steps' => 5,
                'is_completed' => false,
            ],
            3 => [
                'code' => 3,
                'key' => 'ready_for_pickup',
                'label' => 'Siap Diambil',
                'step' => 4,
                'total_steps' => 5,
                'is_completed' => false,
            ],
            4 => [
                'code' => 4,
                'key' => 'picked_up',
                'label' => 'Sudah Diambil',
                'step' => 5,
                'total_steps' => 5,
                'is_completed' => true,
            ],
            default => [
                'code' => 0,
                'key' => 'received',
                'label' => 'Baru',
                'step' => 1,
                'total_steps' => 5,
                'is_completed' => false,
            ],
        };
    }

    /**
     * Build the 5-step tracking timeline with reached/current flags.
     *
     * @return array<int, array{code: int, key: string, label: string, reached: bool, current: bool}>
     */
    public function trackingTimeline(): array
    {
        $currentCode = (int) $this->order_status;
        $steps = [
            0 => ['key' => 'received', 'label' => 'Baru'],
            1 => ['key' => 'washing', 'label' => 'Dicuci'],
            2 => ['key' => 'ironing', 'label' => 'Disetrika'],
            3 => ['key' => 'ready_for_pickup', 'label' => 'Siap Diambil'],
            4 => ['key' => 'picked_up', 'label' => 'Sudah Diambil'],
        ];

        $timeline = [];
        foreach ($steps as $code => $step) {
            $timeline[] = [
                'code' => $code,
                'key' => $step['key'],
                'label' => $step['label'],
                'reached' => $currentCode >= $code,
                'current' => $currentCode === $code,
            ];
        }

        return $timeline;
    }

    /**
     * Determine whether the order is fully paid.
     */
    public function isPaid(): bool
    {
        return ! is_null($this->order_pay) && (int) $this->order_pay >= (int) ($this->total ?? 0);
    }

    /**
     * Human-readable payment status label.
     */
    public function paymentStatusLabel(): string
    {
        return $this->isPaid() ? 'Lunas' : 'Belum Lunas';
    }

    /**
     * Compute items subtotal consistent with printed receipts.
     */
    public function itemsSubtotal(): int
    {
        $details = $this->relationLoaded('details') ? $this->details : $this->details()->get();

        if ($details->isNotEmpty()) {
            return (int) round((float) $details->sum('subtotal'));
        }

        return max(0, (int) ($this->total ?? 0) - (int) ($this->tax_amount ?? 0));
    }

    /**
     * Build a formatted WhatsApp notification message with tracking link and store identity.
     *
     * @param  array{store_name?: string, store_address?: string, store_phone?: string}  $storeProfile
     */
    public function whatsappTrackingMessage(array $storeProfile, string $context = 'order'): string
    {
        $storeName = trim((string) ($storeProfile['store_name'] ?? 'Aqua Laundry')) ?: 'Aqua Laundry';
        $storeAddress = trim((string) ($storeProfile['store_address'] ?? ''));
        $storePhone = trim((string) ($storeProfile['store_phone'] ?? ''));

        $customerName = trim((string) ($this->customer?->customer_name ?? '')) ?: 'Pelanggan';
        $trackUrl = route('track.index', ['code' => $this->order_code]);
        $totalFormatted = 'Rp '.number_format((int) ($this->total ?? 0), 0, ',', '.');
        $paymentLabel = $this->paymentStatusLabel();

        $statusLabel = match ((int) $this->order_status) {
            0 => 'Baru Diterima',
            1 => 'Sedang Dicuci',
            2 => 'Sedang Disetrika',
            3 => 'Siap Diambil',
            4 => 'Sudah Diambil',
            default => 'Sedang Diproses',
        };

        $lines = [
            "Halo Kak *{$customerName}*{$this->whatsappIntroSuffix($storeName, $context)}",
            '',
            "• *Kode Order:* {$this->order_code}",
            "• *Status:* {$statusLabel}",
        ];

        if ($context !== 'pickup' && filled($this->order_end_date)) {
            $estimatedDate = Carbon::parse($this->order_end_date)->translatedFormat('d M Y');
            $lines[] = "• *Estimasi Selesai:* {$estimatedDate}";
        }

        $lines[] = "• *Total Tagihan:* {$totalFormatted} ({$paymentLabel})";
        $lines[] = '';
        $lines[] = $context === 'pickup'
            ? 'Lihat rincian & status pesanan:'
            : 'Pantau progres cucian Anda di sini:';
        $lines[] = $trackUrl;

        $storeFooter = array_filter([
            "*{$storeName}*",
            $storeAddress !== '' ? $storeAddress : null,
            $storePhone !== '' ? "Telp/WA: {$storePhone}" : null,
        ]);

        if ($storeFooter !== []) {
            $lines[] = '';
            array_push($lines, ...$storeFooter);
        }

        $lines[] = '';
        $lines[] = $context === 'pickup'
            ? 'Terima kasih, kami tunggu kedatangannya di outlet.'
            : 'Terima kasih telah menggunakan layanan kami.';

        return implode("\n", $lines);
    }

    /**
     * Build the wa.me URL for this order's customer, or null if no valid phone exists.
     *
     * @param  array{store_name?: string, store_address?: string, store_phone?: string}  $storeProfile
     */
    public function whatsappUrl(array $storeProfile, string $context = 'order'): ?string
    {
        $rawPhone = (string) ($this->customer?->phone ?? '');
        $phone = preg_replace('/[^0-9]/', '', $rawPhone) ?? '';

        if ($phone === '') {
            return null;
        }

        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        return 'https://wa.me/'.$phone.'?text='.urlencode($this->whatsappTrackingMessage($storeProfile, $context));
    }

    private function whatsappIntroSuffix(string $storeName, string $context): string
    {
        if ($context === 'pickup') {
            return ",\nPesanan laundry Anda di *{$storeName}* sudah selesai dan *Siap Diambil*:";
        }

        return ",\nBerikut pembaruan pesanan laundry Anda di *{$storeName}*:";
    }
}
