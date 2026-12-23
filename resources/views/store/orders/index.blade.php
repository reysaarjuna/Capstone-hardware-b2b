<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya | DESNET Hardware</title>
    @vite(['resources/css/app.css', 'resources/css/store.css'])
</head>
<body class="customer-orders-page">
    <div class="orders-topbar">
        <div class="orders-container orders-topbar-inner">
            <span>Solusi hardware dan networking untuk kebutuhan bisnis.</span>
            <a href="{{ route('store.home') }}#kontak">Hubungi DESNET</a>
        </div>
    </div>

    <header class="orders-header">
        <div class="orders-container orders-header-inner">
            <a href="{{ route('store.home') }}" class="orders-brand" aria-label="DESNET Hardware - Beranda">
                <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                <span>HARDWARE<br><strong>SOLUTIONS</strong></span>
            </a>
            <nav class="orders-header-actions" aria-label="Navigasi akun">
                <a href="{{ route('store.catalog') }}">Katalog</a>
                <a href="{{ route('store.cart') }}">Keranjang</a>
                @include('store.partials.account-navigation', ['variant' => 'orders'])
            </nav>
        </div>
    </header>

    <nav class="orders-nav" aria-label="Navigasi utama">
        <div class="orders-container">
            <a href="{{ route('store.home') }}">Beranda</a>
            <a href="{{ route('store.catalog') }}">Produk</a>
            <a href="{{ route('store.orders.index') }}" aria-current="page">Pesanan Saya</a>
        </div>
    </nav>

    <main class="orders-main">
        <div class="orders-container">
            <div class="orders-breadcrumb">
                <a href="{{ route('store.home') }}">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('store.account') }}">Akun Saya</a>
                <span aria-hidden="true">/</span>
                <span>Pesanan Saya</span>
            </div>

            <section class="orders-heading">
                <div>
                    <span class="orders-eyebrow">CUSTOMER ACCOUNT</span>
                    <h1>Pesanan Saya</h1>
                    <p>Pantau status pesanan dan pembayaran yang tercatat pada akun Anda.</p>
                </div>
                <a class="orders-secondary-link" href="{{ route('store.catalog') }}">Jelajahi katalog <span aria-hidden="true">→</span></a>
            </section>

            @if ($apiError)
                <div class="orders-alert" role="alert">{{ $apiError }}</div>
            @elseif (empty($orders['data']))
                <section class="orders-empty">
                    <span class="orders-empty-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M4 5h16v15H4zM8 9h8M8 13h8M8 17h4"/></svg>
                    </span>
                    <span class="orders-eyebrow">RIWAYAT TRANSAKSI</span>
                    <h2>Belum ada pesanan</h2>
                    <p>Pesanan yang dibuat melalui akun ini akan tampil di sini.</p>
                    <a class="orders-primary-link" href="{{ route('store.catalog') }}">Lihat katalog produk</a>
                </section>
            @else
                <section class="orders-list" aria-label="Riwayat pesanan">
                    <div class="orders-list-heading">
                        <div>
                            <span class="orders-eyebrow">RIWAYAT TRANSAKSI</span>
                            <h2>{{ number_format((int) $orders['total'], 0, ',', '.') }} pesanan</h2>
                        </div>
                        <span class="orders-scope-note">Data akun yang sedang login</span>
                    </div>

                    @foreach ($orders['data'] as $order)
                        @php
                            $orderStatuses = [
                                'pending' => 'Menunggu',
                                'processing' => 'Diproses',
                                'shipped' => 'Dikirim',
                                'delivered' => 'Diterima',
                                'cancelled' => 'Dibatalkan',
                            ];
                            $paymentStatuses = [
                                'unpaid' => 'Belum dibayar',
                                'paid' => 'Lunas',
                                'rejected' => 'Ditolak',
                            ];
                            $statusClass = isset($orderStatuses[$order['status'] ?? ''])
                                ? 'is-' . $order['status']
                                : 'is-unknown';
                            $paymentClass = isset($paymentStatuses[$order['payment_status'] ?? ''])
                                ? 'is-' . $order['payment_status']
                                : 'is-unknown';
                        @endphp
                        <article class="orders-card">
                            <div class="orders-card-top">
                                <div>
                                    <span class="orders-card-label">NOMOR PESANAN</span>
                                    <strong class="orders-number">{{ $order['order_number'] }}</strong>
                                </div>
                                <span class="orders-date">{{ $order['ordered_at'] ?: ($order['created_at'] ?: 'Tanggal tidak tersedia') }}</span>
                            </div>
                            <div class="orders-card-bottom">
                                <div class="orders-badges">
                                    <span class="orders-badge {{ $statusClass }}">{{ $orderStatuses[$order['status'] ?? ''] ?? 'Status tidak tersedia' }}</span>
                                    <span class="orders-badge {{ $paymentClass }}">{{ $paymentStatuses[$order['payment_status'] ?? ''] ?? 'Status pembayaran tidak tersedia' }}</span>
                                </div>
                                <div class="orders-card-total">
                                    <span>Total transaksi</span>
                                    <strong>
                                        @if (is_numeric($order['total_amount'] ?? null))
                                            Rp{{ number_format((float) $order['total_amount'], 0, ',', '.') }}
                                        @else
                                            Tidak tersedia
                                        @endif
                                    </strong>
                                </div>
                                <a class="orders-detail-link" href="{{ route('store.orders.show', $order['order_number']) }}">
                                    Lihat detail <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </article>
                    @endforeach

                    @if ((int) $orders['last_page'] > 1)
                        <nav class="orders-pagination" aria-label="Halaman riwayat pesanan">
                            @if ((int) $orders['current_page'] > 1)
                                <a href="{{ request()->fullUrlWithQuery(['page' => (int) $orders['current_page'] - 1]) }}">← Sebelumnya</a>
                            @else
                                <span aria-disabled="true">← Sebelumnya</span>
                            @endif
                            <span>Halaman {{ $orders['current_page'] }} dari {{ $orders['last_page'] }}</span>
                            @if ((int) $orders['current_page'] < (int) $orders['last_page'])
                                <a href="{{ request()->fullUrlWithQuery(['page' => (int) $orders['current_page'] + 1]) }}">Berikutnya →</a>
                            @else
                                <span aria-disabled="true">Berikutnya →</span>
                            @endif
                        </nav>
                    @endif
                </section>
            @endif
        </div>
    </main>

    <footer class="orders-footer">
        <div class="orders-container">
            <span>© {{ date('Y') }} DESNET Hardware</span>
            <a href="{{ route('store.home') }}">Kembali ke beranda</a>
        </div>
    </footer>
</body>
</html>
