@php
    $categoryCards = [
        [
            'name' => 'Router',
            'description' => 'Konektivitas antarjaringan.',
            'image' => 'assets/categories/router.svg',
            'filters' => ['category' => 'networking'],
        ],
        [
            'name' => 'Switch',
            'description' => 'Distribusi jaringan kabel.',
            'image' => 'assets/categories/switch.svg',
            'filters' => ['category' => 'networking'],
        ],
        [
            'name' => 'Access Point',
            'description' => 'Perluas cakupan Wi-Fi.',
            'image' => 'assets/categories/access-point.svg',
            'filters' => ['category' => 'networking'],
        ],
        [
            'name' => 'Server',
            'description' => 'Infrastruktur komputasi.',
            'image' => 'assets/categories/server.svg',
            'filters' => ['category' => 'server'],
        ],
        [
            'name' => 'Firewall',
            'description' => 'Keamanan jaringan bisnis.',
            'image' => 'assets/categories/firewall.svg',
            'filters' => ['category' => 'networking'],
        ],
        [
            'name' => 'Kabel & Aksesori',
            'description' => 'Pelengkap instalasi jaringan.',
            'image' => 'assets/categories/cable-accessories.svg',
            'filters' => ['category' => 'accessories'],
        ],
    ];
@endphp

<section class="home-section market-category-section" id="kategori" aria-labelledby="market-category-heading">
    <div class="{{ $containerClass ?? 'home-container' }}">
        <div class="home-section-heading market-category-heading">
            <div>
                <span class="home-section-label market-category-eyebrow">JELAJAHI KATALOG</span>
                <h2 id="market-category-heading">Kategori Produk</h2>
                <p>Temukan perangkat yang sesuai dengan infrastruktur Anda.</p>
            </div>
            <a href="{{ route('store.catalog') }}" class="home-view-link">Lihat Semua Produk <span aria-hidden="true">→</span></a>
        </div>

        <div class="market-category-grid has-reference-layout">
            @foreach ($categoryCards as $category)
                <a href="{{ route('store.catalog', $category['filters']) }}" class="market-category-card">
                    <span class="market-category-copy">
                        <span class="market-category-name">{{ $category['name'] }}</span>
                        <span class="market-category-description">{{ $category['description'] }}</span>
                    </span>
                    <span class="market-category-art" aria-hidden="true">
                        <img src="{{ asset($category['image']) }}" alt="" width="480" height="320" loading="lazy" decoding="async">
                    </span>
                    <span class="market-category-arrow" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M7 17 17 7M7 7h10v10" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
