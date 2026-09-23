<?php

namespace Database\Seeders;

use App\Models\Finance\ExpenseCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FinanceCategorySeeder extends Seeder
{
    /** Default expense category tree. Safe to re-run (matched by slug). */
    public function run(): void
    {
        $tree = [
            'Office'         => ['indirect', ['Rent', 'Electricity', 'Internet', 'Maintenance']],
            'Employee'       => ['indirect', ['Salary', 'Bonus', 'Commission']],
            'Technology'     => ['indirect', ['Hosting', 'Domain', 'Software', 'SaaS']],
            'Marketing'      => ['direct',   ['Meta Ads', 'TikTok Ads', 'Google Ads', 'Influencer']],
            'Operations'     => ['direct',   ['Packaging', 'Courier Fee', 'COD Charge', 'Return Shipping Loss', 'Inventory Write-off', 'Warehouse', 'Transportation']],
            'Finance'        => ['indirect', ['Bank Charge', 'Payment Gateway Fee', 'Transaction Fee']],
            'Administrative' => ['indirect', ['Printing', 'Stationery', 'Miscellaneous']],
        ];

        $parentOrder = 0;

        foreach ($tree as $parentName => [$type, $children]) {
            $parentOrder += 10;
            $parentSlug = Str::slug($parentName);

            $parent = ExpenseCategory::updateOrCreate(
                ['slug' => $parentSlug],
                [
                    'name'                 => $parentName,
                    'parent_id'            => null,
                    'default_expense_type' => $type,
                    'sort_order'           => $parentOrder,
                    'is_active'            => true,
                ]
            );

            $childOrder = 0;
            foreach ($children as $childName) {
                $childOrder += 10;

                ExpenseCategory::updateOrCreate(
                    ['slug' => $parentSlug . '-' . Str::slug($childName)],
                    [
                        'name'                 => $childName,
                        'parent_id'            => $parent->id,
                        'default_expense_type' => $type,
                        'sort_order'           => $childOrder,
                        'is_active'            => true,
                    ]
                );
            }
        }
    }
}
