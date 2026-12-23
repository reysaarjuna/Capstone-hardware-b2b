<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan | DESNET Hardware</title>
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
                <a href="{{ route('store.orders.index') }}">Pesanan Saya</a>
                <span aria-hidden="true">/</span>
                <span>Detail</span>
            </div>

            <section class="orders-heading">
                <div>
                    <span class="orders-eyebrow">RINGKASAN TRANSAKSI</span>
                    <h1>Detail Pesanan</h1>
                    <p>Informasi status, item, dan pengiriman pesanan Anda.</p>
                </div>
                <a class="orders-secondary-link" href="{{ route('store.orders.index') }}">← Kembali ke pesanan</a>
            </section>

            @if ($apiError)
                <div class="orders-alert" role="alert">{{ $apiError }}</div>
            @elseif ($order)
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
                <section class="orders-detail-panel" aria-label="Detail pesanan {{ $order['order_number'] }}">
                    <div class="orders-detail-header">
                        <div>
                            <span class="orders-card-label">NOMOR PESANAN</span>
                            <h2>{{ $order['order_number'] }}</h2>
                            <p>{{ $order['ordered_at'] ?: ($order['created_at'] ?: 'Tanggal tidak tersedia') }}</p>
                        </div>
                        <div class="orders-badges">
                            <span class="orders-badge {{ $statusClass }}">{{ $orderStatuses[$order['status'] ?? ''] ?? 'Status tidak tersedia' }}</span>
                            <span class="orders-badge {{ $paymentClass }}">{{ $paymentStatuses[$order['payment_status'] ?? ''] ?? 'Status pembayaran tidak tersedia' }}</span>
                        </div>
                    </div>

                    <div class="orders-detail-grid">
                        <section class="orders-detail-section">
                            <span class="orders-eyebrow">ITEM PESANAN</span>
                            <h3>Produk yang dipesan</h3>
                            <div class="orders-item-list">
                                @forelse ($order['items'] as $item)
                                    <article class="orders-item">
                                        <div>
                                            <strong>{{ $item['product_name'] }}</strong>
                                            <small>
                                                SKU: {{ $item['sku'] ?: '-' }}
                                                · Jumlah: {{ is_numeric($item['quantity']) ? number_format((int) $item['quantity'], 0, ',', '.') : '-' }}
                                            </small>
                                        </div>
                                        <div>
                                            <span>Harga satuan</span>
                                            <strong>
                                                @if (is_numeric($item['price']))
                                                    Rp{{ number_format((float) $item['price'], 0, ',', '.') }}
                                                @else
                                                    Tidak tersedia
                                                @endif
                                            </strong>
                                            <small>
                                                @if (is_numeric($item['subtotal']))
                                                    Subtotal Rp{{ number_format((float) $item['subtotal'], 0, ',', '.') }}
                                                @else
                                                    Subtotal tidak tersedia
                                                @endif
                                            </small>
                                        </div>
                                    </article>
                                @empty
                                    <p class="orders-muted">Tidak ada snapshot item dalam respons pesanan ini.</p>
                                @endforelse
                            </div>
                        </section>

                        <aside class="orders-detail-side">
                            <section class="orders-summary-card">
                                <span class="orders-eyebrow">PEMBAYARAN</span>
                                <h3>Ringkasan transaksi</h3>
                                <dl>
                                    <div><dt>Subtotal</dt><dd>@if (is_numeric($order['subtotal'])) Rp{{ number_format((float) $order['subtotal'], 0, ',', '.') }} @else Tidak tersedia @endif</dd></div>
                                    <div><dt>Biaya pengiriman</dt><dd>@if (is_numeric($order['shipping_cost'])) Rp{{ number_format((float) $order['shipping_cost'], 0, ',', '.') }} @else Tidak tersedia @endif</dd></div>
                                    <div class="is-total"><dt>Total transaksi</dt><dd>@if (is_numeric($order['total_amount'])) Rp{{ number_format((float) $order['total_amount'], 0, ',', '.') }} @else Tidak tersedia @endif</dd></div>
                                    <div><dt>Metode</dt><dd>{{ $order['payment_method'] ?: 'Belum tersedia' }}</dd></div>
                                </dl>
                                <p class="orders-note">Status pembayaran ditampilkan sesuai catatan transaksi. Halaman ini tidak mengubah pembayaran atau nominal.</p>
                            </section>

                            <section class="orders-summary-card">
                                <span class="orders-eyebrow">PENGIRIMAN</span>
                                <h3>Informasi pengiriman</h3>
                                <dl>
                                    <div><dt>Penerima</dt><dd>{{ $order['recipient_name'] ?: 'Tidak tersedia' }}</dd></div>
                                    <div><dt>Nomor telepon</dt><dd>{{ $order['recipient_phone'] ?: 'Tidak tersedia' }}</dd></div>
                                    <div><dt>Alamat</dt><dd>{{ $order['shipping_address'] ?: 'Tidak tersedia' }}</dd></div>
                                    <div><dt>Kota / provinsi</dt><dd>{{ trim(($order['shipping_city'] ?? '') . ', ' . ($order['shipping_province'] ?? ''), ', ') ?: 'Tidak tersedia' }}</dd></div>
                                    <div><dt>Kurir</dt><dd>{{ $order['shipping_courier'] ?: 'Belum tersedia' }}</dd></div>
                                    <div><dt>Nomor pelacakan</dt><dd>{{ $order['tracking_number'] ?: 'Belum tersedia' }}</dd></div>
                                    <div><dt>Dikirim</dt><dd>{{ $order['shipped_at'] ?: 'Belum tercatat' }}</dd></div>
                                    <div><dt>Diterima</dt><dd>{{ $order['delivered_at'] ?: 'Belum tercatat' }}</dd></div>
                                </dl>
                            </section>
                        </aside>
                    </div>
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
