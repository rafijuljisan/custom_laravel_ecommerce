<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class SteadfastPickupRequest extends Model
{
    protected $fillable = [
        'steadfast_pickup_id', 'address_id', 'police_station_id', 'pickup_location',
        'contact_number', 'note', 'estimated_qty', 'service_type', 'req_status',
        'already_pending', 'requested_by', 'requested_at', 'webhook_received_at', 'payload',
    ];

    protected $casts = [
        'req_status'          => 'integer',
        'already_pending'     => 'boolean',
        'requested_at'        => 'datetime',
        'webhook_received_at' => 'datetime',
        'payload'             => 'array',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Single write path for both sources (our API call and Steadfast's webhook),
     * keyed on Steadfast's pickup id, so whichever arrives first, the other
     * just fills in the missing details instead of creating a duplicate.
     *
     * @param array<string, mixed> $data  Steadfast fields (response "data" or webhook body)
     * @param array<string, mixed> $extra Our own columns (requested_by, already_pending, ...)
     */
    public static function upsertFromSteadfast(array $data, array $extra = []): ?self
    {
        $id = (int) ($data['id'] ?? $data['pickup_request_id'] ?? 0);

        if ($id < 1) {
            return null;
        }

        $record = static::firstOrNew(['steadfast_pickup_id' => $id]);

        if (! $record->exists) {
            $record->requested_at = ! empty($data['created_at'])
                ? Carbon::parse($data['created_at'])
                : now();
            $record->req_status = 0;
        }

        $attributes = array_filter([
            'address_id'        => $data['user_address_id'] ?? $data['address_id'] ?? null,
            'police_station_id' => $data['police_station_id'] ?? null,
            'pickup_location'   => $data['pickup_location'] ?? null,
            'contact_number'    => $data['contact_number'] ?? null,
            'note'              => $data['note'] ?? null,
            'estimated_qty'     => $data['estim_qty'] ?? $data['estimated_qty'] ?? null,
            'service_type'      => $data['service_type'] ?? null,
            'req_status'        => isset($data['req_status']) ? (int) $data['req_status'] : null,
        ], fn ($v) => $v !== null);

        $record->fill($attributes);
        $record->fill(array_filter($extra, fn ($v) => $v !== null));
        $record->save();

        return $record;
    }
}
