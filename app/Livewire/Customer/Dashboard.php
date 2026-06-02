<?php

namespace App\Livewire\Customer;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Address;
use App\Models\Wishlist;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\WithFileUploads;

#[Layout('components.layouts.shop')]
#[Title('My Dashboard')]
class Dashboard extends Component
{
    use WithFileUploads;
    public string $activeTab = 'orders';

    // ── Orders ────────────────────────────────────────────────────
    public ?int $expandedOrderId = null;

    // ── Profile ───────────────────────────────────────────────────
    public string $profile_name  = '';
    public string $profile_email = '';
    public string $profile_phone = '';
    public $new_avatar;

    // ── Password ──────────────────────────────────────────────────
    public string $current_password            = '';
    public string $new_password                = '';
    public string $new_password_confirmation   = '';

    // ── Address form ──────────────────────────────────────────────
    public bool   $showAddressForm  = false;
    public ?int   $editingAddressId = null;
    public string $addr_label       = 'Home';
    public string $addr_name        = '';
    public string $addr_phone       = '';
    public string $addr_address     = '';
    public string $addr_city        = '';
    public string $addr_postal      = '';
    public bool   $addr_is_default  = false;

    // ── Account deletion ──────────────────────────────────────────
    public bool   $confirmDeletion       = false;
    public string $deletion_confirm_text = '';

    // ─────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $user = auth()->user();
        $this->profile_name  = $user->name;
        $this->profile_email = $user->email;
        $this->profile_phone = $user->phone ?? '';
    }

    // ── Orders ────────────────────────────────────────────────────

    public function toggleOrder(int $id): void
    {
        $this->expandedOrderId = $this->expandedOrderId === $id ? null : $id;
    }

    // ── Profile ───────────────────────────────────────────────────

    public function updateProfile(): void
    {
        $user = auth()->user();

        $this->validate([
            'profile_name'  => 'required|string|max:255',
            'profile_email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'profile_phone' => 'nullable|string|max:20',
            'new_avatar'    => 'nullable|image|max:2048', // Validate the image (max 2MB)
        ]);

        $updateData = [
            'name'  => $this->profile_name,
            'email' => $this->profile_email,
            'phone' => $this->profile_phone ?: null,
        ];

        // Handle the avatar upload
        if ($this->new_avatar) {
            // Optional: Delete the old avatar from storage to save space
            if ($user->avatar) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->avatar);
            }

            // Store the new image in the 'avatars' directory on the 'public' disk
            $updateData['avatar'] = $this->new_avatar->store('avatars', 'public');
        }

        $user->update($updateData);

        // Clear the file input so the temporary preview goes away
        $this->reset('new_avatar');

        session()->flash('profile_success', 'Profile updated successfully.');
    }

    // ── Password ──────────────────────────────────────────────────

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => 'required',
            'new_password'     => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = auth()->user();

        if (! Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', 'Current password is incorrect.');
            return;
        }

        $user->update(['password' => Hash::make($this->new_password)]);
        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
        session()->flash('password_success', 'Password changed successfully.');
    }

    // ── Addresses ─────────────────────────────────────────────────

    public function openAddressForm(?int $id = null): void
    {
        $this->resetAddressForm();
        $this->showAddressForm = true;

        if ($id) {
            $addr = Address::where('user_id', auth()->id())->findOrFail($id);
            $this->editingAddressId = $id;
            $this->addr_label       = $addr->label;
            $this->addr_name        = $addr->recipient_name;
            $this->addr_phone       = $addr->phone;
            $this->addr_address     = $addr->address;
            $this->addr_city        = $addr->city;
            $this->addr_postal      = $addr->postal_code ?? '';
            $this->addr_is_default  = $addr->is_default;
        }
    }

    public function saveAddress(): void
    {
        $this->validate([
            'addr_label'   => 'required|in:Home,Work,Other',
            'addr_name'    => 'required|string|max:255',
            'addr_phone'   => 'required|string|max:20',
            'addr_address' => 'required|string|max:500',
            'addr_city'    => 'required|string|max:100',
            'addr_postal'  => 'nullable|string|max:20',
        ]);

        $userId = auth()->id();

        if ($this->addr_is_default) {
            Address::where('user_id', $userId)->update(['is_default' => false]);
        }

        $data = [
            'user_id'        => $userId,
            'label'          => $this->addr_label,
            'recipient_name' => $this->addr_name,
            'phone'          => $this->addr_phone,
            'address'        => $this->addr_address,
            'city'           => $this->addr_city,
            'postal_code'    => $this->addr_postal ?: null,
            'is_default'     => $this->addr_is_default,
        ];

        if ($this->editingAddressId) {
            Address::where('user_id', $userId)->findOrFail($this->editingAddressId)->update($data);
            session()->flash('addr_success', 'Address updated.');
        } else {
            // First address is always default
            if (Address::where('user_id', $userId)->count() === 0) {
                $data['is_default'] = true;
            }
            Address::create($data);
            session()->flash('addr_success', 'Address added.');
        }

        $this->resetAddressForm();
    }

    public function deleteAddress(int $id): void
    {
        $addr = Address::where('user_id', auth()->id())->findOrFail($id);
        $wasDefault = $addr->is_default;
        $addr->delete();

        if ($wasDefault) {
            Address::where('user_id', auth()->id())->first()?->update(['is_default' => true]);
        }

        session()->flash('addr_success', 'Address removed.');
    }

    public function setDefaultAddress(int $id): void
    {
        $userId = auth()->id();
        Address::where('user_id', $userId)->update(['is_default' => false]);
        Address::where('user_id', $userId)->findOrFail($id)->update(['is_default' => true]);
        session()->flash('addr_success', 'Default address updated.');
    }

    private function resetAddressForm(): void
    {
        $this->showAddressForm  = false;
        $this->editingAddressId = null;
        $this->addr_label       = 'Home';
        $this->addr_name        = $this->addr_phone  = '';
        $this->addr_address     = $this->addr_city   = '';
        $this->addr_postal      = '';
        $this->addr_is_default  = false;
    }

    // ── Wishlist ──────────────────────────────────────────────────

    public function removeFromWishlist(int $productId): void
    {
        Wishlist::where('user_id', auth()->id())
            ->where('product_id', $productId)
            ->delete();

        session()->flash('wish_success', 'Removed from wishlist.');
    }

    // ── Account deletion ──────────────────────────────────────────

    public function requestDeletion(): void
    {
        if ($this->deletion_confirm_text !== 'DELETE') {
            $this->addError('deletion_confirm_text', 'Type DELETE exactly to confirm.');
            return;
        }

        auth()->user()->update(['deletion_requested_at' => now()]);

        $this->confirmDeletion       = false;
        $this->deletion_confirm_text = '';
        session()->flash('deletion_success', 'Request submitted. An admin will process it within 48 hours.');
    }

    // ── Render ────────────────────────────────────────────────────

    public function render()
    {
        $user = auth()->user();

        return view('livewire.customer.dashboard', [
            'orders' => $user->orders()
                ->with(['items', 'shippingZone', 'statusHistory'])
                ->latest()->get(),

            'addresses' => $user->addresses()
                ->orderByDesc('is_default')->orderBy('label')->get(),

            'wishlist' => $user->wishlists()
                ->with(['product' => fn($q) => $q->with('images')])
                ->latest()->get(),
        ]);
    }
}
