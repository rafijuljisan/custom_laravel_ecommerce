<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps Illuminate\Notifications\DatabaseNotification for the mobile bell.
 * Handles every notification type stored in the same table (new_order, order_note).
 */
class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = is_array($this->data) ? $this->data : [];

        return [
            'id'            => $this->id,
            'type'          => $data['type'] ?? 'general',
            'message'       => $data['message'] ?? 'Notification',
            'excerpt'       => $data['excerpt'] ?? null,
            'order_id'      => isset($data['order_id']) ? (int) $data['order_id'] : null,
            'conversation_id' => isset($data['conversation_id']) ? (int) $data['conversation_id'] : null,
            'order_number'  => $data['order_number'] ?? null,
            'customer_name' => $data['customer_name'] ?? null,
            'total'         => isset($data['total']) ? (float) $data['total'] : null,
            'is_read'       => $this->read_at !== null,
            'read_at'       => $this->read_at?->toIso8601String(),
            'created_at'    => $this->created_at?->toIso8601String(),
        ];
    }
}
