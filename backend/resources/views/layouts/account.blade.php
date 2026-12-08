@extends('layouts.store')

@section('title', 'My Account · ' . config('store.name'))

@section('content')
<style>
  .acct-wrap { display: grid; grid-template-columns: 270px minmax(0, 1fr); gap: 28px; padding: 32px 0 56px; align-items: start; }
  .acct-card { background: #fff; border: 1px solid #E5E7EB; border-radius: 16px; padding: 24px; }
  .acct-card + .acct-card { margin-top: 20px; }
  .acct-card h2 { font-size: 18px; margin: 0 0 18px; }
  .acct-card__head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
  .acct-card__head h2 { margin: 0; }

  /* Sidebar */
  .acct-side { background: #fff; border: 1px solid #E5E7EB; border-radius: 16px; padding: 20px; position: sticky; top: 90px; }
  .acct-user { display: flex; align-items: center; gap: 12px; padding-bottom: 16px; margin-bottom: 12px; border-bottom: 1px solid #E5E7EB; }
  .acct-avatar { width: 46px; height: 46px; flex: none; border-radius: 50%; background: #4F46E5; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 18px; }
  .acct-user strong { display: block; font-size: 15px; line-height: 1.3; }
  .acct-user span { display: block; font-size: 12.5px; color: #6B7280; word-break: break-all; }
  .acct-nav { display: flex; flex-direction: column; gap: 4px; }
  .acct-nav a, .acct-nav button {
    display: flex; align-items: center; gap: 10px; width: 100%; padding: 11px 12px; border-radius: 10px;
    font: inherit; font-size: 14.5px; font-weight: 500; color: #374151; background: none; border: 0; cursor: pointer; text-decoration: none; text-align: left;
  }
  .acct-nav a:hover, .acct-nav button:hover { background: #F3F4F6; }
  .acct-nav a[aria-current="page"] { background: #EEF2FF; color: #4F46E5; font-weight: 600; }
  .acct-nav .logout { color: #B91C1C; margin-top: 8px; border-top: 1px solid #E5E7EB; border-radius: 0 0 10px 10px; padding-top: 14px; }
  .acct-nav .logout:hover { background: #FEF2F2; }

  /* Page head */
  .acct-head { margin-bottom: 22px; }
  .acct-head h1 { font-size: 28px; margin: 0 0 4px; }
  .acct-head p { margin: 0; color: #6B7280; }

  /* Stats */
  .acct-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 20px; }
  .acct-stat { background: #fff; border: 1px solid #E5E7EB; border-radius: 16px; padding: 20px; }
  .acct-stat p { margin: 0 0 6px; color: #6B7280; font-size: 13.5px; }
  .acct-stat h3 { margin: 0; font-size: 26px; }
  .acct-stat h3.sm { font-size: 18px; padding-top: 6px; }

  /* Forms */
  .acct-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
  .acct-grid .full { grid-column: 1 / -1; }
  .acct-two { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
  .acct-two .acct-card + .acct-card { margin-top: 0; }
  .field { margin-bottom: 16px; }
  .acct-grid .field { margin-bottom: 0; }
  .field label { display: block; font-size: 13.5px; font-weight: 600; margin-bottom: 6px; color: #374151; }
  .field input, .field textarea {
    width: 100%; padding: 11px 14px; font: inherit; font-size: 14.5px; color: #111827; background: #fff;
    border: 1px solid #D1D5DB; border-radius: 10px; outline: none; transition: border-color .15s, box-shadow .15s;
  }
  .field input:focus, .field textarea:focus { border-color: #4F46E5; box-shadow: 0 0 0 3px rgba(79,70,229,.15); }
  .field .err { color: #B91C1C; font-size: 12.5px; margin: 4px 0 0; }
  .check { display: flex; align-items: center; gap: 8px; margin-top: 14px; font-size: 14px; cursor: pointer; }

  /* Buttons */
  .a-btn { display: inline-flex; align-items: center; justify-content: center; padding: 11px 20px; border-radius: 10px; font: inherit; font-size: 14.5px; font-weight: 600; background: #4F46E5; color: #fff; border: 0; cursor: pointer; text-decoration: none; }
  .a-btn:hover { background: #4338CA; color: #fff; }
  .a-btn--ghost { background: #fff; color: #374151; border: 1px solid #D1D5DB; }
  .a-btn--ghost:hover { background: #F3F4F6; color: #111827; }
  .a-btn--sm { padding: 8px 14px; font-size: 13.5px; }
  .a-btn--danger { background: #fff; color: #B91C1C; border: 1px solid #FECACA; }
  .a-btn--danger:hover { background: #FEF2F2; color: #B91C1C; }
  .a-link { color: #4F46E5; font-weight: 600; font-size: 14px; text-decoration: none; background: none; border: 0; cursor: pointer; font-family: inherit; padding: 0; }
  .a-link:hover { text-decoration: underline; }

  /* Alerts */
  .a-alert { padding: 12px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 18px; background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }
  .a-alert ul { margin: 0; padding-left: 18px; }

  /* Badges */
  .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; text-transform: capitalize; background: #F3F4F6; color: #4B5563; }
  .badge-pending, .badge-processing, .badge-confirmed { background: #FEF3C7; color: #92400E; }
  .badge-shipped { background: #DBEAFE; color: #1E40AF; }
  .badge-delivered, .badge-completed, .badge-paid, .badge-success { background: #D1FAE5; color: #065F46; }
  .badge-cancelled, .badge-failed, .badge-refunded { background: #FEE2E2; color: #991B1B; }
  .badge-default { background: #EEF2FF; color: #4F46E5; }

  /* Order rows */
  .order-row { display: grid; grid-template-columns: 1.3fr 1fr 1fr auto; gap: 16px; align-items: center; padding: 16px 0; border-bottom: 1px solid #E5E7EB; }
  .order-row:last-child { border-bottom: 0; padding-bottom: 0; }
  .order-row:first-of-type { padding-top: 0; }
  .order-row strong { display: block; }
  .muted { color: #6B7280; font-size: 13px; }
  .empty { text-align: center; padding: 28px 10px; color: #6B7280; }
  .empty .a-btn { margin-top: 14px; }

  /* Address cards */
  .addr-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
  .addr-card { background: #fff; border: 1px solid #E5E7EB; border-radius: 16px; padding: 20px; display: flex; flex-direction: column; gap: 10px; }
  .addr-card.is-default { border-color: #4F46E5; box-shadow: 0 0 0 1px #4F46E5 inset; }
  .addr-card__top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
  .addr-card__top h3 { margin: 0; font-size: 16px; }
  .addr-card p { margin: 0; font-size: 14px; line-height: 1.5; }
  .addr-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 4px; }
  .addr-actions form { margin: 0; }
  details.addr-edit { border-top: 1px solid #E5E7EB; margin-top: 6px; padding-top: 12px; }
  details.addr-edit summary { cursor: pointer; font-weight: 600; font-size: 14px; color: #4F46E5; list-style: none; }
  details.addr-edit summary::-webkit-details-marker { display: none; }
  details.addr-edit[open] summary { margin-bottom: 14px; }
  details.add-new { margin-bottom: 20px; }
  details.add-new > summary { list-style: none; cursor: pointer; }
  details.add-new > summary::-webkit-details-marker { display: none; }
  details.add-new[open] > summary { display: none; }

  /* Order detail */
  .line-item { display: flex; justify-content: space-between; gap: 16px; padding: 14px 0; border-bottom: 1px solid #E5E7EB; }
  .line-item:last-of-type { border-bottom: 0; }
  .line-item strong { display: block; }
  .totals { max-width: 340px; margin-left: auto; margin-top: 16px; }
  .totals div { display: flex; justify-content: space-between; padding: 6px 0; font-size: 14.5px; }
  .totals .grand { border-top: 1px solid #E5E7EB; margin-top: 6px; padding-top: 12px; font-weight: 700; font-size: 17px; }
  .info-list p { margin: 0 0 8px; font-size: 14.5px; display: flex; justify-content: space-between; gap: 12px; }
  .info-list p span:first-child { color: #6B7280; }
  .info-list p.block { display: block; }

  .pager { display: flex; justify-content: space-between; align-items: center; margin-top: 20px; }

  @media (max-width: 900px) {
    .acct-wrap { grid-template-columns: 1fr; padding-top: 20px; }
    .acct-side { position: static; }
    .acct-nav { flex-direction: row; overflow-x: auto; gap: 6px; }
    .acct-nav a, .acct-nav button { width: auto; white-space: nowrap; }
    .acct-nav .logout { margin: 0; border: 0; padding-top: 11px; }
    .acct-stats, .acct-two, .addr-grid { grid-template-columns: 1fr; }
    .order-row { grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 560px) {
    .acct-grid { grid-template-columns: 1fr; }
  }
</style>

<div class="container">
  <div class="acct-wrap">
    <aside class="acct-side">
      <div class="acct-user">
        <div class="acct-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
        <div>
          <strong>{{ auth()->user()->name }}</strong>
          <span>{{ auth()->user()->email }}</span>
        </div>
      </div>

      <nav class="acct-nav" aria-label="Account">
        <a href="{{ route('store.account.index') }}" @if (request()->routeIs('store.account.index')) aria-current="page" @endif>Overview</a>
        <a href="{{ route('store.account.orders') }}" @if (request()->routeIs('store.account.orders*')) aria-current="page" @endif>My Orders</a>
        <a href="{{ route('store.account.addresses') }}" @if (request()->routeIs('store.account.addresses*')) aria-current="page" @endif>Addresses</a>
        <a href="{{ route('store.wishlist') }}">♥ Wishlist</a>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="logout">Sign out</button>
        </form>
      </nav>
    </aside>

    <section class="acct-main">
      <div class="acct-head">
        <h1>@yield('page_title')</h1>
        <p>@yield('page_subtitle')</p>
      </div>

      @yield('account_content')
    </section>
  </div>
</div>
@endsection