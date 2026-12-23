@php
    $accountUser = session('auth_user', []);
    $accountRole = data_get($accountUser, 'role');
    $accountName = data_get($accountUser, 'name');
    $accountName = is_string($accountName) && trim($accountName) !== ''
        ? $accountName
        : ($accountRole === 'admin' ? 'Admin' : 'Akun');
@endphp

<div class="store-account-nav store-account-nav--{{ $variant ?? 'default' }}">
    @if (session()->has('auth_token') && $accountRole === 'admin')
        <a href="{{ route('admin.dashboard') }}" class="store-account-trigger" aria-label="Dashboard Admin, {{ $accountName }}">
            <span class="store-account-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
            </span>
            <span class="store-account-label"><small>Dashboard Admin</small><strong>{{ $accountName }}</strong></span>
        </a>
    @elseif (session()->has('auth_token') && $accountRole === 'customer')
        <details class="store-account-dropdown">
            <summary class="store-account-trigger">
                <span class="store-account-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
                </span>
                <span class="store-account-label"><small>Akun Anda</small><strong>{{ $accountName }}</strong></span>
                <svg class="store-account-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="store-account-menu">
                <a href="{{ route('store.account') }}">Profil Saya</a>
                <a href="{{ route('store.orders.index') }}">Riwayat Pesanan</a>
                <form action="{{ route('store.logout') }}" method="POST">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            </div>
        </details>
    @else
        <a href="{{ route('store.login') }}" class="store-account-trigger">
            <span class="store-account-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
            </span>
            <span class="store-account-label"><small>Selamat datang</small><strong>Masuk / Daftar</strong></span>
        </a>
    @endif
</div>
