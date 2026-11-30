Kedai Kopi Senja

## 1. Ringkasan

Nama Sistem: Sistem Informasi Kafe Kedai Kopi Senja

Sistem Informasi Kafe Kedai Kopi Senja merupakan aplikasi yang digunakan untuk membantu proses operasional kafe, mulai dari pengelolaan bahan, menu, resep, pesanan, pembayaran, hingga laporan.

Sistem ini memiliki beberapa pengguna, yaitu Manajer, Kasir, dan Pelanggan. Manajer mengelola data dan memantau laporan, Kasir mengelola pesanan dan pembayaran, sedangkan Pelanggan melakukan pemesanan melalui aplikasi Android.

Alur kerja sistem:
setiap pesanan yang dibuat langsung memotong stok bahan sesuai resep. Jika bahan tidak cukup, pesanan ditolak dan sistem menyebut bahan yang kurang. Menu yang bahannya tidak cukup untuk satu porsi otomatis berstatus Habis. HPP dan margin tiap menu dihitung dari resep dan harga bahan, dengan harga bahan diambil dari layanan Supplier (memakai harga terakhir yang tersimpan bila layanan tidak tersedia). Struk memuat subtotal, service 5%, pajak 10%, dan total.

## 2. Teknologi yang Digunakan

Berikut merupakan teknologi yang saya gunakan dalam pengembangan Sistem Informasi Kafe Kedai Kopi Senja:

### A. Backend
- PHP 8.3 – Bahasa pemrograman yang digunakan untuk mengembangkan logika dan proses pada sisi server.
- Laravel 13 – Framework PHP yang digunakan untuk membangun aplikasi web dan mengelola proses backend.

### B. Frontend
- HTML – Digunakan untuk menyusun struktur halaman website.
- CSS – Digunakan untuk mengatur tampilan dan tata letak website.
- JavaScript – Digunakan untuk menambahkan interaksi pada halaman website.
- Tailwind CSS – Digunakan untuk membantu proses styling dan pengaturan tampilan website.

### C. Database
- MySQL – Digunakan sebagai sistem manajemen basis data untuk menyimpan data aplikasi.
- phpMyAdmin – Digunakan untuk mengelola dan mengakses database MySQL.

### D. Tools Pengembangan
- Visual Studio Code – Digunakan sebagai code editor untuk menulis dan mengelola kode program.
- Laragon – Digunakan sebagai lingkungan pengembangan lokal untuk menjalankan server dan database.
- Composer – Digunakan untuk mengelola dependensi PHP.
- Node.js dan NPM – Digunakan untuk mengelola dependensi frontend dan menjalankan proses build asset.

### E. Aplikasi Android (Pelanggan)
Ionic 9 + React + TypeScript – Digunakan untuk membangun tampilan aplikasi pelanggan.
Capacitor – Membungkus aplikasi menjadi APK Android. APK memuat tampilannya sendiri dan mengambil data dari server lewat REST API (bukan WebView yang membuka halaman server).
@capacitor/preferences – Menyimpan token login dan alamat server di HP.
Laravel Sanctum – Token untuk REST API pelanggan; hak akses tetap diperiksa di server.

### Alasan Pemilihan Teknologi

Teknologi tersebut saya pilih karena mendukung pengembangan aplikasi berbasis web dan freamwork nya sedang saya pelajari sampai saat ini, memudahkan pengelolaan database, serta membantu proses pengembangan sistem secara terstruktur dan efisien. Ionic dan Capacitor saya pilih karena satu basis kode web (TypeScript) dapat dibungkus menjadi APK Android.Saya belum pernah memakai keduanya sebelumnya, sehingga bagian ini saya kerjakan dengan bimbingan Claude. 

## 3. Cara menjalankan server

Langkah di bawah ini saya tulis untuk Windows dengan Laragon (PHP 8.3, MySQL, Composer, dan Node.js sudah terpasang).

1. Clone repositori dan masuk ke foldernya.
2. Buat database kosong bernama `sistem_cafe` (lewat phpMyAdmin).
3. Pasang dependensi dan buat berkas konfigurasi:

   ```powershell
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

4. Buka `.env` dan isi:

   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=sistem_cafe
   DB_USERNAME=root
   DB_PASSWORD=

   LAYANAN_URL=https://ukksmkn1katapang.next-it.co.id
   LAYANAN_API_KEY=isi_dengan_api_key_yang_sudah_diberi
   ```

5. Jalankan migrasi, akun uji, impor data awal, dan seeder demo, **berurutan**:

   ```powershell
   php artisan migrate
   php artisan db:seed
   php artisan import:data-awal
   php artisan db:seed --class=DemoSeeder
   ```

6. Bangun tampilan dan jalankan server:

   ```powershell
   npm install
   npm run build
   php artisan serve
   ```

   `npm run build` wajib dijalankan. Lalu Buka `http://127.0.0.1:8000`.

Mengembalikan data ke keadaan awal (contohnya saat sebelum demo atau testing): jalankan lagi empat perintah pada langkah 5, dengan `php artisan migrate:fresh` menggantikan `php artisan migrate`. Perintah itu menghapus seluruh tabel dan isinya.

7. Agar HP dapat menjangkau server, jalankan server dengan alamat yang bisa diakses jaringan (bukan hanya 127.0.0.1):

   ```powershell
   php artisan serve --host=0.0.0.0 --port=8000
   ```

   Di Windows, izinkan port 8000 pada firewall (PowerShell sebagai Administrator):

   ```powershell
   netsh advfirewall firewall add rule name="Dev PHP 8000" dir=in action=allow protocol=TCP localport=8000 profile=any
   ```

   Cari IP laptop dengan `ipconfig` (IPv4 Address pada adapter Wi-Fi). Cek dari browser HP: `http://IP-LAPTOP:8000/up` harus menampilkan "Application up". HP dan laptop harus berada di jaringan yang sama.


## 4. Cara memasang APK

File APK ada di `apk/kedai-senja.apk` (APK debug, dapat dipasang di Android 8.0 / API 26 atau lebih baru).

**Memasang**
1. Salin `apk/kedai-senja.apk` ke HP (kabel USB, WhatsApp, atau Google Drive).
2. Buka file tersebut di HP. Jika diminta, aktifkan izin "Instal aplikasi tidak dikenal" untuk aplikasi yang dipakai membukanya.
3. Jika muncul peringatan Play Protect, pilih "Instal saja".
4. Buka aplikasi "Kedai Kopi Senja".

**Mengatur alamat server**
1. Pastikan server berjalan seperti pada bagian 3 langkah 7.
2. Di layar Masuk, ketuk **Atur alamat server**, lalu isi `http://IP-LAPTOP:8000` (tanpa garis miring di akhir). Contoh: `http://192.168.137.1:8000`.
3. Alamat tersimpan di HP, jadi tidak perlu membangun ulang APK saat IP berubah. Cukup ubah lewat menu yang sama.
4. Jangan memakai `localhost` (di HP artinya HP itu sendiri). Matikan data seluler agar HP memakai jaringan yang sama dengan laptop.

**Membangun ulang APK (opsional)**

```powershell
cd mobile
npm install
npm run build
npx cap sync
cd android
.\gradlew assembleDebug
```

Hasilnya ada di `mobile/android/app/build/outputs/apk/debug/app-debug.apk`. Perlu Android Studio (JDK bawaannya) dan SDK Android.

## 5. Akun Uji

Berikut merupakan akun yang dapat digunakan untuk melakukan pengujian pada Sistem Informasi Kafe Kedai Kopi Senja.

### A. Akun Manajer
- Username: `manager`
- Password: `manager123`

-> Manajer memiliki akses untuk mengelola data bahan, menu, resep, pembelian bahan, serta melihat laporan sistem.

### B. Akun Kasir
- Username: `kasir`
- Password: `kasir123`

-> Kasir memiliki akses untuk mengelola pesanan, memproses pembayaran, dan memperbarui status pesanan sesuai ketentuan sistem.

### C. Akun Pelanggan
- Username: `085624490000`
- Password: `pelanggan123`

-> Pelanggan menggunakan aplikasi Android untuk melakukan pemesanan, memilih meja, dan melihat perkembangan pesanan.

**Catatan:**
- Akun pelanggan sudah dibuat oleh seeder, tetapi pelanggan hanya memakai APK, sehingga **login pelanggan di web ditolak** dan akun itu belum bisa dipakai. Password ini hanya untuk uji.
- Pelanggan juga dapat mendaftar sendiri lewat layar Registrasi di APK.
- Di website hanya bisa login sebagai Manajer dan Kasir.

## 6. Letak Berkas

Berikut merupakan lokasi beberapa berkas penting dalam proyek Sistem Informasi Kafe Kedai Kopi Senja:

### A. Database dan Data Awal
- **Migrasi database:** `database/migrations/`
- **Data CSV awal:** `database/data/awal/`
  - `bahan.csv`
  - `menu.csv`
  - `resep.csv`

### B. Perintah dan Seeder
- **Perintah impor data awal:** `app/Console/Commands/ImporDataAwal.php`
- **Seeder akun uji:** `database/seeders/DatabaseSeeder.php`
- **Seeder data demo:** `database/seeders/DemoSeeder.php`
- **Data CSV seeder demo:** `database/data/seeder/seed_stok_demo.csv`

### C. Logika dan Integrasi Sistem
- **Aturan bisnis pesanan:** `app/Services/PesananService.php`
- **Integrasi Supplier:** `app/Services/LayananIntegrasi.php`

### D. Hak Akses Pengguna
- **Middleware pemeriksaan hak akses:** `app/Http/Middleware/CekRole.php`
- **Konfigurasi middleware:** `bootstrap/app.php`
- **Pengaturan route website:** `routes/web.php`

### E. Dokumentasi Perancangan
- **Entity Relationship Diagram (ERD):** `docs/ERD.png`
- **Class Diagram UML:** `docs/UML-Classdiagram.png`

### Perintah Menjalankan Seeder Data Demo

Jalankan perintah berikut melalui terminal pada folder proyek:

```powershell
php artisan db:seed --class=DemoSeeder
```

### F. REST API dan Aplikasi Android
- **Route REST API:** `routes/api.php`
- **Controller API pelanggan:** `app/Http/Controllers/Api/PelangganApiController.php`
- **Middleware wajib ganti password:** `app/Http/Middleware/WajibGanti.php` (alias `wajib.ganti` di `bootstrap/app.php`)
- **Kode aplikasi Android (Ionic):** `mobile/` (kode utama di `mobile/src/App.tsx` dan `mobile/src/api.ts`)
- **File APK:** `apk/kedai-senja.apk`


### Persiapan Data Pengujian

Seeder data demo digunakan untuk menyiapkan stok bahan sebelum melakukan pengujian sistem.

Bahan yang disiapkan adalah **Susu UHT** dengan jumlah stok **0,3 liter (300 ml)**.

Seeder mengambil data dari file `seed_stok_demo.csv` dan menetapkan jumlah stok menjadi 0,3 liter, bukan menambahkan stok baru. Dengan demikian, menjalankan seeder berulang kali tetap menghasilkan jumlah stok yang sama, yaitu 300 ml.

**Catatan:**
- Jalankan seeder data demo setelah proses impor data awal CSV selesai.
- Seeder ini hanya digunakan untuk menyiapkan data pengujian.
- Seeder tidak membuat pesanan maupun data lain yang seharusnya dibuat selama proses pengujian.

## 7. Keputusan Pengembangan

### Pesanan dan stok

1. Seluruh aturan pesanan ada di PesananService::buat dan dijalankan dalam satu transaksi database: item yang menunya sama digabung, menu divalidasi (ada, aktif, punya resep), kebutuhan bahan dijumlahkan dari seluruh item per bahan, baris bahan dikunci (lockForUpdate), stok diperiksa, stok dipotong (decrement), biaya dihitung, lalu pesanan disimpan. Jika ada bahan yang kurang, pesanan ditolak dan pesan menyebut bahan, kebutuhan, dan stok yang tersedia.
2. Biaya: service 5% dari subtotal, pajak 10% dari (subtotal + service). Contoh: subtotal 56.000, service 2.800, pajak 5.880, total 64.680.
3. Harga struk tidak berubah: nama dan harga menu disalin ke detail_pesanans saat pesanan dibuat. Subtotal, service, pajak, dan total disimpan di pesanans. Struk dan laporan membaca salinan itu, bukan tabel menus.
4. Status pesanan: Baru, Diproses, Selesai, dan Dibatalkan. Urutan didefinisikan di PesananService::URUTAN, sehingga loncat status tidak dapat dilakukan. Pembatalan hanya saat Baru, hanya lewat route Kasir, dan mengembalikan stok sebesar takaran resep dikali jumlah.
5. Nomor meja hanya untuk pesanan dari APK. Pesanan Kasir dikirim tanpa meja (KasirController::simpanPesanan). Layanan menolak pesanan pelanggan tanpa meja, dan database membatasi meja 1 sampai 10. Aturan ini dipakai juga oleh REST API pelanggan, sehingga pesanan dari APK dan dari Kasir memakai logika yang sama (PesananService::buat).
6. Menu nonaktif tidak bisa dipesan, tetapi pesanan yang sudah dibuat tetap bisa diproses.

### Bahan, resep, dan pembelian

1. Status Habis dan Menipis dihitung, tidak disimpan (Menu::status, Menu::porsiMaks, Bahan::menipis), sehingga selalu mengikuti stok terkini.
2. HPP = jumlah (takaran x harga bahan per satuan dasar) (Menu::hpp); margin = harga jual - HPP.
3. Bahan baru dibuat dengan stok 0 dan harga 0. Harga tidak diinput manual, hanya diisi oleh sinkron dari Supplier. Bahan yang tidak ada di daftar Supplier ditandai 'Belum ada harga dari Supplier'.

### Impor data awal CSV (ImporDataAwal)

1. kg dikali 1000 menjadi gram, liter dikali 1000 menjadi ml. Stok dikali faktor, harga dibagi faktor. Batas minimum awal 0.
2. Nama bahan di resep dicocokkan dengan jarak Levenshtein yang ketat dan harus unik (contoh: "Biji kopi arabica" menjadi "arabika"; "Susu oat" tidak dicocokkan ke "Susu UHT"). Bahan yang tidak terdaftar dilewati ("Susu oat", "Sirup vanila").
3. Impor berjalan dalam satu transaksi dan aman dijalankan ulang.

### Integrasi Supplier (LayananIntegrasi)

1. Dipanggil dari server dengan header X-API-Key. Alamat dan API key dibaca dari .env lewat config/services.php.
2. Sinkronisasi berjalan lewat tombol di halaman Kelola Bahan. Kegagalan apa pun (API key ditolak, layanan mati, respons rusak) ditangkap tanpa menghentikan halaman. Harga terakhir di database tetap dipakai dan tanggal pembaruannya ditampilkan.
3. Harga dari Supplier hanya diterapkan bila satuannya sama dengan satuan bahan.

### Zona waktu: aplikasi memakai zona waktu Asia/Jakarta (WIB), sehingga waktu pesanan pada daftar pesanan dan struk sesuai jam setempat.

### Hak akses: route dikelompokkan per peran (role:manager, role:kasir) dan diperiksa di server oleh CekRole, sehingga peran yang salah mendapat 403 walau URL diketik langsung.

### Laporan jam ramai berada di halaman Laporan dengan filter tanggal yang sama. Pesanan Dibatalkan tidak dihitung. Jam diambil dari waktu pesanan dibuat dengan zona waktu Asia/Jakarta.

### Akun pelanggan, REST API, dan APK (butir 12 sampai 14)

1. Format nomor HP: spasi dan tanda "-" dibuang lebih dulu, lalu nomor hanya boleh berisi angka 0 sampai 9 (tanda "+" tidak diterima, gunakan 08xx atau 62xx), panjang 10 sampai 15 digit, dan tidak boleh sama dengan akun lain. Password minimal 8 karakter. Kolom nama saat registrasi bersifat opsional.
2. Login memakai token Laravel Sanctum. Token tidak kedaluwarsa otomatis; token dicabut saat pelanggan logout atau saat Kasir mereset password pelanggan.
3. Reset password oleh Kasir menghasilkan password sementara dan menandai `wajib_ganti_password`. Kewajiban ini dipaksa di server lewat middleware `wajib.ganti`: selama belum diganti, semua endpoint selain ganti password dan logout menjawab 403. APK langsung membuka layar Ganti Password.
4. Pelanggan hanya dapat melihat pesanan miliknya. Pesanan orang lain dijawab 404. Tidak ada endpoint pembatalan untuk pelanggan.
5. Menu untuk pelanggan tidak memuat resep, HPP, maupun margin.
6. Layar pembayaran di APK menampilkan **perkiraan** total. Angka resmi (subtotal, service, pajak, total) dihitung server saat pesanan dibuat dan tampil di struk.
7. Semua nomor meja 1 sampai 10 dapat dipilih. Saya tidak membuat aturan "meja sedang digunakan" karena tidak ada di dokumen kebutuhan.
8. Status pesanan di APK diperbarui otomatis tiap 10 detik (polling).
9. Alamat server dan API key Supplier tidak ditulis di kode: alamat server APK diisi dari layar Masuk, alamat dan API key Supplier ada di `.env`.


## 8. Lembar Self-Check

Klaim di bawah ditulis berdasarkan pengujian yang saya jalankan sendiri pada sistem yang berjalan.

### Butir 1 – Pengelolaan Bahan, Menu, dan Resep

**Klaim: Ya**

**Langkah pengujian:**
1. Login manager.
2. Kelola Menu: tambah menu baru, klik Nonaktifkan lalu Aktifkan.
3. Kelola Menu: tambah menu dengan nama “ latte “ dan pastikan ditolak karena sudah ada.
4. Kelola Resep: pilih menu, isi dua bahan sekaligus, simpan. Hapus satu bahan.
5. Kelola Bahan: bahan berasal dari impor CSV (20 bahan) dan harga dari Supplier; tidak ada penambahan bahan manual.

### Butir 2 – Pencatatan Stok Masuk dan Batas Minimum Stok

**Klaim: Ya**

**Langkah pengujian:**
1. Kelola Bahan: isi batas minimum Susu UHT dengan 500 lalu Simpan.
2. Periksa label Menipis di Kelola Bahan dan tab Bahan Menipis di Laporan.
3. Catat Pembelian: Susu UHT 1000.
4. Stok menjadi 1300 dan label Menipis hilang.

### Butir 3 – Pemesanan Beberapa Menu dan Pengurangan Stok

**Klaim: Ya**

**Langkah pengujian:**
1. Login menggunakan akun `kasir`.
2. Buka halaman Buat Pesanan.
3. Pesan Latte sebanyak 1 porsi dan Cappuccino sebanyak 1 porsi.
4. Pastikan stok Susu UHT menjadi 30 ml.
5. Coba pilih menu tanpa resep atau menu nonaktif dan pastikan inputnya tidak bisa diisi.

### Butir 4 – Validasi Ketersediaan Stok Pesanan

**Klaim: Ya**

**Langkah pengujian:**
1. Siapkan stok Susu UHT sebanyak 300 ml.
2. Buat pesanan Latte sebanyak 1 porsi dan Cokelat Panas sebanyak 1 porsi.
3. Pastikan sistem menolak pesanan dengan pemberitahuan "butuh 330 ml, tersedia 300 ml".
4. Pastikan stok tetap 300 ml setelah pesanan ditolak.

### Butir 5 – Status Ketersediaan Menu Otomatis

**Klaim: Ya**

**Langkah pengujian:**
1. Siapkan kondisi stok Susu UHT tersisa 30 ml.
2. Periksa daftar menu.
3. Pastikan semua menu yang memakai Susu UHT otomatis berstatus Habis (Latte, Cappuccino, Flat White, Kopi Susu Gula Aren, Mocha, Matcha Latte, Cokelat Panas).”

### Butir 6 – Pengelolaan Status dan Pembatalan Pesanan

**Klaim: Ya**

**Langkah pengujian:**
1. Buat pesanan dengan status Baru.
2. Pastikan pesanan hanya bisa diproses melalui urutan Baru → Diproses → Selesai.
3. Batalkan pesanan yang masih berstatus Baru.
4. Pastikan stok bahan kembali.
5. Setelah pesanan berstatus Diproses, pastikan tombol Batalkan tidak tersedia.
6. Login sebagai Manajer dan buka halaman pesanan Kasir.
7. Pastikan sistem menampilkan halaman 403.

### Butir 7 – Perhitungan Pembayaran dan Nota

**Klaim: Ya**

**Langkah pengujian:**
1. Buat pesanan Latte sebanyak 1 porsi dan Cappuccino sebanyak 1 porsi.
2. Periksa hasil perhitungan berikut:
   - Subtotal: Rp56.000
   - Biaya layanan 5%: Rp2.800
   - Pajak 10%: Rp5.880
   - Total pembayaran: Rp64.680
3. Ubah harga Latte pada halaman Kelola Menu.
4. Buka kembali struk lama dan pastikan harga pada struk tidak berubah.

### Butir 8 – Perhitungan HPP dan Margin

**Klaim: Ya**

**Langkah pengujian:**
1. Buka halaman Kelola Menu.
2. Pastikan sistem menampilkan HPP dan margin setiap menu.
3. Pilih salah satu menu.
4. Cocokkan perhitungan HPP berdasarkan jumlah takaran bahan dikalikan harga bahan per satuan dasar pada halaman Resep dan Bahan.

### Butir 9 – Laporan dan Pembatasan Hak Akses

**Klaim: Ya**

**Langkah pengujian:**
1. Login sebagai Kasir.
2. Akses alamat `/manager/laporan`, `/manager/resep`, dan `/manager/bahan` secara langsung.
3. Pastikan sistem menampilkan halaman 403.
4. Login sebagai Manajer.
5. Akses alamat `/kasir/pesanan/buat`.
6. Pastikan sistem menampilkan halaman 403.
7. Periksa halaman Daftar Menu Kasir dan pastikan informasi resep, HPP, serta margin tidak ditampilkan.

### Butir 10 – Import Data Awal CSV

**Klaim: Ya**

**Langkah pengujian:**
1. Jalankan proses impor data awal CSV.
2. Pastikan 20 bahan berhasil diimpor dengan satuan dasar g, ml, atau pcs.
3. Periksa resep Flat White dan pastikan bahan arabika berhasil dicocokkan.
4. Pastikan bahan yang tidak dikenal, seperti "Susu oat" dan "Sirup vanila", tidak diimpor.
5. Pastikan batas minimum seluruh bahan bernilai 0.

### Butir 11 – Integrasi Supplier dan Fallback Harga

**Klaim: Ya**

**Langkah pengujian:**
1. Klik tombol "Perbarui Harga dari Supplier".
2. Pastikan harga berhasil diperbarui.
3. Isi API key yang salah pada file `.env`.
4. Jalankan perintah `php artisan config:clear`.
5. Klik kembali tombol "Perbarui Harga dari Supplier".
6. Pastikan sistem menampilkan banner "layanan tidak tersedia, harga terakhir per tanggal ..." dan halaman tetap berjalan.

### Butir 12 – Akun Pelanggan (APK)

**Klaim: Ya**

**Langkah pengujian:**
1. Di APK, buka Registrasi. Coba nomor berisi huruf, nomor kurang dari 10 digit, password kurang dari 8 karakter, dan nomor yang sudah terdaftar. Semuanya ditolak.
2. Daftar dengan data yang benar. Aplikasi langsung membuka Daftar Menu.
3. Tab Akun → Logout, lalu login dengan nomor HP dan password.
4. Tab Akun → Ganti Password. Password lama yang salah ditolak, yang benar berhasil.
5. Di web Kasir, reset password pelanggan tersebut. Login di APK dengan password sementara: aplikasi langsung membuka layar Ganti Password dan menu belum bisa dipakai sampai password diganti.

### Butir 13 – Pemesanan Pelanggan melalui APK

**Klaim: Ya**

**Langkah pengujian:**
1. Login di APK, pilih Latte dan Cappuccino, lanjut Pilih Meja (1–10), pilih Tunai/QRIS, lalu Buat Pesanan.
2. Struk muncul dengan subtotal Rp56.000, service Rp2.800, pajak Rp5.880, total Rp64.680. Di web Manajer, stok bahan berkurang sesuai resep.
3. Buat pesanan lagi selagi pesanan pertama masih Baru. Ditolak.
4. Menu tanpa resep, nonaktif, atau Habis tidak dapat ditambahkan (tombol menampilkan statusnya).
5. Saat stok Susu UHT 300 ml, pesan Latte + Cokelat Panas. Ditolak dengan pesan bahan yang kurang.
6. Nomor meja di luar 1–10 ditolak server (diuji lewat permintaan API langsung).

### Butir 14 – Pelacakan Pesanan dan Struk Pelanggan (APK)

**Klaim: Ya**

**Langkah pengujian:**
1. Buka tab Pesanan: tampil status dan daftar item pesanan milik sendiri.
2. Di web Kasir, ubah status pesanan (Baru → Diproses → Selesai). Di APK status ikut berubah dalam sekitar 10 detik.
3. Ketuk Lihat Struk: tampil rincian item, subtotal, service 5%, pajak 10%, dan total.
4. Login sebagai pelanggan lain lalu panggil `GET /api/pesanan/{id}` milik pelanggan pertama dengan Postman/curl. Dijawab 404.
5. Tidak ada tombol pembatalan di APK.

### Fitur Opsional

**O1 – Ukuran Reguler dan Large untuk Kategori Minuman**

- Status: Tidak dikerjakan.

**O2 – Promo Happy Hour**

- Status: Tidak dikerjakan.

**O3 – Penyesuaian Stok karena Bahan Rusak atau Opname**

- Status: Tidak dikerjakan.

**O4 – Laporan Jam Ramai**

- **Klaim: Ya**

**O5 – Reset Password melalui Email**

- Status: Tidak dikerjakan.

## 9. Belum Selesai / Keterbatasan

### 1. Pembatalan Pesanan
mengembalikan stok memakai resep yang berlaku saat pembatalan. Jika Manajer mengubah resep di antara pesanan dibuat dan dibatalkan, jumlah yang dikembalikan bisa berbeda dari yang dipotong. Perbaikan yang lebih tepat adalah menyimpan pemakaian bahan per pesanan.

### Fitur opsional yang tidak dikerjakan: O1, O2, O3, dan O5.



## 9. Belum selesai / keterbatasan

- **APK Android dan REST API tidak dikerjakan.** Akibatnya butir 12, 13, dan 14 tidak terpenuhi, dan folder `/apk` kosong. Aturan layanan pesanan untuk pelanggan (satu pesanan Baru pada satu waktu, nomor meja 1 sampai 10) sudah ada di `PesananService`, tetapi belum bisa dipakai karena tidak ada antarmuka pelanggan dan waktu yang mepet.
- **Pembatalan pesanan** mengembalikan stok memakai resep **saat pembatalan**. Kalau Manajer mengubah resep di antara pesanan dibuat dan dibatalkan, jumlah yang dikembalikan bisa berbeda dari yang dulu dipotong. Perbaikan yang lebih tepat adalah menyimpan pemakaian bahan per pesanan.
- **Sinkron harga Supplier** berjalan lewat tombol, bukan otomatis di latar belakang.

## 10. Referensi dan Bantuan

**Alat dan sumber yang dipakai**

- **Claude (asisten AI dari Anthropic)** sebagai pembimbing dan pemeriksa kode.
- Dokumentasi resmi Laravel dan Tailwind CSS.

**Untuk bagian apa dan apa yang saya kerjakan**

- **Mulai dari saya sendiri:** migrasi dan seeder awal saya tulis sendiri lebih dulu. Ketika data CSV dari klien tersedia, saya memperbaiki migrasi dan seeder itu agar sesuai (satuan dasar, kolom kode, dan aturan data).
- **Dengan bimbingan Claude:** Claude dipakai untuk menganalisis kode yang sudah saya tulis dan menemukan bug, menyarankan rancangan serta menyusun daftar pengujian. Langkah-langkah yang diberikan saya jalankan, saya uji, dan saya perbaiki ketika ada kesalahan.
- File `AGENTS.md` dan `CLAUDE.md` di akar repositori adalah berkas pedoman bawaan alat Laravel, bukan kode aplikasi.

- **Aplikasi Android dan REST API:** saya belum pernah memakai Ionic dan Capacitor. Claude membantu menjelaskan langkah pemasangan (Node, Android Studio, Capacitor), serta membantu mencari penyebab masalah koneksi (firewall dan pengaturan HTTP di Android).