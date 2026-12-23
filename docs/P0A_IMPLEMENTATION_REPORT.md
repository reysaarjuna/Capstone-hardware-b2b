# Laporan Implementasi P0-A — Migration Repair & Clean Installation

**Tanggal:** 23 Desember 2026  
**Ruang lingkup:** perbaikan migration untuk clean installation MySQL dan pengujian pada MySQL disposable terisolasi.  
**Database aktif:** tidak digunakan atau diubah.

## 1. File yang diubah

| File | Perubahan |
|---|---|
| [`2026_11_10_181958_create_orders_table.php`](../database/migrations/2026_11_10_181958_create_orders_table.php) | Menghapus deklarasi kolom berulang; menyelaraskan field orders dengan model/controller; menambahkan status pembayaran/metode/waktu; mengatur FK dan indeks. |
| [`2026_11_14_194326_add_total_to_orders_table.php`](../database/migrations/2026_11_14_194326_add_total_to_orders_table.php) | Menambahkan `total_amount` sebagai nilai kanonis, bukan menambahkan `total` yang sudah ada. Nama file dipertahankan agar migration yang pernah tercatat tidak diganti namanya. |
| [`2026_11_10_182006_create_order_items_table.php`](../database/migrations/2026_11_10_182006_create_order_items_table.php) | Mengganti `unit_price` menjadi `price`; menyelaraskan nullable dan aksi FK; mengandalkan index FK untuk `order_id` tanpa deklarasi index eksplisit tambahan. |
| [`P0A_IMPLEMENTATION_REPORT.md`](P0A_IMPLEMENTATION_REPORT.md) | Laporan hasil implementasi dan verifikasi P0-A. |

Model, controller, migration payment/shipping, tampilan, `.env`, backup SQL, dan pekerjaan lokal anggota lain tidak diubah. Tidak ada migration P0-B yang dibuat.

## 2. Alasan dan perbandingan migration

### `create_orders_table`

**Sebelum:** `subtotal`, `shipping_cost`, dan `total` dideklarasikan dua kali; field alamat memakai `shipping_name`/`shipping_phone`; field `payment_status`, `payment_method`, `ordered_at`, kota/provinsi/kode pos belum tersedia; penghapusan user menggunakan cascade; indeks `user_id` berdiri sendiri.

**Sesudah:** setiap kolom dideklarasikan satu kali. Migration menyediakan field penerima dan pengiriman yang dipakai checkout, status order default `pending`, `payment_status` default `unpaid`, `payment_method` nullable, `ordered_at` nullable, `total` sebagai alias kompatibilitas, dan `shipping_cost` default `0.00`. FK `user_id` memakai `RESTRICT`; indeks user/status memakai komposit `(user_id, status)`, dengan indeks terpisah untuk query `status` dan `payment_status`.

### `add_total_to_orders_table`

**Sebelum:** mencoba menambahkan `total` lagi dengan default `0`, sehingga bertabrakan dengan definisi tabel create.

**Sesudah:** menambahkan `total_amount` decimal(15,2) tanpa default sebagai kolom kanonis. `down()` menghapus `total_amount`, bukan alias `total`. Nama migration dipertahankan karena migration lama dapat sudah tercatat pada database lain.

### `create_order_items_table`

**Sebelum:** memakai `unit_price`; `product_id` dan `sku` wajib; FK produk membatasi penghapusan; mendeklarasikan index eksplisit `order_id`.

**Sesudah:** memakai `price`; `product_id` nullable dengan `SET NULL`; `sku` nullable untuk menjaga kompatibilitas data historis; FK `order_id` tetap `CASCADE`. Deklarasi index manual `order_id` dihilangkan agar MySQL menyediakan satu index yang dibutuhkan FK, tanpa index duplikat.

## 3. Hasil pengujian

Seluruh migration dijalankan berurutan pada **instance MySQL 8.4.3 disposable yang baru dibuat dan terisolasi**, menggunakan database `desnet_p0a_disposable`. Instance dan data sementara dibersihkan setelah verifikasi. Tidak ada koneksi atau perubahan terhadap database aktif.

| Pemeriksaan | Hasil |
|---|---|
| `php artisan migrate --no-interaction` pada disposable kosong | **Lulus** — semua 14 migration selesai dalam batch 1. |
| `php artisan migrate:status --no-interaction` pada disposable | **Lulus** — seluruh 14 migration berstatus `Ran`. |
| `php artisan db:table orders` dan `order_items` | **Lulus** — field, nullable, indeks, dan aksi FK sesuai target P0-A. |
| Pemeriksaan `information_schema.STATISTICS` untuk index identik pada orders/order_items | **Lulus** — tidak ditemukan definisi index duplikat berdasarkan daftar kolom. |
| Pemeriksaan `information_schema` untuk FK dan `ON DELETE` | **Lulus** — sesuai keputusan teknis yang disetujui. |
| Smoke test `OrderController::checkout()` pada disposable | **Lulus** — response 201; `total_amount` dan `total` tersimpan sama; item menggunakan `price`. |
| Smoke test perilaku FK pada disposable | **Lulus** — user dengan order ditolak untuk dihapus; `verified_by` dan `order_items.product_id` menjadi NULL saat parent terkait dihapus; penghapusan order menghapus item melalui cascade. |
| `php artisan test --do-not-cache-result` dengan environment diarahkan ke disposable | **Lulus** — 2 test, 2 assertion. |
| `php -l` untuk tiga migration yang diubah | **Lulus** — tidak ada syntax error. |
| `git diff --check` untuk tiga migration | **Lulus** — tidak ada whitespace error. |

Tidak ada `migrate:fresh`, `db:wipe`, atau migration yang dijalankan terhadap database aktif. Smoke test pertama mengalami masalah quoting pada penanda keluaran test harness; dijalankan ulang dengan penanda yang benar dan seluruh assertion berhasil.

## 4. Struktur database hasil clean install

Keempat belas migration membentuk 15 tabel: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `personal_access_tokens`, `categories`, `products`, `carts`, `cart_items`, `orders`, dan `order_items`.

### `orders`

Tabel memiliki 28 kolom, termasuk:

- Identitas: `id`, `user_id`, `order_number`.
- Penerima/alamat: `recipient_name`, `recipient_phone`, `shipping_address`, `shipping_city`, `shipping_province`, `shipping_postal_code`.
- Nominal: `subtotal`, `shipping_cost`, `total`, `total_amount`.
- Status/pembayaran: `status`, `payment_status`, `payment_method`, `payment_proof`, `payment_submitted_at`, `payment_verified_at`, `verified_by`.
- Waktu/catatan/pengiriman: `notes`, `ordered_at`, `created_at`, `updated_at`, `shipping_courier`, `tracking_number`, `shipped_at`, `delivered_at`.

Indeks yang terverifikasi: `orders_order_number_unique` (unique), `orders_payment_status_index`, `orders_status_index`, `orders_user_id_status_index` (komposit), `orders_verified_by_foreign`, dan primary key. FK: `orders_user_id_foreign` ke `users.id` dengan `RESTRICT`; `orders_verified_by_foreign` ke `users.id` dengan `SET NULL`.

### `order_items`

Tabel memiliki 10 kolom: `id`, `order_id`, `product_id`, `product_name`, `sku`, `price`, `quantity`, `subtotal`, `created_at`, dan `updated_at`. `product_id` serta `sku` nullable; `price` decimal(15,2).

Indeks yang terverifikasi: primary key, `order_items_order_id_foreign`, dan `order_items_product_id_foreign`. FK `order_items_order_id_foreign` menggunakan `CASCADE`; FK `order_items_product_id_foreign` menggunakan `SET NULL`.

## 5. Masalah yang ditemukan

- Migration `add_total_to_orders_table` kini menambahkan `total_amount` walaupun nama historis file menyebut `total`. Nama file tidak diubah agar riwayat migration stabil; hal ini dijelaskan di atas.
- Perubahan isi migration historis hanya membentuk clean install atau environment yang belum menjalankan migration tersebut. Database aktif yang telah mencatat migration lama sebagai `Ran` **tidak** otomatis berubah.
- Pengujian MySQL disposable membuktikan clean install P0-A, bukan kompatibilitas atau rekonsiliasi data database aktif.

Tidak ditemukan kegagalan pada clean-install test, pemeriksaan schema, smoke test model/controller/FK, maupun test suite yang dijalankan.

## 6. Risiko yang masih tersisa

- `total` tetap disimpan sebagai alias dan controller saat ini menulis kedua nilai; konsumen API di luar repository belum diverifikasi. Penghapusan kolom legacy tidak termasuk P0-A.
- Nilai transaksi historis pada database aktif belum diperiksa. Kesamaan `total`/`total_amount`, NULL/nol, orphan, dan status legacy harus melalui preflight P0-B.
- Migration yang telah berstatus `Ran` pada database aktif tidak akan dijalankan ulang setelah source migration diperbaiki. Jangan menerapkan perubahan ini langsung sebagai rekonsiliasi database aktif.
- `order_items.order_id CASCADE` berarti hard-delete parent order menghapus detailnya. Aplikasi saat ini tidak menyediakan endpoint hard-delete order; kontrol operasional/retensi tetap diperlukan.
- Clean-install MySQL diuji pada versi lokal 8.4.3. Versi MySQL target deployment lain perlu diverifikasi bila berbeda.
- Test suite yang tersedia masih hanya terdiri dari dua test contoh; smoke test P0-A merupakan verifikasi runtime terarah, bukan regression suite order permanen.

## 7. Rekomendasi langkah P0-B

1. Inventarisasi migration ledger dan schema fingerprint database aktif tanpa mengubahnya; verifikasi ulang FK/index names, aksi delete, tipe kolom, nullability, dan default.
2. Buat snapshot/backup terverifikasi lewat prosedur operator dan uji restore ke staging; jangan memakai backup SQL repository tanpa klasifikasi dan persetujuan.
3. Jalankan `Data Integrity Preflight` pada clone staging: jumlah orders/items, agregat nominal, NULL/nol/mismatch, orphan, `product_id` NULL, status pembayaran/pengiriman, dan kecocokan total terhadap snapshot item.
4. Putuskan aturan backfill untuk setiap kelompok total. Konflik, nol yang ambigu, dan histori dengan aturan ongkir/diskon/pajak tak diketahui harus berhenti untuk keputusan manusia.
5. Rancang migration forward-only yang mendeteksi ledger **dan** bentuk schema. Migration harus gagal aman untuk state parsial/tidak dikenal dan tidak mengandalkan pengeditan tabel `migrations`.
6. Uji perubahan dan penanganan kegagalan DDL pada clone MySQL yang menyerupai skema aktif. Minta review serta persetujuan operasional terpisah sebelum deployment ke database aktif.
