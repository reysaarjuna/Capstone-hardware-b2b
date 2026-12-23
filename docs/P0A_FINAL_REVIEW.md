# Final Read-Only Review — P0-A Migration Repair

**Tanggal:** 23 Desember 2026  
**Mode:** pemeriksaan source repository saja. Tidak ada file source/migration yang diubah; tidak ada test, migration, atau koneksi database yang dijalankan. File laporan ini dibuat atas permintaan.

## Ringkasan keputusan

Jalur pembuatan order yang ditemukan di repository saat ini konsisten: checkout API mengisi `total_amount` dan alias `total` dengan nilai yang sama. Storefront hanya meneruskan request ke API. Tidak ditemukan jalur repository lain yang membuat order atau yang hanya menulis `total`.

Kesimpulan ini **tidak** berarti kedua kolom selalu tersinkron pada semua pemakaian: model mengizinkan mass assignment keduanya secara terpisah dan tidak ada constraint/synchronizer yang menjaga nilainya selalu sama. Perubahan juga meninggalkan risiko rollback dan environment existing yang dibahas di bawah.

## 1. Jalur pembuatan order dan total

| Jalur/consumer | Hasil pemeriksaan |
|---|---|
| `POST /api/v1/checkout` → [`OrderController::checkout`](../app/Http/Controllers/Api/V1/OrderController.php) | Satu-satunya jalur pembuatan order yang ditemukan. Menghitung `$total`, lalu memberikan nilai itu ke `total_amount` **dan** `total` pada `Order::create()`. Pembuatan item dilakukan lewat `$order->items()->create()` dan mengisi `price`. |
| `POST /checkout` storefront → [`CheckoutController::store`](../app/Http/Controllers/Store/CheckoutController.php) | Bukan penulis database langsung. Meneruskan data validasi ke `/api/v1/checkout`, lalu menggunakan response untuk halaman sukses. |
| Route API order lain | Riwayat/detail, payment method, cancel, upload/verifikasi bukti, ship/deliver, dan tracking membaca atau memperbarui status/metadata; tidak membuat order baru dan tidak memperbarui nominal. |
| Seeder/factory/test | `DatabaseSeeder` hanya memanggil seeder kategori dan produk; `ProductSeeder` tidak membuat order. Repository hanya memiliki `UserFactory`; tidak ditemukan `OrderFactory`, seeder order, atau test order yang membuat data order. |
| Consumer nominal | `total_amount` dipakai model, checkout, dashboard/laporan, dan halaman checkout sukses. `total` ada di model dan ditulis oleh checkout; selain serialisasi model Eloquent ke response JSON, tidak ditemukan consumer source yang membaca `orders.total`. Key `total` pada dashboard adalah jumlah order/produk, bukan nominal order. |

**Jawaban langsung:**

1. **Apakah seluruh jalur pembuatan order mengisi `total_amount`?** Ya, untuk seluruh jalur yang ditemukan di repository: hanya checkout API yang membuat row order, dan ia mengisi `total_amount`.
2. **Apakah masih ada jalur yang hanya mengisi `total`?** Tidak ditemukan jalur pembuatan order yang hanya mengisi `total`. Migration mendefinisikan skema, bukan membuat row order.
3. **Apakah penggunaan kedua kolom konsisten?** Nilainya konsisten pada checkout saat ini karena bersumber dari variabel `$total` yang sama. Namun konsistensi **tidak dijamin secara umum**: keduanya tercantum terpisah di `$fillable`, tanpa aturan sinkronisasi atau constraint database. Pemanggil `Order::create()` lain dapat mengisi nilai berbeda atau tidak mengisi salah satunya.

## 2. Kecocokan migration, model, dan controller

### `orders`

[`create_orders_table`](../database/migrations/2026_11_10_181958_create_orders_table.php) membuat field inti yang ditulis checkout: user/order number, alamat penerima, subtotal, biaya kirim, alias `total`, status, metode/status pembayaran, catatan, waktu order, dan timestamps. [`add_total_to_orders_table`](../database/migrations/2026_11_14_194326_add_total_to_orders_table.php) menambahkan `total_amount`. Migration verifikasi pembayaran dan pengiriman melengkapi `payment_proof`, `payment_submitted_at`, `payment_verified_at`, `verified_by`, kurir, resi, dan waktu kirim/terima.

Nama kolom checkout cocok dengan `Order::$fillable` dan field migration. `Order` juga memiliki casts decimal untuk `subtotal`, `shipping_cost`, `total_amount`, dan `total`; relasi `items()` cocok dengan pembuatan item. Field `verified_by` dan bukti pembayaran yang diisi melalui assignment langsung bukan bagian `$fillable`, tetapi controller yang diperiksa tidak mengisinya lewat mass assignment.

### `order_items`

[`create_order_items_table`](../database/migrations/2026_11_10_182006_create_order_items_table.php) menggunakan `price`, sesuai `OrderItem::$fillable`, decimal cast, dan nilai yang ditulis checkout. `product_name`, `sku`, `quantity`, dan `subtotal` juga cocok. `product_id` nullable dan relasi `product()` sesuai keputusan P0-A; pembatalan order melewati item yang `product_id`-nya null.

**Jawaban:** nama dan tipe nominal yang ditulis oleh jalur checkout cocok dengan migration/model/controller yang diperiksa. Kolom `total_amount` tersedia setelah rangkaian create orders diikuti migration `add_total`; tiga file tidak boleh dinilai terpisah dari urutan migration penuh.

## 3. Foreign key dan nullable

| Relasi/kolom | Source yang diperiksa | Penilaian |
|---|---|---|
| `orders.user_id` | `create_orders_table`: wajib, FK users, `RESTRICT` | Cocok dengan keputusan P0-A; penghapusan user tidak menghapus histori order. |
| `orders.verified_by` | Migration payment verification: nullable, FK users, `SET NULL` | Cocok dengan keputusan P0-A. |
| `order_items.order_id` | `create_order_items_table`: wajib, FK orders, `CASCADE` | Cocok dengan keputusan sementara P0-A; menghapus order secara hard-delete akan menghapus item. |
| `order_items.product_id` | Nullable, FK products, `SET NULL` | Cocok dengan keputusan P0-A dan snapshot item; controller pembatalan menangani nilai null. |
| `order_items.sku` | Nullable pada migration; diisi checkout dari produk | Cocok untuk mempertahankan kompatibilitas data historis; produk baru yang dibuat seeder memiliki SKU. |

Pembuatan order melalui checkout selalu mengirim `product_id` dan SKU dari produk aktif yang ditemukan. Nullable `product_id` dimaksudkan untuk mempertahankan histori jika produk dihapus kemudian, bukan agar checkout baru membuat item tanpa produk.

## 4. Potensi kegagalan dan risiko yang tersisa

- **Rollback `add_total`:** `down()` menjatuhkan `total_amount`. Jika rollback dilakukan setelah order tersimpan, nilai kanonis itu hilang. Jangan rollback migration ini pada database berisi transaksi tanpa prosedur pemulihan data yang disetujui.
- **Environment existing/partial:** migration `add_total_to_orders_table` kini menambahkan kolom wajib tanpa default. Pada database existing yang memiliki tabel/order tetapi migration ini masih pending, hasilnya dapat gagal atau memerlukan backfill sebelum constraint diterapkan. Perbaikan P0-A ditujukan untuk clean install; jangan menjalankannya sebagai rekonsiliasi aktif/parsial. P0-B harus mendeteksi ledger dan skema aktual secara terpisah.
- **Pembuatan di luar jalur yang ditemukan:** pemanggil langsung `Order::create()` di masa depan, script operasional, atau client yang membuat order melalui jalur baru harus mengisi kedua nominal secara konsisten serta seluruh kolom wajib. Tidak ada order factory/seeder saat ini yang menguji kontrak tersebut.
- **Sinkronisasi nominal:** kolom dapat menyimpang bila ada update/mass assignment yang hanya menyentuh satu field. Tidak ada guard di model/database; checkout saat ini kebetulan menulis nilai yang sama.
- **Coverage:** test repository yang diperiksa hanya test contoh umum; tidak ada regression test permanen untuk checkout, `OrderItem`, jumlah total, atau FK. Hasil smoke test pada laporan implementasi sebelumnya tidak menggantikan test yang tersimpan dan dapat diulang.
- **API response:** model Eloquent diserialisasi pada response order. Walau tidak ada consumer internal yang membaca `total`, field itu tetap berpotensi menjadi kontrak API bagi client eksternal.

## 5. Perubahan lokal yang berpotensi terdampak

`git status` menunjukkan tiga migration yang direview sudah modified sebagai implementasi P0-A. Perubahan tersebut adalah target review ini. Perubahan lokal lain yang terlihat berada di `.github/copilot-instructions.md`, `app/Http/Controllers/Store/HomeController.php`, `package-lock.json`, `resources/css/store.css`, `resources/views/store/home.blade.php`, serta file dokumentasi P0 yang belum dilacak. Tidak tampak overlap langsung dengan jalur pembuatan order atau file migration yang direview; semuanya dibiarkan tanpa perubahan.

Ada pula path untracked bernama `origin)`. Isinya tidak diperiksa. Tidak ada dasar untuk menyatakan isinya terkait atau tidak terkait; path tersebut tidak disentuh. Laporan ini dibuat pada path baru `docs/P0A_FINAL_REVIEW.md`.

## 6. Batas verifikasi

Review dilakukan dengan membaca migration, model, controller storefront/API, route, migration pembayaran/pengiriman, factory, seeder, dan test; pencarian seluruh source untuk jalur create/update order dan pemakaian kedua kolom tidak menemukan jalur create tambahan. Sesuai batas read-only, tidak ada test yang dijalankan, migration yang dijalankan, atau database yang dibaca/diubah dalam review ini.

**Kesimpulan:** clean-install contract P0-A yang disetujui selaras dengan satu-satunya jalur checkout saat ini. Namun sinkronisasi `total`–`total_amount` bukan invariant yang dijaga di luar checkout, `down()` dapat menghilangkan nominal kanonis, dan tidak ada regression test order permanen. Isu environment existing dan backfill tetap menjadi pekerjaan P0-B.
