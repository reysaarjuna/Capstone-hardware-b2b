<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Akun Saya | DESNET Hardware</title>
@vite(['resources/css/app.css', 'resources/css/store.css'])
</head>
<body class="dprofile-page">
<div class="dprofile-topbar"><div class="dprofile-wrap"><span>Solusi Hardware dan Networking untuk Bisnis Anda</span><span>Butuh bantuan? Hubungi tim DESNET</span></div></div>
<header class="dprofile-header"><div class="dprofile-wrap dprofile-header-inner">
<a class="dprofile-logo catalog-logo" href="{{ route('store.home') }}" aria-label="DESNET Hardware Solutions">
    <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
    <span class="catalog-logo-divider"></span>
    <span class="catalog-logo-caption">HARDWARE<br><strong>SOLUTIONS</strong></span>
</a>
<div class="dprofile-header-actions">
    @if (session('auth_user.role') !== 'admin')
        <a class="dprofile-catalog" href="{{ route('store.catalog') }}">Jelajahi Produk <span>→</span></a>
    @endif
    @include('store.partials.account-navigation', ['variant' => 'profile'])
</div>
</div></header>
<nav class="dprofile-nav"><div class="dprofile-wrap">
    @if (session('auth_user.role') === 'admin')
        <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a><span>/</span><span>Akun Admin</span>
    @else
        <a href="{{ route('store.home') }}">Beranda</a><span>/</span><span>Akun Saya</span>
    @endif
</div></nav>
<main class="dprofile-main">
@if (session('auth_user.role') === 'admin')
<div class="dprofile-wrap">
    <div class="dprofile-title"><span>ADMIN ACCOUNT</span><h1>Akun Admin</h1><p>Gunakan dashboard administrasi untuk mengelola operasional DESNET.</p></div>
    <a class="dprofile-admin-link" href="{{ route('admin.dashboard') }}">Buka Dashboard Admin <span aria-hidden="true">→</span></a>
</div>
@else
<div class="dprofile-wrap">
<div class="dprofile-title"><span>CUSTOMER ACCOUNT</span><h1>Akun Saya</h1><p>Kelola informasi akun dan akses layanan DESNET Hardware.</p></div>
@if (session('success'))<div class="dprofile-alert">{{ session('success') }}</div>@endif
</div>
@include('store.partials.category-grid', ['containerClass' => 'dprofile-wrap'])
<div class="dprofile-wrap">
<div class="dprofile-layout">
<aside class="dprofile-sidebar">
<div class="dprofile-user"><div class="dprofile-avatar">{{ strtoupper(substr($user['name'] ?? 'P', 0, 1)) }}</div><h2>{{ $user['name'] ?? 'Pelanggan DESNET' }}</h2><p>{{ $user['email'] ?? '-' }}</p><b><i class="dprofile-dot"></i> Akun Aktif</b></div>
<div class="dprofile-menu"><small>MENU AKUN</small><a class="active" href="#profil"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.6-3.3 3.1-5 7-5s6.4 1.7 7 5"/></svg>Informasi Profil</a>
<a href="{{ route('store.orders.index') }}"><svg viewBox="0 0 24 24"><path d="M4 5h16v15H4zM8 9h8M8 13h8M8 17h4"/></svg>Riwayat Pesanan</a>
<a href="{{ route('store.catalog') }}"><svg viewBox="0 0 24 24"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/></svg>Jelajahi Produk</a>
<a href="{{ route('store.home') }}"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10H3zM9 20v-6h6v6"/></svg>Beranda DESNET</a></div>
<form action="{{ route('store.logout') }}" method="POST" class="dprofile-logout">@csrf<button type="submit"><svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5m5 5H3m10-9h5a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-5"/></svg>Keluar dari Akun</button></form>
</aside>
<section class="dprofile-card" id="profil">
<div class="dprofile-card-heading"><div><span>ACCOUNT OVERVIEW</span><h2>Informasi Profil</h2><p>Informasi dasar akun pelanggan yang terdaftar di DESNET Hardware.</p></div><b>ID #{{ $user['id'] ?? '-' }}</b></div>
<div class="dprofile-info-grid">
<div class="dprofile-info"><i><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.6-3.3 3.1-5 7-5s6.4 1.7 7 5"/></svg></i><div><small>Nama Lengkap</small><strong>{{ $user['name'] ?? '-' }}</strong></div></div>
<div class="dprofile-info"><i><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg></i><div><small>Alamat Email</small><strong>{{ $user['email'] ?? '-' }}</strong></div></div>
<div class="dprofile-info"><i><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h5"/></svg></i><div><small>ID Pelanggan</small><strong>#{{ $user['id'] ?? '-' }}</strong></div></div>
<div class="dprofile-info"><i class="green"><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></i><div><small>Status Akun</small><strong class="green-text">Aktif</strong></div></div>
</div>
<div class="dprofile-note"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg> Informasi di atas merupakan data akun yang saat ini tersimpan. Untuk kebutuhan perubahan data, silakan hubungi tim DESNET.</div>
<div class="dprofile-cta"><div><strong>Butuh perangkat untuk bisnis Anda?</strong><p>Temukan berbagai produk hardware dan networking di katalog DESNET.</p></div><a href="{{ route('store.catalog') }}">Lihat Katalog Produk <span aria-hidden="true">→</span></a></div>
</section>
</div></div>
@endif
</main>
<footer class="dprofile-footer"><div class="dprofile-wrap"><span>© {{ date('Y') }} DESNET Hardware. All Rights Reserved.</span><a href="{{ route('store.home') }}">DESNET Hardware</a></div></footer>
</body></html>
