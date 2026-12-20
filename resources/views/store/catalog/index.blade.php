<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Katalog Produk - DESNET Hardware</title>
    @vite(['resources/css/app.css', 'resources/css/store.css'])
</head>
<body class="catalog-page">

    <!-- TOPBAR -->
    <div class="topbar catalog-topbar">
        <div class="container topbar-content">
            <span>Solusi Hardware dan Networking untuk Bisnis Anda</span>
            <span>Butuh bantuan? Hubungi tim kami</span>
        </div>
    </div>

    <!-- HEADER -->
    <header class="main-header catalog-header">
        <div class="container header-content">
            <a href="{{ route('store.home') }}" class="catalog-logo" aria-label="DESNET Hardware - Beranda">
                <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                <span class="catalog-logo-divider"></span>
                <span class="catalog-logo-caption">HARDWARE<br><strong>SOLUTIONS</strong></span>
            </a>

            <form class="search-box catalog-search" action="{{ route('store.catalog') }}" method="GET" role="search">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m20 20-4-4"></path>
                </svg>
                <input
                    type="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari router, switch, access point..."
                    aria-label="Cari produk"
                >
                <input type="hidden" name="category" value="{{ request('category') }}">
                <input type="hidden" name="brand" value="{{ request('brand') }}">
                <input type="hidden" name="sort" value="{{ request('sort', 'newest') }}">
                <button type="submit">Cari Produk</button>
            </form>

            <div class="header-actions catalog-header-actions">
                @if (session()->has('auth_token'))
                    <a href="{{ route('store.account') }}" class="header-link catalog-header-link">
                        <span class="catalog-header-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M20 21a8 8 0 0 0-16 0"></path><circle cx="12" cy="8" r="4"></circle></svg>
                        </span>
                        <span><small>Akun</small><strong>Akun Saya</strong></span>
                    </a>
                @else
                    <a href="{{ route('store.login') }}" class="header-link catalog-header-link">
                        <span class="catalog-header-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M20 21a8 8 0 0 0-16 0"></path><circle cx="12" cy="8" r="4"></circle></svg>
                        </span>
                        <span><small>Selamat datang</small><strong>Login / Daftar</strong></span>
                    </a>
                @endif

                <a href="{{ route('store.cart') }}" class="header-link catalog-header-link">
                    <span class="catalog-header-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                    </span>
                    <span><small>Belanja Anda</small><strong>Keranjang</strong></span>
                </a>
            </div>
        </div>
    </header>

    <!-- NAVIGATION -->
    <nav class="navigation catalog-navigation" aria-label="Navigasi utama">
        <div class="container nav-content">
            <a href="{{ route('store.home') }}">Beranda</a>
            <a href="{{ route('store.home') }}#kategori">Kategori</a>
            <a href="{{ route('store.catalog') }}" class="active" aria-current="page">Semua Produk</a>
            <a href="{{ route('store.home') }}#keunggulan">Tentang DESNET</a>
            <a href="{{ route('store.home') }}#kontak">Kontak</a>
        </div>
    </nav>

    <main class="catalog-section">
        <div class="container">
            <div class="catalog-breadcrumb">
                <a href="{{ route('store.home') }}">Beranda</a>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                <span>Produk</span>
            </div>

            <section class="catalog-intro">
                <div>
                    <span class="section-label">DESNET HARDWARE SOLUTIONS</span>
                    <h1>Katalog Produk</h1>
                    <p>Temukan perangkat hardware dan networking untuk mendukung kebutuhan infrastruktur IT bisnis Anda.</p>
                </div>
                <div class="catalog-intro-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M7 8h10M7 12h6M7 16h3"></path></svg>
                </div>
            </section>

            <div class="catalog-layout">
                <aside class="catalog-sidebar">
                    <form action="{{ route('store.catalog') }}" method="GET">
                        <div class="filter-heading">
                            <div class="filter-heading-title">
                                <span class="catalog-filter-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><path d="M4 7h16M7 12h10m-7 5h4"></path><circle cx="8" cy="7" r="1"></circle><circle cx="15" cy="12" r="1"></circle><circle cx="11" cy="17" r="1"></circle></svg>
                                </span>
                                <h2>Filter Produk</h2>
                            </div>
                            <a href="{{ route('store.catalog') }}">Reset</a>
                        </div>

                        <div class="filter-group">
                            <label for="category">Kategori</label>
                            <select name="category" id="category">
                                <option value="">Semua Kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->slug }}" @selected(request('category') == $category->slug)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="brand">Brand</label>
                            <select name="brand" id="brand">
                                <option value="">Semua Brand</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand }}" @selected(request('brand') == $brand)>
                                        {{ $brand }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <input type="hidden" name="search" value="{{ request('search') }}">
                        <input type="hidden" name="sort" value="{{ request('sort', 'newest') }}">

                        <button type="submit" class="filter-button">
                            Terapkan Filter
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"></path></svg>
                        </button>
                    </form>

                    <div class="catalog-sidebar-note">
                        <span aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"></path><path d="m9 12 2 2 4-4"></path></svg>
                        </span>
                        <p>Butuh bantuan memilih perangkat? Tim DESNET siap membantu kebutuhan bisnis Anda.</p>
                        <a href="{{ route('store.home') }}#kontak">Hubungi kami</a>
                    </div>
                </aside>

                <section class="catalog-content" aria-label="Daftar produk">
                    <div class="catalog-toolbar">
                        <div class="catalog-result">
                            <strong>Semua Produk</strong>
                            <p>
                                Menampilkan {{ $products->firstItem() ?? 0 }}–{{ $products->lastItem() ?? 0 }}
                                dari {{ $products->total() }} produk
                            </p>
                        </div>

                        <form action="{{ route('store.catalog') }}" method="GET" class="catalog-sort-form">
                            <input type="hidden" name="search" value="{{ request('search') }}">
                            <input type="hidden" name="category" value="{{ request('category') }}">
                            <input type="hidden" name="brand" value="{{ request('brand') }}">
                            <label for="sort">Urutkan:</label>
                            <select name="sort" id="sort" onchange="this.form.submit()">
                                <option value="newest" @selected(request('sort', 'newest') == 'newest')>Terbaru</option>
                                <option value="price_asc" @selected(request('sort') == 'price_asc')>Harga Terendah</option>
                                <option value="price_desc" @selected(request('sort') == 'price_desc')>Harga Tertinggi</option>
                                <option value="name" @selected(request('sort') == 'name')>Nama Produk</option>
                            </select>
                        </form>
                    </div>

                    <div class="product-grid catalog-product-grid">
                        @forelse ($products as $product)
                            <article class="product-card catalog-product-card">
                                <a href="{{ route('store.product.detail', $product->slug) }}" class="catalog-product-media" aria-label="Lihat {{ $product->name }}">
                                    @if ($product->image)
                                        <img
                                            src="{{ asset('storage/' . $product->image) }}"
                                            alt="{{ $product->name }}"
                                            loading="lazy"
                                        >
                                    @else
                                        <span class="catalog-product-placeholder" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path d="m21 8-9-5-9 5v8l9 5 9-5V8Z"></path><path d="m3.3 7.5 8.7 5 8.7-5M12 22V12.5M7.5 5.5l9 5"></path></svg>
                                        </span>
                                    @endif
                                    <span class="catalog-stock-badge {{ ($product->stock ?? 0) > 0 ? 'is-available' : 'is-empty' }}">
                                        {{ ($product->stock ?? 0) > 0 ? 'Tersedia' : 'Stok habis' }}
                                    </span>
                                </a>

                                <div class="product-info catalog-product-info">
                                    <div class="catalog-product-meta">
                                        <span class="product-category">{{ $product->category->name ?? 'Umum' }}</span>
                                        @if (!empty($product->brand))
                                            <span class="catalog-product-brand">{{ $product->brand }}</span>
                                        @endif
                                    </div>

                                    <h3>
                                        <a href="{{ route('store.product.detail', $product->slug) }}">{{ $product->name }}</a>
                                    </h3>

                                    <p class="catalog-product-sku">SKU: {{ $product->sku ?? '-' }}</p>
                                    <p class="product-desc">{{ $product->description ?? 'Informasi produk belum tersedia.' }}</p>

                                    <div class="catalog-stock-text">
                                        <span class="catalog-stock-dot {{ ($product->stock ?? 0) > 0 ? 'is-available' : 'is-empty' }}"></span>
                                        {{ ($product->stock ?? 0) > 0 ? 'Stok: ' . $product->stock . ' unit' : 'Stok tidak tersedia' }}
                                    </div>

                                    <div class="product-bottom catalog-product-bottom">
                                        <span class="sample-price">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                                        <a href="{{ route('store.product.detail', $product->slug) }}" class="product-arrow" aria-label="Lihat detail {{ $product->name }}">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"></path></svg>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @empty
                            <div class="catalog-empty">
                                <span class="catalog-empty-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path><path d="M8 11h6"></path></svg>
                                </span>
                                <h3>Produk tidak ditemukan</h3>
                                <p>Coba gunakan kata pencarian atau filter kategori yang berbeda.</p>
                                <a href="{{ route('store.catalog') }}" class="btn-primary">Lihat Semua Produk</a>
                            </div>
                        @endforelse
                    </div>

                    @if ($products->hasPages())
                        <div class="catalog-pagination">
                            {{ $products->withQueryString()->links() }}
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </main>

    <footer class="footer catalog-footer">
        <div class="container footer-content">
            <div>
                <a href="{{ route('store.home') }}" class="catalog-logo catalog-footer-logo" aria-label="DESNET Hardware - Beranda">
                    <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                    <span class="catalog-logo-divider"></span>
                    <span class="catalog-logo-caption">HARDWARE<br><strong>SOLUTIONS</strong></span>
                </a>
                <p>Platform katalog dan pengadaan perangkat hardware serta networking untuk kebutuhan bisnis.</p>
            </div>
            <div>
                <strong>Navigasi</strong>
                <a href="{{ route('store.home') }}">Beranda</a>
                <a href="{{ route('store.catalog') }}">Produk</a>
            </div>
            <div>
                <strong>Layanan</strong>
                <a href="{{ route('store.home') }}#kontak">Informasi Produk</a>
                <a href="{{ route('store.home') }}#kontak">Bantuan Pelanggan</a>
            </div>
        </div>
        <div class="container footer-bottom">
            © {{ date('Y') }} DESNET Hardware. Capstone Project.
        </div>
    </footer>

</body>
</html>
