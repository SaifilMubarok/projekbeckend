# OfficeSpace API di Postman

Jalankan Laragon dan database proyek. Untuk mencoba katalog tanpa membuat transaksi, cukup jalankan empat request GET di bawah ini.

## Mulai

1. Impor [koleksi OfficeSpace](OfficeSpace.postman_collection.json) dan [environment OfficeSpace Local](OfficeSpace.local.postman_environment.json) ke Postman.
2. Pilih **OfficeSpace Local**. Nilai **base_url** sudah diisi dengan http://projekbeckend.test. Jika menggunakan server lain, ubah di sini saja. Hindari akhiran /admin. Koleksi menambahkan /api satu kali dan mengatur header JSON untuk semua request.
3. Biarkan **office_api_key** kosong selama pemeriksaan kunci belum diaktifkan. Jika sudah aktif, isi nilai lokalnya dengan kunci dari Filament.
4. Jalankan request berikut secara berurutan. Untuk booking, isi **phone_number** di tab **Variables** milik koleksi dengan nomor WhatsApp sendiri tanpa spasi, misalnya dalam format 08…, 628…, atau +628….

| Request | Fungsi |
| --- | --- |
| GET List cities | Menyimpan city_slug dari data kota. |
| GET City details | Mengambil detail kota dan daftar kantor berdasarkan city_slug. |
| GET List offices | Menyimpan office_slug dan office_space_id kantor pertama yang buka dan belum penuh. |
| GET Office details | Memeriksa detail kantor, foto, dan fasilitas berdasarkan office_slug. |
| POST Create booking | Membuat transaksi baru dan menyimpan booking_trx_id. Tanggal mulai otomatis besok jika started_at kosong. |
| POST Check booking | Mengecek status dengan kode transaksi dan nomor yang sama tanpa mengirim pesan. |

Untuk memilih kantor lain, ganti **office_space_id** dan **office_slug** di Variables setelah List offices. Gunakan format YYYY-MM-DD untuk tanggal pilihan sendiri.

Kirim **Create booking** hanya satu kali per transaksi. Sesudah pembayaran diterima, pilih **Approve** di [Booking Transactions](http://projekbeckend.test/admin/booking-transactions) pada kode yang sama. Ulangi **Check booking** dan pastikan nilai **is_paid** menjadi 1 atau true. Untuk memeriksa transaksi lama, cukup isi kode dan nomor pemesan lalu kirim **Check booking**.

## Aktifkan pemeriksaan API key bila diperlukan

Pengaturan awal API_KEY_REQUIRED=false mempertahankan akses katalog dan booking tanpa kunci. Jika diaktifkan, semua klien yang memanggil rute ini harus mengirim header X-API-Key. Klien yang belum siap akan menerima 401. Login Filament dan autentikasi Sanctum untuk /api/user tetap terpisah.

1. Buka [API Keys](http://projekbeckend.test/admin/api-keys) di Filament, buat entri baru, lalu isi nama seperti Postman lokal.
2. **Salin kunci yang dibuat otomatis sebelum menyimpan.** Laravel menyimpan hash kunci baru. Kunci lama yang sudah tersimpan sebagai teks biasa tetap berfungsi sampai diganti. Edit nama dengan kolom kunci kosong untuk mempertahankannya. Masukkan kunci baru untuk mengganti yang lama. Menghapus entri menonaktifkan kunci, sedangkan memulihkannya mengaktifkan kunci itu lagi.
3. Tempel kunci ke nilai lokal **office_api_key** di environment **OfficeSpace Local**. Pastikan base_url mengarah ke server yang benar. Jangan bagikan atau commit hasil ekspor yang berisi kunci.
4. Setelah semua klien siap, atur baris berikut di .env Laravel.

~~~dotenv
API_KEY_REQUIRED=true
~~~

5. Jalankan perintah berikut dari folder proyek dan coba **List cities**. Kunci aktif menghasilkan 200. Kunci salah atau kosong menghasilkan 401.

~~~powershell
php artisan config:clear
~~~

Gunakan HTTPS di luar lingkungan lokal. Kunci rahasia hanya untuk klien tepercaya seperti server atau Postman lokal. [Variabel VITE_ dapat dibaca di browser](https://vite.dev/guide/env-and-mode#env-variables). Jika frontend publik membutuhkan kunci, teruskan permintaan melalui server yang menyimpan kunci. Jangan menyimpan kunci rahasia di bundel React.

## Pengaturan WhatsApp

Laravel meminta satu pesan saat booking dibuat dan satu lagi saat admin menyetujui pembayaran lewat **Approve**. Keduanya menggunakan penyedia yang sama. Aplikasi tidak mengirim SMS atau mencoba penyedia kedua jika terjadi kegagalan.

Jika WhatsApp sudah berfungsi dengan Fonnte, pertahankan nilai FONNTE_TOKEN di .env lokal. Tanpa WHATSAPP_PROVIDER aplikasi tetap memilih Fonnte.

Untuk mencoba Twilio seperti di video, aktifkan [WhatsApp Sandbox](https://www.twilio.com/docs/whatsapp/sandbox) dan gabungkan nomor penerima melalui kode join atau QR di konsol Twilio. Isi variabel berikut di .env lokal dengan nilai dari akun sendiri.

~~~dotenv
WHATSAPP_PROVIDER=twilio
TWILIO_ACCOUNT_SID=
TWILIO_AUTH_TOKEN=
TWILIO_WHATSAPP_FROM=
~~~

Gunakan nomor pengirim Sandbox dengan tanda + dan kode negara, tanpa awalan whatsapp. Nomor ini berbeda dari nomor penerima yang dimasukkan di Postman. Pesan teks bebas memerlukan jendela layanan 24 jam sejak pesan terakhir dari penerima. Kirim pesan dari nomor penerima ke Sandbox untuk membuka jendela baru. Gabung ulang jika sesi Sandbox kedaluwarsa.

Jangan memasukkan token Fonnte atau Twilio ke Postman, frontend, atau GitHub. Setelah mengubah konfigurasi jalankan perintah ini dari folder proyek.

~~~powershell
php artisan config:clear
~~~

## Baca hasilnya

| Hasil | Arti dan tindakan |
| --- | --- |
| 401 | Pastikan environment yang aktif memakai kunci dan base_url yang sesuai. |
| 201 dan accepted | Penyedia menerima permintaan WhatsApp. Periksa ponsel penerima atau dasbor penyedia untuk memastikan pesan sampai. |
| 201 dan not_configured | Booking sudah ada. Periksa pilihan penyedia dan kredensial di .env. |
| 201 dan failed | Booking sudah ada. Cek koneksi, dasbor penyedia, nomor, dan sesi Sandbox bila memakai Twilio. |
| 422 pada Create booking | Periksa errors dalam respons. Jalankan List offices lagi jika kantor tidak tersedia. |
| 404 pada Check booking | Cocokkan kode transaksi dan nomor pemesan. |
| Permintaan dilewati | Periksa Postman Console dan isi variabel yang belum lengkap. |

Tes WhatsApp di Postman hanya lulus saat penyedia menerima permintaan. **Jangan mengulangi Create booking untuk mengirim ulang pesan.** Setiap pemanggilan yang berhasil menyimpan transaksi baru.

Untuk menguji integrasi tanpa mengirim WhatsApp, jalankan pengujian Laravel berikut dengan database SQLite pengujian bawaan proyek dan konfigurasi yang tidak di-cache.

~~~powershell
php artisan test
~~~
