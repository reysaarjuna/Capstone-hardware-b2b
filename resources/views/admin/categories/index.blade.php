<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Manajemen Kategori | DESNET Admin</title>
    @vite(['resources/css/admin.css', 'resources/js/admin-categories.js'])
</head>
<body>
    <div
        class="admin-app"
        data-admin-categories
        data-endpoint="{{ route('admin.categories.data') }}"
        data-create-endpoint="{{ route('admin.categories.store') }}"
        data-update-template="{{ route('admin.categories.update', ['id' => '__CATEGORY_ID__']) }}"
        data-deactivate-template="{{ route('admin.categories.deactivate', ['id' => '__CATEGORY_ID__']) }}"
        data-delete-template="{{ route('admin.categories.destroy', ['id' => '__CATEGORY_ID__']) }}"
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
                    <a class="admin-nav-link is-active" href="{{ route('admin.categories.index') }}" aria-current="page">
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
                        <h1>Manajemen kategori</h1>
                        <p>Kelola pengelompokan produk dan visibilitas kategori di katalog.</p>
                    </div>
                    <button class="admin-primary-button" type="button" data-open-form>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        <span>Tambah kategori</span>
                    </button>
                </div>

                <div class="admin-products-notice" role="status" data-notice hidden></div>

                <section class="admin-panel admin-products-panel" aria-label="Daftar kategori">
                    <div class="admin-panel-heading admin-products-panel-heading">
                        <div>
                            <span class="admin-eyebrow">KATALOG</span>
                            <h2>Kategori</h2>
                            <p data-result-summary>Memuat daftar kategori...</p>
                        </div>
                        <button class="admin-refresh" type="button" data-refresh>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5m-4-1a7 7 0 0 1 12-4l3 3M4 14l3 3a7 7 0 0 0 12-4"/></svg>
                            <span>Perbarui</span>
                        </button>
                    </div>

                    <form class="admin-category-filters" data-filter-form role="search">
                        <label>
                            <span>Cari nama kategori</span>
                            <input type="search" name="search" maxlength="100" placeholder="Contoh: Networking">
                        </label>
                        <label>
                            <span>Status</span>
                            <select name="status">
                                <option value="">Semua status</option>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                        </label>
                        <div class="admin-product-filter-actions">
                            <button class="admin-primary-button" type="submit">Terapkan</button>
                            <button class="admin-secondary-button" type="reset">Reset</button>
                        </div>
                    </form>

                    <div class="admin-category-safety-note">
                        Kategori yang masih digunakan produk tidak dapat dihapus. Nonaktifkan kategori untuk menyembunyikannya dari daftar kategori aktif tanpa mengubah relasi produk.
                    </div>

                    <div class="admin-products-table-wrap">
                        <div class="admin-loading admin-products-loading" data-loading aria-live="polite">
                            <span class="admin-spinner" aria-hidden="true"></span>
                            <span>Memuat daftar kategori...</span>
                        </div>
                        <div class="admin-empty admin-products-empty" data-empty hidden>
                            <span class="admin-empty-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><rect x="3" y="4" width="8" height="7" rx="1"/><rect x="13" y="4" width="8" height="7" rx="1"/><rect x="3" y="13" width="8" height="7" rx="1"/><rect x="13" y="13" width="8" height="7" rx="1"/></svg>
                            </span>
                            <strong data-empty-title>Belum ada kategori</strong>
                            <p data-empty-message>Kategori akan muncul di sini setelah tersedia.</p>
                        </div>
                        <div class="admin-panel-error admin-products-error" role="alert" data-list-error hidden></div>

                        <table class="admin-table admin-categories-table" data-categories-table hidden>
                            <thead>
                                <tr>
                                    <th scope="col">Kategori</th>
                                    <th scope="col">Produk terkait</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Aksi</th>
                                </tr>
                            </thead>
                            <tbody data-categories-body></tbody>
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
                    <span>Data ditampilkan dari API admin DESNET.</span>
                </footer>
            </main>
        </div>

        <dialog class="admin-product-dialog" data-category-dialog aria-labelledby="category-dialog-title">
            <form class="admin-product-form" data-category-form>
                @csrf
                <div class="admin-product-dialog-heading">
                    <div>
                        <span class="admin-eyebrow">KATALOG DESNET</span>
                        <h2 id="category-dialog-title" data-form-title>Tambah kategori</h2>
                    </div>
                    <button class="admin-dialog-close" type="button" aria-label="Tutup form" data-close-form>×</button>
                </div>

                <div class="admin-product-form-error" role="alert" data-form-error hidden></div>

                <div class="admin-category-form-fields">
                    <label class="admin-product-field">
                        <span>Nama kategori <b>*</b></span>
                        <input type="text" name="name" maxlength="100" required>
                    </label>
                    <p class="admin-category-slug-hint">Slug dibuat saat kategori dibuat dan tetap saat nama diedit untuk menjaga URL katalog. Nama duplikat akan ditolak.</p>
                    <label class="admin-product-field">
                        <span>Deskripsi</span>
                        <textarea name="description" rows="4"></textarea>
                    </label>
                    <label class="admin-product-active-field">
                        <input type="checkbox" name="is_active" value="1" data-active-checkbox checked>
                        <span>
                            <strong>Kategori aktif</strong>
                            <small>Kategori aktif tersedia pada filter kategori katalog.</small>
                        </span>
                    </label>
                </div>

                <div class="admin-product-form-actions">
                    <button class="admin-secondary-button" type="button" data-close-form>Batal</button>
                    <button class="admin-primary-button" type="submit" data-save-category>
                        <span data-save-label>Simpan kategori</span>
                    </button>
                </div>
            </form>
        </dialog>
    </div>
</body>
</html>
