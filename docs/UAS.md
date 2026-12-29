# FirstOffice · integrasi backend UAS

[Hasil uji ulang](PENGUJIAN-UAS.md) · [Koleksi Postman UAS](../postman/FirstOffice-UAS.postman_collection.json) · [Koleksi katalog dan booking lama](../postman/README.md)

## Memasang pembaruan di Laragon

Gunakan folder backend. Buat cadangan database sebelum migrasi. Periksa perubahan lokal, khususnya aturan pembayaran yang mungkin hanya ada di komputer kelompok.

```powershell
cd C:\laragon\www\projekbeckend
git status --short
git diff HEAD -- app/Http/Controllers/Api/BookingTransactionController.php
git pull --ff-only origin main
php artisan config:clear
php artisan route:clear
php artisan migrate:status
```

Jika Git melaporkan konflik atau menolak pembaruan, simpan perubahan lokal dahulu dan bandingkan kedua versi. Hindari menimpa kode booking lokal. Pada clone tanpa folder vendor, jalankan `composer install` terlebih dahulu. Dependensi tidak berubah.

Periksa koneksi MySQL lokal dan daftar migrasi. Pada proyek yang sudah lengkap sampai migrasi rating, satu-satunya migrasi baru adalah `2026_12_30_000000_add_role_to_users_table.php`. Jika ada kolom role hasil modifikasi manual, periksa skemanya terlebih dahulu. Saat pengguna lain tidak sedang memakai panel, jalankan kedua perintah pembaruan lalu cek rutenya.

```powershell
php artisan migrate --path=database/migrations/2026_12_30_000000_add_role_to_users_table.php
php artisan firstoffice:admin
php artisan route:list --path=api/
```

**Pemilihan admin wajib sesudah migrasi.** Database sebelumnya tidak punya penanda admin. Kolom baru memberi nilai `customer` kepada akun lama dan baru. Selama belum dipilih, akun lama tidak bisa membuka panel. Masukkan email persis milik admin lama di terminal, periksa kembali emailnya, lalu konfirmasi. Ulangi untuk setiap admin yang sah. Perintah tidak membuat akun, tidak mengganti kata sandi, dan mencabut token API lama milik akun yang baru dinaikkan haknya. Akun lain tidak berubah. Jangan mengangkat akun pelanggan atau akun contoh seeder. Pada instalasi kosong, jalankan migrasi biasa, buat akun dengan `php artisan make:filament-user`, lalu pilih dengan perintah yang sama.

Masuk kembali di [panel admin](http://projekbeckend.test/admin). Pastikan daftar kantor, foto, rating, kota dan transaksi tetap muncul. Untuk akses publik ke gambar, pertahankan tautan penyimpanan yang sudah ada. Jalankan `php artisan storage:link` hanya bila tautannya belum ada. Tidak perlu mengisi ulang data proyek lama.

## Audit dan kesesuaian

| Ketentuan | Temuan awal | Hasil backend |
| --- | --- | --- |
| Login, register dan role | Login Filament memakai sesi web. Sanctum, tabel token dan GET user sudah ada. Belum ada penerbitan token, registrasi publik atau pembeda admin. | Pelanggan mendaftar, login, membaca profil, logout. Admin yang dipilih memiliki akses panel dan penulisan katalog. |
| Database MySQL | Sudah ada users, cities, office_spaces, office_space_photos, office_space_benefits, api_keys, personal_access_tokens dan booking_transactions. | Skema lama dipertahankan. Satu kolom baru di users. |
| CRUD antara klien dan server | Rute resource sudah terdaftar, kedua controller hanya memiliki index dan show. Parameter detail kantor tidak cocok. | REST untuk dua master, diuji melalui HTTP. Panel dan API memakai model yang sama. UI React untuk CRUD masih menjadi tugas frontend bila wajib didemokan. |
| Validasi dan status | Booking sudah memeriksa kontak, tanggal dan ketersediaan. POST offices bisa memanggil method yang belum ada. | Pemeriksaan token, admin, isi permintaan, gambar, relasi, dan ID ditambah. |
| Postman | Tersedia koleksi katalog dan booking. | Tambahan 37 request UAS dengan pemeriksaan respons dan laporan uji ulang tersendiri. |

### Relasi dan batas cakupan

- `cities.id → office_spaces.city_id` menunjukkan kota dari tiap kantor.
- `office_spaces.id → office_space_photos.office_space_id` dan `office_spaces.id → office_space_benefits.office_space_id` menyimpan galeri dan fasilitas.
- `office_spaces.id → booking_transactions.office_space_id` menghubungkan sewa dengan kantor. Booking menyimpan nama, nomor telepon, kode, nilai dan status sendiri. Satu kantor dapat mempunyai banyak booking.
- `users` memiliki token melalui relasi polimorfik Sanctum. Booking tamu tetap berjalan dengan kode dan nomor telepon. Kolom `user_id` tidak ditambahkan pada transaksi.
- Jika rubrik menghitung kota, kantor dan fasilitas/foto sebagai tiga master terkait, tabel tersedia. Jika dosen menuntut tiga master **mandiri**, masing-masing dengan CRUD REST sendiri, atau relasi langsung akun ke transaksi, ketentuan tersebut masih perlu dikonfirmasi. Foto dan fasilitas adalah data anak kantor yang dikelola lewat Filament. Dua master mendapat CRUD REST dalam perubahan ini.

## Kontrak HTTP untuk React dan Postman

Base URL lokal `http://projekbeckend.test/api`. Pada tabel berikut semua path sudah mencakup `/api`. Set `Accept: application/json`. Untuk JSON, gunakan `Content-Type: application/json`. Pada multipart, biarkan klien mengatur boundary.

| Method | Path | Akses | Hasil normal |
| --- | --- | --- | --- |
| POST | `/api/register` | Publik | 201, user customer |
| POST | `/api/login` | Publik | 200, user dan token |
| GET | `/api/user` | Sanctum | 200, objek user langsung |
| POST | `/api/logout` | Bearer aktif | 200, token saat ini dicabut |
| GET | `/api/cities` | Katalog | 200, daftar kota |
| GET | `/api/cities/{id}` | Katalog | 200, kota beserta officeSpaces |
| GET | `/api/city/{slug}` | Katalog | 200, detail kota lama |
| POST | `/api/cities` | Admin | 201, kota baru |
| PUT, PATCH | `/api/cities/{id}` | Admin | 200, kota diperbarui |
| DELETE | `/api/cities/{id}` | Admin | 200, penghapusan lunak |
| GET | `/api/offices` | Katalog | 200, daftar kantor |
| GET | `/api/offices/{id}` | Katalog | 200, kantor valid |
| GET | `/api/office/{slug}` | Katalog | 200, detail kantor lama |
| POST | `/api/offices` | Admin | 201, kantor baru |
| PUT, PATCH | `/api/offices/{id}` | Admin | 200, kantor diperbarui |
| DELETE | `/api/offices/{id}` | Admin | 200, penghapusan lunak |
| POST | `/api/booking-transaction` | Tamu | 201, data dan whatsapp_status |
| POST | `/api/check-booking` | Tamu | 200, transaksi yang cocok |

Katalog dan booking tetap dapat dipakai tanpa login. Jika pemeriksaan kunci diaktifkan, sertakan `X-API-Key` yang aktif untuk semua rute katalog, termasuk penulisan, serta kedua rute booking. Empat endpoint akun berdiri sendiri. Admin harus mengirim `Authorization: Bearer {{admin_token}}`. Kunci API saja tidak memberi hak admin. Katalog mendukung `?page=1&per_page=12` dengan batas 50 jika memakai paginasi.

| Status | Arti dan tindakan |
| --- | --- |
| 200, 201 | Berhasil membaca, memperbarui, menghapus atau membuat data. |
| 401 | Periksa kredensial, masa berlaku token dan X-API-Key jika aktif. |
| 403 | Pengguna tidak berhak mengubah katalog atau memasuki panel. |
| 404 | ID atau slug tidak ada, sudah dihapus, atau kode dan telepon tidak cocok. |
| 405 | Method tidak didukung, misalnya GET pada booking-transaction. |
| 422 | Lihat `errors` per kolom. Termasuk pelanggaran relasi dan slug kota duplikat. |
| 429 | Batas registrasi 6 atau login 10 permintaan per menit pada klien yang sama. Tunggu sesuai Retry-After. |

## Contoh JSON

Nilai dalam kurung kurawal ganda adalah variabel lokal Postman. Angka dan email di bawah adalah ilustrasi. Respons panjang disingkat untuk memperlihatkan atribut yang digunakan.

### 1. Akun

POST `/api/register`

```json
{"name":"Rani Uji","email":"rani@example.test","password":"{{password_uji}}","password_confirmation":"{{password_uji}}"}
```

Respons 201

```json
{"user":{"id":8,"name":"Rani Uji","email":"rani@example.test","role":"customer"}}
```

Nama dan email wajib. Gunakan email unik, kata sandi minimal 8 karakter dan maksimal 72 byte, serta konfirmasi yang sama. Mengirim `role` atau `is_admin` saat registrasi menghasilkan 422.

POST `/api/login`

```json
{"email":"rani@example.test","password":"{{password_uji}}"}
```

Respons 200

```json
{"user":{"id":8,"name":"Rani Uji","email":"rani@example.test","role":"customer"},"token_type":"Bearer","token":"{{token_contoh}}","expires_at":"2026-12-30T12:00:00Z"}
```

Token login berlaku delapan jam. GET `/api/user` dan POST `/api/logout` tidak membutuhkan body. Respons profil mempertahankan bentuk lama.

```json
{"id":8,"name":"Rani Uji","email":"rani@example.test","role":"customer"}
```

Respons logout

```json
{"message":"Logout berhasil."}
```

### 2. Kota dan kantor

Untuk JSON, gunakan path gambar relatif yang sudah ada pada disk public. Untuk unggahan baru, gunakan form-data dengan file `photo` atau `thumbnail` berupa JPEG, PNG atau WebP hingga 5 MiB. Untuk pembaruan dengan file melalui PHP, kirim POST ke URL detail dengan field `_method=PATCH`. Isi boolean multipart dengan 1 atau 0. File yang sudah ada tetap disimpan, termasuk ketika dipakai bersama.

POST `/api/cities` dengan token admin

```json
{"name":"Kota Uji","photo":"cities/solo.jpg"}
```

Respons 201

```json
{"data":{"id":12,"name":"Kota Uji","slug":"kota-uji","photo":"cities/solo.jpg","officeSpaces_count":0,"officeSpaces":[]}}
```

POST `/api/offices` dengan ID kota dari respons sebelumnya

```json
{
  "name":"Studio Uji",
  "city_id":12,
  "thumbnail":"cities/solo.jpg",
  "address":"Jl. Slamet Riyadi, Surakarta",
  "about":"Ruang uji untuk tim",
  "price":1500000,
  "duration":30,
  "is_open":true,
  "is_full_booked":false,
  "is_popular":true,
  "rating":4.7
}
```

Respons 201

```json
{"data":{"id":34,"name":"Studio Uji","slug":"studio-uji","address":"Jl. Slamet Riyadi, Surakarta","city":{"id":12,"name":"Kota Uji"},"is_popular":true,"rating":4.7,"photos":[],"benefits":[]}}
```

Slug dihasilkan model dari nama. Gunakan ID untuk perubahan karena slug bisa berubah. Harga dan durasi wajib bilangan bulat positif. Alamat wajib, maksimal 255 karakter. Rating opsional antara 0 dan 5, maksimal satu angka desimal. Nilai null tetap didukung secara terpisah dari Popular. Dengan PUT atau PATCH, kolom yang tidak dikirim tetap dipertahankan. Kirim minimal satu kolom yang dikenali.

PATCH `/api/offices/34`

```json
{"rating":null,"is_popular":false}
```

DELETE `/api/offices/34` tanpa body, lalu hapus kota uji bila tidak dipakai. API menolak penghapusan kota dengan kantor aktif dan kantor dengan riwayat booking, termasuk booking yang sudah diarsipkan. Contoh berikut menunjukkan respons 422.

```json
{"message":"Kantor memiliki riwayat booking.","errors":{"office_space":["Kantor memiliki riwayat booking."]}}
```

### 3. Booking lama

Contoh format POST `/api/booking-transaction` di cabang GitHub yang diperiksa. Jangan menjalankan transaksi contoh pada database asli.

```json
{"name":"Rani Uji","phone_number":"{{nomor_uji}}","office_space_id":31,"started_at":"{{tanggal_besok}}"}
```

POST `/api/check-booking` memakai kode dari `data.booking_trx_id` dan nomor yang sama.

```json
{"booking_trx_id":"{{booking_trx_id}}","phone_number":"{{nomor_uji}}"}
```

**Perbedaan yang perlu diputuskan bersama sebelum memakai pembayaran nyata.** [Form React](https://github.com/Astarcount/reactfirstofficebwa/blob/main/src/pages/BookOffice.tsx) mengirim total dari [createBookingQuote](https://github.com/Astarcount/reactfirstofficebwa/blob/main/src/types/validationBooking.ts), yaitu harga dikurangi kode acak tiga digit. [Controller booking GitHub](../app/Http/Controllers/Api/BookingTransactionController.php) menyimpan harga penuh dari database. Screenshot Laragon menunjukkan validasi tambahan atas total. Aturan lokal itu tidak tersedia di main yang diaudit. Perubahan ini tidak menyunting controller booking, jumlah, persetujuan, kode transaksi, atau pengiriman WhatsApp. Pertahankan modifikasi lokal dan cocokkan versi tersebut sebelum melakukan transfer. Bila respons 201 berisi nominal berbeda, jangan membuat booking kedua.

## Pekerjaan integrasi React untuk anggota kelompok

1. Pertahankan klien di `src/api.ts`, URL API lama, dan halaman katalog tanpa kewajiban login. Gunakan satu awalan `/api`. Saat mengaktifkan X-API-Key privat di aplikasi publik, gunakan penerus permintaan pada server tepercaya agar kunci tidak dibundel ke browser.
2. Tambah form register tanpa pilihan role, lalu arahkan ke login. Gunakan token hasil login untuk permintaan terlindungi dan GET user untuk profil. Simpan token di memori, jangan cetak ke log atau commit ke Git. Sesi Filament tetap memakai halaman login tersendiri.
3. Tampilkan tombol pengelolaan hanya untuk `role === "admin"`. Jika demonstrasi mewajibkan CRUD melalui React, siapkan form, daftar, ubah, dan hapus untuk kedua master. Gunakan respons data terbaru untuk memperbarui tampilan dan tautan slug.
4. Tampilkan pesan validasi dari `errors[field]`. Pada 401 bedakan kesalahan kunci dan token. Pada 403 sembunyikan aksi admin. Untuk logout panggil POST logout lalu bersihkan token dan profil.
5. Pertahankan `address`, `thumbnail_url`, `photo_url`, `officeSpaces`, rating nullable, status popular, dan pengecekan booking memakai telepon. Tampilkan penanda lunas hanya untuk 1 atau true. Cocokkan nominal yang ditampilkan dengan respons sebelum instruksi transfer.

Frontend dan file lingkungan tidak diubah. Lihat [petunjuk pengujian terpisah](PENGUJIAN-UAS.md) untuk persiapan Postman tanpa memakai database Laragon asli.

## Daftar file perubahan

| File | Perubahan |
| --- | --- |
| [`README.md`](../README.md) | Diperbarui |
| [`app/Http/Controllers/Api/AuthController.php`](../app/Http/Controllers/Api/AuthController.php) | Baru |
| [`app/Http/Controllers/Api/CityController.php`](../app/Http/Controllers/Api/CityController.php) | Diperbarui |
| [`app/Http/Controllers/Api/OfficeSpaceController.php`](../app/Http/Controllers/Api/OfficeSpaceController.php) | Diperbarui |
| [`app/Http/Middleware/RequireAdmin.php`](../app/Http/Middleware/RequireAdmin.php) | Baru |
| [`app/Http/Requests/Api/CatalogRequest.php`](../app/Http/Requests/Api/CatalogRequest.php) | Baru |
| [`app/Http/Requests/Api/CityRequest.php`](../app/Http/Requests/Api/CityRequest.php) | Baru |
| [`app/Http/Requests/Api/OfficeSpaceRequest.php`](../app/Http/Requests/Api/OfficeSpaceRequest.php) | Baru |
| [`app/Models/User.php`](../app/Models/User.php) | Diperbarui |
| [`bootstrap/app.php`](../bootstrap/app.php) | Diperbarui |
| [`database/migrations/2026_12_30_000000_add_role_to_users_table.php`](../database/migrations/2026_12_30_000000_add_role_to_users_table.php) | Baru |
| [`docs/PENGUJIAN-UAS.md`](../docs/PENGUJIAN-UAS.md) | Baru |
| [`docs/UAS.md`](../docs/UAS.md) | Baru |
| [`postman/FirstOffice-UAS.postman_collection.json`](../postman/FirstOffice-UAS.postman_collection.json) | Baru |
| [`routes/api.php`](../routes/api.php) | Diperbarui |
| [`routes/console.php`](../routes/console.php) | Diperbarui |
| [`tests/Feature/ApiAuthenticationTest.php`](../tests/Feature/ApiAuthenticationTest.php) | Baru |
| [`tests/Feature/BookingWhatsAppTest.php`](../tests/Feature/BookingWhatsAppTest.php) | Diperbarui |
| [`tests/Feature/CatalogCrudTest.php`](../tests/Feature/CatalogCrudTest.php) | Baru |
| [`tests/Feature/OfficeApiKeyTest.php`](../tests/Feature/OfficeApiKeyTest.php) | Diperbarui |
| [`tests/Feature/OfficeSpaceAddressTest.php`](../tests/Feature/OfficeSpaceAddressTest.php) | Diperbarui |
| [`tests/Feature/OfficeSpacePopularityTest.php`](../tests/Feature/OfficeSpacePopularityTest.php) | Diperbarui |
| [`tests/isolated.php`](../tests/isolated.php) | Baru |
