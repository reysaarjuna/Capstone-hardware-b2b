<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja | DESNET Hardware</title>
    @vite(['resources/css/app.css', 'resources/css/store.css'])
</head>
<body class="dcart-page">

    <div class="dcart-topbar">
        <div class="dcart-container dcart-topbar-inner">
            <span>Solusi Hardware dan Networking untuk Bisnis Anda</span>
            <span>Butuh bantuan? Hubungi tim DESNET</span>
        </div>
    </div>

    <header class="dcart-header">
        <div class="dcart-container dcart-header-inner">
            <a href="{{ route('store.home') }}" class="dcart-logo catalog-logo" aria-label="DESNET Hardware Solutions - Beranda">
                <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                <span class="catalog-logo-divider"></span>
                <span class="catalog-logo-caption">HARDWARE<br><strong>SOLUTIONS</strong></span>
            </a>

            <form class="dcart-search" action="{{ route('store.catalog') }}" method="GET">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
                <input type="text" name="search" placeholder="Cari router, switch, access point...">
                <button type="submit">Cari Produk</button>
            </form>

            <div class="dcart-header-actions">
                @include('store.partials.account-navigation', ['variant' => 'cart'])
                @if (session('auth_user.role') !== 'admin')
                    <a href="{{ route('store.cart') }}" class="dcart-header-action is-active">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2l2.1 11.1a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L21 8H6"/><circle cx="9.5" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg>
                        <span>Keranjang</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    <nav class="dcart-nav">
        <div class="dcart-container">
            <a href="{{ route('store.home') }}">Beranda</a>
            <a href="{{ route('store.home') }}#kategori">Kategori</a>
            <a href="{{ route('store.catalog') }}">Produk</a>
            @if (session('auth_user.role') === 'customer')
                <a href="{{ route('store.orders.index') }}">Pesanan Saya</a>
            @endif
            <a href="{{ route('store.home') }}#keunggulan">Tentang Kami</a>
            <a href="{{ route('store.home') }}#kontak">Kontak</a>
        </div>
    </nav>

    <main class="dcart-main">
        <div class="dcart-container">
            <div class="dcart-breadcrumb">
                <a href="{{ route('store.home') }}">Beranda</a>
                <span>/</span>
                <span>Keranjang Belanja</span>
            </div>

            <section class="dcart-heading">
                <div>
                    <span class="dcart-eyebrow">RINGKASAN PESANAN</span>
                    <h1>Keranjang Belanja</h1>
                    <p>Periksa produk dan jumlah pesanan Anda sebelum melanjutkan ke checkout.</p>
                </div>
                <a href="{{ route('store.catalog') }}" class="dcart-back-link">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 18-6-6 6-6M8 12h13"/></svg>
                    Lanjut Belanja
                </a>
            </section>

            @if (session('success'))
                <div class="dcart-alert dcart-alert-success">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="dcart-alert dcart-alert-error">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4m0 4h.01"/><circle cx="12" cy="12" r="9"/></svg>
                    {{ $errors->first() }}
                </div>
            @endif

            @if (count($cart['items'] ?? []) > 0)
                <div class="dcart-layout">
                    <section class="dcart-list-panel">
                        <div class="dcart-panel-heading">
                            <div>
                                <h2>Produk Anda</h2>
                                <p>{{ $cart['total_items'] }} item dalam keranjang</p>
                            </div>
                            <span class="dcart-item-count">{{ $cart['total_items'] }} ITEM</span>
                        </div>

                        <div class="dcart-product-list">
                            @foreach ($cart['items'] as $item)
                                <article class="dcart-product">
                                    <div class="dcart-product-image">
                                        @if (!empty($item['product']['image']))
                                            <img src="{{ asset('storage/' . $item['product']['image']) }}" alt="{{ $item['product']['name'] }}">
                                        @else
                                            <div class="dcart-image-placeholder">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 7 8-4 8 4v10l-8 4-8-4z"/><path d="m4 7 8 4 8-4M12 11v10"/></svg>
                                                <span>Produk DESNET</span>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="dcart-product-content">
                                        <div class="dcart-product-top">
                                            <div class="dcart-product-info">
                                                <span class="dcart-brand">{{ $item['product']['brand'] ?? 'Hardware' }}</span>
                                                <h3>{{ $item['product']['name'] }}</h3>
                                                <p>SKU: {{ $item['product']['sku'] ?? '-' }}</p>
                                                <span class="dcart-stock">
                                                    <span></span>
                                                    Stok tersedia: {{ $item['product']['stock'] }}
                                                </span>
                                            </div>
                                            <div class="dcart-unit-price">
                                                <small>Harga satuan</small>
                                                <strong>Rp{{ number_format($item['product']['price'], 0, ',', '.') }}</strong>
                                            </div>
                                        </div>

                                        <div class="dcart-product-bottom">
                                            <form action="{{ route('store.cart.update', $item['id']) }}" method="POST" class="dcart-quantity-form">
                                                @csrf
                                                @method('PUT')
                                                <label for="quantity-{{ $item['id'] }}">Jumlah</label>
                                                <input
                                                    id="quantity-{{ $item['id'] }}"
                                                    type="number"
                                                    name="quantity"
                                                    value="{{ $item['quantity'] }}"
                                                    min="1"
                                                    max="{{ $item['product']['stock'] }}"
                                                    required
                                                >
                                                <button type="submit">Perbarui</button>
                                            </form>

                                            <div class="dcart-subtotal">
                                                <small>Subtotal produk</small>
                                                <strong>Rp{{ number_format($item['quantity'] * $item['product']['price'], 0, ',', '.') }}</strong>
                                            </div>

                                            <form action="{{ route('store.cart.remove', $item['id']) }}" method="POST" onsubmit="return confirm('Hapus produk ini dari keranjang?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dcart-remove-button" aria-label="Hapus {{ $item['product']['name'] }} dari keranjang">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg>
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <div class="dcart-list-footer">
                            <span>Pastikan jumlah produk sudah sesuai sebelum checkout.</span>
                            <form action="{{ route('store.cart.clear') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin mengosongkan keranjang?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="dcart-clear-button">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg>
                                    Kosongkan keranjang
                                </button>
                            </form>
                        </div>
                    </section>

                    <aside class="dcart-summary">
                        <div class="dcart-summary-heading">
                            <span class="dcart-summary-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h5"/></svg>
                            </span>
                            <div>
                                <h2>Ringkasan Pesanan</h2>
                                <p>Detail belanja Anda</p>
                            </div>
                        </div>

                        <div class="dcart-summary-details">
                            <div class="dcart-summary-row">
                                <span>Total produk</span>
                                <strong>{{ $cart['total_items'] }} item</strong>
                            </div>
                            <div class="dcart-summary-row">
                                <span>Subtotal</span>
                                <strong>Rp{{ number_format($cart['subtotal'], 0, ',', '.') }}</strong>
                            </div>
                        </div>

                        <div class="dcart-summary-total">
                            <span>Total belanja</span>
                            <strong>Rp{{ number_format($cart['subtotal'], 0, ',', '.') }}</strong>
                        </div>

                        <p class="dcart-summary-note">Biaya pengiriman dan informasi pembayaran akan ditampilkan pada proses checkout.</p>

                        <a href="{{ route('store.checkout') }}" class="dcart-checkout-button">
                            Lanjut ke Checkout
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                        </a>

                        <div class="dcart-security-note">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <span>Transaksi aman bersama DESNET</span>
                        </div>
                    </aside>
                </div>
            @else
                <section class="dcart-empty">
                    <div class="dcart-empty-art">
                        <svg viewBox="0 0 64 64" aria-hidden="true">
                            <path d="M8 12h6l5.5 29a5 5 0 0 0 4.9 4h23.2a5 5 0 0 0 4.9-4L57 21H17"/>
                            <circle cx="26" cy="53" r="3.5"/><circle cx="48" cy="53" r="3.5"/>
                            <path d="M27 29h17m-8.5-8.5V38"/>
                        </svg>
                    </div>
                    <span class="dcart-eyebrow">BELUM ADA PESANAN</span>
                    <h2>Keranjang Anda Masih Kosong</h2>
                    <p>Temukan perangkat hardware dan networking yang sesuai dengan kebutuhan bisnis Anda.</p>
                    <a href="{{ route('store.catalog') }}" class="dcart-checkout-button dcart-empty-button">
                        Jelajahi Produk
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </a>
                </section>
            @endif
        </div>
    </main>

    <footer class="dcart-footer">
        <div class="dcart-container dcart-footer-main">
            <div class="dcart-footer-brand">
                <a href="{{ route('store.home') }}" class="dcart-logo catalog-logo" aria-label="DESNET Hardware Solutions">
                    <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                    <span class="catalog-logo-divider"></span>
                    <span class="catalog-logo-caption">HARDWARE<br><strong>SOLUTIONS</strong></span>
                </a>
                <p>Solusi kebutuhan hardware dan networking untuk mendukung perkembangan bisnis Anda.</p>
            </div>
            <div class="dcart-footer-links">
                <strong>Navigasi</strong>
                <a href="{{ route('store.home') }}">Beranda</a>
                <a href="{{ route('store.catalog') }}">Produk</a>
                <a href="{{ route('store.account') }}">Akun Saya</a>
            </div>
            <div class="dcart-footer-links">
                <strong>Layanan</strong>
                <a href="{{ route('store.home') }}#keunggulan">Tentang DESNET</a>
                <a href="{{ route('store.home') }}#kontak">Hubungi Kami</a>
            </div>
        </div>
        <div class="dcart-container dcart-footer-bottom">
            <span>© {{ date('Y') }} DESNET Hardware. All Rights Reserved.</span>
            <span>Solusi Teknologi untuk Bisnis</span>
        </div>
    </footer>

</body>
</html>
