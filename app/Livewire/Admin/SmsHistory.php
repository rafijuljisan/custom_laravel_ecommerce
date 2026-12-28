<?php

namespace App\Livewire\Admin;

use App\Models\SmsLog;
use App\Services\SmsGatewayService;
use Livewire\Component;
use Livewire\WithPagination;

class SmsHistory extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public string $notice = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('settings.view'), 403);
    }

    public function updatedSearch(): void { $this->resetPage('smsPage'); }
    public function updatedStatus(): void { $this->resetPage('smsPage'); }

    public function resend(int $id): void
    {
        abort_unless(auth()->user()->can('settings.view'), 403);

        $log = SmsLog::findOrFail($id);

        // The atomic update stops a double click from sending twice.
        if (! $log->canResend() || ! SmsLog::whereKey($id)->whereNull('resent_at')->update(['resent_at' => now()])) {
            return;
        }

        try {
            app(SmsGatewayService::class)->send(phone: $log->phone, text: $log->message, type: $log->type, orderId: $log->order_id);
            $this->notice = 'Message queued again.';
        } catch (\Throwable $e) {
            $this->notice = $e->getMessage();
        }
    }

    public function checkStatus(int $id): void
    {
        abort_unless(auth()->user()->can('settings.view'), 403);

        $log = SmsLog::findOrFail($id);

        if (! $log->gateway_id) {
            return;
        }

        try {
            $result = app(SmsGatewayService::class)->status($log->gateway_id);
            $log->advanceTo($result['state'], $result['error']);
            $this->notice = '';
        } catch (\Throwable $e) {
            $this->notice = $e->getMessage();
        }
    }

    public function render()
    {
        $term = trim($this->search);

        return view('livewire.admin.sms-history', [
            'logs' => SmsLog::with('order:id,order_number')
                ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('phone', 'like', "%{$term}%")->orWhere('message', 'like', "%{$term}%")))
                ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
                ->latest('id')
                ->paginate(20, ['*'], 'smsPage'),
        ]);
    }
}
