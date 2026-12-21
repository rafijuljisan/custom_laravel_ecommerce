<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncompleteOrder extends Model
{
    protected $fillable = [
        'phone', 'name', 'email', 'shipping_address', 'city', 'postal_code',
        'shipping_zone_id', 'cart_snapshot', 'subtotal', 'shipping_cost', 'total',
        'source', 'landing_slug', 'status', 'attempts', 'failed_reason',
        'ip_address', 'user_agent', 'fbc', 'fbp', 'ttclid', 'ttp', 'landing_url', 'last_activity_at',
        'call_status', 'call_status_updated_at', 'call_status_updated_by',
        'traffic_source', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term',
        'utm_content', 'utm_id', 'fbclid', 'gclid', 'referrer_host',
        'last_touch_source', 'last_touch',
                'staff_note', 'staff_note_updated_at', 'cart_edited_at',
    ];

    protected $casts = [
        'cart_snapshot'    => 'array',
        'subtotal'         => 'decimal:2',
        'shipping_cost'    => 'decimal:2',
        'total'            => 'decimal:2',
        'last_activity_at'       => 'datetime',
        'call_status_updated_at' => 'datetime',
        'last_touch'             => 'array',
        'staff_note_updated_at'  => 'datetime',
        'cart_edited_at'         => 'datetime',
    ];

    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeNotRecovered($query)
    {
        return $query->where('status', '!=', 'recovered');
    }

    /**
     * Writes a staff action to the Activity Log with a full snapshot of the record.
     * Called explicitly from admin actions, so customer autosaves are never logged.
     * A logging failure never breaks the action itself.
     *
     * @param array<string, mixed> $extra Added to (or overrides) the snapshot.
     */
    public function logStaffActivity(string $description, array $extra = [], string $event = 'updated'): void
    {
        try {
            activity('incomplete_order')
                ->performedOn($this)
                ->causedBy(auth()->user())
                ->event($event)
                ->withProperties(array_merge($this->activitySnapshot(), $extra, ['ip' => request()->ip()]))
                ->log($description);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Incomplete order activity log failed', [
                'id'    => $this->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function activitySnapshot(): array
    {
        $items = collect($this->cart_snapshot ?? [])
            ->filter(fn ($i) => is_array($i))
            ->map(fn ($i) => ($i['name'] ?? 'Unknown product')
                . (! empty($i['variant']) ? " ({$i['variant']})" : '')
                . ' x' . (int) ($i['quantity'] ?? 1)
                . ' @ ৳' . number_format((float) ($i['price'] ?? 0), 2))
            ->implode(' | ');

        $contact = $this->call_status ?? 'not_called';

        return [
            'name'           => $this->name,
            'phone'          => $this->phone,
            'email'          => $this->email,
            'address'        => $this->shipping_address,
            'city'           => $this->city,
            'postal_code'    => $this->postal_code,
            'zone'           => $this->shippingZone?->name,
            'items'          => $items,
            'subtotal'       => $this->subtotal,
            'shipping_cost'  => $this->shipping_cost,
            'total'          => $this->total,
            'contact'        => \App\Livewire\Admin\Orders::CALL_STATUSES[$contact]['label'] ?? $contact,
            'attempts'       => (int) $this->attempts,
            'source'         => str_replace('_', ' ', (string) $this->source),
            'traffic_source' => \App\Services\TrafficSource::label($this->traffic_source),
            'campaign'       => $this->utm_campaign,
            'failed_reason'  => $this->failed_reason,
            'staff_note'     => $this->staff_note,
            'last_activity'  => $this->last_activity_at?->format('d M Y, h:i A'),
        ];
    }
}
