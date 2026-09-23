<?php

namespace App\Services\Finance;

use App\Models\Finance\BusinessOwner;
use App\Models\Finance\OwnershipVersion;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OwnershipService
{
    /**
     * Save a new business ownership split, effective from a date. Never edits an
     * existing version — a distribution for an earlier period keeps using the split
     * that was true then (§12, §41 of the rulebook: snapshot ownership, don't rewrite history).
     *
     * @param array<int, array{business_owner_id:int|string, percentage:float|string}> $rows
     */
    public function saveVersion($effectiveFrom, array $rows, ?User $by = null, ?string $notes = null): OwnershipVersion
    {
        if (empty($rows)) {
            throw new DomainException('Add at least one owner.');
        }

        $date = Carbon::parse($effectiveFrom)->startOfDay();

        $clean = [];
        $total = 0.0;

        foreach ($rows as $row) {
            $ownerId    = (int) ($row['business_owner_id'] ?? 0);
            $percentage = round((float) ($row['percentage'] ?? 0), 2);

            if ($percentage <= 0) {
                throw new DomainException('Every owner needs a percentage greater than zero.');
            }

            if (isset($clean[$ownerId])) {
                throw new DomainException('Each owner can only be listed once.');
            }

            $clean[$ownerId] = $percentage;
            $total += $percentage;
        }

        if (abs($total - 100) > 0.05) {
            throw new DomainException('Ownership percentages must add up to 100% (currently ' . number_format($total, 2) . '%).');
        }

        $found = BusinessOwner::whereIn('id', array_keys($clean))->pluck('id')->all();

        if (count($found) !== count($clean)) {
            throw new DomainException('A selected owner no longer exists.');
        }

        if (OwnershipVersion::where('effective_from', $date->toDateString())->exists()) {
            throw new DomainException('An ownership version already starts on this date.');
        }

        return DB::transaction(function () use ($date, $clean, $by, $notes) {
            $version = OwnershipVersion::create([
                'effective_from' => $date->toDateString(),
                'created_by'     => $by?->id,
                'notes'          => $notes,
            ]);

            foreach ($clean as $ownerId => $percentage) {
                $version->allocations()->create(['business_owner_id' => $ownerId, 'percentage' => $percentage]);
            }

            return $version->load('allocations.owner');
        });
    }

    public function latest(): ?OwnershipVersion
    {
        return OwnershipVersion::with('allocations.owner')->orderByDesc('effective_from')->first();
    }

    /** The split in effect on a given date. */
    public function forDate($date): ?OwnershipVersion
    {
        return OwnershipVersion::with('allocations.owner')
            ->where('effective_from', '<=', Carbon::parse($date)->toDateString())
            ->orderByDesc('effective_from')
            ->first();
    }
}
