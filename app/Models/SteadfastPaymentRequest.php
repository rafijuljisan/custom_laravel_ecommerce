<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SteadfastPaymentRequest extends Model
{
    protected $fillable = ['payment_request_id', 'amount', 'method', 'status', 'note'];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    /** Creates or updates one request. Fields missing from the event keep their saved value. */
    public static function upsertFromSteadfast(array $event): ?self
    {
        $id = $event['payment_request_id'] ?? null;

        if (! is_scalar($id) || trim((string) $id) === '') {
            return null;
        }

        $values = [];

        if (isset($event['amount']) && is_numeric($event['amount'])) {
            $values['amount'] = round((float) $event['amount'], 2);
        }

        foreach (['method' => 100, 'status' => 50, 'note' => 500] as $field => $max) {
            if (isset($event[$field]) && is_scalar($event[$field])) {
                $values[$field] = Str::limit(trim((string) $event[$field]), $max, '');
            }
        }

        return static::updateOrCreate(['payment_request_id' => Str::limit(trim((string) $id), 64, '')], $values);
    }
}
