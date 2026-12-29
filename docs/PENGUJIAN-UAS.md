# FirstOffice · hasil uji ulang 30 Desember 2026

Pengujian ini berdiri sendiri. Excel UTS/UAS sebelumnya tetap utuh. Basis audit adalah [backend b68bc32](https://github.com/SaifilMubarok/projekbeckend/commit/b68bc32f283475ee89ef0a867a5df31a2f6a8799). Lihat [kontrak API dan integrasi](UAS.md).

## Ringkasan eksekusi

| Pengujian | Cakupan | Hasil teramati |
| --- | --- | --- |
| PHPUnit sebelum perubahan | SQLite terpisah | 29 tes lulus, 529 pemeriksaan |
| PHPUnit 11.5.57 sesudah perubahan | PHP 8.4.29, Laravel 12.70.2, Filament 5.11.0, Sanctum 4.3.3 | 38 tes lulus, 687 pemeriksaan, 0 gagal dan 0 berisiko |
| Newman 6.2.3, kunci opsional | HTTP ke server Laravel lokal dengan SQLite uji | 37 request, 59 pemeriksaan lulus, 0 gagal |
| Newman 6.2.3, kunci wajib | Salinan SQLite lain, kunci uji sementara | 37 request, 59 pemeriksaan lulus, 0 gagal |
| Newman dengan SQLite baru dan seeder Solo | Server lokal php artisan serve, kunci opsional | 37 request, 59 pemeriksaan lulus, 0 gagal |
| MySQL Community Server 8.4.13 | SQL migrasi yang dihasilkan Laravel, dijalankan langsung saat inisialisasi MySQL terisolasi | Role akun lama menjadi customer. Relasi transaksi ke kantor dan kota tetap terbaca. Nilai 899123 dan is_paid 1 tetap sama. |
| Filament dan WhatsApp | Pengujian Livewire dengan HTTP palsu | Login admin terpilih lulus. Login customer dan akses langsung ditolak. Pemesanan dan Approve memicu satu permintaan tiruan masing-masing. Klik persetujuan ganda tidak menambah pesan. |
| Laravel Pint | File PHP baru dan kode aplikasi yang diubah | Lulus |

**Batasnya.** Koneksi MySQL langsung melalui Unix socket ditolak oleh lingkungan eksekusi. Pengujian MySQL menjalankan SQL skema secara offline dengan data sintetis melalui init-file, memakai versi server 8.4.13 untuk kompilasi SQL Laravel. Pengujian HTTP dan PHPUnit memakai SQLite. Belum ada uji HTTP ke MySQL Laragon, uji browser React, pembayaran nyata, atau verifikasi pengiriman ke perangkat WhatsApp. Pada percobaan awal, bootstrap PHPUnit satu proses memicu peringatan pengelola error. Migrasi uji kemudian dipindahkan ke proses terpisah dan seluruh tes diulang tanpa peringatan tersebut.

Tidak ada perubahan pada database pengguna, file lingkungan, Excel, atau frontend. Dua putaran HTTP pertama memakai 33 kantor dan 11 kota pada salinan database uji yang dibuat sebelum migrasi role. Satu dari dua akun uji lama dipilih melalui perintah terminal. Setelah masing-masing dari dua putaran tersebut, akun yang tidak dipilih dan akun baru tetap customer, tidak ada token aktif, 33 kantor lama tetap aktif dan jumlah booking tetap nol. Transaksi yang diperlukan untuk pengujian booking dan relasi hanya dibuat dalam tes terisolasi dengan layanan pesan palsu.

## TC-04 dan TC-14

| Skenario | Ekspektasi baru | Hasil |
| --- | --- | --- |
| TC-04 POST /api/offices tanpa token | 401 | 401 |
| TC-04 token customer | 403 | 403 |
| TC-04 admin, JSON kosong | 422 | 422 |
| TC-04 admin, input lengkap | 201 | 201, ID baru terbaca |
| Metode yang betul-betul tidak tersedia, GET /api/booking-transaction | 405 | 405 |
| TC-14 GET /api/offices/31, data ada | 200 dengan ID dan nama | 200, 31, Solo Laweyan Studio |
| Pembanding GET /api/office/solo-laweyan-studio | ID dan nama sama | 200, 31, Solo Laweyan Studio |
| ID yang tidak ada atau sudah dihapus lunak | 404 | 404 |

TC-04 sebelumnya mengharapkan 405. Rute POST sudah terdaftar melalui apiResource, namun `store()` belum ada sehingga terjadi 500. Sekarang POST menjadi operasi resmi untuk admin. Jika mode kunci aktif, admin juga wajib membawa X-API-Key yang benar. Uji kunci hilang dan salah termasuk dalam PHPUnit.

Pada TC-14, parameter `{office}` sebelumnya berbeda dari argumen `$officeSpace` di controller. Sekarang parameter internal `{officeSpace}` cocok dan dibatasi ke angka. URL klien tidak berubah. Nilai 31 hanya ada pada fixture ini. Pemeriksaan langsung terhadap 31 dan slug dilakukan terpisah dari 37 request. Koleksi memakai ID dari hasil create agar dapat diulang pada database kosong yang sudah diisi data Solo.

## Menjalankan ulang dengan aman

Jalankan dari folder backend dengan PHP CLI, ekstensi PDO SQLite dan dependensi pengembangan Composer. Bootstrap berikut mengalokasikan file SQLite sementara, menjalankan migrasi biasa dan menggunakan transaksi per tes. Konfigurasi proses mengisolasi pengujian dari file lingkungan proyek.

```powershell
php vendor/bin/phpunit --bootstrap tests/isolated.php --do-not-cache-result --fail-on-risky
```

Untuk Postman, gunakan terminal PowerShell **baru** khusus tes. Pastikan tidak ada cache konfigurasi aktif. Variabel berikut hanya berlaku di proses terminal itu. Periksa bahwa koneksi yang dilaporkan adalah SQLite sebelum mengisi data contoh.

```powershell
cd C:\laragon\www\projekbeckend
$env:APP_ENV = "testing"
$env:APP_DEBUG = "false"
$env:DB_CONNECTION = "sqlite"
$env:DB_DATABASE = [System.IO.Path]::GetTempFileName()
$env:APP_CONFIG_CACHE = "$($env:DB_DATABASE).config.php"
$env:DB_URL = "null"
$env:SESSION_DRIVER = "array"
$env:CACHE_STORE = "array"
$env:QUEUE_CONNECTION = "sync"
$env:WHATSAPP_PROVIDER = "disabled"
$env:API_KEY_REQUIRED = "false"
$env:APP_URL = "http://127.0.0.1:8011"
php artisan about --only=drivers
```

Hentikan proses jika koneksi berbeda. Lanjutkan dengan perintah di bawah pada terminal tes yang sama.

```powershell
php artisan migrate
php artisan db:seed --class=SoloOfficeSpaceSeeder
php artisan make:filament-user
php artisan firstoffice:admin
php artisan serve --host=127.0.0.1 --port=8011 --no-reload
```

Masukkan email dan kata sandi khusus pengujian saat membuat akun, lalu pilih email tersebut melalui perintah admin. Seeder menyiapkan data Solo dan gambar contoh untuk koleksi. Untuk uji dengan X-API-Key, gunakan database uji baru atau buat kunci di panel uji. Jika memakai panel, ubah `$env:SESSION_DRIVER = "file"` pada terminal tes sebelum memulai server agar login bertahan. Jalankan server uji dengan API_KEY_REQUIRED bernilai true dan masukkan kunci uji di environment lokal Postman. Hentikan server dengan Ctrl+C lalu tutup terminal uji sebelum kembali ke proyek Laragon.

1. Impor [FirstOffice-UAS.postman_collection.json](../postman/FirstOffice-UAS.postman_collection.json).
2. Buat environment Postman khusus tes. Isi nilai lokal `admin_email` dan `admin_password` dengan akun uji. Tambahkan `office_api_key` hanya jika kunci diwajibkan. Jangan membagikan nilai atau hasil ekspor yang berisi token.
3. Periksa `base_url` koleksi. Bawaan memakai `http://127.0.0.1:8011`. Set `confirm_test_database` ke `yes` hanya setelah server dipastikan terpisah.
4. Pilih **Run collection**, jalankan semua request sesuai urutan, satu iterasi. Jangan menjalankan setiap langkah secara terpisah karena token dan ID uji disimpan dalam variabel yang hanya berlaku selama putaran tersebut.
5. Periksa Test Results. Kode 401, 403, 404, 405 dan 422 pada kasus negatif termasuk lulus bila sesuai dengan skenario. Koleksi membuat satu customer dan menghapus lunak kota serta kantor yang dibuatnya sendiri. Request booking sengaja kosong. Untuk alur sukses dan approval gunakan PHPUnit yang memalsukan gateway.

## Rincian HTTP

Putaran ketiga dengan seeder Solo menghasilkan status yang sama di seluruh baris. Total tiga putaran adalah 111 request dan 177 pemeriksaan. Keempat pemeriksaan HTTP manual untuk ID 31 dan slug pada dua mode kunci dicatat terpisah.

| No. | Skenario | Harapan | Kunci opsional | Kunci wajib | Hasil |
| --- | --- | --- | --- | --- | --- |
| 01 | Daftar kota | 200 | 200 | 200 | PASS |
| 02 | Daftar kantor | 200 | 200 | 200 | PASS |
| 03 | Detail kantor lama melalui slug | 200 | 200 | 200 | PASS |
| 04 | Detail kota lama melalui slug | 200 | 200 | 200 | PASS |
| 05 | Tanpa token | 401 | 401 | 401 | PASS |
| 06 | TC-04 tanpa token | 401 | 401 | 401 | PASS |
| 07 | Metode yang tidak didukung | 405 | 405 | 405 | PASS |
| 08 | Tolak role admin | 422 | 422 | 422 | PASS |
| 09 | Registrasi | 201 | 201 | 201 | PASS |
| 10 | Email terdaftar | 422 | 422 | 422 | PASS |
| 11 | Kata sandi salah | 401 | 401 | 401 | PASS |
| 12 | Login customer | 200 | 200 | 200 | PASS |
| 13 | Profil customer | 200 | 200 | 200 | PASS |
| 14 | TC-04 akses customer | 403 | 403 | 403 | PASS |
| 15 | Customer tidak dapat membuat kota | 403 | 403 | 403 | PASS |
| 16 | Logout customer | 200 | 200 | 200 | PASS |
| 17 | Token customer dicabut | 401 | 401 | 401 | PASS |
| 18 | Login admin | 200 | 200 | 200 | PASS |
| 19 | Profil admin | 200 | 200 | 200 | PASS |
| 20 | TC-04 admin tanpa data | 422 | 422 | 422 | PASS |
| 21 | Buat kota | 201 | 201 | 201 | PASS |
| 22 | Detail kota berdasarkan ID | 200 | 200 | 200 | PASS |
| 23 | Ubah kota | 200 | 200 | 200 | PASS |
| 24 | TC-04 admin dengan data lengkap | 201 | 201 | 201 | PASS |
| 25 | TC-14 ID kantor dari hasil pembuatan | 200 | 200 | 200 | PASS |
| 26 | Ubah kantor | 200 | 200 | 200 | PASS |
| 27 | Periksa pembaruan lewat slug | 200 | 200 | 200 | PASS |
| 28 | Rating di luar batas | 422 | 422 | 422 | PASS |
| 29 | Tolak penghapusan kota yang memiliki kantor | 422 | 422 | 422 | PASS |
| 30 | Hapus lunak kantor uji | 200 | 200 | 200 | PASS |
| 31 | TC-14 kantor terhapus | 404 | 404 | 404 | PASS |
| 32 | Hapus lunak kota uji | 200 | 200 | 200 | PASS |
| 33 | Kota terhapus | 404 | 404 | 404 | PASS |
| 34 | Booking kosong ditolak | 422 | 422 | 422 | PASS |
| 35 | Kode booking wajib | 422 | 422 | 422 | PASS |
| 36 | Logout admin | 200 | 200 | 200 | PASS |
| 37 | Token admin dicabut | 401 | 401 | 401 | PASS |
