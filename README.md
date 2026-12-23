# DESNET Hardware B2B E-Commerce

**Platform E-Commerce Business-to-Business (B2B) untuk Produk Perangkat Jaringan dan Infrastruktur IT**

## Tentang Proyek

DESNET Hardware B2B E-Commerce merupakan aplikasi berbasis web yang dikembangkan untuk memfasilitasi aktivitas jual beli perangkat jaringan dan infrastruktur teknologi informasi secara online.

Aplikasi ini menyediakan sistem transaksi bagi pelanggan serta sistem administrasi bagi pengelola toko. Platform dirancang dengan pemisahan hak akses berdasarkan role pengguna, yaitu administrator dan customer.

## Fitur Utama

### Customer
- Registrasi dan login akun.
- Melihat katalog produk.
- Melihat kategori produk.
- Melihat detail produk.
- Pencarian dan penyaringan produk.
- Keranjang belanja.
- Checkout pesanan.
- Informasi keberhasilan pemesanan.
- Riwayat dan detail transaksi.
- Pengelolaan informasi akun.

### Administrator
- Dashboard administrasi.
- Manajemen produk.
- Manajemen kategori.
- Manajemen pesanan.
- Manajemen pelanggan (dalam pengembangan).
- Laporan dan analitik penjualan.
- Ringkasan transaksi dan produk terlaris.

### Keamanan
- Autentikasi pengguna.
- Pembatasan akses berdasarkan role.
- Middleware untuk halaman administrator.
- Autentikasi API menggunakan Laravel Sanctum.
- Validasi data pada sisi server.
- Perlindungan CSRF pada form yang relevan.

## Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| Laravel | Backend dan framework aplikasi |
| PHP | Bahasa pemrograman backend |
| MySQL | Database relasional |
| Blade | Template halaman |
| HTML5 | Struktur halaman |
| CSS3 | Desain antarmuka |
| JavaScript | Interaksi frontend |
| Vite | Build dan pengelolaan aset |
| Laravel Sanctum | Autentikasi API |

## Struktur Aplikasi

- `app/Http/Controllers/` — pengelolaan logika aplikasi.
- `app/Models/` — representasi model database.
- `app/Http/Middleware/` — pengamanan akses.
- `database/migrations/` — struktur database.
- `resources/views/` — halaman storefront dan administrator.
- `resources/css/` — stylesheet aplikasi.
- `resources/js/` — JavaScript frontend.
- `routes/web.php` — routing halaman web.
- `routes/api.php` — routing API.

## Instalasi dan Menjalankan Aplikasi

1. Clone repository:

   ```bash
   git clone https://github.com/reysaarjuna/Capstone-hardware-b2b.git
   ```

2. Masuk ke direktori proyek:

   ```bash
   cd Capstone-hardware-b2b
   ```

3. Instal dependency PHP:

   ```bash
   composer install
   ```

4. Instal dependency frontend:

   ```bash
   npm install
   ```

5. Salin konfigurasi environment:

   ```bash
   cp .env.example .env
   ```

   Pada Windows, file dapat disalin secara manual.

6. Buat application key:

   ```bash
   php artisan key:generate
   ```

7. Atur konfigurasi database melalui `.env`.

8. Jalankan migration sesuai dokumentasi dan kondisi database proyek:

   ```bash
   php artisan migrate
   ```

9. Build aset frontend:

   ```bash
   npm run build
   ```

10. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

## Hak Akses

Aplikasi memiliki dua jenis pengguna:

- **Customer:** mengakses katalog, transaksi, keranjang, dan akun pelanggan.
- **Administrator:** mengakses dashboard dan fitur pengelolaan aplikasi.

Akun administrator harus dibuat melalui mekanisme provisioning yang disetujui pengelola aplikasi. Registrasi publik hanya menghasilkan akun customer.

## Status Pengembangan

Proyek telah memiliki implementasi storefront, autentikasi, transaksi, manajemen produk, kategori, pesanan, dashboard administrator, serta laporan penjualan.

Pengembangan dan pengujian lanjutan mencakup integrasi keseluruhan sistem, penyempurnaan UI/UX, serta pengembangan fitur administrasi pelanggan.

## Pengembang

**Kelompok:** Brother Team

**Anggota:**
1. Iqbal Dwi Abdillah
2. Berthrand Siraj Al Arif
3. Muhammad Aktsaru  Dinar Aprilian
4. Anan Maulana Rafi
5. Reysa Arjuna Fathan Adabi


## Lisensi

Informasi lisensi dan atribusi aset mengikuti ketentuan yang disertakan dalam repository.
