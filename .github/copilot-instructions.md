# GitHub Copilot Instructions
# E-Commerce Hardware PT DESNET

## 1. INFORMASI PROJECT

Nama project: E-Commerce Hardware PT DESNET

Jenis aplikasi: B2B Hardware E-Commerce Website

Tujuan:
Membangun platform e-commerce B2B untuk menyediakan katalog produk hardware, networking, perangkat IT, transaksi pembelian, pengelolaan pesanan, dan administrasi perusahaan PT DESNET.

Project ini dikembangkan sebagai Capstone Project kelompok yang terdiri dari lima anggota.

Target pengembangan saat ini adalah aplikasi website. Arsitektur backend harus tetap mendukung pengembangan aplikasi mobile pada tahap berikutnya.

## 2. TEKNOLOGI YANG DIGUNAKAN

Gunakan teknologi yang sudah diterapkan dalam project:

- PHP dan Laravel sebagai framework backend.
- MySQL sebagai database.
- Laravel Sanctum untuk autentikasi API.
- Laravel Blade untuk frontend website.
- CSS dan JavaScript untuk interaksi frontend.
- Vite untuk pengelolaan aset frontend.
- Node.js dan npm untuk kebutuhan frontend.
- Composer untuk dependency PHP.
- Git dan GitHub untuk version control dan kolaborasi.
- Postman untuk pengujian API.

Jangan mengganti framework, database, atau teknologi utama tanpa persetujuan pengembang.

## 3. ARSITEKTUR APLIKASI

Project menggunakan pendekatan API-first.

Pisahkan tanggung jawab antara:

### Backend API
- Menangani komunikasi data melalui API.
- Mengelola autentikasi menggunakan Laravel Sanctum.
- Mengelola produk, kategori, keranjang, checkout, pesanan, pembayaran, dan administrasi.
- Menyediakan API yang dapat digunakan oleh frontend website dan aplikasi mobile di masa mendatang.

### Frontend Website
- Menggunakan Laravel Blade.
- Menampilkan halaman website kepada pengguna.
- Berkomunikasi dengan backend melalui API sesuai implementasi yang sudah ada.
- Mengelola tampilan halaman, form, navigasi, dan interaksi pengguna.

Jangan memindahkan seluruh logika API ke Web Controller atau membuat implementasi backend ganda tanpa alasan yang jelas.

## 4. FITUR UTAMA PROJECT

Project memiliki ruang lingkup fitur berikut:

### A. Company Profile dan Homepage
- Identitas perusahaan PT DESNET.
- Informasi perusahaan.
- Hero section.
- Informasi layanan dan solusi IT.
- Katalog produk unggulan.
- Informasi kontak perusahaan.

### B. Autentikasi Pengguna
- Registrasi.
- Login.
- Logout.
- Profil pengguna.
- Pengelolaan akun.

### C. Katalog Produk
- Daftar produk.
- Detail produk.
- Pencarian produk.
- Filter kategori.
- Informasi harga dan stok.
- Merek dan spesifikasi produk.

### D. Keranjang Belanja
- Menambahkan produk.
- Mengubah jumlah produk.
- Menghapus produk.
- Mengosongkan keranjang.
- Menghitung subtotal dan total.

### E. Checkout dan Pesanan
- Form informasi penerima.
- Alamat pengiriman.
- Ringkasan pesanan.
- Pembuatan pesanan.
- Riwayat pesanan.
- Status pesanan.

### F. Pembayaran
- Metode pembayaran yang telah didukung backend.
- Informasi pembayaran.
- Upload bukti pembayaran.
- Verifikasi pembayaran oleh admin.
- Status pembayaran.

Jangan menganggap payment gateway seperti Midtrans sudah terintegrasi sebelum implementasinya benar-benar tersedia dan diuji.

### G. Pengiriman
- Pengelolaan status pengiriman.
- Informasi pengiriman.
- Nomor resi jika tersedia.
- Status pesanan diterima.

### H. Admin Dashboard
- Dashboard admin.
- Pengelolaan produk.
- Pengelolaan kategori jika tersedia.
- Pengelolaan pengguna.
- Pengelolaan pesanan.
- Verifikasi pembayaran.
- Pengelolaan pengiriman.
- Laporan penjualan.

## 5. ATURAN BACKEND LARAVEL

Ketika mengerjakan backend:

1. Ikuti struktur folder dan pola kode yang sudah tersedia.
2. Periksa Controller, Model, Service, Request, dan Route yang berkaitan sebelum mengubah kode.
3. Gunakan validasi input.
4. Gunakan Eloquent ORM sesuai kebutuhan.
5. Gunakan database transaction untuk proses yang melibatkan beberapa perubahan data penting.
6. Tangani exception dengan benar.
7. Gunakan response API yang konsisten.
8. Terapkan autentikasi dan otorisasi sesuai role pengguna.
9. Hindari duplikasi logika.
10. Jangan menghapus fungsi yang sudah berjalan tanpa alasan dan persetujuan.

Jangan membuat Controller atau Model baru jika fungsi yang diperlukan sudah tersedia di project.

## 6. ATURAN DATABASE

Database utama:

desnet_ecommerce

Ketika mengubah database:

- Periksa struktur tabel terlebih dahulu.
- Periksa relasi antar tabel.
- Periksa Model dan migration yang sudah tersedia.
- Pertahankan konsistensi nama kolom.
- Gunakan migration untuk perubahan struktur database.
- Hindari perubahan database secara manual tanpa dokumentasi.
- Perhatikan foreign key dan integritas data.
- Jangan menghapus data penting.

DILARANG menjalankan perintah berikut tanpa persetujuan eksplisit:

- php artisan migrate:fresh
- php artisan db:wipe
- Perintah SQL DROP TABLE atau DROP DATABASE.
- Perintah yang menghapus seluruh data database.

Jangan menjalankan migration atau seeder secara otomatis tanpa menjelaskan dampaknya terlebih dahulu.

## 7. ATURAN FRONTEND DAN UI/UX

Identitas desain:

- Profesional.
- Modern.
- Bersih.
- Responsif.
- Berorientasi pada kebutuhan pelanggan B2B.
- Mempertahankan identitas visual PT DESNET.

Gunakan identitas visual yang sudah tersedia:

- Warna utama biru DESNET.
- Navy dan putih sebagai warna pendukung.
- Logo resmi dari public/images/desnet-logo.webp jika tersedia.
- Tipografi yang konsisten.
- Ikon SVG atau ikon profesional, bukan emoji.

Ketentuan desain:

1. Pertahankan konsistensi header, footer, navigasi, dan komponen.
2. Pastikan tampilan desktop dan mobile responsif.
3. Gunakan komponen yang dapat digunakan kembali.
4. Perhatikan jarak, ukuran teks, warna, dan hierarki visual.
5. Hindari desain yang terlalu ramai.
6. Jangan mengubah identitas logo.
7. Jangan mengganti keseluruhan CSS tanpa memeriksa dampaknya.
8. Pertahankan desain halaman yang sudah disetujui kecuali ada permintaan perubahan.

Sebelum membuat halaman baru, periksa halaman lain yang sudah tersedia sebagai referensi desain.

## 8. KEAMANAN APLIKASI

Perhatikan keamanan pada setiap perubahan:

- Jangan menampilkan password secara langsung.
- Jangan menyimpan password dalam bentuk plaintext.
- Jangan menonaktifkan autentikasi untuk mempermudah pengujian.
- Validasi seluruh input pengguna.
- Terapkan middleware dan otorisasi pada fitur admin.
- Lindungi data pribadi pengguna.
- Periksa keamanan upload file.
- Jangan mempercayai status pembayaran dari frontend saja.
- Jangan mengekspos informasi sensitif melalui response API.

Jangan pernah membaca, menyalin, menampilkan, atau mengunggah isi file .env.

Jangan meminta pengguna membagikan:
- Password database.
- APP_KEY.
- Token autentikasi.
- API secret key.
- Server Key payment gateway.
- Credential pribadi lainnya.

Gunakan .env.example hanya untuk konfigurasi contoh tanpa nilai rahasia.

## 9. ATURAN PENGGUNAAN GIT DAN GITHUB

Project menggunakan GitHub sebagai repository utama.

Ketentuan:

1. Branch main merupakan branch utama.
2. Anggota mengerjakan fitur melalui branch masing-masing.
3. Jangan mengubah branch main secara langsung tanpa kesepakatan.
4. Gunakan commit message yang jelas.
5. Periksa perubahan sebelum melakukan commit.
6. Lakukan pull sebelum memulai pekerjaan baru.
7. Hindari mengubah file yang sama secara bersamaan tanpa koordinasi.
8. Gabungkan perubahan melalui Pull Request dan lakukan pemeriksaan sebelum merge.

Jangan pernah memasukkan file berikut ke repository:

- .env
- vendor/
- node_modules/
- File credential atau secret.
- File backup yang berisi data pribadi atau informasi rahasia.

## 10. ATURAN KERJA GITHUB COPILOT

Sebelum mengerjakan permintaan:

1. Baca struktur project.
2. Periksa file yang berhubungan dengan permintaan.
3. Pahami implementasi yang sudah tersedia.
4. Identifikasi dampak perubahan terhadap fitur lain.
5. Jelaskan rencana pengerjaan sebelum melakukan perubahan besar.

Ketika mengubah kode:

- Utamakan perubahan yang terarah.
- Jangan membuat ulang fitur yang sudah ada.
- Jangan mengubah banyak file yang tidak berkaitan.
- Jangan mengganti struktur project tanpa alasan.
- Jangan mengarang nama kolom, route, endpoint, atau method.
- Periksa implementasi aktual sebelum menggunakannya.
- Pertahankan kompatibilitas API.
- Berikan kode lengkap ketika diminta.

Setelah mengubah kode:

1. Periksa kembali seluruh perubahan.
2. Periksa kemungkinan syntax error.
3. Jalankan pengujian yang relevan jika memungkinkan.
4. Jelaskan file yang diubah.
5. Jelaskan perubahan yang dilakukan.
6. Berikan langkah pengujian manual.
7. Laporkan jika ada bagian yang belum diuji.

Jangan menyatakan fitur berhasil sebelum benar-benar diuji.

## 11. STANDAR KOMUNIKASI DAN PENDAMPINGAN

Pengguna project terdiri dari mahasiswa yang memiliki tingkat pengalaman pemrograman berbeda.

Karena itu:

- Gunakan bahasa Indonesia yang jelas dan mudah dipahami.
- Jelaskan langkah pengerjaan secara bertahap.
- Berikan lokasi file secara spesifik.
- Berikan perintah terminal secara lengkap.
- Jangan mengasumsikan pengguna sudah memahami seluruh konsep Laravel.
- Jelaskan risiko sebelum menjalankan perintah yang berdampak besar.
- Hindari memberikan banyak perubahan sekaligus tanpa penjelasan.

Jika informasi project belum cukup, periksa file yang relevan atau tanyakan informasi yang diperlukan. Jangan menebak implementasi yang belum diketahui.

## 12. PRIORITAS UTAMA

Prioritas pengembangan project:

1. Mempertahankan fitur yang sudah berjalan.
2. Memastikan integrasi frontend dan backend.
3. Menjaga konsistensi database.
4. Memastikan keamanan autentikasi dan transaksi.
5. Menyelesaikan fitur e-commerce.
6. Meningkatkan kualitas UI/UX.
7. Melakukan pengujian menyeluruh.
8. Menyiapkan dokumentasi dan integrasi untuk pengembangan selanjutnya.

## 13. KETENTUAN AKHIR

Semua perubahan harus mengikuti arsitektur, struktur, dan kebutuhan project E-Commerce Hardware PT DESNET.

Jangan melakukan perubahan besar secara sepihak.

Jangan menghapus fitur yang sudah selesai.

Jangan mengubah database secara destruktif.

Jangan menganggap kode yang dihasilkan AI pasti benar.

Selalu utamakan kode yang aman, mudah dipelihara, konsisten, dan dapat dikembangkan bersama oleh lima anggota kelompok.

Tujuan utama adalah menghasilkan aplikasi E-Commerce Hardware PT DESNET yang profesional, stabil, aman, dan siap dikembangkan lebih lanjut.

## 14. WORKFLOW PENGEMBANGAN DENGAN AI AGENT

Gunakan workflow bertahap setiap kali mengerjakan fitur atau perubahan besar.

### A. Tahap Analisis
Sebelum menulis atau mengubah kode:

1. Periksa struktur project dan file yang relevan.
2. Periksa implementasi fitur yang sudah tersedia.
3. Identifikasi hubungan antara frontend, backend, API, dan database.
4. Identifikasi potensi konflik dengan fitur lain.
5. Jangan langsung melakukan perubahan sebelum memahami implementasi yang ada.

### B. Tahap Perencanaan
Sebelum implementasi perubahan besar, berikan:

1. Tujuan perubahan.
2. Kondisi implementasi saat ini.
3. Daftar file yang akan dibuat atau diubah.
4. Penjelasan perubahan setiap file.
5. Dampak terhadap database dan fitur lain.
6. Risiko yang mungkin muncul.
7. Rencana pengujian.

Tunggu persetujuan pengembang sebelum menjalankan perubahan yang berisiko tinggi atau berdampak luas.

### C. Tahap Implementasi
Ketika melakukan implementasi:

1. Kerjakan satu fitur atau satu ruang lingkup dalam satu waktu.
2. Gunakan kode dan struktur project yang sudah tersedia.
3. Hindari perubahan yang tidak berkaitan dengan permintaan.
4. Jangan membuat fitur duplikat.
5. Jangan mengganti teknologi atau arsitektur utama.
6. Pertahankan kompatibilitas fitur yang sudah berjalan.

### D. Tahap Pengujian
Setelah implementasi:

1. Periksa syntax dan error pada kode.
2. Jalankan test yang relevan jika tersedia.
3. Periksa integrasi API dan frontend.
4. Periksa validasi dan hak akses pengguna.
5. Periksa dampak perubahan terhadap fitur lama.
6. Berikan langkah pengujian manual jika pengujian otomatis belum tersedia.

Jangan menyatakan pengujian berhasil jika belum benar-benar dijalankan.

### E. Tahap Pelaporan
Setelah pekerjaan selesai, laporkan:

- Ringkasan perubahan.
- Daftar file yang diubah atau dibuat.
- Fitur yang berhasil diimplementasikan.
- Hasil pengujian yang benar-benar dijalankan.
- Masalah yang masih ditemukan.
- Langkah lanjutan yang disarankan.

## 15. BATASAN KERJA AI AGENT

1. Jangan mengerjakan seluruh aplikasi sekaligus dalam satu permintaan.
2. Jangan melakukan refactor besar tanpa alasan dan persetujuan.
3. Jangan menghapus atau mengganti fitur yang sudah berjalan tanpa persetujuan.
4. Jangan menjalankan perintah yang berpotensi menghapus data tanpa persetujuan eksplisit.
5. Jangan mengubah file milik fitur lain jika tidak diperlukan.
6. Jangan menganggap asumsi AI sebagai fakta implementasi.
7. Jika terdapat konflik antar-instruksi, utamakan keamanan data, stabilitas aplikasi, dan permintaan eksplisit pengembang.
8. Jika terdapat informasi yang belum jelas, tanyakan sebelum mengambil keputusan yang berdampak besar.

## 16. STANDAR KUALITAS DAN REGRESSION CHECK

Setiap fitur baru harus memenuhi ketentuan berikut:

1. Tidak merusak fitur yang sudah tersedia.
2. Tidak menimbulkan duplikasi data atau logika.
3. Memiliki validasi input yang sesuai.
4. Memiliki autentikasi dan otorisasi yang sesuai.
5. Mengikuti desain dan identitas visual project.
6. Memiliki penanganan error yang jelas.
7. Memiliki pengujian yang relevan.
8. Tetap mengikuti arsitektur API-first project.

Prioritaskan stabilitas, keamanan, dan kemudahan pemeliharaan dibandingkan kecepatan menghasilkan kode.