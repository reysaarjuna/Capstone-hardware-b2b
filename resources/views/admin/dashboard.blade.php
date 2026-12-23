<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | DESNET</title>
    @vite(['resources/css/admin.css', 'resources/js/admin-dashboard.js'])
</head>
<body>
    <div
        class="admin-app"
        data-admin-dashboard
        data-endpoint="{{ route('admin.dashboard.data') }}"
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
                    <a class="admin-nav-link is-active" href="{{ route('admin.dashboard') }}" aria-current="page">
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
                    <a class="admin-nav-link" href="{{ route('admin.reports.index') }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h17M7 15l4-4 3 2 6-7"/></svg>
                        <span>Laporan &amp; analitik</span>
                    </a>
                    <a class="admin-nav-link" href="#sales-section">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h17M7 15l4-4 3 2 6-7"/></svg>
                        <span>Aktivitas penjualan</span>
                    </a>
                    <a class="admin-nav-link" href="#orders-section">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v15H4zM8 9h8M8 13h8M8 17h4"/></svg>
                        <span>Transaksi terbaru</span>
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
                <div class="admin-page-heading">
                    <div>
                        <span class="admin-eyebrow">DESNET HARDWARE SOLUTIONS</span>
                        <h1>Dashboard</h1>
                        <p>Pantau ringkasan operasional dan transaksi yang tercatat.</p>
                    </div>
                    <button class="admin-refresh" type="button" data-refresh>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5m-4-1a7 7 0 0 1 12-4l3 3M4 14l3 3a7 7 0 0 0 12-4"/></svg>
                        <span data-refresh-label>Perbarui data</span>
                    </button>
                </div>

                <div class="admin-global-error" role="alert" data-dashboard-error hidden></div>

                <section class="admin-stats-grid" aria-label="Ringkasan statistik">
                    <article class="admin-stat-card stat-orders">
                        <div class="admin-stat-top">
                            <span class="admin-stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v15H4zM8 9h8M8 13h8M8 17h4"/></svg></span>
                            <span class="admin-stat-caption">Seluruh status</span>
                        </div>
                        <p>Total pesanan</p>
                        <strong data-stat="orders.total"><span class="admin-skeleton"></span></strong>
                    </article>
                    <article class="admin-stat-card stat-pending">
                        <div class="admin-stat-top">
                            <span class="admin-stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
                            <span class="admin-stat-caption">Perlu ditindaklanjuti</span>
                        </div>
                        <p>Pesanan menunggu</p>
                        <strong data-stat="orders.pending"><span class="admin-skeleton"></span></strong>
                    </article>
                    <article class="admin-stat-card stat-paid">
                        <div class="admin-stat-top">
                            <span class="admin-stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg></span>
                            <span class="admin-stat-caption">Pembayaran terverifikasi</span>
                        </div>
                        <p>Pesanan lunas</p>
                        <strong data-stat="payments.paid"><span class="admin-skeleton"></span></strong>
                    </article>
                    <article class="admin-stat-card stat-revenue">
                        <div class="admin-stat-top">
                            <span class="admin-stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18m5-14a4 4 0 0 0-4-2H9a3 3 0 0 0 0 6h6a3 3 0 0 1 0 6h-4a4 4 0 0 1-4-2"/></svg></span>
                            <span class="admin-stat-caption">Dari pesanan lunas</span>
                        </div>
                        <p>Pendapatan tercatat</p>
                        <strong data-stat="revenue"><span class="admin-skeleton"></span></strong>
                    </article>
                </section>

                <section class="admin-panel" id="sales-section">
                    <div class="admin-panel-heading">
                        <div>
                            <span class="admin-eyebrow">7 HARI TERAKHIR</span>
                            <h2>Aktivitas penjualan</h2>
                            <p>Pendapatan dari transaksi dengan status pembayaran lunas.</p>
                        </div>
                        <span class="admin-period-badge">7 hari</span>
                    </div>
                    <div class="admin-panel-body" data-sales-panel aria-live="polite" aria-busy="true">
                        <div class="admin-loading" data-sales-loading>
                            <span class="admin-spinner" aria-hidden="true"></span>
                            <span>Memuat aktivitas penjualan...</span>
                        </div>
                        <div class="admin-empty" data-sales-empty hidden>
                            <span class="admin-empty-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5m0 14h17M7 15l4-4 3 2 6-7"/></svg></span>
                            <strong>Belum ada transaksi lunas</strong>
                            <p>Aktivitas penjualan akan muncul di sini setelah tersedia.</p>
                        </div>
                        <div class="admin-panel-error" role="alert" data-sales-error hidden></div>
                        <div class="admin-chart" data-sales-chart hidden></div>
                    </div>
                </section>

                <section class="admin-panel" id="orders-section">
                    <div class="admin-panel-heading admin-orders-heading">
                        <div>
                            <span class="admin-eyebrow">TRANSAKSI LUNAS</span>
                            <h2>Transaksi terbaru</h2>
                            <p>Maksimal lima pesanan lunas dalam tujuh hari terakhir.</p>
                        </div>
                    </div>
                    <div class="admin-table-wrap" data-orders-panel aria-live="polite" aria-busy="true">
                        <div class="admin-loading admin-table-loading" data-orders-loading>
                            <span class="admin-spinner" aria-hidden="true"></span>
                            <span>Memuat transaksi...</span>
                        </div>
                        <div class="admin-empty admin-table-empty" data-orders-empty hidden>
                            <span class="admin-empty-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v15H4zM8 9h8M8 13h8M8 17h4"/></svg></span>
                            <strong>Belum ada transaksi terbaru</strong>
                            <p>Pesanan lunas akan ditampilkan di sini.</p>
                        </div>
                        <div class="admin-panel-error admin-table-error" role="alert" data-orders-error hidden></div>
                        <table class="admin-table" data-orders-table hidden>
                            <thead>
                                <tr>
                                    <th scope="col">Nomor pesanan</th>
                                    <th scope="col">Tanggal</th>
                                    <th scope="col">Status pesanan</th>
                                    <th scope="col" class="numeric-cell">Nominal</th>
                                </tr>
                            </thead>
                            <tbody data-orders-body></tbody>
                        </table>
                    </div>
                </section>

                <footer class="admin-footer">
                    <span>&copy; {{ date('Y') }} DESNET Hardware Solutions</span>
                    <span>Data ditampilkan dari API admin DESNET.</span>
                </footer>
            </main>
        </div>
    </div>
</body>
</html>
