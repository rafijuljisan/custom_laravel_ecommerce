<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;
use App\Models\User;
use App\Models\Order;

#[Layout('components.layouts.admin')]
#[Title('Customers')]
class Customers extends Component
{
    use WithPagination;

    public string $search       = '';
    public ?int   $viewingUser  = null;

    public function updatingSearch(): void { $this->resetPage(); }

    public function viewCustomer(int $id): void
    {
        $this->viewingUser = $id;
    }

    public function closeCustomer(): void
    {
        $this->viewingUser = null;
    }

    public function toggleAdmin(int $id): void
    {
        $user = User::findOrFail($id);

        // Prevent removing your own admin
        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot change your own admin status.');
            return;
        }

        $user->update(['is_admin' => ! $user->is_admin]);
        session()->flash('success', "User {$user->name} updated successfully.");
    }

    public function render()
    {
        $customers = User::withCount('orders')
            ->withSum('orders', 'total')
            ->when($this->search, fn($q) =>
                $q->where('name', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%")
            )
            ->latest()
            ->paginate(10);

        $selectedCustomer = null;
        $customerOrders   = collect();

        if ($this->viewingUser) {
            $selectedCustomer = User::find($this->viewingUser);
            $customerOrders   = Order::where('user_id', $this->viewingUser)
                                    ->latest()
                                    ->take(10)
                                    ->get();
        }

        return view('livewire.admin.customers', [
            'customers'        => $customers,
            'selectedCustomer' => $selectedCustomer,
            'customerOrders'   => $customerOrders,
            'stats' => [
                'total'  => User::where('is_admin', false)->count(),
                'admins' => User::where('is_admin', true)->count(),
                'new'    => User::where('is_admin', false)
                                ->whereDate('created_at', today())
                                ->count(),
                'withOrders' => User::where('is_admin', false)
                                    ->has('orders')
                                    ->count(),
            ],
        ]);
    }
}
