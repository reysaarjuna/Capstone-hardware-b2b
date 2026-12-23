<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>DESNET | Hardware & IT Solutions</title>

    <meta name="description" content="DESNET menyediakan solusi hardware, networking, dan kebutuhan infrastruktur IT untuk bisnis Anda.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap">
    @vite(['resources/css/app.css', 'resources/css/store.css'])
</head>
<body class="home-page">

    <!-- TOPBAR -->
    <div class="home-topbar">
        <div class="home-container home-topbar-inner">
            @if (session('auth_user.role') === 'customer')
                <span>Marketplace hardware dan networking untuk kebutuhan bisnis Anda.</span>
                <div>
                    <a href="{{ route('store.account') }}">Profil Saya</a>
                    <a href="{{ route('store.cart') }}">Keranjang</a>
                </div>
            @elseif (session('auth_user.role') === 'admin')
                <span>Selamat datang di DESNET Hardware Solutions.</span>
                <div><a href="{{ route('admin.dashboard') }}">Dashboard Admin</a></div>
            @else
                <span>Solusi teknologi untuk mendukung bisnis Indonesia.</span>
                <div>
                    <a href="#layanan">Layanan Kami</a>
                    <a href="#kontak">Hubungi DESNET</a>
                </div>
            @endif
        </div>
    </div>

    <!-- HEADER -->
    <header class="home-header">
        <div class="home-container home-header-inner">

            <a href="{{ route('store.home') }}" class="home-logo">
                <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET" class="home-logo-image">
                <span class="home-logo-text">
                    DESNET
                    <small>HARDWARE SOLUTIONS</small>
                </span>
            </a>

            <form class="home-search" action="{{ route('store.catalog') }}" method="GET">
                <input
                    type="text"
                    name="search"
                    placeholder="Cari router, switch, server, dan perangkat lainnya..."
                    value="{{ request('search') }}"
                >
                <button type="submit">Cari Produk</button>
            </form>

            <div class="home-header-actions">
                @include('store.partials.account-navigation', ['variant' => 'home'])
                @if (session('auth_user.role') !== 'admin')
                    <a href="{{ route('store.cart') }}" class="home-action">
                        <span class="home-action-icon"><i data-lucide="shopping-cart"></i></span>
                        <span>
                            <small>Belanja Anda</small>
                            <strong>Keranjang</strong>
                        </span>
                    </a>
                @endif
            </div>

        </div>
    </header>

    <!-- NAVIGATION -->
    <nav class="home-navigation">
        <div class="home-container home-navigation-inner">
            <a href="{{ route('store.home') }}" class="home-nav-active">Beranda</a>
            @if (session('auth_user.role') === 'customer')
                <a href="#kategori">Kategori</a>
                <a href="#produk-unggulan">Produk Unggulan</a>
                <a href="#katalog">Katalog Produk</a>
                <a href="{{ route('store.orders.index') }}">Pesanan Saya</a>
                <a href="{{ route('store.account') }}">Profil Saya</a>
            @elseif (session('auth_user.role') === 'admin')
                <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                <a href="{{ route('store.catalog') }}">Katalog Produk</a>
                <a href="#kategori">Kategori</a>
            @else
                <a href="#kategori">Kategori Produk</a>
                <a href="{{ route('store.catalog') }}">Semua Produk</a>
                <a href="#layanan">Solusi Bisnis</a>
                <a href="#tentang">Tentang DESNET</a>
                <a href="#kontak">Kontak</a>
            @endif
        </div>
    </nav>

    @if (session('auth_user.role') === 'customer')
    <main class="home-marketplace">
        <section class="market-welcome">
            <div class="home-container market-welcome-inner">
                <div class="market-welcome-copy" data-reveal="fade-up">
                    <span class="home-section-label home-label-light">DESNET BUSINESS MARKETPLACE</span>
                    <h1>Selamat datang, {{ session('auth_user.name', 'Pelanggan') }}</h1>
                    <p>Temukan perangkat hardware dan networking untuk mendukung operasional bisnis Anda.</p>
                    <a href="#katalog" class="home-btn-light">
                        Mulai Belanja <i data-lucide="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="market-welcome-mark" aria-hidden="true">
                    <i data-lucide="boxes"></i>
                </div>
            </div>
        </section>

        <section class="home-container market-promo" aria-label="Informasi belanja">
            <div class="market-promo-icon" aria-hidden="true">
                <i data-lucide="package-check"></i>
            </div>
            <div>
                <span class="home-section-label">PENGADAAN BISNIS LEBIH PRAKTIS</span>
                <h2>Semua kebutuhan hardware bisnis, dalam satu katalog.</h2>
                <p>Jelajahi produk yang tersedia dan pilih perangkat sesuai kebutuhan perusahaan Anda.</p>
            </div>
            <a href="{{ route('store.catalog') }}" class="home-view-link">
                Jelajahi katalog <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
        </section>

        @include('store.partials.category-grid', ['containerClass' => 'home-container'])

        <section class="home-section home-products-section market-featured-section" id="produk-unggulan">
            <div class="home-container">
                <div class="home-section-heading">
                    <div>
                        <span class="home-section-label">PILIHAN DESNET</span>
                        <h2>Produk Unggulan</h2>
                        <p>Produk terbaru yang tersedia di katalog DESNET.</p>
                    </div>
                    <a href="#katalog" class="home-view-link">Lihat semua produk →</a>
                </div>
                <div class="home-product-grid">
                    @forelse ($featuredProducts as $product)
                        <article class="home-product-card">
                            <a href="{{ route('store.product.detail', $product->slug) }}" class="home-product-image">
                                @if ($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" loading="lazy">
                                @else
                                    <div class="home-product-placeholder">
                                        <span>HARDWARE</span>
                                        <strong>{{ strtoupper(substr($product->brand ?: 'DESNET', 0, 12)) }}</strong>
                                    </div>
                                @endif
                            </a>
                            <div class="home-product-info">
                                <span class="home-product-category">{{ $product->category->name ?? 'Hardware' }}</span>
                                <a href="{{ route('store.product.detail', $product->slug) }}" class="home-product-name">{{ $product->name }}</a>
                                <p class="home-product-brand">{{ $product->brand ?: 'DESNET Hardware' }}</p>
                                <div class="home-product-price">Rp{{ number_format($product->price, 0, ',', '.') }}</div>
                                <div class="home-product-bottom">
                                    <span>
                                        @if ($product->stock > 0)
                                            <span class="home-stock-dot"></span>Stok tersedia
                                        @else
                                            <span class="home-stock-empty"></span>Stok habis
                                        @endif
                                    </span>
                                    <a href="{{ route('store.product.detail', $product->slug) }}" class="home-product-detail">Detail →</a>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="home-empty">Belum ada produk tersedia.</div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="home-section market-catalog-section" id="katalog">
            <div class="home-container">
                <div class="home-section-heading">
                    <div>
                        <span class="home-section-label">BELANJA HARDWARE</span>
                        <h2>Katalog Produk</h2>
                        <p>
                            @if (request()->filled('category'))
                                Menampilkan produk dari kategori yang dipilih.
                            @else
                                Telusuri seluruh produk aktif dari katalog DESNET.
                            @endif
                        </p>
                    </div>
                    @if (request()->filled('category'))
                        <a href="{{ route('store.home') }}#katalog" class="home-view-link">Hapus filter kategori</a>
                    @endif
                </div>
                <div class="home-product-grid">
                    @forelse ($products as $product)
                        <article class="home-product-card">
                            <a href="{{ route('store.product.detail', $product->slug) }}" class="home-product-image">
                                @if ($product->image)
                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" loading="lazy">
                                @else
                                    <div class="home-product-placeholder">
                                        <span>HARDWARE</span>
                                        <strong>{{ strtoupper(substr($product->brand ?: 'DESNET', 0, 12)) }}</strong>
                                    </div>
                                @endif
                            </a>
                            <div class="home-product-info">
                                <span class="home-product-category">{{ $product->category->name ?? 'Hardware' }}</span>
                                <a href="{{ route('store.product.detail', $product->slug) }}" class="home-product-name">{{ $product->name }}</a>
                                <p class="home-product-brand">{{ $product->brand ?: 'DESNET Hardware' }}</p>
                                <div class="home-product-price">Rp{{ number_format($product->price, 0, ',', '.') }}</div>
                                <div class="home-product-bottom">
                                    <span>
                                        @if ($product->stock > 0)
                                            <span class="home-stock-dot"></span>Stok tersedia
                                        @else
                                            <span class="home-stock-empty"></span>Stok habis
                                        @endif
                                    </span>
                                    <a href="{{ route('store.product.detail', $product->slug) }}" class="home-product-detail">Detail →</a>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="home-empty">Produk tidak ditemukan. Coba ubah kata pencarian atau kategori.</div>
                    @endforelse
                </div>
                @if ($products->hasPages())
                    <div class="market-pagination">{{ $products->links() }}</div>
                @endif
            </div>
        </section>
    </main>
    @else
    <main>

        <!-- HERO -->
        <section class="home-hero">
            <div class="home-container home-hero-inner">

                <div class="home-hero-content" data-reveal="fade-up">
                    <span class="home-eyebrow">
                        HARDWARE & TECHNOLOGY SOLUTIONS
                    </span>

                    <h1>
                        Bangun Infrastruktur IT
                        <span>Lebih Andal Bersama DESNET.</span>
                    </h1>

                    <p>
                        Temukan perangkat hardware dan networking
                        untuk mendukung kebutuhan teknologi,
                        operasional, dan pertumbuhan bisnis Anda.
                    </p>

                    <div class="home-hero-buttons">
                        <a href="{{ route('store.catalog') }}" class="home-btn-primary">
                            Jelajahi Produk <span>→</span>
                        </a>

                        <a href="#tentang" class="home-btn-secondary">
                            Mengenal DESNET
                        </a>
                    </div>

                    <div class="home-hero-trust">
                        <span class="home-trust-check">✓</span>
                        Solusi perangkat untuk kebutuhan profesional dan bisnis.
                    </div>
                </div>

                            </div>
        </section>

        <!-- TRUST BENEFITS -->
        <section class="home-benefits">
            <div class="home-container home-benefit-grid">

                <div class="home-benefit">
                    <span class="home-benefit-icon"><i data-lucide="server"></i></span>
                    <div>
                        <strong>Solusi Hardware</strong>
                        <small>Beragam perangkat kebutuhan IT</small>
                    </div>
                </div>

                <div class="home-benefit">
                    <span class="home-benefit-icon"><i data-lucide="shield-check"></i></span>
                    <div>
                        <strong>Produk Bergaransi</strong>
                        <small>Informasi garansi yang jelas</small>
                    </div>
                </div>

                <div class="home-benefit">
                    <span class="home-benefit-icon"><i data-lucide="building-2"></i></span>
                    <div>
                        <strong>Kebutuhan Bisnis</strong>
                        <small>Untuk berbagai skala usaha</small>
                    </div>
                </div>

                <div class="home-benefit">
                    <span class="home-benefit-icon"><i data-lucide="headset"></i></span>
                    <div>
                        <strong>Dukungan Pelanggan</strong>
                        <small>Bantuan untuk kebutuhan Anda</small>
                    </div>
                </div>

            </div>
        </section>

        @include('store.partials.category-grid', ['containerClass' => 'home-container'])

        <!-- FEATURED PRODUCTS -->
        <section class="home-section home-products-section" id="produk">
            <div class="home-container">

                <div class="home-section-heading" data-reveal="fade-up">
                    <div>
                        <span class="home-section-label">PRODUK DESNET</span>
                        <h2>Produk Unggulan</h2>
                        <p>
                            Temukan perangkat hardware dan networking
                            yang tersedia dalam katalog kami.
                        </p>
                    </div>

                    <a href="{{ route('store.catalog') }}" class="home-view-link">
                        Lihat semua produk →
                    </a>
                </div>

                <div class="home-product-grid">
                    @forelse ($products as $product)
                        <article class="home-product-card" data-reveal="fade-up">

                            <a
                                href="{{ route('store.product.detail', $product->slug) }}"
                                class="home-product-image"
                            >
                                @if ($product->image)
                                    <img
                                        src="{{ asset('storage/' . $product->image) }}"
                                        alt="{{ $product->name }}"
                                        loading="lazy"
                                    >
                                @else
                                    <div class="home-product-placeholder">
                                        <span>HARDWARE</span>
                                        <strong>{{ strtoupper(substr($product->brand ?: 'DESNET', 0, 12)) }}</strong>
                                    </div>
                                @endif
                            </a>

                            <div class="home-product-info">

                                <span class="home-product-category">
                                    {{ $product->category->name ?? 'Hardware' }}
                                </span>

                                <a
                                    href="{{ route('store.product.detail', $product->slug) }}"
                                    class="home-product-name"
                                >
                                    {{ $product->name }}
                                </a>

                                <p class="home-product-brand">
                                    {{ $product->brand ?: 'DESNET Hardware' }}
                                </p>

                                <div class="home-product-price">
                                    Rp{{ number_format($product->price, 0, ',', '.') }}
                                </div>

                                <div class="home-product-bottom">
                                    <span>
                                        @if ($product->stock > 0)
                                            <span class="home-stock-dot"></span>
                                            Stok tersedia
                                        @else
                                            <span class="home-stock-empty"></span>
                                            Stok habis
                                        @endif
                                    </span>

                                    <a
                                        href="{{ route('store.product.detail', $product->slug) }}"
                                        class="home-product-detail"
                                    >
                                        Detail →
                                    </a>
                                </div>

                            </div>
                        </article>
                    @empty
                        <div class="home-empty">
                            Belum ada produk tersedia.
                            Silakan kembali lagi nanti.
                        </div>
                    @endforelse
                </div>

            </div>
        </section>

        <!-- BUSINESS SOLUTIONS -->
        <section class="home-solutions" id="layanan">
            <div class="home-container home-solutions-inner">

                <div class="home-solutions-content">
                    <span class="home-section-label home-label-light">
                        TECHNOLOGY FOR BUSINESS
                    </span>

                    <h2>
                        Infrastruktur teknologi yang tepat
                        untuk mendukung pertumbuhan bisnis.
                    </h2>

                    <p>
                        Kebutuhan teknologi setiap bisnis berbeda.
                        Temukan perangkat hardware dan networking
                        yang dapat mendukung operasional perusahaan Anda.
                    </p>

                    <a href="{{ route('store.catalog') }}" class="home-btn-light">
                        Jelajahi Katalog <span>→</span>
                    </a>
                </div>

                <div class="home-solutions-list">

                    <div class="home-solution-item" data-reveal="fade-up">
                        <span class="home-solution-icon"><i data-lucide="network"></i></span>
                        <div>
                            <strong>Networking Infrastructure</strong>
                            <small>Router, switch, dan perangkat jaringan.</small>
                        </div>
                    </div>

                    <div class="home-solution-item" data-reveal="fade-up">
                        <span class="home-solution-icon"><i data-lucide="wifi"></i></span>
                        <div>
                            <strong>Wireless Connectivity</strong>
                            <small>Perangkat konektivitas wireless.</small>
                        </div>
                    </div>

                    <div class="home-solution-item" data-reveal="fade-up">
                        <span class="home-solution-icon"><i data-lucide="monitor"></i></span>
                        <div>
                            <strong>IT Hardware Equipment</strong>
                            <small>Perangkat pendukung operasional bisnis.</small>
                        </div>
                    </div>

                </div>

            </div>
        </section>

        <!-- ABOUT -->
        <section class="home-section home-about" id="tentang">
            <div class="home-container home-about-inner">

                                <div class="home-about-content" data-reveal="fade-up">
                    <span class="home-section-label">TENTANG DESNET</span>

                    <h2>
                        Mendukung kebutuhan teknologi
                        melalui solusi hardware dan networking.
                    </h2>

                    <p>
                        DESNET Hardware merupakan platform katalog
                        dan pengadaan perangkat teknologi yang dirancang
                        untuk memudahkan pelanggan menemukan produk
                        sesuai kebutuhan infrastruktur IT dan bisnis.
                    </p>

                    <a href="{{ route('store.catalog') }}" class="home-view-link">
                        Temukan produk kami →
                    </a>
                </div>

            </div>
        </section>

        <!-- CONTACT CTA -->
        <section class="home-contact" id="kontak">
            <div class="home-container home-contact-inner" data-reveal="fade-up">
                <div>
                    <span class="home-section-label home-label-light">
                        NEED TECHNOLOGY SOLUTIONS?
                    </span>
                    <h2>Siap memenuhi kebutuhan hardware bisnis Anda?</h2>
                    <p>
                        Mulai jelajahi katalog produk DESNET
                        dan temukan perangkat yang tepat.
                    </p>
                </div>

                <a href="{{ route('store.catalog') }}" class="home-btn-light">
                    Mulai Belanja <span>→</span>
                </a>
            </div>
        </section>

    </main>
    @endif

    <!-- FOOTER -->
    <footer class="home-footer">
        <div class="home-container home-footer-grid">

            <div class="home-footer-company">
                <a href="{{ route('store.home') }}" class="home-logo home-footer-logo">
                    <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET" class="home-logo-image">
                    <span class="home-logo-text">
                        DESNET
                        <small>HARDWARE SOLUTIONS</small>
                    </span>
                </a>

                <p>
                    @if (session('auth_user.role') === 'customer')
                        Temukan hardware dan perangkat networking untuk kebutuhan bisnis Anda.
                    @elseif (session('auth_user.role') === 'admin')
                        Dashboard administrasi produk dan pesanan DESNET.
                    @else
                        Platform katalog dan pengadaan hardware serta networking untuk kebutuhan teknologi bisnis.
                    @endif
                </p>
            </div>

            <div class="home-footer-column">
                <h3>Jelajahi</h3>
                <a href="{{ route('store.home') }}">Beranda</a>
                @if (session('auth_user.role') === 'customer')
                    <a href="#kategori">Kategori Produk</a>
                    <a href="#katalog">Katalog Produk</a>
                @elseif (session('auth_user.role') === 'admin')
                    <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                    <a href="{{ route('store.catalog') }}">Katalog Produk</a>
                @else
                    <a href="{{ route('store.catalog') }}">Semua Produk</a>
                    <a href="#kategori">Kategori</a>
                @endif
            </div>

            <div class="home-footer-column">
                @if (session('auth_user.role') === 'customer')
                    <h3>Belanja</h3>
                    <a href="#produk-unggulan">Produk Unggulan</a>
                    <a href="{{ route('store.cart') }}">Keranjang</a>
                @elseif (session('auth_user.role') === 'admin')
                    <h3>Administrasi</h3>
                    <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                @else
                    <h3>Layanan</h3>
                    <a href="#layanan">Solusi Bisnis</a>
                    <a href="#tentang">Tentang DESNET</a>
                    <a href="#kontak">Kontak</a>
                @endif
            </div>

            <div class="home-footer-column">
                @if (session('auth_user.role') === 'customer')
                    <h3>Akun Pelanggan</h3>
                    <a href="{{ route('store.account') }}">Profil Saya</a>
                    <a href="{{ route('store.orders.index') }}">Riwayat Pesanan</a>
                    <a href="{{ route('store.catalog') }}">Semua Produk</a>
                @elseif (session('auth_user.role') === 'admin')
                    <h3>Akun Admin</h3>
                    <a href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                @else
                    <h3>Akun Pelanggan</h3>
                    <a href="{{ route('store.login') }}">Login</a>
                    <a href="{{ route('store.register') }}">Daftar Akun</a>
                    <a href="{{ route('store.cart') }}">Keranjang</a>
                @endif
            </div>

        </div>

        <div class="home-container home-footer-bottom">
            <p>© {{ date('Y') }} DESNET Hardware. All Rights Reserved.</p>
            <span>Hardware & Technology Solutions</span>
        </div>
    </footer>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.body.classList.add('js-reveal');
            if (window.lucide) window.lucide.createIcons();

            const revealItems = document.querySelectorAll('[data-reveal]');
            if ('IntersectionObserver' in window) {
                const revealObserver = new IntersectionObserver((entries, observer) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, { threshold: 0.12, rootMargin: '0px 0px -35px 0px' });

                revealItems.forEach((item, index) => {
                    item.style.setProperty('--reveal-delay', `${Math.min(index % 5, 4) * 80}ms`);
                    revealObserver.observe(item);
                });
            } else {
                revealItems.forEach((item) => item.classList.add('is-visible'));
            }
        });
    </script>
</body>
</html>
