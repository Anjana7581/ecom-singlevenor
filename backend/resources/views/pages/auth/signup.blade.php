@extends('layouts.store')

@section('title', 'Create account — ' . config('store.name'))

@section('content')
<div class="o-auth">
  <h1>Create account</h1>
  <p class="sub">Save your favourites and track your orders.</p>

  @if ($errors->any())
    <div class="o-alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif

  <form method="POST" action="{{ route('signup.post') }}">
    @csrf
    <div class="o-auth__row">
      <div class="o-field">
        <label for="fname">First name</label>
        <input type="text" id="fname" name="fname" value="{{ old('fname') }}" required />
      </div>
      <div class="o-field">
        <label for="lname">Last name</label>
        <input type="text" id="lname" name="lname" value="{{ old('lname') }}" required />
      </div>
    </div>
    <div class="o-field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="{{ old('email') }}" required />
    </div>
    <div class="o-field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="At least 8 characters" required />
    </div>
    <div class="o-field">
      <label for="password_confirmation">Confirm password</label>
      <input type="password" id="password_confirmation" name="password_confirmation" required />
    </div>
    <label class="o-auth__check"><input type="checkbox" name="terms" value="1" required /> I agree to the Terms &amp; Conditions</label>
    <button type="submit" class="o-btn o-btn--solid o-btn--block">Create account</button>
  </form>

  <p class="o-auth__alt">Already have an account? <a href="{{ route('signin') }}">Sign in</a></p>
</div>
@endsection