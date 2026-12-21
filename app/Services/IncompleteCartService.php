<?php

namespace App\Services;

use App\Models\IncompleteOrder;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IncompleteCartService
{
    public static function lines(IncompleteOrder $io): array
    {
        return array_values(array_filter((array) ($io->cart_snapshot ?? []), 'is_array'));
    }

    /** Changes whenever the cart changes, so an old editor can't overwrite a newer cart. */
    public static function version(IncompleteOrder $io): string
    {
        return md5((string) json_encode(self::lines($io)));
    }

    public static function rules(string $key): array
    {
        return [
            $key                     => 'required|array|min:1|max:50',
            "{$key}.*.source_index"  => 'nullable|integer|min:0',
            "{$key}.*.product_id"    => 'nullable|integer',
            "{$key}.*.quantity"      => 'required|integer|min:1|max:100',
            "{$key}.*.price"         => 'required|numeric|min:0|max:9999999',
        ];
    }

    public function saveCart(int $id, array $input, string $version): IncompleteOrder
    {
        $io = DB::transaction(function () use ($id, $input, $version) {
            $io = IncompleteOrder::notRecovered()->lockForUpdate()->findOrFail($id);

            if (! hash_equals(self::version($io), $version)) {
                throw ValidationException::withMessages([
                    'cart' => 'This cart changed while you were editing. Close it and open it again.',
                ]);
            }

            $current = self::lines($io);
            $lines   = [];

            foreach ($input as $row) {
                $index = $row['source_index'] ?? null;

                if ($index !== null && $index !== '') {
                    $line = $current[(int) $index] ?? null;
                } else {
                    // Name and product details always come from the database, never the client.
                    $product = Product::where('is_active', true)->find($row['product_id'] ?? 0);
                    $line    = $product ? [
                        'product_id'       => $product->id,
                        'name'             => $product->name,
                        'variant'          => null,
                        'is_free_shipping' => (bool) $product->is_free_shipping,
                    ] : null;
                }

                if (! $line) {
                    throw ValidationException::withMessages(['cart' => 'A product in this cart is no longer available.']);
                }

                $line['quantity'] = (int) $row['quantity'];
                $line['price']    = round((float) $row['price'], 2);
                $lines[]          = $line;
            }

            // Keep the recorded shipping charge and discount.
            $shipping = (float) $io->shipping_cost;
            $discount = ($io->subtotal !== null && $io->total !== null)
                ? max(0, round((float) $io->subtotal + $shipping - (float) $io->total, 2))
                : 0;
            $subtotal = round(collect($lines)->sum(fn ($l) => $l['price'] * $l['quantity']), 2);

            $io->forceFill([
                'cart_snapshot'  => $lines,
                'subtotal'       => $subtotal,
                'total'          => max(0, round($subtotal + $shipping - $discount, 2)),
                'cart_edited_at' => now(),
            ])->save();

            return $io;
        });

        $io->logStaffActivity('Cart edited by staff');

        return $io;
    }

    public function saveNote(int $id, ?string $note): IncompleteOrder
    {
        $io   = IncompleteOrder::notRecovered()->findOrFail($id);
        $note = trim((string) $note);

        $io->forceFill([
            'staff_note'            => $note !== '' ? $note : null,
            'staff_note_updated_at' => now(),
        ])->save();

        $io->logStaffActivity('Staff note updated');

        return $io;
    }
}
