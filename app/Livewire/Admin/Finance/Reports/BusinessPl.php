<?php

namespace App\Livewire\Admin\Finance\Reports;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialPeriod;
use App\Services\Finance\ProfitCalculator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Business P&L')]
class BusinessPl extends Component
{
    use AuthorizesFinance;

    public ?int $periodId = null;

    public function mount(): void
    {
        $this->authorizeFinance('finance_sensitive.view_profit');

        $this->periodId = FinancialPeriod::containing(now())->value('id')
            ?? FinancialPeriod::orderByDesc('starts_on')->value('id');
    }

    public function exportCsv(ProfitCalculator $calculator): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->authorizeFinance('finance_sensitive.view_profit');

        $period   = FinancialPeriod::findOrFail($this->periodId);
        $result   = $calculator->resolve($period);
        $filename = 'business-pl-' . $period->starts_on->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($result, $period) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Period', $period->name]);
            fputcsv($handle, ['Line', 'Amount']);
            fputcsv($handle, ['Revenue', number_format($result['revenue'], 2, '.', '')]);
            fputcsv($handle, ['Cost of Goods Sold', number_format($result['cogs'], 2, '.', '')]);
            fputcsv($handle, ['Direct Expenses', number_format($result['direct_expense'], 2, '.', '')]);
            fputcsv($handle, ['Gross Profit', number_format($result['gross_profit'], 2, '.', '')]);
            fputcsv($handle, ['Indirect Expenses (Overhead)', number_format($result['indirect_expense'], 2, '.', '')]);
            fputcsv($handle, ['Net Profit', number_format($result['net_profit'], 2, '.', '')]);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(ProfitCalculator $calculator)
    {
        $period = $this->periodId ? FinancialPeriod::find($this->periodId) : null;
        $result = $period ? $calculator->resolve($period) : null;

        return view('livewire.admin.finance.reports.business-pl', [
            'periods' => FinancialPeriod::orderByDesc('starts_on')->get(),
            'period'  => $period,
            'result'  => $result,
            'symbol'  => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
