<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan &amp; Analitik | DESNET Admin</title>
    @vite(['resources/css/admin.css', 'resources/js/admin-reports.js'])
</head>
<body>
    <div
        class="admin-app"
        data-admin-reports
        data-endpoint="{{ route('admin.reports.data') }}"
        data-start-date="{{ $startDate }}"
        data-end-date="{{ $endDate }}"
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
                    <a class="admin-nav-link" href="{{ route('admin.orders.index') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v15H4zM8 9h8M8 13h8M8 17h4"/></svg>
                        <span>Manajemen pesanan</span>
                    </a>
                    <a class="admin-nav-link is-active" href="{{ route('admin.reports.index') }}" aria-current="page">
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
                <div class="admin-page-heading admin-report-heading">
                    <div>
                        <span class="admin-eyebrow">DESNET HARDWARE SOLUTIONS</span>
                        <h1>Laporan &amp; Analitik</h1>
                        <p>Ringkasan transaksi berdasarkan catatan pembayaran yang telah lunas.</p>
                    </div>
                    <button class="admin-refresh" type="button" data-refresh>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5m-4-1a7 7 0 0 1 12-4l3 3M4 14l3 3a7 7 0 0 0 12-4"/></svg>
                        <span>Perbarui</span>
                    </button>
                </div>

                <form class="admin-report-filters" data-filter-form>
                    <label>
                        <span>Dari tanggal</span>
                        <input type="date" name="start_date" value="{{ $startDate }}" required>
                    </label>
                    <label>
                        <span>Sampai tanggal</span>
                        <input type="date" name="end_date" value="{{ $endDate }}" required>
                    </label>
                    <button class="admin-primary-button" type="submit">Terapkan periode</button>
                </form>

                <p class="admin-report-definition">
                    <strong>Definisi penjualan:</strong> hanya pesanan dengan status pembayaran <code>paid</code> yang dihitung. Pesanan belum dibayar atau ditolak tidak dimasukkan. Produk terlaris dijumlahkan dari snapshot item pada pesanan lunas.
                </p>

                <div class="admin-products-notice" role="status" data-notice hidden></div>
                <div class="admin-loading admin-report-loading" data-loading aria-live="polite">
                    <span class="admin-spinner" aria-hidden="true"></span>
                    <span>Memuat laporan dari data transaksi...</span>
                </div>
                <div class="admin-panel-error admin-report-error" role="alert" data-report-error hidden></div>

                <div data-report-content hidden>
                    <section class="admin-stats-grid admin-report-stats" aria-label="Ringkasan penjualan">
                        <article class="admin-stat-card stat-orders">
                            <div class="admin-stat-top"><span class="admin-stat-caption">Transaksi lunas</span></div>
                            <p>Jumlah transaksi</p>
                            <strong data-stat-transactions>0</strong>
                        </article>
                        <article class="admin-stat-card stat-revenue">
                            <div class="admin-stat-top"><span class="admin-stat-caption">Nilai dari pesanan lunas</span></div>
                            <p>Total penjualan</p>
                            <strong data-stat-revenue>Rp0</strong>
                        </article>
                        <article class="admin-stat-card stat-paid">
                            <div class="admin-stat-top"><span class="admin-stat-caption">Rata-rata per transaksi lunas</span></div>
                            <p>Rata-rata transaksi</p>
                            <strong data-stat-average>Rp0</strong>
                        </article>
                    </section>

                    <section class="admin-panel admin-report-panel" aria-label="Grafik penjualan harian">
                        <div class="admin-panel-heading">
                            <div>
                                <span class="admin-eyebrow" data-report-period></span>
                                <h2>Penjualan Harian</h2>
                                <p>Pendapatan dan jumlah transaksi lunas berdasarkan tanggal pesanan.</p>
                            </div>
                        </div>
                        <div class="admin-report-chart-wrap">
                            <div class="admin-empty admin-report-empty" data-chart-empty hidden>
                                <strong>Tidak ada transaksi lunas pada periode ini</strong>
                                <p>Grafik akan terisi setelah ada pembayaran berstatus lunas.</p>
                            </div>
                            <div class="admin-report-chart" data-chart aria-label="Grafik batang penjualan harian"></div>
                        </div>
                    </section>

                    <section class="admin-report-two-column">
                        <section class="admin-panel admin-report-panel" aria-label="Produk terlaris">
                            <div class="admin-panel-heading">
                                <div>
                                    <span class="admin-eyebrow">BERDASARKAN KUANTITAS</span>
                                    <h2>Produk Terlaris</h2>
                                    <p>Jumlah dan nilai item dari transaksi lunas.</p>
                                </div>
                            </div>
                            <div class="admin-products-table-wrap">
                                <div class="admin-empty admin-report-empty" data-products-empty hidden>
                                    <strong>Belum ada data produk</strong>
                                    <p>Belum ada item pada transaksi lunas dalam periode ini.</p>
                                </div>
                                <table class="admin-table admin-report-table" data-products-table hidden>
                                    <thead>
                                        <tr>
                                            <th scope="col">Produk</th>
                                            <th scope="col" class="numeric-cell">Terjual</th>
                                            <th scope="col" class="numeric-cell">Nilai item</th>
                                        </tr>
                                    </thead>
                                    <tbody data-products-body></tbody>
                                </table>
                            </div>
                        </section>

                        <section class="admin-panel admin-report-panel" aria-label="Ringkasan transaksi">
                            <div class="admin-panel-heading">
                                <div>
                                    <span class="admin-eyebrow">TRANSAKSI LUNAS</span>
                                    <h2>Pesanan Terbaru</h2>
                                    <p data-orders-summary>Transaksi lunas pada periode terpilih.</p>
                                </div>
                            </div>
                            <div class="admin-products-table-wrap">
                                <div class="admin-empty admin-report-empty" data-orders-empty hidden>
                                    <strong>Tidak ada transaksi lunas</strong>
                                    <p>Pesanan lunas pada periode ini akan tampil di sini.</p>
                                </div>
                                <table class="admin-table admin-report-table" data-orders-table hidden>
                                    <thead>
                                        <tr>
                                            <th scope="col">Nomor pesanan</th>
                                            <th scope="col">Tanggal</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="numeric-cell">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody data-orders-body></tbody>
                                </table>
                            </div>
                        </section>
                    </section>
                    <p class="admin-report-footnote" data-orders-footnote></p>
                </div>

                <footer class="admin-footer">
                    <span>&copy; {{ date('Y') }} DESNET Hardware Solutions</span>
                    <span>Angka bersumber dari laporan API penjualan.</span>
                </footer>
            </main>
        </div>
    </div>
</body>
</html>
