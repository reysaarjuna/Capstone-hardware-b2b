<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - DESNET Hardware</title>
    @vite(['resources/css/app.css', 'resources/css/store.css'])
</head>
<body class="auth-page">

    <!-- TOPBAR -->
    <div class="topbar">
        <div class="container topbar-content">
            <span>Solusi Hardware dan Networking untuk Bisnis Anda</span>
            <span>Butuh bantuan? Hubungi tim kami</span>
        </div>
    </div>

    <!-- HEADER -->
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

    <!-- REGISTER FORM -->
    <main class="auth-container">
        <div class="auth-card">

            <div class="auth-heading">
                <span class="auth-eyebrow">CUSTOMER ACCOUNT</span>
                <h1>Buat Akun Baru</h1>
                <p>Daftarkan diri Anda untuk mulai berbelanja di DESNET Hardware.</p>
            </div>

            @if ($errors->any())
                <div class="auth-alert error">
                    <ul style="margin: 0; padding-left: 18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('store.register.submit') }}" method="POST">
                @csrf

                <!-- NAMA -->
                <div class="auth-form-group">
                    <label for="name">Nama Lengkap</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        placeholder="Masukkan nama lengkap"
                        autocomplete="name"
                        required
                    >
                </div>

                <!-- EMAIL -->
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

                <!-- PASSWORD -->
                <div class="auth-form-group">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimal 8 karakter"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <!-- KONFIRMASI PASSWORD -->
                <div class="auth-form-group">
                    <label for="password_confirmation">Konfirmasi Password</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        placeholder="Masukkan ulang password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit" class="auth-submit">
                    Daftar Sekarang
                </button>
            </form>

            <div class="auth-switch">
                Sudah memiliki akun?
                <a href="{{ route('store.login') }}">Login di Sini</a>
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
