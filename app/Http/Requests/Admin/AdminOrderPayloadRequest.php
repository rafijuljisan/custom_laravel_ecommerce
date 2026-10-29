<?php

namespace App\Http\Requests\Admin;

use App\Rules\ValidBangladeshiPhone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared by "confirm incomplete order" and "create manual order".
 * Mirrors the validation in Livewire Orders::icSubmit().
 */
class AdminOrderPayloadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('orders.edit');
    }

    public function rules(): array
    {
        return [
            'name'                => 'required|string|max:255',
            'phone'               => ['required', 'string', 'max:20', new ValidBangladeshiPhone()],
            'email'               => 'nullable|email|max:255',
            'address'             => 'required|string|max:255', // orders.shipping_address is varchar(255)
            'city'                => 'nullable|string|max:100',
            'postal'              => 'nullable|string|max:100',
            'notes'               => 'nullable|string|max:1000',
            'zone_id'             => 'nullable|integer|exists:shipping_zones,id',
            'payment_method'      => 'required|in:cod,bkash,nagad,card',
            // Manual orders only; ignored when confirming an incomplete order.
            'traffic_source'      => 'nullable|in:' . implode(',', \App\Services\TrafficSource::MANUAL_SOURCES),
            'shipping_cost'       => 'required|numeric|min:0|max:9999999',
            'discount'            => 'nullable|numeric|min:0|max:9999999',
            'items'               => 'required|array|min:1|max:100',
            'items.*.product_id'  => 'nullable|integer|exists:products,id',
            'items.*.name'        => 'required_without:items.*.product_id|nullable|string|max:255',
            'items.*.variant'     => 'nullable|string|max:255',
            'items.*.price'       => 'required|numeric|min:0|max:9999999',
            'items.*.quantity'    => 'required|integer|min:1|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one product.',
            'items.min'      => 'Add at least one product.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $subtotal = collect($this->input('items', []))
                ->sum(fn ($i) => (float) $i['price'] * (int) $i['quantity']);

            $limit = $subtotal + (float) $this->input('shipping_cost', 0);

            if ((float) $this->input('discount', 0) > $limit + 0.004) {
                $validator->errors()->add('discount', 'Discount cannot exceed the subtotal plus shipping.');
            }
        });
    }
}
