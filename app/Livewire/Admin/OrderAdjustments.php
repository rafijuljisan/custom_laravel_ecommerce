<?php

namespace App\Livewire\Admin;

use App\Models\Finance\FinancialAccount;
use App\Models\Order;
use App\Models\OrderAdjustment;
use App\Models\OrderAdjustmentItem;
use App\Services\OrderAdjustmentService;
use DomainException;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OrderAdjustments extends Component
{
    #[Locked]
    public int $orderId;

    public bool   $showForm  = false;
    public string $type      = 'partial_delivery';
    public string $note      = '';
    public string $amount    = '';
    public array  $lines     = [];
    public bool   $collected = false;

    /** Open action: reject | reverse | refund */
    public string $action          = '';
    public int    $targetId        = 0;
    public string $reason          = '';
    public string $refundAccountId = '';
    public string $refundMethod    = '';
    public string $refundReference = '';

    public function mount(int $orderId): void
    {
        $this->orderId = $orderId;
    }

    public function openForm(): void
    {
        abort_unless(app(OrderAdjustmentService::class)->mayRequest(auth()->user()), 403);

        $this->closePanels();

        $this->lines = Order::with('items')->findOrFail($this->orderId)->items
            ->mapWithKeys(fn ($item) => [$item->id => [
                'quantity'     => '',
                'amount'       => '',
                'stock_action' => OrderAdjustmentItem::STOCK_NONE,
            ]])
            ->all();

        $this->showForm = true;
    }

    public function openAction(string $action, int $id): void
    {
        abort_unless(app(OrderAdjustmentService::class)->mayApprove(auth()->user()), 403);

        if (! in_array($action, ['reject', 'reverse', 'refund'], true)) {
            return;
        }

        $this->closePanels();
        $this->action   = $action;
        $this->targetId = $id;
    }

    public function closePanels(): void
    {
        $this->reset([
            'showForm', 'type', 'note', 'amount', 'lines', 'collected',
            'action', 'targetId', 'reason', 'refundAccountId', 'refundMethod', 'refundReference',
        ]);
        $this->resetValidation();
    }

    public function submit(): void
    {
        $this->attempt(function (OrderAdjustmentService $service) {
            $adjustment = $service->request(
                Order::findOrFail($this->orderId),
                ['type' => $this->type, 'note' => $this->note, 'amount' => $this->amount, 'lines' => $this->lines],
                auth()->user(),
                $this->collected
            );

            return $adjustment->isPending() ? 'Sent for super admin approval.' : 'Adjustment applied.';
        });
    }

    public function approve(int $id): void
    {
        $this->attempt(function (OrderAdjustmentService $service) use ($id) {
            $service->approve($this->find($id), auth()->user(), $this->collected);

            return 'Adjustment approved.';
        });
    }

    public function runAction(): void
    {
        $this->attempt(function (OrderAdjustmentService $service) {
            $adjustment = $this->find($this->targetId);

            switch ($this->action) {
                case 'reject':
                    $service->reject($adjustment, auth()->user(), $this->reason);

                    return 'Adjustment rejected.';

                case 'reverse':
                    $service->reverse($adjustment, auth()->user(), $this->reason);

                    return 'Adjustment reversed.';

                case 'refund':
                    $service->markRefunded($adjustment, auth()->user(), (int) $this->refundAccountId, $this->refundMethod, $this->refundReference);

                    return 'Refund recorded.';
            }

            throw new DomainException('Choose an action.');
        });
    }

    /** Always scoped to this order, so a tampered id cannot touch another one. */
    private function find(int $id): OrderAdjustment
    {
        return OrderAdjustment::where('order_id', $this->orderId)->findOrFail($id);
    }

    private function attempt(callable $callback): void
    {
        $this->resetValidation();

        try {
            $message = $callback(app(OrderAdjustmentService::class));
        } catch (DomainException $e) {
            $this->addError('adjustment', $e->getMessage());

            return;
        } catch (\Throwable $e) {
            Log::error('Order adjustment failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
            $this->addError('adjustment', 'Could not save: ' . $e->getMessage());

            return;
        }

        $this->closePanels();
        session()->flash('success', $message);
        $this->dispatch('order-adjusted');
    }

    public function render()
    {
        $service = app(OrderAdjustmentService::class);
        $order   = Order::with('items')->findOrFail($this->orderId);
        $user    = auth()->user();

        return view('livewire.admin.order-adjustments', [
            'order'        => $order,
            'adjustments'  => $order->adjustments()->with(['items', 'requestedBy', 'reviewedBy'])->get(),
            'mayRequest'   => $service->mayRequest($user),
            'mayApprove'   => $service->mayApprove($user),
            'canAdjust'    => $service->canAdjust($order),
            'mustRefund'   => $service->mustRefund($order),
            'accounts'     => $this->action === 'refund'
                ? FinancialAccount::where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }
}
