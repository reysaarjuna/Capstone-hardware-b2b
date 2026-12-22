# Audit Teknis — E-Commerce Hardware B2B PT DESNET

**Tanggal audit:** 23 Desember 2026  
**Cakupan:** kondisi working tree lokal saat audit; pemeriksaan source, route, konfigurasi, metadata skema database, dan test yang tersedia.  
**Batasan:** tidak ada perubahan kode, migration, seeder, atau data aplikasi. Isi `.env` dan backup SQL tidak dibuka. Tidak ada dependency yang dipasang.

## Ringkasan kondisi project

Project adalah aplikasi Laravel dengan storefront Blade dan API v1 berbasis Sanctum. Fitur katalog, detail produk, keranjang, checkout, sebagian alur pembayaran/pengiriman, serta endpoint administrasi sudah memiliki implementasi. Namun, implementasi belum setara dengan aplikasi produksi yang dapat direproduksi dan diuji:

- **Penghambat rilis tertinggi:** migration dari repository tidak dapat membangun ulang skema secara konsisten. Migration pembuatan `orders` mendefinisikan beberapa kolom dua kali; definisi `orders` dan `order_items` juga berbeda dari skema database aktif.
- **Risiko privasi:** backup database SQL tercatat di Git. Isinya tidak diperiksa, sehingga keberadaan data pribadi di dalamnya belum dapat dipastikan.
- **Risiko pembayaran:** bukti pembayaran disimpan pada disk publik. Checkout belum menyediakan alur pembayaran web yang lengkap; ongkos kirim masih ditetapkan nol dan opsi COD tidak memiliki jalur penyelesaian.
- **Validasi kualitas belum memadai:** suite saat ini hanya memiliki dua tes contoh; satu tes fitur gagal karena tabel `categories` tidak dibuat pada database testing.
- **Kelengkapan produk:** riwayat pesanan, layar administrasi, dokumentasi API/deployment, dan integrasi kurir/payment gateway belum tersedia atau belum lengkap.

Laravel route discovery saat ini menemukan **53 route** dan `php artisan migrate:status` melaporkan **14 migration berstatus Ran** pada database yang dikonfigurasi. Pemeriksaan `db:table` terhadap database aktif menunjukkan tabel saat ini memang memiliki kolom yang digunakan aplikasi, tetapi kondisi tersebut **tidak membuktikan bahwa migration di repository dapat membangun ulang skema tersebut**.

### Cara membaca status

- **Sudah diimplementasikan:** jalur utama tersedia; bukan jaminan semua skenario produksi sudah diuji.
- **Sudah diimplementasikan tetapi belum lengkap:** sebagian alur tersedia, namun masih ada fungsi, UI, integrasi, atau verifikasi penting yang belum ada.
- **Belum diimplementasikan:** tidak ditemukan implementasi pada repository yang diperiksa.
- **Belum dapat diverifikasi:** bukti source tidak cukup untuk menyatakan hasil runtime/layanan eksternal.

## Status implementasi per area

| # | Area | Status | Catatan utama |
|---|---|---|---|
| 1 | Struktur folder dan arsitektur Laravel | Sudah diimplementasikan tetapi belum lengkap | Laravel terstruktur dengan controller Store/API, model, route, Blade, dan Vite. Tidak ditemukan layer Service, Form Request, Policy, atau pemisahan business logic yang konsisten. Sebagian halaman katalog membaca Eloquent langsung, sedangkan checkout/keranjang memanggil API. |
| 2 | Model, relasi, migration, dan database | Sudah diimplementasikan tetapi belum lengkap | Model dan relasi utama tersedia; migration sumber tidak konsisten dengan dirinya sendiri maupun skema DB aktif. Lihat CRITICAL-01. |
| 3 | Route web dan API | Sudah diimplementasikan tetapi belum lengkap | Route storefront dan API v1 tersedia. Tidak ada route web riwayat pesanan atau panel admin. |
| 4 | Controller dan business logic | Sudah diimplementasikan tetapi belum lengkap | Logika katalog, cart, checkout, payment status, dan shipping tersedia; beberapa aturan bisnis masih parsial, khususnya ongkir dan transisi pembayaran. |
| 5 | Middleware, autentikasi, dan authorization | Sudah diimplementasikan tetapi belum lengkap | Sanctum melindungi API dan middleware session melindungi sebagian route web. Pemeriksaan role admin dilakukan di controller, bukan middleware khusus; pengujian hak akses tidak tersedia. |
| 6 | Hak akses admin dan pelanggan | Sudah diimplementasikan tetapi belum lengkap | API admin memeriksa `role === admin`; pelanggan dibatasi per user pada data cart/order. Tidak ditemukan UI provisioning admin atau pengelolaan role. |
| 7 | Frontend dan konsistensi UI/UX | Sudah diimplementasikan tetapi belum lengkap | Halaman Blade storefront tersedia dan CSS responsif ada, tetapi pola layout/styling berbeda antarhalaman; area akun dan transaksi belum menyajikan keseluruhan alur. |
| 8 | Katalog dan detail produk | Sudah diimplementasikan tetapi belum lengkap | Daftar, pencarian, filter kategori/brand, sorting, pagination, detail, harga/stok, dan fallback gambar tersedia. Otomatisasi uji belum ada; penyajian gambar bergantung pada `public/storage`. |
| 9 | Keranjang | Sudah diimplementasikan tetapi belum lengkap | Endpoint tambah/ubah/hapus/kosongkan dan halaman keranjang tersedia. Belum ada tes integrasi untuk isolasi user, stok, dan kondisi konkurensi. |
| 10 | Checkout, pesanan, dan riwayat transaksi | Sudah diimplementasikan tetapi belum lengkap | Checkout membuat order dan API mempunyai endpoint riwayat/detail; tidak ada halaman web riwayat pesanan. Skema migration order tidak dapat direproduksi. |
| 11 | Sistem pembayaran | Sudah diimplementasikan tetapi belum lengkap | API mendukung pemilihan metode, upload bukti, verifikasi, dan penolakan. Tidak ada payment gateway yang terintegrasi atau UI pelanggan/admin yang menyelesaikan seluruh proses. |
| 12 | Pengiriman dan tracking | Sudah diimplementasikan tetapi belum lengkap | Admin API dapat mengisi kurir/resi dan memperbarui status; endpoint tracking hanya membaca status/resi tersimpan, bukan tracking live dari provider. |
| 13 | Dashboard admin | Sudah diimplementasikan tetapi belum lengkap | Endpoint ringkasan dashboard, laporan, produk, dan pengguna tersedia. Tidak ditemukan aplikasi/admin Blade, pengelolaan kategori, atau endpoint daftar/pengelolaan order yang lengkap. |
| 14 | Validasi dan keamanan | Sudah diimplementasikan tetapi belum lengkap | Validasi input, hashing password, throttling login/register, CSRF web, dan pemeriksaan role ada. Masih ada risiko bukti pembayaran publik, backup SQL tracked, dan kurangnya regression test. |
| 15 | Automated testing | Sudah diimplementasikan tetapi belum lengkap | Hanya ada satu unit test trivial dan satu feature smoke test. Hasil pengujian saat audit: unit pass, feature fail karena tabel tidak ada di SQLite in-memory. |
| 16 | Dokumentasi dan deployment | Belum diimplementasikan | `README.md` masih template Laravel; tidak ditemukan folder docs sebelum laporan ini, workflow CI, koleksi Postman, atau panduan deployment proyek. Konfigurasi contoh juga belum aman sebagai panduan production. |

### Status fungsi spesifik yang belum tersedia atau belum tuntas

- **Belum diimplementasikan:** reset password, edit profil pelanggan, UI riwayat pesanan, UI admin, UI upload bukti/verifikasi pembayaran, pengelolaan kategori admin, dan integrasi payment gateway.
- **Belum diimplementasikan:** integrasi provider kurir untuk status tracking langsung.
- **Belum dapat diverifikasi:** proses payment, upload, refund/retur, dan tracking terhadap layanan eksternal; tidak ada integrasi maupun test end-to-end yang membuktikannya.

## Temuan

### CRITICAL

#### CRITICAL-01 — Migration order tidak dapat membangun database baru secara andal

**Bukti:**

- [`create_orders_table`](../database/migrations/2026_11_10_181958_create_orders_table.php#L11) mendefinisikan `subtotal`, `shipping_cost`, dan `total`, lalu mendefinisikan kolom-kolom tersebut lagi pada baris 34–36.
- [`add_total_to_orders_table`](../database/migrations/2026_11_14_194326_add_total_to_orders_table.php#L11) menambahkan `total` lagi.
- Migration [`create_order_items_table`](../database/migrations/2026_11_10_182006_create_order_items_table.php#L15-L30) mendefinisikan `unit_price`; aplikasi menggunakan `price`.
- Migration orders menyimpan `shipping_name`/`shipping_phone`, sedangkan [`Order`](../app/Models/Order.php#L11-L35) dan [`OrderController`](../app/Http/Controllers/Api/V1/OrderController.php#L21-L24) menggunakan `recipient_name`, `recipient_phone`, `shipping_city`, `shipping_province`, `shipping_postal_code`, dan `total_amount`. Tidak ditemukan migration yang menambahkan semua field tersebut.

**Verifikasi read-only:** `php artisan migrate:status` melaporkan migration telah dijalankan pada database aktif. Metadata `php artisan db:table orders` dan `order_items` menunjukkan skema database aktif memiliki field yang diharapkan aplikasi, tetapi struktur/FK aktual berbeda dari migration sumber. Contoh: DB aktif memiliki `orders.recipient_name`, `orders.total_amount`, `order_items.price`, serta nullable `order_items.product_id`; migration sumber menyatakan nama/constraint berbeda.

**Dampak:** instalasi baru atau CI yang mencoba menjalankan migration dari repository berisiko berhenti pada migration `orders` karena kolom duplikat. Jika duplikasi diperbaiki tanpa menyelaraskan field lainnya, checkout tetap berisiko gagal karena kolom yang ditulis controller tidak tersedia. Database yang saat ini sudah berjalan tidak membuktikan instalasi baru aman.

**Prioritas:** P0 sebelum menyiapkan environment baru atau deployment. Rekonsiliasi harus dilakukan pada snapshot/DB uji terlebih dahulu; jangan menjalankan migration ulang pada database aktif tanpa rencana dan persetujuan.

### MAJOR

#### MAJOR-01 — Backup SQL database berada dalam repository Git

[`databases/backups/desnet_ecommerce.sql`](../databases/backups/desnet_ecommerce.sql) tercatat sebagai file tracked. Isi file sengaja **tidak dibuka** selama audit. Backup database dapat mengandung data pelanggan, order, atau informasi sensitif; status tersebut membuat isinya berpotensi ikut tersedia pada clone/arsip repository.

**Tindakan:** pemilik data perlu memeriksa klasifikasi backup secara aman dan menentukan prosedur pemindahan/penghapusan dari version history bila berisi data sensitif. Menambah `.gitignore` saja tidak menghapus salinan yang sudah tracked.

#### MAJOR-02 — Bukti pembayaran disimpan pada disk publik

[`OrderController::uploadPaymentProof`](../app/Http/Controllers/Api/V1/OrderController.php#L263-L298) memvalidasi berkas lalu menyimpannya ke `payment-proofs` pada disk `public`. Disk tersebut dikonfigurasi public di [`filesystems.php`](../config/filesystems.php). Jika symbolic link `public/storage` disediakan saat deployment, file dapat diminta melalui web server; path bukti juga dikembalikan pada respons API.

**Dampak:** bukti transfer dapat memuat informasi finansial/pribadi dan tidak seharusnya bergantung pada URL publik atau path yang sulit ditebak. Pada saat audit, `public/storage` tidak ada di working tree lokal; deployment dapat berbeda.

**Tindakan:** simpan bukti pada storage privat dan layani hanya setelah authorization pemilik order/admin diverifikasi.

#### MAJOR-03 — Endpoint web bergantung pada API default port 8001 yang tidak tercantum di konfigurasi contoh

[`services.desnet.api_url`](../config/services.php#L39) default ke `http://127.0.0.1:8001`. Controller web login/register, profil, cart, dan checkout memanggil API menggunakan konfigurasi tersebut. Sementara `php artisan serve` standar memakai port 8000 dan `.env.example` tidak mendeklarasikan `DESNET_API_URL`.

**Dampak:** pada setup satu server standar, katalog yang membaca database langsung dapat terlihat, tetapi aksi login/registrasi/cart/checkout web gagal menghubungi API kecuali API memang berjalan pada port 8001 atau environment mengatur URL lain.

#### MAJOR-04 — Checkout belum memiliki perhitungan ongkir/pilihan pembayaran yang dapat dituntaskan dari web

[`OrderController::checkout`](../app/Http/Controllers/Api/V1/OrderController.php#L86-L118) menetapkan ongkir ke nol. Pilihan pembayaran hanya diubah melalui API [`selectPaymentMethod`](../app/Http/Controllers/Api/V1/OrderController.php#L182-L210), sedangkan halaman [`checkout`](../resources/views/store/checkout/index.blade.php#L127-L150) hanya menampilkan Transfer Bank statis dan menyatakan instruksi akan tampil kemudian. Halaman sukses juga menyebut fitur pembayaran belum tersedia ([`success.blade.php`](../resources/views/store/checkout/success.blade.php#L296-L305)).

**Dampak tambahan:** API menerima `cod`, tetapi proses kirim mensyaratkan `payment_status === paid` ([`OrderController`](../app/Http/Controllers/Api/V1/OrderController.php#L383-L412)); tidak ditemukan jalur COD untuk menandai pembayaran. Penolakan bukti mengubah status menjadi `rejected`, sedangkan upload hanya menerima order `unpaid`, sehingga pelanggan tidak dapat mengunggah ulang bukti pada order yang sama.

**Tindakan:** tentukan kebijakan ongkir, metode pembayaran, COD, retry bukti, dan transisi status sebelum menyatakan checkout siap menerima transaksi nyata.

#### MAJOR-05 — Automated test gagal dan belum melindungi alur e-commerce

[`phpunit.xml`](../phpunit.xml#L24-L27) mengatur SQLite `:memory:`. [`ExampleTest`](../tests/Feature/ExampleTest.php#L8-L14) melakukan GET `/` tanpa menyiapkan skema; `RefreshDatabase` hanya berupa komentar. Saat audit, `php artisan test --do-not-cache-result` menghasilkan **1 unit pass, 1 feature fail**: GET `/` menerima HTTP 500 karena tabel `categories` tidak ada pada SQLite testing.

Tidak ditemukan test untuk login/role, isolasi data cart/order, stok dan race condition, checkout, pembayaran, upload, atau tracking.

**Dampak:** pipeline test saat ini merah dan tidak dapat berfungsi sebagai regression gate.

#### MAJOR-06 — Riwayat order dan panel administrasi belum tersedia sebagai UI web

API mempunyai endpoint daftar/detail order, dashboard, report, produk, dan pengguna ([`api.php`](../routes/api.php#L52-L93)). Namun [`web.php`](../routes/web.php#L11-L65) tidak menyediakan route riwayat order atau route admin, dan tidak ditemukan Blade view admin. Profil pelanggan juga hanya menampilkan data akun.

**Dampak:** fitur order history dan operasi admin belum dapat dipakai sebagai alur website, meskipun beberapa endpoint API tersedia.

#### MAJOR-07 — Gambar yang disimpan pada public disk tidak otomatis dapat dilayani di working tree ini

Katalog dan detail menggunakan URL `storage/<path>` untuk gambar produk. Pemeriksaan read-only menunjukkan `public/storage` tidak ada. Tidak ada instruksi `storage:link` pada README atau script setup Composer. Upload gambar yang berhasil tersimpan ke disk public dapat tetap tampil rusak sampai link dibuat pada environment.

**Tindakan:** dokumentasikan dan verifikasi langkah storage pada deploy; untuk bukti pembayaran, jangan gunakan disk public seperti MAJOR-02.

### MINOR

#### MINOR-01 — Pemeriksaan admin tersebar di controller

Route admin berada di grup `auth:sanctum`, sedangkan pemeriksaan role dilakukan satu per satu dalam controller ([`api.php`](../routes/api.php#L42-L93), [`AdminProductController`](../app/Http/Controllers/Api/V1/AdminProductController.php#L12-L24), [`OrderController`](../app/Http/Controllers/Api/V1/OrderController.php#L303-L312)). Pemeriksaan role ditemukan pada endpoint admin yang diperiksa, sehingga audit ini **tidak menyimpulkan bahwa endpoint saat ini terbuka untuk pelanggan**. Pola inline meningkatkan risiko endpoint baru lupa diberi pemeriksaan dan belum diuji.

#### MINOR-02 — Account dan transaksi pelanggan belum menyediakan fungsi self-service lengkap

Halaman profil hanya menampilkan informasi dan belum menyediakan edit profil; tidak ditemukan route reset password/email verification. API order history ada, tetapi tanpa UI. Catatan ini adalah kekurangan lingkup produk, bukan bukti kebocoran data.

#### MINOR-03 — Laporan penjualan memuat seluruh order yang cocok ke memory

[`AdminReportController::sales`](../app/Http/Controllers/Api/V1/AdminReportController.php#L20-L67) mengambil semua order pada rentang tanggal untuk membentuk agregasi harian di collection, tanpa pagination/batas periode maksimum. Dataset besar dapat meningkatkan penggunaan memory dan waktu respons.

#### MINOR-04 — Konfigurasi contoh belum aman/selaras sebagai petunjuk production

`.env.example` menetapkan `APP_DEBUG=true` dan `DB_CONNECTION=sqlite`, sedangkan instruksi project menyebut MySQL. Jangan memakai contoh tersebut sebagai konfigurasi production tanpa override. `APP_DEBUG` pada konfigurasi aplikasi diambil dari environment; nilainya tidak ditentukan oleh audit atas file `.env` dan isi `.env` tidak dibaca.

#### MINOR-05 — Penghapusan user berpotensi menghapus riwayat order pada migration sumber

Migration awal `orders.user_id` menggunakan `cascadeOnDelete`; skema database aktif saat audit menunjukkan FK `orders.user_id` bersifat restrict/no action. Perbedaan ini menambah risiko drift, dan perilaku cascade pada migration sumber dapat menghapus data transaksi bila user dihapus. Tidak ditemukan endpoint hapus user pada API yang diperiksa.

### IMPROVEMENT

#### IMPROVEMENT-01 — Terapkan batas arsitektur API-first secara konsisten

`CatalogController`, `HomeController`, dan `ProductDetailController` membaca model langsung, sedangkan auth/cart/checkout web memanggil API. Pencarian/filter produk juga terimplementasi di controller web dan API. Tentukan apakah server-rendered catalog boleh query Eloquent langsung; bila API-first diwajibkan, gunakan satu kontrak/query service yang tidak menggandakan aturan.

#### IMPROVEMENT-02 — Tambahkan dokumen proyek dan pipeline verifikasi

README saat ini masih berisi dokumentasi bawaan Laravel; folder `.github` hanya memuat instruksi Copilot, tanpa workflow CI. Belum ditemukan API spec/koleksi Postman, deployment runbook, kebijakan backup, atau checklist keamanan.

#### IMPROVEMENT-03 — Pisahkan proses setup development dari perubahan skema production

Script `composer setup` menjalankan `php artisan migrate --force` ([`composer.json`](../composer.json#L18-L44)). Script ini tidak dijalankan saat audit. Dokumentasikan dampaknya dan jangan menjadikannya jalur deploy otomatis ke database berisi data tanpa approval, backup, dan rencana rollback.

#### IMPROVEMENT-04 — Kurangi risiko perubahan status tanpa konkurensi

Checkout dan pembatalan order memakai transaction/row lock. Perubahan metode pembayaran, verifikasi/penolakan bukti, pengiriman, dan status delivered tidak semuanya memakai lock/transaction konsisten. Tambahkan test transisi status dan lindungi perubahan bersaing agar keputusan terakhir tidak menimpa keputusan lain.

## Temuan arsitektur, database, dan keamanan terperinci

### Arsitektur dan route

- API v1 memisahkan endpoint katalog publik dari operasi auth/cart/order yang dilindungi `auth:sanctum`.
- Route web membungkus profil, logout, cart, dan checkout dengan `customer.auth`; middleware hanya memeriksa keberadaan `auth_token` pada session. Masa berlaku token baru terdeteksi saat proxy memanggil API.
- Tidak ada route `admin` web atau route web riwayat order. Endpoint admin saat ini tetap mempunyai pemeriksaan role dalam controller.
- Sebagian route frontend merupakan server-rendered Eloquent, sehingga aplikasi belum sepenuhnya memakai API sebagai batas integrasi antara storefront dan backend.

### Data dan relasi

- Relasi utama tersedia: Product → Category, Cart → User/CartItems, CartItem → Cart/Product, Order → User/OrderItems, OrderItem → Order/Product.
- Migration membuat unique email/SKU/slug/order number, unique user cart, unique product dalam cart, dan foreign key dasar.
- Model `Order` menampung `total` dan `total_amount`; logika checkout mengisi keduanya. Skema/migration sumber dan skema aktif berbeda, sehingga perlu satu sumber kebenaran untuk kolom total.
- Nilai status pembayaran/order adalah string, bukan enum/check constraint. Transisi status terutama dijaga di controller dan belum dilindungi test.
- User tidak memiliki relasi balik `orders()` atau `cart()` pada model; implementasi sekarang melakukan query langsung. Ini bukan blocker runtime dengan sendirinya, tetapi membuat pemakaian relasi kurang konsisten.

### Keamanan yang sudah ada

- Password disimpan melalui hashing; `User` menyembunyikan password dan remember token dari serialisasi.
- Endpoint login/register API diberi throttle `5,1`.
- Validasi file bukti membatasi ekstensi/MIME yang diterima dan ukuran maksimum 2 MB; upload gambar produk dibatasi image, format, dan ukuran.
- Route yang mengubah data melalui web menggunakan CSRF form/method spoofing Laravel.
- API order mengikat detail, cancel, tracking, dan upload bukti ke `user_id` pemilik; fungsi admin memeriksa role.
- `.env` terdaftar dalam `.gitignore` dan tidak tercatat pada `git ls-files`; isi file tidak dibaca.

### Batas pemeriksaan

- Backup [`desnet_ecommerce.sql`](../databases/backups/desnet_ecommerce.sql) terdeteksi tracked tetapi **tidak dibuka**. Karena itu konten/ada tidaknya data pribadi belum diverifikasi.
- Tidak dilakukan `composer audit` atau pemeriksaan CVE dependency. `composer validate --no-check-publish --no-interaction` berhasil dan `npm ls --depth=0` menunjukkan dependency top-level terpasang, tetapi hasil tersebut bukan audit kerentanan.
- Integrasi payment gateway dan provider kurir tidak dapat diverifikasi karena tidak ditemukan implementasi/provider/test end-to-end.
- `php artisan migrate:status`, `php artisan db:table`, route list, dan test dilakukan secara read-only terhadap metadata/data. Tidak ada migration atau seeder dijalankan.
- Test run yang dilakukan mengatur database pengujian ke SQLite in-memory; kegagalannya tidak digunakan untuk menyimpulkan bahwa database aktif rusak.

## Prioritas pengerjaan yang direkomendasikan

| Prioritas | Tujuan | Kriteria selesai |
|---|---|---|
| P0 | Rekonsiliasi skema aktual dengan seluruh migration; uji clean install hanya pada database disposable/CI | Database baru dapat dimigrasikan dari nol; migration rollback/forward dan model/controller memakai kolom yang sama; database aktif tidak disentuh sebelum ada rencana terpisah. |
| P0 | Menangani backup SQL tracked | Klasifikasi isi oleh pemilik data; jika sensitif, backup dikeluarkan dari distribusi Git melalui prosedur repository yang disetujui dan dibuat backup pengganti yang aman. |
| P1 | Mengamankan upload bukti pembayaran | Storage privat, download berotorisasi, batas akses pemilik/admin, dan test akses negatif. |
| P1 | Menetapkan integrasi web/API dan konfigurasi environment | `DESNET_API_URL` terdokumentasi dan default sesuai topologi; smoke test login, cart, dan checkout berhasil pada satu target development yang didukung. |
| P1 | Menetapkan business state order, ongkir, metode pembayaran, COD, dan penolakan bukti | Total order sesuai kebijakan; setiap metode punya transisi akhir; retry setelah bukti ditolak jelas; test untuk transisi valid/tidak valid dan konkurensi. |
| P1 | Memulihkan test gate | Feature test menyiapkan schema fixture secara terisolasi; suite lulus dengan kasus auth, cart ownership, stock, checkout, admin role, dan upload. |
| P2 | Menyelesaikan UI riwayat pelanggan dan admin | Pelanggan dapat melihat order/status; admin dapat mengelola order, produk, kategori, pembayaran, dan shipping melalui antarmuka berotorisasi. |
| P2 | Melengkapi docs/deployment | README DESNET, API/Postman, environment matrix, `storage:link`, backup/restore, deploy/rollback, CI, dan prosedur operasi. |

## Rekomendasi pembagian kerja lima anggota

1. **Anggota 1 — Database dan reproducibility:** inventaris skema, migration/model alignment, clean-install test pada database disposable, dan rencana perubahan aman untuk database aktif.
2. **Anggota 2 — Security dan access control:** privatkan bukti pembayaran, centralize admin authorization, validasi akses file, sanitasi backup Git, serta pengujian negatif role/ownership.
3. **Anggota 3 — Checkout dan order domain:** definisikan ongkir, metode pembayaran/COD, retry bukti, pembatalan, transisi status, dan konsistensi transaksi/stok.
4. **Anggota 4 — Frontend storefront/admin:** riwayat pesanan, pembayaran pelanggan, dashboard admin, manajemen order/kategori, serta konsistensi desain responsif.
5. **Anggota 5 — QA, dokumentasi, dan deployment:** test matrix/regression, CI, API/Postman collection, README/runbook, konfigurasi environment, dan validasi integrasi.

**Urutan koordinasi:** Anggota 1 menyepakati skema/kontrak lebih dahulu; Anggota 2 dan 3 dapat bekerja paralel setelah kontrak order jelas; Anggota 4 mengintegrasikan API yang stabil; Anggota 5 memelihara regression gate sejak awal. Jangan melakukan migrasi pada database aktif sebagai bagian dari pekerjaan audit ini.

## Catatan working tree

Audit dilakukan pada working tree yang tidak bersih. Sebelum audit sudah ada perubahan lokal pada `.github/copilot-instructions.md`, `app/Http/Controllers/Store/HomeController.php`, `package-lock.json`, `resources/css/store.css`, dan `resources/views/store/home.blade.php`, serta path untracked `origin)`. Perubahan tersebut tidak dibatalkan atau dimodifikasi oleh audit; laporan merefleksikan kondisi file yang sedang ada, bukan hanya commit `HEAD`. Isi `origin)` tidak diperiksa.
