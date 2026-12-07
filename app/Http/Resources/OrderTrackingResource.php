<?php

namespace App\Http\Resources;

use App\Models\TransOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TransOrder */
class OrderTrackingResource extends JsonResource
{
    /**
     * Transform the order into a sanitized public tracking payload.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $orderDate = $this->order_date ? Carbon::parse($this->order_date) : null;
        $estimatedDate = $this->order_end_date ? Carbon::parse($this->order_end_date) : null;
        $pickupDate = $this->pickup?->pickup_date ? Carbon::parse($this->pickup->pickup_date) : null;
        $isPaid = $this->isPaid();

        return [
            'order_code' => $this->order_code,
            'customer_name_masked' => $this->maskedCustomerName(),
            'dates' => [
                'order_date' => $orderDate?->format('Y-m-d'),
                'order_date_formatted' => $orderDate?->translatedFormat('d M Y'),
                'estimated_finish_date' => $estimatedDate?->format('Y-m-d'),
                'estimated_finish_date_formatted' => $estimatedDate?->translatedFormat('d M Y'),
                'pickup_date' => $pickupDate?->format('Y-m-d'),
                'pickup_date_formatted' => $pickupDate?->translatedFormat('d M Y'),
            ],
            'status' => $this->statusMeta(),
            'timeline' => $this->trackingTimeline(),
            'payment' => [
                'is_paid' => $isPaid,
                'status_label' => $this->paymentStatusLabel(),
                'method' => $isPaid ? $this->payment_method : null,
            ],
            'items' => $this->details->map(static fn ($detail): array => [
                'service_name' => $detail->service->service_name ?? 'Layanan Laundry',
                'qty' => (float) $detail->qty,
                'subtotal' => (int) round((float) $detail->subtotal),
            ])->values()->all(),
            'summary' => [
                'subtotal' => $this->itemsSubtotal(),
                'tax_percentage' => (int) ($this->tax_percentage ?? 0),
                'tax_amount' => (int) ($this->tax_amount ?? 0),
                'total' => (int) ($this->total ?? 0),
            ],
        ];
    }
}
