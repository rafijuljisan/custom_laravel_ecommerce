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
    protected $queryString = [
        'search' => ['except' => ''],
    ];

    public string $search = '';
    public ?int $viewingUser = null;

    // Edit fields
    public $edit_name = '';
    public $edit_email = '';
    public $edit_phone = '';
    public $edit_address = '';

    public function updatingSearch(): void { $this->resetPage(); }

    public function viewCustomer(int $id): void
    {
        $user = User::findOrFail($id);
        $this->viewingUser = $id;

        // Populate edit fields
        $this->edit_name = $user->name;
        $this->edit_email = $user->email;
        $this->edit_phone = $user->phone ?? '';
        $this->edit_address = $user->address ?? '';
    }

    public function updateCustomerDetails(): void
    {
        $this->validate([
            'edit_name'    => 'required|string|max:255',
            'edit_email'   => 'required|email|max:255|unique:users,email,' . $this->viewingUser,
            'edit_phone'   => 'nullable|string|max:20',
            'edit_address' => 'nullable|string',
        ]);

        User::findOrFail($this->viewingUser)->update([
            'name'    => $this->edit_name,
            'email'   => $this->edit_email,
            'phone'   => $this->edit_phone,
            'address' => $this->edit_address,
        ]);

        session()->flash('success', "Customer details updated successfully.");
    }

    public function closeCustomer(): void
    {
        $this->viewingUser = null;
        $this->reset(['edit_name', 'edit_email', 'edit_phone', 'edit_address']);
    }

    public function toggleAdmin(int $id): void
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot change your own admin status.');
            return;
        }

        $user->update(['is_admin' => ! $user->is_admin]);
        session()->flash('success', "User role updated.");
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
                'new'    => User::where('is_admin', false)->whereDate('created_at', today())->count(),
                'withOrders' => User::where('is_admin', false)->has('orders')->count(),
            ],
        ]);
    }
}
