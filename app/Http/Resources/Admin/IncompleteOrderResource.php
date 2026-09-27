<?php

namespace App\Http\Resources\Admin;

use App\Livewire\Admin\Orders;
use Illuminate\Http\Resources\Json\JsonResource;

class IncompleteOrderResource extends JsonResource
{
    public function toArray($request): array
    {
        $callStatus = $this->call_status ?? 'not_called';
        $callMeta   = Orders::CALL_STATUSES[$callStatus] ?? Orders::CALL_STATUSES['not_called'];

        return [
            'id'                    => $this->id,
            'name'                  => $this->name,
            'phone'                 => $this->phone,
            'email'                 => $this->email,
            'source'                => $this->source,
            'total'                 => $this->total !== null ? (float) $this->total : null,
            'shipping_address'      => $this->shipping_address,
            'city'                  => $this->city,
            'failed_reason'         => $this->failed_reason,
            'attempts'              => (int) $this->attempts,
            'call_status'           => $callStatus,
            'call_status_label'     => $callMeta['label'],
            'call_status_color'     => $callMeta['color'],
            'call_status_updated_at' => $this->call_status_updated_at?->toIso8601String(),
            'last_activity_at'      => $this->last_activity_at?->toIso8601String(),
        ];
    }
}
