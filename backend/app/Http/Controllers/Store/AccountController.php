<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $orders = $user->orders()->with(['items.product', 'items.variant'])->latest()->take(5)->get();
        $addresses = $user->addresses()->latest()->get();
        $totalOrders = $user->orders()->count();
        return view('store.account.index', compact('user', 'orders', 'addresses', 'totalOrders'));
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);
        $user->update($validated);
        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        auth()->user()->update(['password' => Hash::make($validated['password'])]);
        return back()->with('success', 'Password changed successfully.');
    }

    public function addresses()
    {
        $addresses = auth()->user()->addresses()->latest()->get();
        return view('store.account.addresses', compact('addresses'));
    }

    public function storeAddress(Request $request)
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:2000'],
            'post_name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'pincode' => ['required', 'string', 'max:10'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $user = auth()->user();
        DB::transaction(function () use ($user, $validated) {
            $makeDefault = !empty($validated['is_default']) || !$user->addresses()->exists();
            if ($makeDefault) $user->addresses()->update(['is_default' => false]);
            $user->addresses()->create([
                'label' => $validated['label'],
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'post_name' => $validated['post_name'],
                'city' => $validated['city'],
                'state' => $validated['state'],
                'pincode' => $validated['pincode'],
                'is_default' => $makeDefault,
            ]);
        });
        return back()->with('success', 'Address saved successfully.');
    }

    public function updateAddress(Request $request, UserAddress $address)
    {
        $this->authorizeAddress($address);
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:2000'],
            'post_name' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'pincode' => ['required', 'string', 'max:10'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        $user = auth()->user();
        DB::transaction(function () use ($user, $address, $validated) {
            $makeDefault = !empty($validated['is_default']);
            if ($makeDefault) $user->addresses()->update(['is_default' => false]);
            $address->update([
                'label' => $validated['label'],
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'address' => $validated['address'],
                'post_name' => $validated['post_name'],
                'city' => $validated['city'],
                'state' => $validated['state'],
                'pincode' => $validated['pincode'],
                'is_default' => $makeDefault ? true : $address->is_default,
            ]);
        });
        return back()->with('success', 'Address updated successfully.');
    }

    public function setDefaultAddress(UserAddress $address)
    {
        $this->authorizeAddress($address);
        $user = auth()->user();
        DB::transaction(function () use ($user, $address) {
            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
        return back()->with('success', 'Default address updated.');
    }

    public function deleteAddress(UserAddress $address)
    {
        $this->authorizeAddress($address);
        $wasDefault = $address->is_default;
        $user = auth()->user();
        $address->delete();
        if ($wasDefault) {
            $nextAddress = $user->addresses()->latest()->first();
            if ($nextAddress) $nextAddress->update(['is_default' => true]);
        }
        return back()->with('success', 'Address deleted successfully.');
    }

    public function orders()
    {
        $orders = auth()->user()->orders()->with(['items.product', 'items.variant'])->latest()->paginate(10);
        return view('store.account.orders', compact('orders'));
    }

    public function showOrder(string $number)
    {
        $order = auth()->user()->orders()->with(['items.product', 'items.variant'])->where('order_number', $number)->firstOrFail();
        return view('store.account.order-details', compact('order'));
    }

    private function authorizeAddress(UserAddress $address): void
    {
        abort_unless($address->user_id === auth()->id(), 404);
    }
}