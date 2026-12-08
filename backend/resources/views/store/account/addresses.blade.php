@extends('layouts.account')

@section('page_title', 'My Addresses')
@section('page_subtitle', 'Manage your delivery addresses.')

@section('account_content')

@if($errors->any())
  <div class="a-alert">
    <ul>
      @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
  </div>
@endif

{{-- Add new address — OPEN by default if user has no address yet, same order as checkout --}}
<details class="add-new" @if($addresses->isEmpty() || ($errors->any() && old('label') !== null && !old('_method'))) open @endif>
  <summary><span class="a-btn">+ Add New Address</span></summary>

  <div class="acct-card" style="margin-top:16px">
    <h2>{{ $addresses->isEmpty() ? 'Add Your Delivery Address' : 'Add New Address' }}</h2>
    @if($addresses->isEmpty())
      <p class="muted" style="margin-bottom:16px">Add it once here — it will show automatically at checkout. No need to type it again.</p>
    @endif

    <form method="POST" action="{{ route('store.account.addresses.store') }}">
      @csrf

      <div class="acct-grid">
        {{-- Same order as checkout --}}
        <div class="field">
          <label for="new_name">Full Name</label>
          <input id="new_name" name="name" value="{{ old('name', auth()->user()?->name) }}" required>
        </div>
        <div class="field">
          <label for="new_phone">Phone / WhatsApp</label>
          <input id="new_phone" name="phone" value="{{ old('phone') }}" placeholder="10 digit mobile number" required>
        </div>
        <div class="field full">
          <label for="new_address">Full Address</label>
          <textarea id="new_address" name="address" rows="3" placeholder="House / building, street, landmark" required>{{ old('address') }}</textarea>
        </div>
        <div class="field">
          <label for="new_post_name">Post Name (Post Office)</label>
          <input id="new_post_name" name="post_name" value="{{ old('post_name') }}" placeholder="e.g. Thenhippalam" required>
        </div>
        <div class="field">
          <label for="new_city">City / town</label>
          <input id="new_city" name="city" value="{{ old('city') }}" required>
        </div>
        <div class="field">
          <label for="new_pincode">Pincode</label>
          <input id="new_pincode" name="pincode" value="{{ old('pincode') }}" required>
        </div>
        <div class="field">
          <label for="new_state">State</label>
          <input id="new_state" name="state" value="{{ old('state', 'Kerala') }}" required>
        </div>
        <div class="field">
          <label for="new_label">Address Label</label>
          <input id="new_label" name="label" value="{{ old('label', 'Home') }}" required>
        </div>
      </div>

      <label class="check">
        <input type="checkbox" name="is_default" value="1" {{ $addresses->isEmpty() ? 'checked' : '' }}>
        Set as default address
      </label>

      <div style="margin-top:18px">
        <button type="submit" class="a-btn">Save Address</button>
      </div>
    </form>
  </div>
</details>

{{-- Saved addresses --}}
@if($addresses->isEmpty())
  {{-- No empty card anymore — form above is already open --}}
@else
  <div class="addr-grid" style="margin-top:20px">
    @foreach($addresses as $address)
      <div class="addr-card @if($address->is_default) is-default @endif">
        <div class="addr-card__top">
          <h3>{{ $address->label }}</h3>
          @if($address->is_default)
            <span class="badge badge-default">Default</span>
          @endif
        </div>

        <p><strong>{{ $address->name }}</strong></p>
        <p class="muted">{{ $address->phone }}</p>
        <p>{{ $address->address }}, {{ $address->post_name ? $address->post_name.', ' : '' }}{{ $address->city }}, {{ $address->state }} - {{ $address->pincode }}</p>

        <div class="addr-actions">
          @if(!$address->is_default)
            <form method="POST" action="{{ route('store.account.addresses.default', $address->id) }}">
              @csrf
              @method('PATCH')
              <button type="submit" class="a-btn a-btn--ghost a-btn--sm">Set as Default</button>
            </form>
          @endif

          <form method="POST"
                action="{{ route('store.account.addresses.delete', $address->id) }}"
                onsubmit="return confirm('Are you sure you want to delete this address?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="a-btn a-btn--danger a-btn--sm">Delete</button>
          </form>
        </div>

        <details class="addr-edit">
          <summary>Edit address</summary>

          <form method="POST" action="{{ route('store.account.addresses.update', $address->id) }}">
            @csrf
            @method('PATCH')

            <div class="acct-grid">
              {{-- Same order as checkout --}}
              <div class="field">
                <label>Full Name</label>
                <input name="name" value="{{ $address->name }}" required>
              </div>
              <div class="field">
                <label>Phone / WhatsApp</label>
                <input name="phone" value="{{ $address->phone }}" required>
              </div>
              <div class="field full">
                <label>Full Address</label>
                <textarea name="address" rows="3" required>{{ $address->address }}</textarea>
              </div>
              <div class="field">
                <label>Post Name (Post Office)</label>
                <input name="post_name" value="{{ $address->post_name }}" placeholder="e.g. Thenhippalam" required>
              </div>
              <div class="field">
                <label>City / town</label>
                <input name="city" value="{{ $address->city }}" required>
              </div>
              <div class="field">
                <label>Pincode</label>
                <input name="pincode" value="{{ $address->pincode }}" required>
              </div>
              <div class="field">
                <label>State</label>
                <input name="state" value="{{ $address->state }}" required>
              </div>
              <div class="field">
                <label>Address Label</label>
                <input name="label" value="{{ $address->label }}" required>
              </div>
            </div>

            <div style="margin-top:16px">
              <button type="submit" class="a-btn a-btn--sm">Update Address</button>
            </div>
          </form>
        </details>
      </div>
    @endforeach
  </div>
@endif

@endsection