<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - DESNET Hardware Solutions</title>
    @vite(['resources/css/app.css', 'resources/css/store.css'])
</head>
<body class="desnet-checkout-page">

    <div class="dc-checkout-topbar">
        <div class="dc-checkout-container dc-checkout-topbar-inner">
            <span>Solusi Hardware dan Networking untuk Bisnis Anda</span>
            <span class="dc-topbar-help">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 18h.01M9.1 9a3 3 0 1 1 5.8 1c-.9 1-2.9 1.5-2.9 3.5M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z"/></svg>
                Butuh bantuan? Hubungi tim kami
            </span>
        </div>
    </div>

    <header class="dc-checkout-header">
        <div class="dc-checkout-container dc-checkout-header-inner">
            <a href="{{ route('store.home') }}" class="catalog-logo dc-checkout-logo" aria-label="DESNET Hardware Solutions - Beranda">
                <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                <span class="catalog-logo-divider"></span>
                <span class="catalog-logo-caption">HARDWARE<br><strong>SOLUTIONS</strong></span>
            </a>

            <div class="dc-checkout-header-title">
                <span class="dc-checkout-header-lock">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg>
                </span>
                <span>Checkout Aman</span>
            </div>

            <a href="{{ route('store.cart') }}" class="dc-checkout-cart-link">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="20" r="1"/><circle cx="19" cy="20" r="1"/><path d="M2 3h2l2.4 12.2a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6L22 7H5"/></svg>
                Kembali ke keranjang
            </a>
        </div>
    </header>

    <main class="dc-checkout-main">
        <div class="dc-checkout-container">
            <div class="dc-checkout-breadcrumb">
                <a href="{{ route('store.home') }}">Beranda</a>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                <a href="{{ route('store.cart') }}">Keranjang</a>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                <span>Checkout</span>
            </div>

            <section class="dc-checkout-heading">
                <div>
                    <span class="dc-checkout-eyebrow">PEMESANAN PRODUK</span>
                    <h1>Selesaikan Pesanan Anda</h1>
                    <p>Periksa kembali produk dan lengkapi alamat pengiriman sebelum membuat pesanan.</p>
                </div>
                <div class="dc-checkout-steps" aria-label="Tahapan pemesanan">
                    <div class="dc-step dc-step-done"><span><svg viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span><small>Keranjang</small></div>
                    <i></i>
                    <div class="dc-step dc-step-active"><span>2</span><small>Checkout</small></div>
                    <i></i>
                    <div class="dc-step"><span>3</span><small>Pembayaran</small></div>
                </div>
            </section>

            @if ($errors->any())
                <div class="dc-checkout-alert" role="alert">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg>
                    <div>
                        <strong>Periksa kembali data pesanan</strong>
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form action="{{ route('store.checkout.store') }}" method="POST" class="dc-checkout-layout">
                @csrf

                <div class="dc-checkout-left">
                    <section class="dc-checkout-card">
                        <div class="dc-card-heading">
                            <span class="dc-card-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            </span>
                            <div>
                                <h2>Informasi Penerima</h2>
                                <p>Masukkan detail penerima dan alamat tujuan pengiriman.</p>
                            </div>
                        </div>

                        <div class="dc-checkout-fields">
                            <div class="dc-field">
                                <label for="recipient_name">Nama Penerima <span>*</span></label>
                                <input type="text" id="recipient_name" name="recipient_name" value="{{ old('recipient_name', session('auth_user.name')) }}" placeholder="Nama lengkap penerima" maxlength="100" autocomplete="name" required>
                            </div>
                            <div class="dc-field">
                                <label for="recipient_phone">Nomor Telepon <span>*</span></label>
                                <input type="text" id="recipient_phone" name="recipient_phone" value="{{ old('recipient_phone') }}" placeholder="Contoh: 081234567890" maxlength="20" autocomplete="tel" required>
                            </div>
                            <div class="dc-field dc-field-full">
                                <label for="shipping_address">Alamat Lengkap <span>*</span></label>
                                <textarea id="shipping_address" name="shipping_address" rows="4" placeholder="Nama jalan, nomor rumah, kecamatan, dan detail alamat lainnya" autocomplete="street-address" required>{{ old('shipping_address') }}</textarea>
                            </div>
                            <div class="dc-field">
                                <label for="shipping_city">Kota / Kabupaten <span>*</span></label>
                                <input type="text" id="shipping_city" name="shipping_city" value="{{ old('shipping_city') }}" placeholder="Contoh: Semarang" maxlength="100" required>
                            </div>
                            <div class="dc-field">
                                <label for="shipping_province">Provinsi <span>*</span></label>
                                <input type="text" id="shipping_province" name="shipping_province" value="{{ old('shipping_province') }}" placeholder="Contoh: Jawa Tengah" maxlength="100" required>
                            </div>
                            <div class="dc-field">
                                <label for="shipping_postal_code">Kode Pos <span>*</span></label>
                                <input type="text" id="shipping_postal_code" name="shipping_postal_code" value="{{ old('shipping_postal_code') }}" placeholder="Contoh: 50123" maxlength="10" inputmode="numeric" required>
                            </div>
                            <div class="dc-field dc-field-full">
                                <label for="notes">Catatan Pesanan <small>(Opsional)</small></label>
                                <textarea id="notes" name="notes" rows="3" placeholder="Contoh: Patokan lokasi, jam penerimaan barang, atau instruksi khusus">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </section>

                    <section class="dc-checkout-card dc-payment-info-card">
                        <div class="dc-card-heading">
                            <span class="dc-card-icon dc-card-icon-payment">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18m-14 5h4"/></svg>
                            </span>
                            <div>
                                <h2>Informasi Pembayaran</h2>
                                <p>Metode pembayaran mengikuti pengaturan transaksi DESNET.</p>
                            </div>
                        </div>
                        <div class="dc-payment-method">
                            <span class="dc-payment-method-icon">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9h18M5 9V6l7-3 7 3v3M5 9v10m4-10v10m6-10v10m4-10v10M3 21h18"/></svg>
                            </span>
                            <div>
                                <strong>Transfer Bank</strong>
                                <p>Instruksi pembayaran dan konfirmasi akan ditampilkan setelah pesanan dibuat.</p>
                            </div>
                            <span class="dc-payment-current">Metode saat ini</span>
                        </div>
                        <p class="dc-payment-footnote">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>
                            Pembayaran digital seperti QRIS dan e-wallet dapat ditambahkan pada tahap integrasi payment gateway.
                        </p>
                    </section>
                </div>

                <aside class="dc-checkout-summary">
                    <div class="dc-summary-heading">
                        <div>
                            <span>RINGKASAN</span>
                            <h2>Pesanan Anda</h2>
                        </div>
                        <span class="dc-summary-count">{{ $cart['total_items'] }} item</span>
                    </div>

                    <div class="dc-summary-products">
                        @foreach ($cart['items'] as $item)
                            <div class="dc-summary-product">
                                <div class="dc-summary-product-image">
                                    @if (!empty($item['product']['image']))
                                        <img src="{{ asset('storage/' . $item['product']['image']) }}" alt="{{ $item['product']['name'] }}">
                                    @else
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 7 8-4 8 4-8 4-8-4Zm0 0v10l8 4 8-4V7m-8 4v10"/></svg>
                                    @endif
                                </div>
                                <div class="dc-summary-product-info">
                                    <h3>{{ $item['product']['name'] }}</h3>
                                    <p>{{ $item['quantity'] }} × Rp{{ number_format($item['product']['price'], 0, ',', '.') }}</p>
                                    <strong>Rp{{ number_format($item['quantity'] * $item['product']['price'], 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="dc-summary-divider"></div>

                    <div class="dc-summary-row">
                        <span>Total Produk</span>
                        <strong>{{ $cart['total_items'] }} item</strong>
                    </div>
                    <div class="dc-summary-row">
                        <span>Subtotal</span>
                        <strong>Rp{{ number_format($cart['subtotal'], 0, ',', '.') }}</strong>
                    </div>
                    <div class="dc-summary-row">
                        <span>Biaya Pengiriman</span>
                        <strong class="dc-shipping-free">Dihitung terpisah</strong>
                    </div>

                    <div class="dc-summary-divider"></div>

                    <div class="dc-summary-total">
                        <span>Total Produk</span>
                        <strong>Rp{{ number_format($cart['subtotal'], 0, ',', '.') }}</strong>
                    </div>
                    <p class="dc-summary-note">Total akhir dapat menyesuaikan biaya pengiriman atau ketentuan penawaran DESNET.</p>

                    <button type="submit" class="dc-checkout-submit">
                        Buat Pesanan
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                    </button>

                    <a href="{{ route('store.cart') }}" class="dc-summary-back">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                        Kembali ke keranjang
                    </a>

                    <div class="dc-summary-security">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/></svg>
                        <span>Informasi pesanan diproses dengan aman oleh DESNET.</span>
                    </div>
                </aside>
            </form>
        </div>
    </main>

    <footer class="dc-checkout-footer">
        <div class="dc-checkout-container dc-checkout-footer-inner">
            <a href="{{ route('store.home') }}" class="catalog-logo dc-checkout-logo" aria-label="DESNET Hardware Solutions - Beranda">
                <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                <span class="catalog-logo-divider"></span>
                <span class="catalog-logo-caption">HARDWARE<br><strong>SOLUTIONS</strong></span>
            </a>
            <p>© {{ date('Y') }} DESNET Hardware. All Rights Reserved.</p>
        </div>
    </footer>

</body>
</html>
