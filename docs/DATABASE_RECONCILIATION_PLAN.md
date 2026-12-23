# Rencana Rekonsiliasi Database — FASE P0

**Status:** Analisis dan rencana; tidak ada perubahan migration, model, controller, atau database dalam review ini.  
**Basis:** [`TECHNICAL_AUDIT.md`](TECHNICAL_AUDIT.md), source repository, dan catatan analisis sebelumnya. Review final ini tidak mengakses database, menjalankan SQL, atau menguji staging; kondisi database dan hasil staging saat ini belum diverifikasi.

## 1. Tujuan dan prinsip

Menyelaraskan migration repository, model, controller, dan skema sehingga instalasi baru dapat dibuat ulang dan database yang sudah berisi transaksi dapat direkonsiliasi tanpa menghilangkan data.

Database aktif dan database testing/disposable adalah dua kondisi berbeda:

- **Clean installation** menguji apakah rangkaian migration repository membangun skema yang benar dari kosong.
- **Database aktif** mungkin memiliki data, migration yang ditandai `Ran`, dan perubahan skema di luar rangkaian migration repository. Perbaikannya harus berupa rekonsiliasi terencana dengan pemeriksaan data, bukan mengulang skema dari nol.

Tidak ada migration, seeder, perubahan data, atau akses database yang dilakukan dalam final review ini; staging tidak diuji. Catatan metadata pada versi dokumen terdahulu belum diverifikasi ulang. Nilai `.env` tidak diperiksa atau ditampilkan; backup SQL tidak diubah maupun digunakan.

## 2. Temuan analisis

### Migration dan statusnya

Catatan analisis sebelumnya menyebut 14 migration berstatus **Ran**, dalam batch 1 sampai 7. Status tersebut belum diverifikasi ulang dalam review final ini dan tidak boleh dianggap sebagai kondisi database saat ini. Bahkan bila benar, status `Ran` hanya menunjukkan nama migration tercatat pada tabel `migrations`; bukan bukti bahwa skema aktif identik dengan isi migration repository atau bahwa clean install berhasil.

Temuan migration yang terkait langsung:

| Migration | Definisi repository saat ini | Dampak/perbedaan yang perlu ditangani |
|---|---|---|
| `2026_11_10_181958_create_orders_table` | Mendefinisikan `subtotal`, `shipping_cost`, dan `total` dua kali. Membuat `shipping_name` dan `shipping_phone`; `user_id` memakai `cascadeOnDelete()`. | Definisi kolom berulang menghalangi clean install. Nama alamat tidak sesuai controller. Cascade pada user berisiko menghapus histori order. |
| `2026_11_14_194326_add_total_to_orders_table` | Menambahkan `total` dengan default 0. | Kolom sudah didefinisikan di migration create; instalasi bersih dapat gagal karena duplikasi. |
| `2026_11_10_182006_create_order_items_table` | Menggunakan `unit_price`; `product_id` dan `sku` wajib; penghapusan produk ditolak. | Aplikasi mengisi/membaca `price`; catatan skema historis menyebut `product_id` nullable dan aksi `SET NULL`, belum diverifikasi ulang. |
| `2026_11_15_162241_add_payment_verification_columns_to_orders_table` | Menambahkan bukti pembayaran, timestamp verifikasi, dan `verified_by` nullable dengan `nullOnDelete()`. | Catatan skema historis menyebut kolom terkait tersedia; kondisi sekarang belum dikonfirmasi. |
| `2026_11_15_170206_add_shipping_columns_to_orders_table` | Menambahkan kurir, resi, dan timestamp pengiriman/penerimaan, semuanya nullable. | Catatan skema historis menyebut kolom terkait tersedia; kondisi sekarang belum dikonfirmasi. |
| `2026_11_15_162451_add_role_to_users_table` | Menambahkan `role` dengan default `customer`. | Tidak terkait langsung dengan perubahan tabel order; pertahankan migration ini. |

Migration lain yang diperiksa membentuk tabel users, cache, jobs, personal access tokens, categories, products, carts, dan cart_items. Relasi pentingnya adalah: kategori–produk `RESTRICT`; user–cart `CASCADE` dan satu cart unik per user; cart–cart_items `CASCADE`; produk–cart_items `RESTRICT`; serta satu item produk per cart melalui unique `(cart_id, product_id)`.

### Model dan pemakaian aplikasi

- [`Order`](../app/Models/Order.php) mendeklarasikan relasi `user()` dan `items()`, serta mass assignment/cast untuk alamat penerima, subtotal, biaya kirim, `total_amount`, `total`, status pembayaran, metode pembayaran, `ordered_at`, dan waktu pengiriman.
- [`OrderItem`](../app/Models/OrderItem.php) mendeklarasikan relasi `order()` dan `product()` serta memakai `price`, bukan `unit_price`.
- [`OrderController`](../app/Http/Controllers/Api/V1/OrderController.php) memvalidasi dan menyimpan `recipient_name`, `recipient_phone`, `shipping_address`, `shipping_city`, `shipping_province`, `shipping_postal_code`, `subtotal`, `shipping_cost`, `total_amount`, `total`, `status`, `payment_status`, `notes`, dan `ordered_at`. Pembuatan item menyimpan `product_name`, `sku`, `price`, `quantity`, dan `subtotal`.
- Controller yang membaca order secara langsung lainnya adalah [`AdminDashboardController`](../app/Http/Controllers/Api/V1/AdminDashboardController.php) dan [`AdminReportController`](../app/Http/Controllers/Api/V1/AdminReportController.php). Keduanya memfilter berdasarkan `payment_status`; dashboard dan laporan menjumlahkan `total_amount`; laporan menggunakan `ordered_at`.
- Controller checkout web meneruskan data checkout ke API, bukan menulis langsung ke tabel order. Tidak ditemukan pemakaian Eloquent `OrderItem` di controller lain.

Model/controller membutuhkan `payment_status`, `payment_method`, `ordered_at`, dan seluruh field alamat penerima, tetapi migration repository saat ini tidak menambahkan `payment_status`, `payment_method`, atau `ordered_at`; migration create juga memakai nama field penerima yang berbeda. Model/controller menulis `total` sekaligus `total_amount`, sedangkan laporan memakai `total_amount`. Dua kolom total tersebut adalah sumber risiko drift dan harus ditetapkan mana yang menjadi nilai kanonis.

### Catatan metadata skema sebelumnya (belum diverifikasi ulang)

Catatan analisis sebelumnya menggambarkan metadata berikut. Ini bukan hasil pemeriksaan pada review final ini dan harus diperlakukan sebagai **snapshot historis yang belum dikonfirmasi**, bukan sebagai fakta kondisi database sekarang:

- Catatan menyebut `orders` memiliki 28 kolom, termasuk field penerima, payment, waktu order, verifikasi/pengiriman, serta `total_amount` dan `total`.
- Catatan menyebut `total` memiliki default `0.00`, `total_amount` tanpa default, `shipping_cost` default `0.00`, dan status order default `pending`.
- Catatan menyebut unique `order_number`, index `payment_status`, composite `(user_id, status)`, FK index `verified_by`; aksi `orders.user_id` `RESTRICT/NO ACTION` dan `verified_by` `SET NULL`.
- Catatan menyebut `order_items.price`, nullable `product_id`/`sku`, `order_id CASCADE`, dan `product_id SET NULL`.

Jika catatan historis itu akurat, skema tersebut tampak lebih dekat ke kontrak aplikasi daripada migration repository. Jangan gunakan perbandingan ini untuk menyimpulkan keadaan saat ini atau bahwa database dapat dibangun ulang dari repository; verifikasi ulang hanya pada tahap preflight yang telah disetujui.

## 3. Skema sasaran yang direkomendasikan

Skema berikut merupakan kontrak target berdasarkan pemakaian aplikasi dan catatan historis yang belum dikonfirmasi ulang. Ini **bukan** pernyataan bahwa migration atau database apa pun sudah mengimplementasikannya. Pilihan kanonis `total_amount` direkomendasikan karena dipakai dashboard/laporan dan ditulis saat checkout menurut source yang ditinjau. Sebelum menghapus kolom legacy `total`, nilai aktual dan konsumen lain harus diperiksa pada tahap yang disetujui.

### `orders`

| Kolom | Tipe/aturan target | Dasar |
|---|---|---|
| `id` | unsigned bigint, primary key, auto-increment | Konvensi Laravel; cocokkan dengan fingerprint target yang disetujui. |
| `user_id` | unsigned bigint, wajib; FK ke `users.id`, `RESTRICT/NO ACTION` saat user dihapus | Mencegah penghapusan tak sengaja atas histori transaksi; ini keputusan target yang direkomendasikan, bukan klaim keadaan database saat ini. |
| `order_number` | varchar(50), wajib, unique | Dipakai untuk pencarian order dan dibuat unik oleh controller. |
| `recipient_name` | varchar(100), wajib | Validasi checkout; catatan schema terdahulu perlu dikonfirmasi ulang. |
| `recipient_phone` | varchar(20), wajib | Validasi checkout; catatan schema terdahulu perlu dikonfirmasi ulang. |
| `shipping_address` | text, wajib | Dipakai controller sebagai alamat jalan/alamat lengkap. |
| `shipping_city`, `shipping_province` | varchar(100), wajib | Validasi checkout. |
| `shipping_postal_code` | varchar(10), wajib | Validasi checkout. |
| `subtotal` | decimal(15,2), wajib | Nilai hasil penghitungan item. |
| `shipping_cost` | decimal(15,2), wajib, default 0.00 | Controller saat ini menetapkan 0; pertahankan default tersebut sampai aturan ongkir berubah. |
| `total_amount` | decimal(15,2), wajib; nilai total kanonis | Dipakai oleh checkout, dashboard, dan laporan. Hindari default yang dapat menyamarkan order tanpa total. |
| `status` | varchar(30), wajib, default `pending` | Status yang dipakai controller. |
| `payment_status` | varchar(30), wajib, default `unpaid` | Dipakai alur pembayaran/dashboard/laporan. |
| `payment_method` | varchar(50), nullable | Diisi setelah order dibuat. |
| `notes` | text, nullable | Opsional pada checkout. |
| `ordered_at` | timestamp, nullable untuk kompatibilitas data lama | Ditulis saat checkout dan dipakai laporan. |
| `payment_proof` | varchar(255), nullable | Diisi pada upload bukti. |
| `payment_submitted_at`, `payment_verified_at` | timestamp, nullable | Lifecycle pembayaran. |
| `verified_by` | unsigned bigint, nullable; FK ke `users.id`, `SET NULL` | Referensi admin tidak boleh menghapus order jika akun admin dihapus. |
| `shipping_courier`, `tracking_number` | varchar, nullable | Diisi saat order dikirim; samakan batas panjang dengan validasi dan metadata sasaran. |
| `shipped_at`, `delivered_at` | timestamp, nullable | Lifecycle pengiriman. |
| `created_at`, `updated_at` | timestamp nullable sesuai konvensi Laravel | Metadata waktu model. |

`total` diperlakukan sebagai **kolom legacy sementara**, bukan nilai kanonis baru. Rencana migrasi data wajib membandingkan `total` dengan `total_amount`; jika nilainya berbeda, migrasi harus berhenti untuk keputusan/manual reconciliation. Penghapusan kolom legacy hanya boleh dilakukan setelah consumer source/repository dan data aktif dipastikan aman.

Index sasaran minimum: unique `order_number`, index untuk `payment_status`, index/komposit yang mendukung query daftar user berdasarkan status, serta index FK yang diperlukan engine. Hindari menambahkan index identik atau membiarkan index ganda ketika FK sudah menyediakan index pada engine. Konfirmasi rencana query sebelum menetapkan nama/index final.

### `order_items`

| Kolom | Tipe/aturan target | Dasar |
|---|---|---|
| `id` | unsigned bigint, primary key, auto-increment | Konvensi Laravel. |
| `order_id` | unsigned bigint, wajib; FK ke `orders.id`, `CASCADE` | Item tidak berdiri tanpa order; sesuai migration dan perlu diverifikasi terhadap fingerprint staging. |
| `product_id` | unsigned bigint, nullable; FK ke `products.id`, `SET NULL` | Menjaga snapshot transaksi ketika produk dihapus; sesuai rekomendasi dan perlu diverifikasi terhadap fingerprint staging. |
| `product_name` | varchar(150), wajib | Snapshot nama saat checkout. |
| `sku` | varchar(100), nullable untuk kompatibilitas data lama | Catatan skema terdahulu menyebut nullable, belum diverifikasi ulang; checkout baru tetap mengisi SKU jika tersedia. |
| `price` | decimal(15,2), wajib | Nama yang digunakan model/controller. |
| `quantity` | unsigned integer, wajib | Jumlah item yang disimpan saat checkout. |
| `subtotal` | decimal(15,2), wajib | Snapshot nilai item. |
| `created_at`, `updated_at` | timestamp nullable sesuai konvensi Laravel | Metadata waktu model. |

Pertahankan FK/index pada `order_id` dan `product_id`; verifikasi apakah index `order_id` eksplisit pada migration akan membuat index ganda dengan index yang dibutuhkan FK.

## 4. Migration yang perlu diperbaiki

Perubahan berikut adalah rekomendasi **khusus jalur clean installation pada database disposable**, dan baru dapat dipertimbangkan setelah persetujuan terpisah untuk clean install:

1. **`2026_11_10_181958_create_orders_table.php`** — hilangkan deklarasi kolom duplikat; ganti `shipping_name`/`shipping_phone` dengan field penerima/alamat yang benar; tetapkan FK `user_id` sebagai restrict; sediakan field inti selain `total_amount` dengan nilai default/nullability eksplisit.
2. **`2026_11_14_194326_add_total_to_orders_table.php`** — jangan lagi menambahkan `total` yang telah didefinisikan. Untuk jalur clean install, migration historis ini harus menambahkan `total_amount` kanonis tepat satu kali. Jangan mengganti nama file migration yang sudah tercatat di database; perubahan isi migration historis hanya memengaruhi environment yang belum menjalankannya.
3. **`2026_11_10_182006_create_order_items_table.php`** — ubah `unit_price` menjadi `price`; samakan nullable `product_id`/`sku` dan aksi FK product dengan kontrak sasaran; pastikan snapshot order tetap dipertahankan.
4. **Migration payment verification dan shipping** — pertahankan bila verifikasi clean-install membuktikan kolom/FK/nullable sesuai target; hanya ubah jika hasil pemeriksaan skema dan validasi panjang menunjukkan perbedaan nyata.
5. **Database existing** — jangan mengandalkan perubahan migration historis. Rekonsiliasi hanya melalui migration forward-only baru yang diperiksa, ditinjau, dan disetujui khusus untuk jalur existing; ia harus memeriksa ledger dan schema aktual serta melakukan precondition/data checks sebelum perubahan.

Perbaikan isi migration historis hanya dapat dipertimbangkan untuk clean installation pada lingkungan disposable setelah persetujuan terpisah. Database existing yang sudah mencatat migration `Ran` tidak akan menjalankan ulang migration historis hanya karena isi file berubah. Jangan mengubah atau menghapus migration historis sebagai cara rekonsiliasi database existing; gunakan migration forward-only baru yang telah ditinjau dan disetujui. Persetujuan clean installation **tidak** mengizinkan perubahan terhadap database existing/aktif. Semua jalur harus gagal secara jelas (bukan mengabaikan kondisi) bila menemukan kolom/constraint atau nilai data di luar skenario yang disetujui.

## 5. Strategi A — clean installation pada database testing/disposable

1. Buat database MySQL disposable yang terpisah dari database aktif, dengan nama/akses yang diverifikasi sebelum tes. Jangan memakai database aktif atau menyalin kredensialnya ke dokumentasi.
2. Setelah persetujuan clean-install terpisah, pertimbangkan perbaikan migration historis agar rangkaian clean migration konsisten dan menghasilkan skema sasaran. Persetujuan ini tidak berlaku untuk database existing atau aktif.
3. Jalankan seluruh migration dari nol hanya pada database disposable tersebut; validasi tabel, tipe, default, nullable, indeks, dan FK melalui metadata MySQL.
4. Jalankan migration rekonsiliasi baru pada hasil clean install untuk membuktikan jalur “sudah sesuai target” aman/no-op.
5. Uji rollback dan migrasi maju kembali pada database disposable. Periksa isi tabel dan constraint setelah tiap langkah; jangan memakai perintah reset/wipe sebagai bagian dari pengujian yang mengarah ke database lain.
6. Jalankan test aplikasi pada skema MySQL ini untuk menangkap perbedaan engine yang tidak tercermin pada SQLite in-memory.

Kriteria lulus: instalasi dari nol sukses; tidak ada kolom duplikat; semua field yang dibaca/ditulis controller tersedia; FK dan nullable sesuai kontrak; `price` cocok dengan model/controller; rollback yang didukung berhasil dan tidak meninggalkan skema setengah jadi.

## 6. Strategi B — rekonsiliasi database aktif dengan data dipertahankan

Strategi ini tidak mengedit migration historis. Database existing hanya menggunakan migration forward-only baru setelah review dan persetujuan tersendiri. Persetujuan untuk clean installation tidak mencakup database existing/aktif.

1. **Bekukan perubahan skema** selama inventarisasi dan tetapkan pemilik yang menyetujui jendela perubahan. Jangan menjalankan migration pada database aktif sebelum rencana implementasi dan persetujuan eksplisit.
2. Ambil backup/snapshot terverifikasi melalui prosedur operator database yang disetujui, lalu uji restore ke instance staging terisolasi. Backup SQL yang ada di repository tidak dibuka, diubah, dihapus, atau diasumsikan aman/layak restore dalam pekerjaan ini.
3. Pada database aktif, dokumentasikan metadata skema lengkap, seluruh migration row/batch, jumlah baris, nullability, FK/index, serta distribusi nilai order. Gunakan akun read-only untuk pemeriksaan; jangan mencatat data pribadi dalam laporan.
4. Clone snapshot ke staging. Cocokkan kondisi nyata dengan catatan skema historis yang belum dikonfirmasi: field penerima; `total` dan `total_amount`; `payment_status`/`payment_method`; nullable `order_items.product_id`/`sku`; aksi FK; dan index. Jika berbeda dari profil yang disetujui, hentikan dan buat skenario rekonsiliasi tersendiri.
5. Sebelum konversi total, bandingkan nilai `total` dan `total_amount` per order, termasuk null/0 dan transaksi lama. Tentukan aturan backfill per kondisi, validasi invariant total, dan rekam jumlah/baris terdampak. Jika ada konflik atau nilai yang tidak dapat ditentukan, berhenti untuk resolusi manual; jangan memilih salah satu kolom diam-diam.
6. Migrasi forward-only baru pada clone staging terlebih dahulu. Tidak ada backfill otomatis; setiap usulan data repair memerlukan bukti finansial dan persetujuan pemilik data. Validasi FK/index dan alur baca/tulis aplikasi. Menjadikan `total_amount` kanonis tidak berarti kolom `total` langsung aman dihapus; hapus hanya setelah pemeriksaan consumer dan data disetujui secara terpisah.
7. Siapkan runbook aktif berisi preflight, backup/restore, urutan deploy kompatibel, durasi/lock yang diperkirakan, kriteria abort, validasi pasca-migrasi, serta keputusan rollback. Jalankan hanya pada jendela dan target yang secara eksplisit disetujui.
8. Setelah eksekusi yang kelak disetujui, verifikasi migration status, metadata, jumlah/rekonsiliasi data, dan smoke test order tanpa mengubah transaksi nyata.

Tidak boleh menggunakan `migrate:fresh`, `db:wipe`, SQL destruktif, atau restore yang menimpa database aktif. Jika kebutuhan perubahan aktif belum dapat dibuktikan aman di staging, tunda deployment; jangan memaksakan migrasi.

## 7. Risiko kehilangan data dan integritas

- **`total` vs `total_amount`:** nilai berbeda dapat menyebabkan salah saji pendapatan atau nominal order bila salah satu kolom dibuang/backfill tanpa rekonsiliasi.
- **Drop/rename kolom:** consumer yang tidak ditemukan dalam controller yang diperiksa (mis. view, query eksternal, laporan manual, integrasi) dapat tetap membaca `total` atau nama lama.
- **Foreign key `orders.user_id`:** mengganti `CASCADE` ke `RESTRICT` melindungi histori, tetapi dapat membuat penghapusan user gagal; ini perubahan perilaku yang disengaja dan perlu diuji.
- **Foreign key `order_items.product_id`:** mengubah restrict menjadi `SET NULL` melindungi histori produk; perubahan tanpa audit data/engine dapat gagal jika data orphan atau constraint name berbeda.
- **Nullable historical values:** membuat `sku` atau `product_id` wajib dapat gagal pada data aktif yang sudah null; membuat kolom nullable tanpa keputusan dapat menurunkan validasi untuk order baru.
- **Index dan constraint:** perubahan nama index/FK engine-specific dapat gagal saat drop/add; index duplikat dapat menambah beban tulis dan memperlambat migration.
- **Lock/downtime:** alter table/backfill pada MySQL dapat mengunci tabel atau memakan waktu bergantung ukuran dan versi.
- **Migration status menyesatkan:** 14 migration berstatus `Ran`, tetapi source migration orders saat ini tidak dapat membuktikan bagaimana skema aktif terbentuk.
- **Rollback destruktif:** rollback migration yang menjatuhkan kolom atau tabel dapat menghapus data baru; backup yang belum diuji restore bukan strategi rollback yang memadai.

## 8. Strategi rollback

- **Clean/disposable:** rollback boleh diuji di database disposable; periksa perilaku `down()` setiap migration, kemudian jalankan kembali jalur `up()` dan validasi ulang.
- **Database aktif:** default rollback adalah **tidak otomatis menjalankan `migrate:rollback`**. Migration aktif harus memiliki precondition dan kebijakan `down()` yang tidak menghapus nilai hasil rekonsiliasi secara diam-diam. Jika perubahan telah mengubah/menghapus data lama, rollback harus menggunakan prosedur restore teruji atau migration kompensasi yang mempertahankan data, bukan berharap `down()` dapat membalikkan transformasi lossy.
- Sebelum implementasi, tentukan apakah tiap perubahan reversible. Jika tidak aman untuk dibalik, nyatakan jelas, minta persetujuan deployment, dan siapkan strategi pemulihan dari snapshot.
- Jangan mengubah status tabel `migrations` secara manual sebagai jalan pintas.

## 9. Test dan kriteria verifikasi

1. **Static/schema tests:** semua kolom sasaran tersedia dengan tipe, panjang, precision, nullability, default, unique/index, dan FK/aksi penghapusan yang benar pada MySQL.
2. **Clean install:** menjalankan migration berurutan pada DB kosong; membuktikan tidak ada deklarasi kolom ganda atau `add_total` collision.
3. **Reconciliation fixtures:** uji salinan skema aktif yang diketahui, termasuk total sama, total berbeda, null product/SKU, dan referensi `verified_by`; pastikan skenario konflik berhenti tanpa perubahan parsial.
4. **Forward/backward:** validasi migration maju dan rollback pada disposable; jalur aktif tidak melakukan rollback destruktif.
5. **Order flow:** checkout menyimpan field penerima, total, status, waktu order, item `price`, snapshot nama/SKU, dan mengurangi stok secara transaksional.
6. **Foreign keys:** order tidak ikut terhapus saat user dihapus; item terhapus bersama order; penghapusan product mempertahankan item snapshot dengan `product_id` null; penghapusan verifier menjadikan `verified_by` null.
7. **Controller consumers:** list/detail/cancel/payment/shipping, dashboard, dan laporan bekerja pada skema hasil migrasi; laporan menghitung `total_amount` dan tanggal dari `ordered_at`.
8. **Data preservation:** bandingkan jumlah order/item, nilai total, relasi, status pembayaran, dan jumlah referensi null sebelum/sesudah pada snapshot staging; setiap selisih harus dijelaskan.
9. **Regression:** jalankan test suite relevan dan uji MySQL; SQLite boleh melengkapi, bukan menggantikan pemeriksaan perilaku MySQL untuk FK/alter table.

## 10. Batas persetujuan

Dokumen ini hanya hasil analisis dan rencana. Dalam final review ini tidak ada akses database, staging, implementasi kode, perubahan migration, eksekusi migration, atau modifikasi database. Implementasi dimulai hanya setelah pengembang menyetujui skema target—terutama `total_amount` sebagai nilai kanonis dan perilaku FK—serta menyetujui strategi terpisah untuk clean install dan database existing.

## Technical Review Findings

### Consumer `total` dan `total_amount`

Pencarian source aplikasi mencakup model, controller, migration, route, Blade, JavaScript, resource, service, job, event, dan test; dependency, file hasil build, serta backup bukan consumer aplikasi. Pemakaian yang ditemukan:

| Kolom | Consumer source | Dampak |
|---|---|---|
| `total` | `Order::$fillable` dan cast; `OrderController::checkout()` menulisnya; dua migration lama mendefinisikannya. | Model Eloquent dapat menyerialisasi kolom ini dalam JSON order. Ia ikut terpapar pada response checkout, detail/riwayat order, dan laporan yang menyertakan model order, walaupun Blade tidak membaca nama `total`. |
| `total_amount` | `Order::$fillable` dan cast; `OrderController::checkout()` menulisnya; `AdminDashboardController` dan `AdminReportController` menggunakannya untuk revenue; `resources/views/store/checkout/success.blade.php` menampilkannya. | Penghapusan/rename berdampak langsung pada laporan dan layar sukses checkout. Kolom ini juga ikut diserialisasi pada response order. |

Pisahkan kesimpulan pencarian source sebagai berikut:

| Status bukti | Consumer/keterangan |
|---|---|
| **Ditemukan pada source repository** | Model `Order` mengekspos kedua field melalui fillable/cast; `OrderController::checkout()` menulis keduanya; dashboard/laporan menggunakan `total_amount`; halaman sukses checkout menampilkan `total_amount`; serialisasi Eloquent dapat mengekspos atribut model dalam JSON response. |
| **Tidak ditemukan pada source yang diperiksa** | Pemakaian kolom order oleh JavaScript, resource API khusus, service, job, event, atau raw SQL aplikasi. Label “total” pada UI keranjang/checkout merupakan jumlah belanja yang dihitung/ditampilkan, bukan pembacaan langsung kolom `orders.total`. Ini terbatas pada pencarian source yang dicakup; bukan bukti absennya consumer lain. |
| **Belum dapat diverifikasi di luar repository** | Client API yang telah dirilis, integrasi eksternal, laporan/BI manual, import/export di luar source, job operasional/deployment, dan aplikasi mobile mendatang. Pemilik aplikasi harus mengonfirmasi konsumen ini sebelum perubahan default/kolom atau kontrak JSON. |

Karena itu, hasil pencarian internal tidak cukup untuk menyatakan consumer eksternal tidak ada. Jangan menghapus `total` atau mengubah perilaku default/kolom nominal sampai inventaris di atas dikonfirmasi pemilik aplikasi.

**Risiko menghapus `total`:** perubahan respons JSON v1 dapat memutus client di luar repository, termasuk integrasi/manual consumer dan aplikasi mobile mendatang. Migrasi/rollback lama juga mengenal `total`. Selain risiko kompatibilitas, perbedaan nilai dengan `total_amount` dapat mengubah nilai yang terlihat pelanggan atau laporan bila consumer berbeda memakai kolom berbeda. Karena itu tidak aman menjatuhkan kolom tersebut hanya berdasarkan hasil pencarian internal repository.

### Gerbang inventaris kompatibilitas aplikasi

Sebelum mengubah default `orders.total` atau menambah/mengubah `total`/`total_amount`, inventarisasi dan dokumentasikan seluruh pembaca serta penulis berdasarkan versi rilis yang akan digunakan. Minimal periksa:

- Controller web/API, model, API resources/serializers, response JSON, dan route/version API.
- Queue jobs, scheduled jobs, listeners/events, services, dan raw SQL.
- Seeder, factory, test fixture, dan proses development/import data.
- Admin/dashboard, laporan, export/import, Blade, JavaScript, serta query/reporting internal.
- Integrasi eksternal yang diketahui, client API v1, aplikasi mobile yang direncanakan, dan proses manual/BI yang dimiliki organisasi.

Untuk setiap consumer catat kolom yang dibaca/ditulis, perilaku jika kolom tidak ada/NULL/default, dan rencana kompatibilitas deploy. Pencarian repository tidak dapat membuktikan tidak adanya consumer eksternal; owner aplikasi harus mengonfirmasi daftar integrasi. Jika inventaris belum lengkap atau writer tidak diketahui, pertahankan default/schema saat ini dan hentikan perubahan tersebut. Review ini tidak melakukan koneksi database atau menguji consumer/runtime.

### Aturan sinkronisasi dan backfill nominal

`total_amount` direkomendasikan sebagai satu-satunya sumber kebenaran. Jika masa kompatibilitas mengharuskan `total` tetap ada, perlakukan `total` hanya sebagai alias sementara yang ditulis dari nilai `total_amount` yang sama pada satu transaksi; jangan biarkan masing-masing kolom menjadi sumber input independen. Jangan menambah trigger database tanpa keputusan eksplisit mengenai pemilik logika dan test lintas engine.

Gunakan angka decimal pada presisi mata uang (dua digit); bandingkan nilai setelah normalisasi ke skala dua digit, bukan floating-point. Kebijakan data:

| Kondisi lama | Tindakan yang direkomendasikan |
|---|---|
| Kedua kolom terisi dan sama pada skala 2 | Terima sebagai kandidat; tetap cocokkan terhadap subtotal, biaya kirim, dan kebijakan transaksi yang berlaku. |
| Kedua kolom terisi tetapi berbeda, termasuk salah satunya `0.00` | **Hentikan rekonsiliasi otomatis** dan laporkan jumlah kasus. Nol bisa nilai valid atau default lama; jangan otomatis menganggap nol sebagai nilai kosong. Resolusi manual dengan bukti bisnis/rekonsiliasi order. |
| `total_amount` NULL dan `total` berisi nilai | Tidak ada backfill otomatis. Hanya dapat diajukan sebagai perbaikan terpisah setelah bukti transaksi dan aturan historis diverifikasi, kemudian disetujui tertulis pemilik data. Jika aturan lama tidak diketahui, minta keputusan manual. |
| `total` NULL dan `total_amount` berisi nilai | Pertahankan nilai kanonis. Tidak ada sinkronisasi otomatis; jika alias diperlukan, usulkan operasi terpisah setelah audit consumer dan minta persetujuan tertulis pemilik data. |
| Kedua kolom NULL, atau keduanya nol sementara subtotal/item tidak nol | Jangan menghitung ulang massal tanpa memastikan aturan historis; tandai sebagai exception untuk rekonsiliasi manual. |
| Kedua nilai sama tetapi tidak sama dengan `subtotal + shipping_cost` atau jumlah snapshot item | Tahan untuk pemeriksaan. Checkout saat ini menghitung total dari subtotal + ongkir, tetapi aturan diskon/pajak transaksi lama harus dibuktikan sebelum invariant ini diterapkan pada semua histori. |

Tidak ada backfill otomatis dalam rencana ini. Setiap usulan perubahan nominal harus dipisah dari DDL schema, didukung bukti transaksi, disetujui tertulis oleh pemilik data, dan baru diuji pada clone staging setelah izin diberikan. Output preflight hanya agregat/ID teknis yang dibatasi aksesnya; jangan mencetak nama, email, alamat, nomor telepon, bukti bayar, payload order, atau nilai transaksi per baris ke log/plan. `total_amount` tidak boleh dibuat `NOT NULL` sebelum semua nilai null/anomali ditangani dengan aturan yang disetujui.

### Foreign key, akun, dan histori transaksi

Tidak ditemukan endpoint penghapusan akun pada `AdminUserController`/route API; admin hanya dapat melihat daftar dan detail pengguna. Model `User` tidak memakai `SoftDeletes`. `OrderController` membatalkan order dengan mengubah status, bukan menghapus baris. `AdminProductController::destroy()` menonaktifkan produk (`is_active = false`), bukan menghapusnya. Jadi kebijakan FK tetap penting untuk penghapusan langsung di DB atau fitur mendatang.

Catatan analisis historis memuat nama berikut; tidak ada pemeriksaan ulang database dalam review final ini. Perlakukan daftar ini sebagai belum dikonfirmasi dan verifikasi nama serta aksi terhadap clone staging sebelum migration:

| Tabel | Index yang tercatat pada snapshot lama | Foreign key/aksi yang tercatat pada snapshot lama |
|---|---|---|
| `users` | `PRIMARY`, `users_email_unique` | Tidak ada FK yang keluar dari tabel users pada metadata tabel ini. |
| `orders` | `PRIMARY`, `orders_order_number_unique`, `orders_payment_status_index`, `orders_user_id_status_index`, `orders_verified_by_foreign` | `orders_user_id_foreign`: `users.id`, `RESTRICT/NO ACTION`; `orders_verified_by_foreign`: `users.id`, `SET NULL`. |
| `order_items` | `PRIMARY`, `order_items_order_id_foreign`, `order_items_product_id_foreign` | `order_items_order_id_foreign`: `orders.id`, `CASCADE`; `order_items_product_id_foreign`: `products.id`, `SET NULL`. |
| `products` | `PRIMARY`, `products_category_id_index`, `products_is_active_index`, `products_sku_unique`, `products_slug_unique`, `products_category_id_foreign` | `products_category_id_foreign`: `categories.id`, `RESTRICT/NO ACTION`. |
| `carts` | `PRIMARY`, `carts_user_id_unique` | `carts_user_id_foreign`: `users.id`, `CASCADE`. |
| `cart_items` | `PRIMARY`, `cart_items_cart_id_product_id_unique`, `cart_items_product_id_foreign` | `cart_items_cart_id_foreign`: `carts.id`, `CASCADE`; `cart_items_product_id_foreign`: `products.id`, `RESTRICT/NO ACTION`. |

Index FK dapat bernama sama dengan constraint FK pada catatan metadata historis. Bedakan index dan constraint berdasarkan `information_schema`, jangan menjatuhkan objek hanya karena namanya mirip. Catatan sebelumnya menyebut repository membentuk `orders` dengan index `user_id` dan `status` terpisah, sementara snapshot skema menggambarkan composite `(user_id, status)` dan `payment_status`; migration order_items juga mendeklarasikan index eksplisit `order_id`, sedangkan snapshot hanya mencatat index FK bernama `order_items_order_id_foreign`. Semua perbedaan tersebut masih harus diperiksa pada clone staging; review ini tidak memastikan kondisi database saat ini.

**Keputusan penghapusan yang direkomendasikan:**

- `orders.user_id RESTRICT` lebih tepat daripada migration lama `CASCADE`: hapusnya akun tidak boleh menghapus histori transaksi. Untuk permintaan penghapusan akun di masa depan, pilih nonaktifkan/anonymize sesuai kewajiban retensi dan privasi; jangan cascade order.
- `orders.verified_by SET NULL` sesuai: hapus akun verifier tidak menghapus catatan order.
- `order_items.product_id SET NULL` dan nullable menjaga snapshot `product_name`, `sku`, `price`, dan `subtotal` jika produk dihapus. Saat ini endpoint admin hanya menonaktifkan produk; jika kelak ada hard delete, pastikan snapshot transaksi tetap tersedia.
- `order_items.order_id CASCADE` konsisten dengan item sebagai child, tetapi hard-delete satu order akan ikut menghapus detail transaksi. Karena tidak ada fitur delete order dan transaksi perlu dipertahankan, larang hard-delete order pada aplikasi/operator; jika kebijakan retensi menuntut perlindungan database, ubah ke `RESTRICT` hanya setelah menyetujui dampak dan menguji semua konsumen.
- `carts.user_id CASCADE` dan `cart_items.cart_id CASCADE` dapat menghapus data keranjang sementara saat user/cart dihapus. `cart_items.product_id RESTRICT` melindungi produk yang masih ada di keranjang. `products.category_id RESTRICT` melindungi kategori yang masih dipakai.

Tidak ada bukti source bahwa endpoint aplikasi saat ini menghapus order atau akun. Itu tidak meniadakan risiko SQL/operator, job masa depan, atau integrasi eksternal.

## Migration State Matrix

Status migration dan bentuk skema harus dinilai terpisah. Migration baru tidak dapat melindungi state sebelum migration-migration lebih lama yang masih pending dieksekusi; karena itu wajib ada **preflight sebelum `php artisan migrate`**.

### Profil kolom nominal

Tentukan profil hanya setelah tabel `orders` ada dan fingerprint seluruh schema, tipe, nullability, default, indeks, constraints, dan FK dibandingkan dengan profil yang disetujui:

| Profil | Kolom nominal | Syarat/aksi |
|---|---|---|
| **A** | `total` dan `total_amount` tersedia | Jalankan hanya pemeriksaan yang merujuk kedua kolom setelah semua kolom lain yang dipakai query dipastikan ada. |
| **B** | Hanya `total` tersedia | Pemeriksaan nominal hanya boleh merujuk `total`; jangan menyebut `total_amount`. |
| **C** | Hanya `total_amount` tersedia | Pemeriksaan nominal hanya boleh merujuk `total_amount`; jangan menyebut `total`. |
| **D** | Keduanya tidak tersedia | Profile D **hanya** berlaku jika seluruh struktur lain, termasuk kolom non-nominal, tipe, nullability, default, index/unique, constraints, dan aksi FK, sama dengan fingerprint yang disetujui. Jika ada satu perbedaan, gunakan Profile E. Lewati seluruh query nominal. |
| **E** | Tabel tidak ada, schema parsial/tidak dikenal, atau tipe/constraint tidak sesuai | Hentikan pemeriksaan row-level yang bergantung pada schema; keluarkan mismatch metadata saja dan jangan mengubah schema/data. |

Kehadiran nama migration tidak dapat mengalahkan hasil fingerprint. Jangan menjalankan query nominal yang memakai kolom yang tidak tercantum pada profil aktual.

| Kondisi | Deteksi sebelum menjalankan migration | Perilaku migration baru yang aman |
|---|---|---|
| **Clean database**: tidak ada tabel aplikasi dan tidak ada row migration | Pastikan target MySQL disposable, tidak ada tabel/data, dan migration repository belum tercatat. | Migration lama yang telah diperbaiki membentuk tabel secara berurutan; migration rekonsiliasi paling akhir memverifikasi fingerprint target dan menjadi no-op jika memang sudah benar. Kegagalan clean path harus menghentikan pengujian. |
| **Existing database dengan 14 migration `Ran` dan skema seperti catatan historis** | Anggap sebagai hipotesis saja. Cocokkan seluruh 14 nama/batch pada tabel `migrations`, lalu introspeksi kolom/index/FK pada clone yang disetujui. Jangan percaya status atau catatan terdahulu saja. | Migration baru yang pending memeriksa schema version/fingerprint. Ia melakukan hanya langkah yang terverifikasi aman, khususnya total/constraint; data konflik atau metadata tak dikenal membuat migration berhenti sebelum perubahan. Perubahan historical migrations tidak dijalankan ulang pada state ini. |
| **Ledger memiliki nama migration duplikat** | Hitung row per `migration`; temukan nama yang tercatat lebih dari sekali. Bandingkan juga batch dan objek schema, tetapi jangan menganggap nama yang diharapkan otomatis valid. | Klasifikasikan **UNKNOWN/UNSAFE** dan abort sebelum migration/DDL. Jangan lanjutkan klasifikasi normal hanya berdasarkan keberadaan nama; jangan menghapus atau mengedit baris ledger. |
| **Existing database dengan migration history parsial** | Bandingkan row migration per nama/batch dengan tabel/kolom/constraint nyata. Tandai migration historical yang pending tetapi objeknya sudah ada, atau migration berstatus `Ran` sementara objeknya hilang. | **Jangan menjalankan `migrate` langsung.** Migration baru mungkin tidak pernah tercapai karena Laravel menjalankan migration lama yang pending lebih dahulu. Preflight harus abort dan minta rencana per-state; jangan mengedit tabel `migrations` manual atau menganggap migration baru dapat memperbaiki state sebelum gilirannya. |
| **Existing database dengan skema sebagian berbeda** (kolom hilang/legacy, nullable atau default berbeda, data ada) | Ambil schema fingerprint: tabel, kolom/tipenya, nullability/default, index, FK, data invariant; bandingkan dengan profil yang disetujui. | Jika perbedaan merupakan varian yang telah dimodelkan dan diuji di clone, jalankan langkah forward-only yang terarah. Copy/rename kolom dilakukan expand–backfill–verify; nama legacy tidak dihapus sampai consumer dan data disetujui. Variasi tak dikenal = fail closed. |
| **Kolom atau constraint tidak sesuai target** (nama lain, FK action/index berbeda, duplicate/missing object) | Periksa `information_schema.COLUMNS`, `STATISTICS`, `TABLE_CONSTRAINTS`, `KEY_COLUMN_USAGE`, dan `REFERENTIAL_CONSTRAINTS`; validasi juga data orphan/null sebelum perubahan constraint. | Bedakan perbedaan nama dari perbedaan semantik. Constraint ekuivalen tidak perlu diganti hanya demi nama. Drop/add hanya bila objek lama ditemukan persis dan data lolos preflight; jika objek ambigu atau referensi orphan ada, abort tanpa DDL. |
| **Migration gagal setelah sebagian DDL** | Row migration dapat tetap pending meskipun beberapa perubahan DDL telah commit; bandingkan schema fingerprint dengan state sebelum dan intermediate yang didokumentasikan. | Re-run hanya boleh melanjutkan state intermediate yang dikenal, dengan tiap langkah mengecek objek sebelum bertindak. State yang tidak dikenal menghentikan migration dan memerlukan repair plan/restore staging; jangan menjalankan down secara membabi buta. |

### Prosedur read-only rekonsiliasi migration ledger

Lakukan urutan berikut hanya pada target/clone yang telah diotorisasi. Query di bawah bersifat `SELECT`-only dan tidak mengubah tabel `migrations`.

1. Pastikan tabel `migrations` dan kolom `migration`, `batch` tersedia melalui `information_schema`. Jika tidak, jangan menjalankan query ledger; klasifikasikan ledger sebagai tidak tersedia dan bandingkan physical schema secara terpisah.
2. Jalankan pemeriksaan duplikasi nama terlebih dahulu. Jika query ini mengembalikan satu nama pun, hasil wajib **`UNKNOWN/UNSAFE — ABORT`**. Jangan menjalankan atau menafsirkan perbandingan expected-versus-recorded setelah gate ini gagal.

```sql
SELECT migration, COUNT(*) AS duplicate_count
FROM migrations
GROUP BY migration
HAVING COUNT(*) > 1
ORDER BY migration;
```

Jalankan hanya setelah `migrations.migration` tersedia. Jika tabel/kolom ledger tidak ada atau metadata tidak dapat dibaca, status ledger **belum terverifikasi** dan expected-versus-recorded tidak boleh dijalankan.

3. Jika duplikasi bersih, ambil seluruh baris ledger termasuk nama dan batch:

```sql
SELECT migration, batch
FROM migrations
ORDER BY batch, migration;
```

Bandingkan dengan set 14 nama migration yang diharapkan di bawah. Batch aktual wajib dicatat dan dibandingkan dengan catatan rilis untuk environment yang sama; batch historis dari environment lain bukan aturan universal.

| Migration yang diharapkan | Batch pada snapshot historis sebelumnya (referensi saja) |
|---|---:|
| `0001_01_01_000000_create_users_table` | 1 |
| `0001_01_01_000001_create_cache_table` | 1 |
| `0001_01_01_000002_create_jobs_table` | 1 |
| `2026_11_10_174309_create_personal_access_tokens_table` | 1 |
| `2026_11_10_180705_create_categories_table` | 2 |
| `2026_11_10_180716_create_products_table` | 2 |
| `2026_11_10_181938_create_carts_table` | 3 |
| `2026_11_10_181949_create_cart_items_table` | 3 |
| `2026_11_10_181958_create_orders_table` | 3 |
| `2026_11_10_182006_create_order_items_table` | 3 |
| `2026_11_14_194326_add_total_to_orders_table` | 4 |
| `2026_11_15_162241_add_payment_verification_columns_to_orders_table` | 5 |
| `2026_11_15_162451_add_role_to_users_table` | 6 |
| `2026_11_15_170206_add_shipping_columns_to_orders_table` | 7 |

Nilai batch di tabel tersebut hanya catatan historis yang belum diverifikasi ulang; jangan gunakan sebagai batch target tanpa bukti deployment untuk database yang sedang diperiksa.

Perbandingan expected-versus-recorded berikut hanya boleh dijalankan **setelah duplikasi dipastikan nol**. Ia menampilkan status `RAN`/`PENDING` dan batch aktual untuk setiap migration yang diharapkan:

```sql
WITH expected AS (
    SELECT '0001_01_01_000000_create_users_table' AS migration UNION ALL
    SELECT '0001_01_01_000001_create_cache_table' UNION ALL
    SELECT '0001_01_01_000002_create_jobs_table' UNION ALL
    SELECT '2026_11_10_174309_create_personal_access_tokens_table' UNION ALL
    SELECT '2026_11_10_180705_create_categories_table' UNION ALL
    SELECT '2026_11_10_180716_create_products_table' UNION ALL
    SELECT '2026_11_10_181938_create_carts_table' UNION ALL
    SELECT '2026_11_10_181949_create_cart_items_table' UNION ALL
    SELECT '2026_11_10_181958_create_orders_table' UNION ALL
    SELECT '2026_11_10_182006_create_order_items_table' UNION ALL
    SELECT '2026_11_14_194326_add_total_to_orders_table' UNION ALL
    SELECT '2026_11_15_162241_add_payment_verification_columns_to_orders_table' UNION ALL
    SELECT '2026_11_15_162451_add_role_to_users_table' UNION ALL
    SELECT '2026_11_15_170206_add_shipping_columns_to_orders_table'
)
SELECT e.migration,
       CASE WHEN m.migration IS NULL THEN 'PENDING' ELSE 'RAN' END AS ledger_state,
       m.batch AS recorded_batch
FROM expected AS e
LEFT JOIN migrations AS m ON m.migration = e.migration
ORDER BY e.migration;
```

Cari migration tambahan/tidak dikenal dengan membandingkan **seluruh** baris ledger terhadap expected set; setiap hasil perlu dipetakan ke migration release yang sah atau dianggap unknown:

```sql
WITH expected AS (
    SELECT '0001_01_01_000000_create_users_table' AS migration UNION ALL
    SELECT '0001_01_01_000001_create_cache_table' UNION ALL
    SELECT '0001_01_01_000002_create_jobs_table' UNION ALL
    SELECT '2026_11_10_174309_create_personal_access_tokens_table' UNION ALL
    SELECT '2026_11_10_180705_create_categories_table' UNION ALL
    SELECT '2026_11_10_180716_create_products_table' UNION ALL
    SELECT '2026_11_10_181938_create_carts_table' UNION ALL
    SELECT '2026_11_10_181949_create_cart_items_table' UNION ALL
    SELECT '2026_11_10_181958_create_orders_table' UNION ALL
    SELECT '2026_11_10_182006_create_order_items_table' UNION ALL
    SELECT '2026_11_14_194326_add_total_to_orders_table' UNION ALL
    SELECT '2026_11_15_162241_add_payment_verification_columns_to_orders_table' UNION ALL
    SELECT '2026_11_15_162451_add_role_to_users_table' UNION ALL
    SELECT '2026_11_15_170206_add_shipping_columns_to_orders_table'
)
SELECT m.migration, m.batch
FROM migrations AS m
LEFT JOIN expected AS e ON e.migration = m.migration
WHERE e.migration IS NULL
ORDER BY m.batch, m.migration;
```

4. Sesudah ledger bersih, bandingkan setiap migration `Ran` dengan object map dari **file migration yang benar-benar dirilis**: tabel/kolom hasil create atau alter, index/unique, dan FK/action. Jangan memakai isi file historis repository saat ini sebagai bukti jika file tersebut pernah berubah.
5. Untuk setiap migration yang belum tercatat, periksa juga apakah objek unik yang seharusnya dibentuk migration tersebut sudah ada. Objek ada + migration belum tercatat = **schema/ledger disagreement**, bukan alasan untuk memasukkan row ke ledger. Objek hilang + migration `Ran` = **`RAN_BUT_OBJECT_MISSING`**. Catat expected object, object aktual, batch bila ada, dan status mismatch; unknown mapping atau hasil metadata yang tidak lengkap berarti fail closed.
6. Objek yang sudah ada meskipun migration belum tercatat harus dibedakan dari objek yang belum ada. Lakukan perbandingan table/column/index/constraint berdasarkan object map terverifikasi dan metadata `information_schema`; jangan mengasumsikan table-level object menandakan seluruh migration alter berhasil.

Contoh query read-only untuk status object minimum—jalankan hanya setelah duplicate gate bersih dan setelah `expected_objects` disesuaikan dengan **artefak migration yang benar-benar dirilis**:

```sql
WITH expected_objects AS (
    SELECT '0001_01_01_000000_create_users_table' AS migration,
           'users' AS table_name, 'id' AS column_name UNION ALL
    SELECT '0001_01_01_000001_create_cache_table', 'cache', 'key' UNION ALL
    SELECT '0001_01_01_000002_create_jobs_table', 'jobs', 'id' UNION ALL
    SELECT '2026_11_10_174309_create_personal_access_tokens_table',
           'personal_access_tokens', 'token' UNION ALL
    SELECT '2026_11_10_180705_create_categories_table', 'categories', 'id' UNION ALL
    SELECT '2026_11_10_180716_create_products_table', 'products', 'category_id' UNION ALL
    SELECT '2026_11_10_181938_create_carts_table', 'carts', 'user_id' UNION ALL
    SELECT '2026_11_10_181949_create_cart_items_table', 'cart_items', 'product_id' UNION ALL
    SELECT '2026_11_10_181958_create_orders_table', 'orders', 'user_id' UNION ALL
    SELECT '2026_11_10_182006_create_order_items_table', 'order_items', 'order_id' UNION ALL
    SELECT '2026_11_14_194326_add_total_to_orders_table', 'orders', 'total_amount' UNION ALL
    SELECT '2026_11_15_162241_add_payment_verification_columns_to_orders_table',
           'orders', 'payment_proof' UNION ALL
    SELECT '2026_11_15_162451_add_role_to_users_table', 'users', 'role' UNION ALL
    SELECT '2026_11_15_170206_add_shipping_columns_to_orders_table',
           'orders', 'shipping_courier'
),
ledger AS (
    SELECT migration, MIN(batch) AS batch
    FROM migrations
    GROUP BY migration
)
SELECT e.migration, l.batch AS recorded_batch, e.table_name, e.column_name,
       CASE
           WHEN l.migration IS NULL AND t.TABLE_NAME IS NULL
               THEN 'PENDING_TABLE_ABSENT'
           WHEN l.migration IS NULL AND c.COLUMN_NAME IS NULL
               THEN 'PARTIAL_OBJECT_PRESENT_MIGRATION_NOT_RECORDED'
           WHEN l.migration IS NULL
               THEN 'OBJECT_PRESENT_MIGRATION_NOT_RECORDED'
           WHEN t.TABLE_NAME IS NULL
               THEN 'RAN_BUT_TABLE_MISSING'
           WHEN c.COLUMN_NAME IS NULL
               THEN 'RAN_BUT_OBJECT_MISSING'
           ELSE 'RAN_OBJECT_PRESENT'
       END AS reconciliation_state
FROM expected_objects AS e
LEFT JOIN ledger AS l ON l.migration = e.migration
LEFT JOIN information_schema.TABLES AS t
  ON t.TABLE_SCHEMA = DATABASE() AND t.TABLE_NAME = e.table_name
LEFT JOIN information_schema.COLUMNS AS c
  ON c.TABLE_SCHEMA = DATABASE()
 AND c.TABLE_NAME = e.table_name
 AND c.COLUMN_NAME = e.column_name
ORDER BY e.migration;
```

Query tersebut hanya mengecek satu minimum column per migration, bukan keseluruhan skema. Lengkapi object map dengan semua kolom/index/FK yang diharapkan dari rilis yang terbukti. Khusus migration historis yang sudah berubah—termasuk `add_total_to_orders_table`—jangan memakai nama kolom contoh `total_amount` kecuali bukti rilis menyatakan itulah objek yang seharusnya dibuat. CTE memerlukan MySQL 8.0+; pada versi lain gunakan bentuk `SELECT`-only yang telah disesuaikan dan ditinjau. Metadata tidak terbaca berarti **belum terverifikasi**, bukan objek dianggap tidak ada.

Jangan pernah mengedit, menghapus, menyisipkan, atau “memperbaiki” row pada tabel `migrations` sebagai bagian rekonsiliasi. Bila nama tambahan, batch tak dapat dijelaskan, objek mismatch, atau versi migration yang berjalan tidak diketahui, tandai **UNKNOWN/UNSAFE — ABORT** sebelum menjalankan `artisan migrate`.

Deteksi sebaiknya memakai snapshot metadata MySQL dari `information_schema` serta tabel migration, bukan hanya `Schema::hasColumn()` atau nama constraint yang diasumsikan. Migration harus memvalidasi keadaan **sebelum DDL pertama**. Karena MySQL dapat melakukan implicit commit untuk DDL, jangan mengandalkan `DB::transaction()` sebagai jaminan rollback seluruh perubahan struktur.

## Data Integrity Preflight

Bagian ini adalah rencana pemeriksaan, **bukan hasil eksekusi**. Tidak ada SQL yang dijalankan dan tidak ada database/staging yang diakses dalam final review ini. Kelak jalankan pada clone staging; pemeriksaan langsung database aktif memerlukan persetujuan terpisah dan akun read-only. Semua query preflight harus `SELECT`-only, menggunakan metadata atau agregasi, serta tidak boleh menampilkan data pribadi atau nilai transaksi per baris.

### Metadata-only queries

Mulai dengan mencatat versi dan konfigurasi sesi/server. Nilai `foreign_key_checks` saat ini tidak membuktikan bahwa constraint checks tidak pernah dinonaktifkan sebelumnya; jika ada kemungkinan itu, periksa log/config/deployment evidence dan tetap hitung orphan secara agregat.

```sql
SELECT VERSION() AS mysql_version,
       @@SESSION.sql_mode AS session_sql_mode,
       @@GLOBAL.sql_mode AS global_sql_mode,
       @@SESSION.foreign_key_checks AS session_foreign_key_checks,
       @@GLOBAL.foreign_key_checks AS global_foreign_key_checks;
```

```sql
SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
FROM information_schema.SCHEMATA
WHERE SCHEMA_NAME = DATABASE();
```

```sql
SELECT TABLE_NAME, TABLE_TYPE, ENGINE, ROW_FORMAT, TABLE_COLLATION, CREATE_OPTIONS
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
      'migrations', 'orders', 'order_items', 'users', 'products',
      'categories', 'carts', 'cart_items'
  )
ORDER BY TABLE_NAME;
```

Bandingkan metadata sebelum mengasumsikan seluruh view/kolom metadata tersedia. Versi MySQL (atau kompatibilitas server lain) menentukan dukungan dan arti CHECK constraint, kolom metadata `ENFORCED`, serta detail partisi. Jika versi atau metadata tidak dikenal, hentikan klasifikasi normal dan minta DBA menetapkan query yang sesuai; jangan menafsirkan kolom metadata yang tidak tersedia sebagai bukti constraint tidak ada.

```sql
SELECT TABLE_NAME, COLUMN_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'information_schema'
  AND TABLE_NAME IN ('TABLE_CONSTRAINTS', 'CHECK_CONSTRAINTS', 'PARTITIONS')
ORDER BY TABLE_NAME, ORDINAL_POSITION;
```

Daftar seluruh tipe constraint pada tabel terkait, termasuk primary/unique/foreign/check yang tercatat:

```sql
SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND TABLE_NAME IN (
      'orders', 'order_items', 'users', 'products', 'categories',
      'carts', 'cart_items'
  )
ORDER BY TABLE_NAME, CONSTRAINT_TYPE, CONSTRAINT_NAME;
```

Komposisi, urutan, uniqueness, prefix, dan tipe index:

```sql
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX,
       COLUMN_NAME, SUB_PART, COLLATION, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('orders', 'order_items', 'users', 'products', 'categories', 'carts', 'cart_items')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
```

Foreign key berikut mengembalikan target dan aksi `ON UPDATE`/`ON DELETE`; nama constraint saja tidak cukup untuk menyimpulkan perilaku:

```sql
SELECT k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME,
       k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME,
       r.UPDATE_RULE, r.DELETE_RULE
FROM information_schema.KEY_COLUMN_USAGE AS k
JOIN information_schema.REFERENTIAL_CONSTRAINTS AS r
  ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
 AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
 AND r.TABLE_NAME = k.TABLE_NAME
WHERE k.CONSTRAINT_SCHEMA = DATABASE()
  AND k.TABLE_NAME IN ('orders', 'order_items', 'products', 'carts', 'cart_items')
  AND k.REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION;
```

Inventaris metadata programmable objects terkait; query hanya mengambil nama/status/jenis dan tidak menampilkan definisi atau data transaksi:

```sql
SELECT TRIGGER_NAME, EVENT_OBJECT_TABLE, ACTION_TIMING, EVENT_MANIPULATION
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA = DATABASE()
ORDER BY EVENT_OBJECT_TABLE, TRIGGER_NAME;
```

```sql
SELECT TABLE_NAME, CHECK_OPTION, IS_UPDATABLE, SECURITY_TYPE
FROM information_schema.VIEWS
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME;
```

```sql
SELECT TABLE_NAME, VIEW_NAME
FROM information_schema.VIEW_TABLE_USAGE
WHERE VIEW_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('orders', 'order_items', 'users', 'products')
ORDER BY TABLE_NAME, VIEW_NAME;
```

```sql
SELECT ROUTINE_NAME, ROUTINE_TYPE, SQL_DATA_ACCESS, SECURITY_TYPE
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = DATABASE()
ORDER BY ROUTINE_TYPE, ROUTINE_NAME;
```

```sql
SELECT EVENT_NAME, STATUS, EVENT_TYPE
FROM information_schema.EVENTS
WHERE EVENT_SCHEMA = DATABASE()
ORDER BY EVENT_NAME;
```

Metadata `information_schema` dapat dibatasi oleh hak akses akun dan juga berbeda menurut versi MySQL. Bila query ditolak, metadata tidak lengkap, atau definisi dependency tidak terlihat, tandai objek sebagai **belum terverifikasi**—jangan menyimpulkan bahwa objek tidak ada. Minta DBA yang berwenang memeriksa definisi relevan secara lokal dan hanya melaporkan ringkasan dependency/efek; jangan menyalin definisi mentah atau secret ke dokumen.

Jika server menyediakan `information_schema.CHECK_CONSTRAINTS`, jalankan query berikut untuk mendapatkan ekspresi constraint. Jalankan query yang membaca `ENFORCED` hanya jika kolom itu terdeteksi tersedia pada versi server tersebut:

```sql
SELECT tc.TABLE_NAME, tc.CONSTRAINT_NAME, cc.CHECK_CLAUSE
FROM information_schema.TABLE_CONSTRAINTS AS tc
JOIN information_schema.CHECK_CONSTRAINTS AS cc
  ON cc.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
 AND cc.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
WHERE tc.CONSTRAINT_SCHEMA = DATABASE()
  AND tc.TABLE_NAME IN ('orders', 'order_items')
  AND tc.CONSTRAINT_TYPE = 'CHECK'
ORDER BY tc.TABLE_NAME, tc.CONSTRAINT_NAME;
```

Jika query metadata sebelumnya membuktikan kolom `TABLE_CONSTRAINTS.ENFORCED` tersedia, catat status enforcement dengan query versi-spesifik ini; jangan menjalankannya pada versi yang tidak menyediakan kolom tersebut:

```sql
SELECT TABLE_NAME, CONSTRAINT_NAME, ENFORCED
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('orders', 'order_items')
  AND CONSTRAINT_TYPE = 'CHECK'
ORDER BY TABLE_NAME, CONSTRAINT_NAME;
```

Periksa apakah tabel memiliki partisi sebelum menyimpulkan fingerprint storage:

```sql
SELECT TABLE_NAME, PARTITION_NAME, SUBPARTITION_NAME,
       PARTITION_METHOD, SUBPARTITION_METHOD,
       PARTITION_EXPRESSION, PARTITION_DESCRIPTION,
       TABLE_ROWS, DATA_LENGTH, INDEX_LENGTH
FROM information_schema.PARTITIONS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('orders', 'order_items')
ORDER BY TABLE_NAME, PARTITION_ORDINAL_POSITION, SUBPARTITION_ORDINAL_POSITION;
```

`TABLE_ROWS` pada InnoDB dapat berupa estimasi; jangan gunakan sebagai hitungan transaksi yang akurat. Metadata constraint/partisi hanya menunjukkan bentuk skema, bukan isi atau nilai transaksi.

Gunakan duplicate-name hard gate pada prosedur ledger sebelum expected-versus-recorded. Jika ada duplikasi, tandai ledger **UNKNOWN/UNSAFE — ABORT**; jangan lanjutkan klasifikasi normal hanya karena nama migration yang diharapkan juga ada, dan jangan memperbaiki/mengubah ledger pada tahap preflight.

Sebelum setiap pemeriksaan berbasis baris, pastikan tabel dan seluruh kolom yang digunakan memang tersedia serta tipenya kompatibel. Gunakan Profil A–E di atas: perbandingan dua nominal hanya pada A; B hanya boleh menyebut `total`; C hanya boleh menyebut `total_amount`; D melewati pemeriksaan nominal; E melewati semua pemeriksaan row-level pada schema yang tidak dikenal dan hanya melaporkan mismatch metadata. Query profil B/C tidak boleh merujuk kolom yang hilang.

- [ ] Catat jumlah baris `orders` dan `order_items` sebelum perubahan.
- [ ] Catat agregat `SUM(subtotal)`/`SUM(shipping_cost)` bila kedua kolom ada; catat nominal hanya menurut profil yang terverifikasi (A: dua kolom; B: `total`; C: `total_amount`; D: tidak ada nominal; E: tidak ada row query). Dokumentasikan jumlah transaksi yang masuk agregat.
- [ ] Hitung NULL/nol per kolom yang dipastikan tersedia: `subtotal`, `shipping_cost`, nominal sesuai profil, `ordered_at`, `user_id`, `order_number`; serta kolom `order_items` yang ada pada fingerprint. Jangan menyusun query yang menyebut kolom hilang.
- [ ] Hanya pada Profile A, hitung mismatch `total`/`total_amount` setelah normalisasi 2 digit; pisahkan salah satu NULL, keduanya NULL, salah satu nol, dan keduanya nol. Pada B/C hitung kondisi kolom yang tersedia saja; D tidak melakukan pemeriksaan nominal; E stop row-level checks.
- [ ] Cocokkan order terhadap rumus yang diketahui: checkout kini menulis `total_amount = total = subtotal + shipping_cost` setelah rounding 2 digit. Jangan pakai rumus ini ke seluruh histori sebelum memastikan tidak ada aturan lama (diskon, pajak, ongkir) yang berbeda.
- [ ] Cocokkan `orders.subtotal` terhadap jumlah `order_items.subtotal`, dan setiap item terhadap `price * quantity`; hitung mismatch, jangan keluarkan baris/identitas pelanggan.
- [ ] Hitung orphan FK secara agregat untuk `orders.user_id -> users.id`, `orders.verified_by -> users.id`, `order_items.order_id -> orders.id`, non-null `order_items.product_id -> products.id`, `products.category_id -> categories.id`, `carts.user_id -> users.id`, `cart_items.cart_id -> carts.id`, dan `cart_items.product_id -> products.id`.
- [ ] Hitung dan laporkan `order_items.product_id IS NULL` terpisah; ini kondisi yang diizinkan dan bukan orphan. Hitung juga `sku IS NULL`; catatan skema historis menyebutnya nullable, tetapi kondisi saat ini belum diverifikasi.
- [ ] Kelompokkan jumlah order menurut `status` dan `payment_status`, tanpa menampilkan detail per order. Nilai yang saat ini dikenal di controller: status order `pending`, `processing`, `shipped`, `delivered`, `cancelled`; status pembayaran `unpaid`, `paid`, `rejected`. Nilai di luar daftar memerlukan keputusan, bukan pemetaan otomatis.
- [ ] Kelompokkan status pengiriman dan koherensi timestamp: `shipped` vs `shipped_at`/resi/kurir, `delivered` vs `delivered_at`. Jangan menulis timestamp/status baru pada preflight.
- [ ] Cari duplikasi `order_number`, referensi verifier yang invalid, FK/index hilang/ganda, dan default yang dapat menyamarkan nilai legacy.
- [ ] Simpan before/after counts dan hasil rekonsiliasi secara aman; jangan memasukkan nama, email, alamat, telepon, bukti pembayaran, raw row, atau credential ke dokumentasi/log umum.

Setiap jumlah row yang berubah harus terjelaskan. Hentikan rencana backfill bila orphan, mismatch, status tak dikenal, atau perubahan count tidak dapat dijelaskan.

## Final Schema Decision

Keputusan teknis yang direkomendasikan untuk persetujuan:

1. **`total_amount` adalah kolom kanonis** pada skema sasaran. `total` menjadi legacy alias sementara untuk kompatibilitas, bukan sumber kedua.
2. **Jangan drop `total` pada migration rekonsiliasi pertama.** Pertahankan sampai pencarian consumer eksternal/API v1 diselesaikan, fase expand–contract selesai, dan hasil staging menunjukkan nilai konsisten. Jika nantinya diputuskan drop, lakukan dalam rilis terpisah setelah deprecation/versi API dan snapshot nilai tersedia.
3. Saat dua kolom masih ada, write path yang disetujui harus mengisi `total_amount` dan alias dari satu nilai yang sama; pembacaan revenue/checkout memakai `total_amount`. Tidak ada backfill otomatis; setiap usulan perbaikan memerlukan bukti finansial dan persetujuan tertulis pemilik data. Conflict tidak di-autofix.
4. Pertahankan `orders.user_id -> users.id RESTRICT/NO ACTION`; jangan cascade histori order saat akun dihapus. Tindakan privacy/retention untuk user menjadi proses terpisah.
5. Pertahankan `verified_by SET NULL`, `order_items.product_id nullable + SET NULL`, `order_items.order_id CASCADE`, cart/user cascade, cart/product restrict, dan product/category restrict sebagai rekomendasi perlindungan snapshot transaksi; aksi pada catatan metadata historis tetap perlu dikonfirmasi di staging. Terapkan larangan hard-delete order; perubahan `order_items.order_id` menjadi `RESTRICT` masih memerlukan keputusan kebijakan retensi.
6. Untuk `order_items`, gunakan `price`; pertahankan snapshot `product_name`, `sku` nullable untuk data lama, `quantity`, dan `subtotal`. Validasi untuk order baru tetap dapat lebih ketat di aplikasi daripada nullable historis database.
7. Samakan indeks berdasarkan kebutuhan query/metadata target, bukan dengan menambah semua index migration lama secara membabi buta. Perubahan nama index saja bukan alasan untuk DDL.

Ini adalah **rekomendasi**, bukan persetujuan pemilik data/API. Keputusan akhir atas alias `total`, kompatibilitas client eksternal, legal retention/anonymization, dan hard-delete order harus dikonfirmasi manusia sebelum implementasi.

## Rollback Decision Matrix

| Perubahan | Reversible? | Risiko data | Pemulihan dan penanganan partial failure |
|---|---|---|---|
| Perbaikan isi migration historis untuk clean install | Tidak berlaku pada DB yang sudah menandai migration tersebut `Ran`; mempengaruhi instalasi baru/pending saja. `down()` tabel create bersifat destruktif. | Rollback bersih akan drop tabel dan datanya. | Uji hanya di DB disposable. Untuk DB existing, jangan mengandalkan perubahan file historical; gunakan migration forward baru. |
| Tambah kolom nullable/default yang belum ada | Struktur biasanya dapat dibalik sebelum ada penulisan aplikasi; setelah data masuk, menghapus kolom menghilangkan nilai baru. | Medium, menjadi tinggi setelah kolom diisi. | Jika gagal, introspeksi apakah kolom sudah tercipta. Lanjutkan hanya pada intermediate state dikenal; jangan drop data hasil deploy. |
| Ganti nama/copy kolom atau kontrak (`shipping_*` ke penerima; `unit_price` ke `price`) | Rename/copy bisa dibalik selama kolom lama dan nilainya dipertahankan; drop kolom lama tidak reversible tanpa snapshot. | Tinggi bila rename/drop menghilangkan nilai atau API/client masih memakai nama lama. | Gunakan expand–copy–verify–contract dalam rilis terpisah. Saat gagal, pertahankan kedua kolom dan retry hanya setelah membandingkan isi; jangan menimpa nilai berbeda. |
| Backfill `total_amount`/sinkronisasi alias | Tidak sepenuhnya reversible bila nilai lama ditimpa; reversible hanya jika before-image/backup terverifikasi tersedia. | Tinggi: salah nominal order/revenue. | Simpan before-image terkontrol di staging/backup aman; log jumlah exception tanpa PII. Bila step gagal, jangan teruskan kontraksi; restore/correct dengan mapping yang disetujui. |
| Drop kolom `total` atau `unit_price` legacy | Tidak reversible dari schema saja; nilai yang terhapus hilang. | Sangat tinggi, juga dapat memutus API v1. | Tidak masuk migration P0 pertama. Perlu persetujuan, backup teruji, deprecation, consumer audit dan migration terpisah. |
| Ubah `orders.user_id` CASCADE menjadi RESTRICT | Perubahan constraint secara struktural dapat dibalik sebelum efek penghapusan terjadi; data yang sudah terhapus oleh cascade historis tidak dapat dipulihkan dari constraint. | Tinggi secara historis; perubahan ini sendiri tidak perlu menghapus row. | Validasi orphan dan FK existing di staging; tambahkan restrict sebelum perilaku aplikasi bergantung padanya. Jika gagal setelah drop FK, pasang kembali hanya setelah validasi data. |
| Ubah `order_items.product_id` RESTRICT/SET NULL atau nullability | Perubahan FK dapat dibalik untuk baris yang masih menunjuk produk; product ID yang sudah menjadi NULL akibat `SET NULL` tidak dapat direkonstruksi tanpa sumber eksternal. | Tinggi untuk nilai product_id historis yang hilang; nullability tightening dapat gagal jika ada null. | Hitung null/orphan sebelum perubahan. Jangan mengisi ulang product_id dengan tebakan; pulihkan hanya dari mapping/snapshot yang tervalidasi. |
| Ubah `order_items.order_id` CASCADE ke RESTRICT atau sebaliknya | Constraint dapat diganti, tetapi item yang telah terhapus cascade tidak pulih dengan rollback. | Tinggi jika ada parent order yang pernah dihapus. | Pastikan tidak ada operasi hard-delete order; backup staging; ganti constraint hanya setelah semua child/parent tervalidasi. |
| Tambah/drop/ubah index dan unique constraint | Umumnya reversible sebagai struktur; drop unique dapat mengizinkan duplikat yang membuat penambahan ulang gagal. | Rendah ke medium untuk data, tinggi untuk availability/performa pada tabel besar. | Cek duplicate sebelum unique; cek definisi index sebelum drop; setelah gagal introspeksi `information_schema`, pulihkan index dengan nama/definisi yang diketahui dan pantau lock. |
| Tambah/ubah FK constraint | Dapat dilepas secara struktural, tetapi drop FK memperbolehkan data invalid; penambahan dapat gagal karena orphan. | Medium integritas; tidak otomatis menghapus row saat perubahan constraint, kecuali ada tindakan lain. | Hitung orphan dahulu. Jika DDL gagal, dokumentasikan apakah FK/index sudah berubah; perbaiki data hanya dengan aturan disetujui, kemudian retry. |

MySQL DDL dapat implicit commit. Jika `up()` gagal setelah sebagian langkah, row migration biasanya belum ditandai `Ran`, tetapi beberapa perubahan skema dapat sudah permanen. Jangan menyimpulkan rollback terjadi otomatis. Migration implementasi harus kecil, memiliki state precondition yang eksplisit, menghindari catch-all, dan menghasilkan error yang menunjukkan objek/step yang perlu diperiksa. Jika migration berhasil sebagian, berhenti, ambil metadata ulang, bandingkan dengan before-image, lalu pilih resume terkontrol atau pemulihan staging; jangan menjalankan `down()` generik terhadap state yang tidak dikenal.

## Clean Installation — MySQL Disposable

Pengujian ini terpisah dari database aktif dan tidak boleh dijalankan menggunakan konfigurasi default yang belum diverifikasi.

1. Siapkan checkout/container testing terisolasi dan buat database MySQL disposable baru menggunakan akun khusus dengan akses hanya ke database itu. Pastikan host, port, dan nama target cocok dengan disposable sebelum proses migrate; jangan memakai database produksi/aktif atau backup SQL.
2. Berikan koneksi disposable melalui environment lokal sementara yang tidak di-commit. Kosongkan config cache **pada environment terisolasi saja** agar Laravel tidak memakai konfigurasi database lama. Jangan menuliskan password ke command history, log, atau dokumen.
3. Sebelum migration, validasi koneksi dan target (environment, driver MySQL, database name, tabel kosong, migration table belum ada). Jika salah satu pemeriksaan gagal, berhenti.
4. Jalankan rangkaian semua migration dari awal secara berurutan pada disposable; jangan gunakan `migrate:fresh`/`db:wipe` untuk prosedur ini. Jalankan test schema, FK/index, controller/model integration dan catat status seluruh migration.
5. Pastikan migration rekonsiliasi baru mengenali clean schema sebagai target/no-op; uji juga setiap recognized mismatch pada database disposable tersendiri, bukan dengan merusak database aktif.
6. Pada disposable yang sama, uji rollback satu migration per tahap dan migrasi maju kembali. Validasi data/schema sesudah tiap step. Untuk `down()` yang menghapus tabel/kolom, gunakan fixture sintetik saja dan buktikan batas kehilangan datanya.
7. Ulangi clean install dari database disposable yang benar-benar baru setelah perubahan migration final, sehingga test tidak bergantung pada schema/cache yang tertinggal.

Kriteria lulus: seluruh migration berjalan urut tanpa error; tidak ada kolom ganda atau `unit_price` tersisa; seluruh schema/controller contract tersedia; index/FK sesuai keputusan; test aplikasi lulus pada MySQL. SQLite in-memory bukan pengganti validasi MySQL.

## Implementation Readiness

**Status: BELUM SIAP untuk implementasi terhadap database aktif.** Review ini tidak memverifikasi database atau staging. Catatan metadata terdahulu, jika dipakai, harus dikonfirmasi ulang melalui preflight yang disetujui. Sebelum implementasi diperlukan keputusan manusia atas:

- Persetujuan `total_amount` kanonis, masa hidup alias `total`, dampak response API v1, dan kemungkinan client eksternal/mobile yang tidak ada di repository.
- Aturan nominal historis ketika kolom NULL/nol/berbeda; apakah `subtotal + shipping_cost` benar untuk semua periode, termasuk bila ada diskon/pajak/ongkir yang pernah dikelola di luar controller saat ini.
- Kebijakan retensi transaksi, penghapusan/anonymization user, dan apakah FK `order_items.order_id` tetap cascade atau harus restrict untuk mencegah hard-delete histori.
- Profil skema setiap environment; kondisi database, jumlah baris, anomali, dan hasil clone/restore semuanya belum diverifikasi dalam final review ini.
- Rencana compat migration untuk database yang migration history-nya parsial; status `Ran` saja tidak membuktikan schema shape.
- Persetujuan pemilik data untuk backup/snapshot, waktu maintenance, toleransi lock/downtime, kriteria abort, restore dan pihak yang berwenang mengeksekusi pada database aktif.

Setelah keputusan tersebut disetujui, urutan aman adalah: implementasi perubahan source/migration yang disetujui → test clean install MySQL disposable → test data migration pada clone staging → review hasil preflight → persetujuan deployment terpisah. Sampai saat itu, jangan menjalankan migration, mengubah kode selain dokumen analisis, atau menyentuh database/backup aktif.

## Final Technical Review

### Temuan yang sudah ditangani dalam dokumen

- Metadata preflight kini mencakup versi/SQL mode, engine, charset/collation, index composition/uniqueness, foreign key dan aksi `ON UPDATE`/`ON DELETE`, `TABLE_CONSTRAINTS`, CHECK constraint, dan partisi.
- Query CHECK/`ENFORCED` dan PARTITIONS dinyatakan bergantung pada versi/metadata server; query yang tidak didukung tidak boleh ditafsirkan sebagai bukti constraint/partisi tidak ada.
- Prosedur ledger memeriksa duplikasi terlebih dahulu, membandingkan 14 nama expected, seluruh recorded names/batches, pending/extra names, serta objek yang tidak sesuai ledger. Duplikasi nama menjadi **UNKNOWN/UNSAFE — ABORT** sebelum expected-versus-recorded.
- Inventory metadata mencakup trigger, view, routine, dan event; kegagalan akses/visibilitas diklasifikasikan belum terverifikasi, bukan dianggap objek tidak ada.
- Batas clean-install versus existing diperjelas: perubahan historical migration hanya dipertimbangkan pada jalur clean disposable dengan persetujuan terpisah; existing menggunakan forward-only migration baru yang ditinjau dan disetujui.
- Profile D dibatasi pada schema yang seluruh fingerprint selain dua kolom nominalnya sesuai target yang disetujui; selain itu wajib menjadi Profile E.
- Inventaris kompatibilitas sebelum perubahan nominal/default mencakup controller, API resources/JSON, jobs/queue, seeder/factory, admin/dashboard, laporan, import/export, dan integrasi eksternal.
- Consumer dipisahkan menjadi temuan source, tidak ditemukan pada source yang diperiksa, dan belum terverifikasi di luar repository.
- Bagian preflight menetapkan SELECT-only, agregat/status/metadata saja, tanpa data pribadi atau nominal transaksi per baris.

### Temuan yang masih terbuka

- Keadaan migration ledger/schema, profil nominal A–E, jumlah/anomali data, engine/charset/collation, CHECK/partition metadata, serta orphan historis belum diverifikasi pada review ini.
- Kesesuaian migration yang `Ran` dengan objek schema perlu dibandingkan terhadap versi migration yang benar-benar dirilis; sumber migration historis yang sudah berubah bukan bukti versi yang telah dieksekusi.
- Pemilik aplikasi masih perlu memastikan consumer eksternal, perilaku writer yang mengandalkan default, aturan nominal historis, dan keputusan retensi/hard-delete.
- Keputusan manusia tetap diperlukan untuk masa kompatibilitas `total`, nilai historis konflik, default `total`, FK `order_items.order_id`, serta strategi backup/restore dan deployment.

### Risiko yang belum dapat diverifikasi

- Nama migration duplikat atau ledger/schema parsial dapat membuat operasi Laravel menjalankan langkah yang tidak sesuai; kondisi aktual belum diketahui.
- Check constraint mungkin tidak didukung, tidak ditegakkan, atau memiliki metadata berbeda pada versi server tertentu. Privilege akun dapat membatasi visibilitas metadata.
- Pengaturan `foreign_key_checks` saat ini tidak membuktikan pengaturannya di masa lalu; orphan scan dan bukti log/config tetap dibutuhkan.
- Trigger, view, routine, event, laporan BI, import/export, atau integrasi di luar repository dapat menjadi consumer/writer yang belum terinventarisasi.
- Tidak ada clean-install test, staging restore, migration, atau recovery rehearsal yang dijalankan sebagai bagian final review ini. Restore backup dan risiko kehilangan transaksi pasca-snapshot belum diuji.

### Batas izin pekerjaan berikutnya

- Pekerjaan ini hanya memperbarui dokumen. Tidak ada SQL, migration, akses database aktif/staging, perubahan source/configuration, perubahan ledger, atau akses/perubahan SQL backup.
- Langkah berikutnya memerlukan review dan persetujuan Lead Developer. Jika disetujui, mulailah dengan metadata/preflight read-only pada clone staging yang terotorisasi; jangan mulai dari migration atau data mutation.
- Backfill otomatis, penghapusan transaksi, edit migration historis, manipulasi tabel `migrations`, akses database aktif, serta perubahan konfigurasi/backup tetap tidak diizinkan oleh dokumen ini.

## Final Review — Remaining Gaps Closed

### Pemeriksaan dokumentasi yang ditambahkan

- Read-only ledger procedure sekarang membandingkan expected set 14 migration, seluruh recorded names dan batch, pending names, additional/unknown names, serta schema object yang hilang atau sudah ada tanpa migration row.
- Duplicate-name check menjadi hard gate pertama: setiap duplikasi menghasilkan **`UNKNOWN/UNSAFE — ABORT`**; tidak boleh membaca hasil expected-versus-recorded sebagai klasifikasi normal sesudahnya.
- Metadata preflight mencakup `TRIGGERS`, `VIEWS`, `ROUTINES`, `EVENTS`, constraints/checks, index/FK, dan partisi. Versi MySQL serta hak akses menentukan ketersediaan/kelengkapan metadata; kegagalan baca berarti **belum terverifikasi**, bukan objek tidak ada.
- Consumer status dipisahkan ke source yang ditemukan, source yang diperiksa tetapi tidak menemukan consumer, dan consumer eksternal/operasional yang belum dapat diverifikasi.

### Batas migration historis

- Perbaikan migration historis hanya dapat dipertimbangkan untuk clean installation di database disposable, setelah persetujuan clean-install terpisah.
- Database existing dengan migration `Ran` tidak menjalankan ulang file historis hanya karena isinya berubah.
- Existing reconciliation hanya melalui migration forward-only baru yang ditinjau dan disetujui untuk skenario existing.
- Persetujuan clean installation tidak memberikan izin untuk mengubah database existing atau aktif. Tidak ada migration dibuat/diubah dalam review ini.

### Hal yang masih memerlukan keputusan manusia

- Owner aplikasi harus mengonfirmasi client API yang telah dirilis, integrasi eksternal, laporan/BI, import/export operasional, dan writer yang mungkin mengandalkan default.
- Pemilik data harus menetapkan bukti/aturan untuk setiap konflik nominal dan menyetujui secara tertulis setiap usulan data repair; tidak ada auto-backfill atau auto-recalculation.
- Lead Developer/data owner tetap perlu menyetujui target fingerprint, kebijakan retensi/hard-delete, default `total`, fase kompatibilitas alias `total`, pilihan FK, backup/restore, dan deployment.
- Jika object map migration yang benar-benar dirilis atau metadata server/privilege tidak dapat diverifikasi, hasil ledger/schema tetap unknown dan implementasi harus tertahan.

### Risiko dan kesiapan implementasi

- Kondisi database aktif maupun staging, migration ledger aktual/duplikat, schema fingerprint, data anomalies, metadata objects, backup restore, dan clean-install/staging tests **belum diverifikasi dalam pekerjaan ini**.
- Metadata yang dibatasi privilege/versi atau riwayat `foreign_key_checks` yang tidak tersedia tetap menjadi risiko; current setting tidak membuktikan keadaan masa lalu.
- **Status kesiapan: NOT READY.** Langkah berikut yang dapat dipertimbangkan setelah persetujuan adalah preflight read-only pada clone staging yang terotorisasi, bukan implementasi atau eksekusi pada database aktif.

Review final ini hanya memperbarui dokumen. Tetap tidak diizinkan: perubahan source/configuration, pembuatan/perubahan migration, eksekusi SQL/Artisan, akses database aktif/staging, perubahan tabel `migrations`, penggunaan/perubahan backup SQL, backfill, atau penghapusan/perubahan data. Tunggu persetujuan Lead Developer sebelum menentukan tahap berikutnya.

