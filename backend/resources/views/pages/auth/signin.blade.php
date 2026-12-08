@extends('layouts.store')

@section('title', 'Sign in — ' . config('store.name'))

@section('content')
<div class="o-auth">
  <h1>Sign in</h1>
  <p class="sub">Welcome back. Enter your email and password.</p>

  @if ($errors->any())
    <div class="o-alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
  @endif

  <form method="POST" action="{{ route('signin.post') }}">
    @csrf
    <div class="o-field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus />
    </div>
    <div class="o-field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="Enter your password" required />
    </div>
    <label class="o-auth__check"><input type="checkbox" name="remember" value="1" /> Keep me signed in</label>
    <button type="submit" class="o-btn o-btn--solid o-btn--block">Sign in</button>
  </form>

  <p class="o-auth__alt">New here? <a href="{{ route('signup') }}">Create an account</a></p>
</div>
@endsection