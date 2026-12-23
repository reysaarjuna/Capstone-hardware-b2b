<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil - DESNET Hardware</title>
    @vite(['resources/css/app.css', 'resources/css/store.css'])

    <style>
        .order-success-section {
            padding: 65px 0;
            background: #f5f7fb;
            min-height: 70vh;
        }

        .order-success-card {
            max-width: 850px;
            margin: auto;
            padding: 40px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 5px 25px rgba(0,0,0,.06);
        }

        .success-icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #dcfce7;
            color: #15803d;
            border-radius: 50%;
            font-size: 38px;
            font-weight: bold;
        }

        .success-heading {
            text-align: center;
            margin-bottom: 30px;
        }

        .success-heading h1 {
            color: #163b70;
            margin-bottom: 10px;
        }

        .success-heading p {
            color: #64748b;
        }

        .order-number-box {
            background: #eff6ff;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 25px;
        }

        .order-number-box span {
            display: block;
            color: #64748b;
            margin-bottom: 8px;
        }

        .order-number-box strong {
            color: #1d4ed8;
            font-size: 20px;
        }

        .success-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .success-info div {
            padding: 15px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .success-info span {
            display: block;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .success-info strong {
            color: #1e293b;
        }

        .success-products {
            margin-bottom: 25px;
        }

        .success-products h2,
        .success-shipping h2 {
            color: #163b70;
            font-size: 19px;
            margin-bottom: 15px;
        }

        .success-product {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .success-product p {
            color: #64748b;
            font-size: 14px;
            margin-top: 5px;
        }

        .success-product strong {
            white-space: nowrap;
        }

        .success-shipping {
            padding: 20px;
            background: #f8fafc;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .success-shipping p {
            color: #475569;
            line-height: 1.7;
        }

        .success-total {
            display: flex;
            justify-content: space-between;
            padding: 20px 0;
            border-top: 1px solid #e2e8f0;
            font-size: 18px;
        }

        .success-total strong {
            color: #1d4ed8;
        }

        .success-actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .success-actions a {
            flex: 1;
            text-align: center;
            padding: 14px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
        }

        .success-primary {
            background: #164b91;
            color: white;
        }

        .success-secondary {
            background: #e2e8f0;
            color: #1e293b;
        }

        @media (max-width: 600px) {
            .order-success-card {
                padding: 22px 16px;
            }

            .success-info {
                grid-template-columns: 1fr;
            }

            .success-actions {
                flex-direction: column;
            }

            .success-product {
                flex-direction: column;
            }
        }
    </style>
</head>

<body class="order-success-page">

    <div class="topbar">
        <div class="container topbar-content">
            <span>Solusi Hardware dan Networking untuk Bisnis Anda</span>
            <span>Terima kasih telah berbelanja di DESNET</span>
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
                @include('store.partials.account-navigation', ['variant' => 'success'])
            </div>
        </div>
    </header>

    <main class="order-success-section">
        <div class="container">

            <div class="order-success-card">

                <div class="success-heading">
                    <div class="success-icon">✓</div>
                    <h1>Pesanan Berhasil Dibuat!</h1>
                    <p>
                        Terima kasih. Pesanan kamu berhasil diterima
                        oleh DESNET Hardware.
                    </p>
                </div>

                <div class="order-number-box">
                    <span>Nomor Pesanan</span>
                    <strong>{{ $order['order_number'] }}</strong>
                </div>

                <div class="success-info">
                    <div>
                        <span>Status Pesanan</span>
                        <strong>{{ ucfirst($order['status']) }}</strong>
                    </div>

                    <div>
                        <span>Status Pembayaran</span>
                        <strong>{{ ucfirst($order['payment_status']) }}</strong>
                    </div>

                    <div>
                        <span>Nama Penerima</span>
                        <strong>{{ $order['recipient_name'] }}</strong>
                    </div>

                    <div>
                        <span>Nomor Telepon</span>
                        <strong>{{ $order['recipient_phone'] }}</strong>
                    </div>
                </div>

                <div class="success-products">
                    <h2>Detail Produk</h2>

                    @foreach ($order['items'] ?? [] as $item)
                        <div class="success-product">
                            <div>
                                <strong>{{ $item['product_name'] }}</strong>
                                <p>
                                    SKU: {{ $item['sku'] ?? '-' }}
                                    | Jumlah: {{ $item['quantity'] }}
                                </p>
                            </div>

                            <strong>
                                Rp{{ number_format($item['subtotal'], 0, ',', '.') }}
                            </strong>
                        </div>
                    @endforeach
                </div>

                <div class="success-shipping">
                    <h2>Alamat Pengiriman</h2>

                    <p>
                        <strong>{{ $order['recipient_name'] }}</strong><br>
                        {{ $order['recipient_phone'] }}<br>
                        {{ $order['shipping_address'] }}<br>
                        {{ $order['shipping_city'] }},
                        {{ $order['shipping_province'] }}
                        {{ $order['shipping_postal_code'] }}
                    </p>
                </div>

                <div class="success-total">
                    <span>Total Pembayaran</span>
                    <strong>
                        Rp{{ number_format($order['total_amount'], 0, ',', '.') }}
                    </strong>
                </div>

                <p style="color:#64748b; font-size:14px;">
                    Pesanan kamu saat ini menunggu proses pembayaran.
                    Silakan lanjutkan ke proses pembayaran setelah fitur
                    pembayaran tersedia.
                </p>

                <div class="success-actions">
                    <a href="{{ route('store.catalog') }}"
                       class="success-primary">
                        Belanja Lagi
                    </a>

                    <a href="{{ route('store.orders.index') }}"
                       class="success-primary">
                        Lihat Pesanan Saya
                    </a>

                    <a href="{{ route('store.home') }}"
                       class="success-secondary">
                        Kembali ke Beranda
                    </a>
                </div>

            </div>
        </div>
    </main>

    <footer class="main-footer">
        <div class="container footer-bottom">
            <p>&copy; {{ date('Y') }} DESNET Hardware. All Rights Reserved.</p>
        </div>
    </footer>

</body>
</html>
