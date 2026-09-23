<?php

namespace App\Livewire\Admin\Finance\Reports;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialPeriod;
use App\Services\Finance\ProfitCalculator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Product P&L')]
class ProductPl extends Component
{
    use AuthorizesFinance;

    #[Url(as: 'period')]
    public ?int $periodId = null;

    public function mount(): void
    {
        $this->authorizeFinance('finance_sensitive.view_profit');

        $this->periodId = $this->periodId
            ?? FinancialPeriod::containing(now())->value('id')
            ?? FinancialPeriod::orderByDesc('starts_on')->value('id');
    }

    public function exportCsv(ProfitCalculator $calculator): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorizeFinance('finance_sensitive.view_profit');

        $period   = FinancialPeriod::findOrFail($this->periodId);
        $result   = $calculator->resolve($period);
        $filename = 'product-pl-' . $period->starts_on->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($result, $period) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Period', $period->name]);
            fputcsv($handle, ['Product', 'Revenue', 'COGS', 'Direct Cost', 'Contribution Margin']);

            foreach ($result['by_product'] as $row) {
                fputcsv($handle, [
                    $row['product_name'],
                    number_format($row['revenue'], 2, '.', ''),
                    number_format($row['cogs'], 2, '.', ''),
                    number_format($row['direct_expense'], 2, '.', ''),
                    number_format($row['contribution_margin'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Memo: Total Overhead (not allocated)', number_format($result['indirect_expense'], 2, '.', '')]);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(ProfitCalculator $calculator)
    {
        $period = $this->periodId ? FinancialPeriod::find($this->periodId) : null;
        $result = $period ? $calculator->resolve($period) : null;

        return view('livewire.admin.finance.reports.product-pl', [
            'periods' => FinancialPeriod::orderByDesc('starts_on')->get(),
            'period'  => $period,
            'result'  => $result,
            'symbol'  => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
