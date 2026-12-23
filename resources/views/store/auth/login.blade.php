<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - DESNET Hardware</title>
    @vite(['resources/css/app.css', 'resources/css/store.css'])
</head>
<body class="auth-page">

    <div class="topbar">
        <div class="container topbar-content">
            <span>Solusi Hardware dan Networking untuk Bisnis Anda</span>
            <span>Butuh bantuan? Hubungi tim kami</span>
        </div>
    </div>

    <header class="main-header">
        <div class="container header-content">
            <a href="{{ route('store.home') }}" class="catalog-logo auth-header-logo" aria-label="DESNET Hardware - Beranda">
                <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                <span class="catalog-logo-divider"></span>
                <span class="catalog-logo-caption">HARDWARE<br><strong>SOLUTIONS</strong></span>
            </a>

            <div class="header-actions">
                <a href="{{ route('store.catalog') }}" class="header-link">
                    <small>Jelajahi Produk</small>
                </a>
            </div>
        </div>
    </header>

    <main class="auth-container">
        <div class="auth-card">
            <div class="auth-heading">
                <span class="auth-eyebrow">DESNET ACCOUNT</span>
                <h1>Selamat Datang Kembali</h1>
                <p>Login untuk melanjutkan ke layanan yang sesuai dengan akses akun Anda.</p>
            </div>

            @if (session('success'))
                <div class="auth-alert success">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="auth-alert error">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('store.login.submit') }}" method="POST">
                @csrf

                <div class="auth-form-group">
                    <label for="email">Alamat Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        required
                    >
                </div>

                <div class="auth-form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit" class="auth-submit">
                    Login ke Akun
                </button>
            </form>

            <div class="auth-switch">
                Belum memiliki akun?
                <a href="{{ route('store.register') }}">Daftar Sekarang</a>
            </div>

            <a href="{{ route('store.home') }}" class="auth-back">
                ← Kembali ke Beranda
            </a>
        </div>
    </main>

    <footer class="store-auth-footer">
        <span>© {{ date('Y') }} DESNET Hardware. </span>
        <a href="{{ route('store.home') }}">Kembali ke beranda</a>
    </footer>

</body>
</html>
