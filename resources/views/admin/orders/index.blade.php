<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan | DESNET Admin</title>
    @vite(['resources/css/admin.css', 'resources/js/admin-orders.js'])
</head>
<body>
    <div
        class="admin-app"
        data-admin-orders
        data-endpoint="{{ route('admin.orders.data') }}"
        data-detail-template="{{ route('admin.orders.show', ['orderNumber' => '__ORDER_NUMBER__']) }}"
    >
        <header class="admin-topbar">
            <button
                class="admin-menu-toggle"
                type="button"
                aria-controls="admin-sidebar"
                aria-expanded="false"
                data-menu-toggle
            >
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <span>Menu</span>
            </button>
            <a class="admin-brand" href="{{ route('admin.dashboard') }}" aria-label="DESNET Admin Dashboard">
                <img src="{{ asset('images/desnet-logo.webp') }}" alt="DESNET">
                <span>ADMIN<span class="admin-brand-divider">/</span>PORTAL</span>
            </a>
            <a class="admin-top-link" href="{{ route('store.home') }}">
                Lihat website
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
            </a>
        </header>

        <div class="admin-shell">
            <aside class="admin-sidebar" id="admin-sidebar">
                <div class="admin-sidebar-heading">
                    <span class="admin-eyebrow">WORKSPACE</span>
                    <strong>Administrasi</strong>
                </div>

                <nav class="admin-nav" aria-label="Navigasi admin">
                    <a class="admin-nav-link" href="{{ route('admin.dashboard') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                        <span>Ringkasan</span>
                    </a>
                    <a class="admin-nav-link" href="{{ route('admin.products.index') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/></svg>
                        <span>Manajemen produk</span>
                    </a>
                    <a class="admin-nav-link" href="{{ route('admin.categories.index') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="8" height="7" rx="1"/><rect x="13" y="4" width="8" height="7" rx="1"/><rect x="3" y="13" width="8" height="7" rx="1"/><rect x="13" y="13" width="8" height="7" rx="1"/></svg>
                        <span>Manajemen kategori</span>
                    </a>
                    <a class="admin-nav-link is-active" href="{{ route('admin.orders.index') }}" aria-current="page">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v15H4zM8 9h8M8 13h8M8 17h4"/></svg>
                        <span>Manajemen pesanan</span>
                    </a>
                    <a class="admin-nav-link" href="{{ route('admin.reports.index') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h17M7 15l4-4 3 2 6-7"/></svg>
                        <span>Laporan &amp; analitik</span>
                    </a>
                </nav>

                <div class="admin-sidebar-footer">
                    <a class="admin-nav-link" href="{{ route('store.home') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10H3zM9 20v-6h6v6"/></svg>
                        <span>Kembali ke website</span>
                    </a>
                    <div class="admin-account">
                        <span class="admin-avatar" aria-hidden="true">
                            {{ strtoupper(substr((string) ($admin['name'] ?? 'A'), 0, 1)) }}
                        </span>
                        <span class="admin-account-copy">
                            <strong>{{ $admin['name'] ?? 'Admin DESNET' }}</strong>
                            <small>{{ $admin['email'] ?? 'Administrator' }}</small>
                        </span>
                    </div>
                    <form action="{{ route('store.logout') }}" method="POST">
                        @csrf
                        <button class="admin-logout" type="submit">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3m10-9h5a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-5"/></svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </aside>

            <main class="admin-main">
                <div class="admin-page-heading admin-products-heading">
                    <div>
                        <span class="admin-eyebrow">DESNET HARDWARE SOLUTIONS</span>
                        <h1>Manajemen pesanan</h1>
                        <p>Pantau status transaksi dan detail item tanpa mengubah pembayaran atau nominal.</p>
                    </div>
                    <button class="admin-refresh" type="button" data-refresh>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5m-4-1a7 7 0 0 1 12-4l3 3M4 14l3 3a7 7 0 0 0 12-4"/></svg>
                        <span>Perbarui</span>
                    </button>
                </div>

                <div class="admin-products-notice" role="status" data-notice hidden></div>

                <section class="admin-panel admin-products-panel" aria-label="Daftar pesanan">
                    <div class="admin-panel-heading admin-products-panel-heading">
                        <div>
                            <span class="admin-eyebrow">TRANSAKSI</span>
                            <h2>Semua pesanan</h2>
                            <p data-result-summary>Memuat daftar pesanan...</p>
                        </div>
                    </div>

                    <form class="admin-order-filters" data-filter-form role="search">
                        <label>
                            <span>Nomor pesanan</span>
                            <input type="search" name="search" maxlength="50" placeholder="Contoh: ORD-20261223">
                        </label>
                        <label>
                            <span>Status pesanan</span>
                            <select name="status">
                                <option value="">Semua status</option>
                                <option value="pending">Menunggu</option>
                                <option value="processing">Diproses</option>
                                <option value="shipped">Dikirim</option>
                                <option value="delivered">Diterima</option>
                                <option value="cancelled">Dibatalkan</option>
                            </select>
                        </label>
                        <label>
                            <span>Status pembayaran</span>
                            <select name="payment_status">
                                <option value="">Semua status</option>
                                <option value="unpaid">Belum dibayar</option>
                                <option value="paid">Lunas</option>
                                <option value="rejected">Ditolak</option>
                            </select>
                        </label>
                        <div class="admin-product-filter-actions">
                            <button class="admin-primary-button" type="submit">Terapkan</button>
                            <button class="admin-secondary-button" type="reset">Reset</button>
                        </div>
                    </form>

                    <div class="admin-products-table-wrap admin-orders-table-wrap">
                        <div class="admin-loading admin-products-loading" data-loading aria-live="polite">
                            <span class="admin-spinner" aria-hidden="true"></span>
                            <span>Memuat daftar pesanan...</span>
                        </div>
                        <div class="admin-empty admin-products-empty" data-empty hidden>
                            <span class="admin-empty-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M4 5h16v15H4zM8 9h8M8 13h8M8 17h4"/></svg>
                            </span>
                            <strong data-empty-title>Belum ada pesanan</strong>
                            <p data-empty-message>Pesanan akan muncul di sini setelah tersedia.</p>
                        </div>
                        <div class="admin-panel-error admin-products-error" role="alert" data-list-error hidden></div>

                        <table class="admin-table admin-orders-table" data-orders-table hidden>
                            <thead>
                                <tr>
                                    <th scope="col">Nomor pesanan</th>
                                    <th scope="col">Tanggal</th>
                                    <th scope="col">Item</th>
                                    <th scope="col">Status pesanan</th>
                                    <th scope="col">Pembayaran</th>
                                    <th scope="col" class="numeric-cell">Total</th>
                                    <th scope="col">Detail</th>
                                </tr>
                            </thead>
                            <tbody data-orders-body></tbody>
                        </table>
                    </div>

                    <div class="admin-products-pagination" data-pagination hidden>
                        <span data-page-summary></span>
                        <div>
                            <button class="admin-secondary-button" type="button" data-page-previous>‹ Sebelumnya</button>
                            <button class="admin-secondary-button" type="button" data-page-next>Berikutnya ›</button>
                        </div>
                    </div>
                </section>

                <footer class="admin-footer">
                    <span>&copy; {{ date('Y') }} DESNET Hardware Solutions</span>
                    <span>Informasi transaksi hanya untuk pemantauan admin.</span>
                </footer>
            </main>
        </div>

        <dialog class="admin-product-dialog admin-order-dialog" data-detail-dialog aria-labelledby="order-dialog-title">
            <section class="admin-order-detail">
                <div class="admin-product-dialog-heading">
                    <div>
                        <span class="admin-eyebrow">RINGKASAN TRANSAKSI</span>
                        <h2 id="order-dialog-title">Detail pesanan</h2>
                    </div>
                    <button class="admin-dialog-close" type="button" aria-label="Tutup detail pesanan" data-close-detail>×</button>
                </div>

                <div class="admin-loading admin-order-detail-loading" data-detail-loading aria-live="polite">
                    <span class="admin-spinner" aria-hidden="true"></span>
                    <span>Memuat detail pesanan...</span>
                </div>
                <div class="admin-panel-error" role="alert" data-detail-error hidden></div>

                <div data-detail-content hidden>
                    <dl class="admin-order-detail-grid">
                        <div><dt>Nomor pesanan</dt><dd data-detail-number></dd></div>
                        <div><dt>Tanggal transaksi</dt><dd data-detail-date></dd></div>
                        <div><dt>Status pesanan</dt><dd data-detail-order-status></dd></div>
                        <div><dt>Status pembayaran</dt><dd data-detail-payment-status></dd></div>
                        <div><dt>Metode pembayaran</dt><dd data-detail-method></dd></div>
                        <div><dt>Kurir</dt><dd data-detail-courier></dd></div>
                        <div><dt>Nomor pelacakan</dt><dd data-detail-tracking></dd></div>
                        <div><dt>Waktu dikirim</dt><dd data-detail-shipped></dd></div>
                        <div><dt>Waktu diterima</dt><dd data-detail-delivered></dd></div>
                    </dl>

                    <h3 class="admin-order-items-heading">Item pesanan</h3>
                    <div class="admin-order-items-wrap">
                        <table class="admin-table admin-order-items-table">
                            <thead>
                                <tr>
                                    <th scope="col">Produk</th>
                                    <th scope="col" class="numeric-cell">Jumlah</th>
                                    <th scope="col" class="numeric-cell">Harga</th>
                                    <th scope="col" class="numeric-cell">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody data-detail-items></tbody>
                        </table>
                    </div>

                    <dl class="admin-order-totals">
                        <div><dt>Subtotal</dt><dd data-detail-subtotal></dd></div>
                        <div><dt>Biaya pengiriman</dt><dd data-detail-shipping></dd></div>
                        <div class="is-total"><dt>Total transaksi</dt><dd data-detail-total></dd></div>
                    </dl>
                </div>
            </section>
        </dialog>
    </div>
</body>
</html>
