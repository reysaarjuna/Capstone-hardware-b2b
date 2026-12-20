<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $product->name }} - DESNET Hardware</title>
    @vite(['resources/css/app.css', 'resources/css/store.css'])
</head>
<body class="product-detail-page">

    <div class="pd-topbar">
        <div class="pd-container pd-topbar-inner">
            <span>Solusi Hardware dan Networking untuk Bisnis Anda</span>
            <span>Butuh bantuan? Hubungi tim DESNET</span>
        </div>
    </div>

    <header class="pd-header">
        <div class="pd-container pd-header-inner">
            <a href="{{ route('store.home') }}" class="pd-logo" aria-label="DESNET Hardware - Beranda">
                <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                <span class="pd-logo-caption">HARDWARE SOLUTIONS</span>
            </a>

            <form class="pd-search" action="{{ route('store.catalog') }}" method="GET">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg>
                <input type="search" name="search" placeholder="Cari router, switch, access point..." aria-label="Cari produk">
                <button type="submit">Cari Produk</button>
            </form>

            <div class="pd-header-actions">
                @if (session()->has('auth_token'))
                    <a href="{{ route('store.account') }}" class="pd-header-action">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M5 21a7 7 0 0 1 14 0"></path></svg>
                        <span>Akun Saya</span>
                    </a>
                @else
                    <a href="{{ route('store.login') }}" class="pd-header-action">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M5 21a7 7 0 0 1 14 0"></path></svg>
                        <span>Masuk</span>
                    </a>
                @endif
                <a href="{{ route('store.cart') }}" class="pd-header-action">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 2-1.6L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                    <span>Keranjang</span>
                </a>
            </div>
        </div>
    </header>

    <nav class="pd-navigation">
        <div class="pd-container pd-nav-inner">
            <a href="{{ route('store.home') }}">Beranda</a>
            <a href="{{ route('store.home') }}#kategori">Kategori</a>
            <a href="{{ route('store.catalog') }}" class="is-active">Produk</a>
            <a href="{{ route('store.home') }}#keunggulan">Tentang Kami</a>
            <a href="{{ route('store.home') }}#kontak">Kontak</a>
        </div>
    </nav>

    <main class="pd-main">
        <div class="pd-container">
            <div class="pd-breadcrumb">
                <a href="{{ route('store.home') }}">Beranda</a>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                <a href="{{ route('store.catalog') }}">Katalog Produk</a>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                <span>{{ $product->name }}</span>
            </div>

            <section class="pd-product-card">
                <div class="pd-gallery">
                    <div class="pd-main-image">
                        @if ($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}">
                        @else
                            <div class="pd-image-placeholder">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4-9 4-9-4Z"></path><path d="M3 7v10l9 4 9-4V7M12 11v10"></path></svg>
                                <span>{{ strtoupper($product->brand ?? 'HARDWARE') }}</span>
                                <small>Gambar produk belum tersedia</small>
                            </div>
                        @endif
                    </div>
                    <div class="pd-image-caption">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18M3 12h18"></path></svg>
                        <span>Produk hardware pilihan untuk kebutuhan bisnis</span>
                    </div>
                </div>

                <div class="pd-product-info">
                    <div class="pd-product-labels">
                        <span class="pd-category">{{ $product->category->name ?? 'Produk Hardware' }}</span>
                        @if ($product->stock > 0)
                            <span class="pd-stock-badge is-available"><span></span> Tersedia</span>
                        @else
                            <span class="pd-stock-badge is-empty"><span></span> Stok Habis</span>
                        @endif
                    </div>

                    <h1>{{ $product->name }}</h1>

                    <div class="pd-brand-line">
                        <span>Brand</span>
                        <strong>{{ $product->brand ?? 'Tidak dicantumkan' }}</strong>
                        <span class="pd-meta-divider"></span>
                        <span>SKU: <strong>{{ $product->sku ?? '-' }}</strong></span>
                    </div>

                    <div class="pd-price-panel">
                        <span class="pd-price-label">Harga produk</span>
                        <strong>Rp {{ number_format($product->price, 0, ',', '.') }}</strong>
                        <small>Harga yang ditampilkan dalam Rupiah (IDR).</small>
                    </div>

                    <div class="pd-stock-info">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7 12 3 4 7v10l8 4 8-4V7Z"></path><path d="m4 7 8 4 8-4M12 11v10M8 5l8 4"></path></svg>
                        <div>
                            <strong>Ketersediaan Produk</strong>
                            @if ($product->stock > 0)
                                <span>Stok tersedia: {{ $product->stock }} unit</span>
                            @else
                                <span class="pd-out-of-stock">Produk sedang tidak tersedia.</span>
                            @endif
                        </div>
                    </div>

                    @if (session('success'))
                        <div class="pd-alert pd-alert-success">{{ session('success') }}</div>
                    @endif
                    @if ($errors->has('cart'))
                        <div class="pd-alert pd-alert-error">{{ $errors->first('cart') }}</div>
                    @endif

                    <div class="pd-purchase">
                        @if ($product->stock > 0)
                            <form action="{{ route('store.cart.add') }}" method="POST">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <label for="pd-quantity">Jumlah pembelian</label>
                                <div class="pd-purchase-controls">
                                    <input type="number" id="pd-quantity" name="quantity" value="{{ old('quantity', 1) }}" min="1" max="{{ $product->stock }}" required>
                                    <button type="submit">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 2-1.6L22 8H6"></path><circle cx="10" cy="20" r="1"></circle><circle cx="18" cy="20" r="1"></circle></svg>
                                        Tambah ke Keranjang
                                    </button>
                                </div>
                                <small>Maksimal pembelian {{ $product->stock }} unit.</small>
                            </form>
                        @else
                            <button class="pd-disabled-button" type="button" disabled>Stok Habis</button>
                        @endif
                    </div>

                    <div class="pd-trust-row">
                        <div>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-3Z"></path><path d="m9 12 2 2 4-4"></path></svg>
                            <span>Produk terdata</span>
                        </div>
                        <div>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z"></path><circle cx="7.5" cy="19" r="1.5"></circle><circle cx="17.5" cy="19" r="1.5"></circle></svg>
                            <span>Dukungan pengadaan</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="pd-details-section">
                <div class="pd-section-heading">
                    <span>DETAIL PRODUK</span>
                    <h2>Informasi dan Spesifikasi</h2>
                    <p>Informasi utama produk untuk membantu kebutuhan pengadaan Anda.</p>
                </div>
                <div class="pd-details-grid">
                    <div class="pd-description-card">
                        <h3>Deskripsi Produk</h3>
                        <p>{{ $product->description ?? 'Deskripsi produk belum tersedia.' }}</p>
                    </div>
                    <div class="pd-spec-card">
                        <h3>Spesifikasi Produk</h3>
                        <div class="pd-spec-list">
                            <div><span>SKU</span><strong>{{ $product->sku ?? '-' }}</strong></div>
                            <div><span>Brand</span><strong>{{ $product->brand ?? '-' }}</strong></div>
                            <div><span>Kategori</span><strong>{{ $product->category->name ?? '-' }}</strong></div>
                            <div><span>Berat</span><strong>{{ $product->weight !== null ? number_format((float) $product->weight, 2, ',', '.') . ' kg' : '-' }}</strong></div>
                            <div><span>Garansi</span><strong>{{ $product->warranty ?? '-' }}</strong></div>
                            <div><span>Stok</span><strong>{{ $product->stock }} unit</strong></div>
                        </div>
                    </div>
                </div>
            </section>

            <a href="{{ route('store.catalog') }}" class="pd-back-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"></path></svg>
                Kembali ke Katalog Produk
            </a>
        </div>
    </main>

    <footer class="pd-footer">
        <div class="pd-container pd-footer-inner">
            <div class="pd-footer-brand">
                <a href="{{ route('store.home') }}" class="pd-logo">
                    <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                    <span class="pd-logo-caption">HARDWARE SOLUTIONS</span>
                </a>
                <p>Platform katalog dan pengadaan perangkat hardware serta networking untuk kebutuhan bisnis.</p>
            </div>
            <div class="pd-footer-links">
                <strong>Navigasi</strong>
                <a href="{{ route('store.home') }}">Beranda</a>
                <a href="{{ route('store.catalog') }}">Katalog Produk</a>
                <a href="{{ route('store.cart') }}">Keranjang</a>
            </div>
        </div>
        <div class="pd-container pd-footer-bottom">© {{ date('Y') }} DESNET Hardware. Capstone Project.</div>
    </footer>
</body>
</html>
