@extends('layouts.account')

@section('page_title', 'Hello, ' . \Illuminate\Support\Str::words($user->name, 1, '') . ' 👋')
@section('page_subtitle', 'Manage your profile, addresses and orders.')

@section('account_content')

<div class="acct-stats">
  <div class="acct-stat">
    <p>Total Orders</p>
    <h3>{{ $totalOrders }}</h3>
  </div>
  <div class="acct-stat">
    <p>Saved Addresses</p>
    <h3>{{ $addresses->count() }}</h3>
  </div>
  <div class="acct-stat">
    <p>Member Since</p>
    <h3 class="sm">{{ $user->created_at?->format('M Y') ?? '—' }}</h3>
  </div>
</div>

<div class="acct-two">
  {{-- Profile --}}
  <div class="acct-card">
    <h2>My Profile</h2>
    <form method="POST" action="{{ route('store.account.profile.update') }}">
      @csrf
      @method('PATCH')

      <div class="field">
        <label for="name">Full Name</label>
        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
        @error('name') <p class="err">{{ $message }}</p> @enderror
      </div>

      <div class="field">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
        @error('email') <p class="err">{{ $message }}</p> @enderror
      </div>

      <div class="field">
        <label for="phone">Phone</label>
        <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}">
        @error('phone') <p class="err">{{ $message }}</p> @enderror
      </div>

      <button type="submit" class="a-btn">Update Profile</button>
    </form>
  </div>

  {{-- Password --}}
  <div class="acct-card">
    <h2>Change Password</h2>
    <form method="POST" action="{{ route('store.account.password.update') }}">
      @csrf
      @method('PATCH')

      <div class="field">
        <label for="current_password">Current Password</label>
        <input id="current_password" type="password" name="current_password" autocomplete="current-password" required>
        @error('current_password') <p class="err">{{ $message }}</p> @enderror
      </div>

      <div class="field">
        <label for="password">New Password</label>
        <input id="password" type="password" name="password" autocomplete="new-password" required>
        @error('password') <p class="err">{{ $message }}</p> @enderror
      </div>

      <div class="field">
        <label for="password_confirmation">Confirm New Password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
      </div>

      <button type="submit" class="a-btn">Change Password</button>
    </form>
  </div>
</div>

{{-- Recent orders --}}
<div class="acct-card">
  <div class="acct-card__head">
    <h2>Recent Orders</h2>
    <a href="{{ route('store.account.orders') }}" class="a-link">View all orders →</a>
  </div>

  @forelse($orders as $order)
    <div class="order-row">
      <div>
        <strong>{{ $order->order_number }}</strong>
        <span class="muted">{{ $order->created_at->format('d M Y') }}</span>
      </div>
      <div><strong>{{ \App\Models\Product::rupees($order->total) }}</strong></div>
      <div><span class="badge badge-{{ strtolower($order->status) }}">{{ $order->status }}</span></div>
      <a href="{{ route('store.account.orders.show', $order->order_number) }}" class="a-link">View details</a>
    </div>
  @empty
    <div class="empty">You haven't placed any orders yet.</div>
  @endforelse
</div>

{{-- Addresses --}}
<div class="acct-card">
  <div class="acct-card__head">
    <h2>Saved Addresses</h2>
    <a href="{{ route('store.account.addresses') }}" class="a-link">Manage addresses →</a>
  </div>

  @forelse($addresses as $address)
    <div class="order-row" style="grid-template-columns: 1fr;">
      <div>
        <strong>
          {{ $address->label }}
          @if($address->is_default) <span class="badge badge-default">Default</span> @endif
        </strong>
        <span class="muted" style="display:block">{{ $address->name }} — {{ $address->phone }}</span>
        <span class="muted" style="display:block">
          {{ $address->address }}, {{ $address->city }}, {{ $address->state }} - {{ $address->pincode }}
        </span>
      </div>
    </div>
  @empty
    <div class="empty">No saved addresses yet.</div>
  @endforelse
</div>

@endsection