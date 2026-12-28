# Uji WhatsApp untuk booking OfficeSpace

Laravel meminta satu pesan saat booking dibuat dan satu lagi saat admin menyetujui pembayaran lewat **Approve**. Keduanya menggunakan penyedia yang sama. Aplikasi tidak mengirim SMS atau mencoba penyedia kedua jika terjadi kegagalan.

## Siapkan Laravel

Jalankan Laragon dan database proyek. Jika WhatsApp sudah berfungsi dengan Fonnte, pertahankan nilai FONNTE_TOKEN di .env lokal. Tanpa WHATSAPP_PROVIDER aplikasi tetap memilih Fonnte.

Untuk mencoba Twilio seperti di video, aktifkan [WhatsApp Sandbox](https://www.twilio.com/docs/whatsapp/sandbox) dan gabungkan nomor penerima melalui kode join atau QR di konsol Twilio. Isi variabel berikut di .env lokal dengan nilai dari akun sendiri.

~~~dotenv
WHATSAPP_PROVIDER=twilio
TWILIO_ACCOUNT_SID=
TWILIO_AUTH_TOKEN=
TWILIO_WHATSAPP_FROM=
~~~

Gunakan nomor pengirim Sandbox dengan tanda + dan kode negara, tanpa awalan whatsapp. Nomor ini berbeda dari nomor penerima yang dimasukkan di Postman. Pesan teks bebas memerlukan jendela layanan 24 jam sejak pesan terakhir dari penerima. Kirim pesan dari nomor penerima ke Sandbox untuk membuka jendela baru. Gabung ulang jika sesi Sandbox kedaluwarsa.

Jangan memasukkan token ke Postman, frontend, atau GitHub. Setelah mengubah konfigurasi jalankan perintah ini dari folder proyek.

~~~powershell
php artisan config:clear
~~~

## Jalankan Postman

1. Impor [OfficeSpace.postman_collection.json](OfficeSpace.postman_collection.json) dan buka koleksi **OfficeSpace Booking API • WhatsApp**.
2. Di **Variables** isi nilai lokal **phone_number** dengan nomor WhatsApp milik sendiri tanpa spasi. Gunakan format 08…, 628…, atau +628…. Simpan. Alamat bawaan **base_url** adalah http://projekbeckend.test tanpa /admin dan /api.
3. Kirim **List offices**. Lihat nama dan ID pilihan di hasil tes. Koleksi memilih kantor pertama dengan is_open bernilai true dan is_full_booked bernilai false. Untuk menggantinya, isi **office_space_id** dengan ID lain yang tersedia setelah langkah ini. Jika kosong, periksa data **Office Spaces** di Filament.
4. Kirim **Create booking** satu kali. Tanggal mulai otomatis besok kecuali **started_at** diisi dalam format YYYY-MM-DD. Respons 201 berarti transaksi sudah tersimpan. Postman menyimpan **booking_trx_id** untuk pengecekan.
5. Kirim **Check booking** untuk melihat transaksi. Setelah pembayaran benar-benar diterima, buka [Booking Transactions](http://projekbeckend.test/admin/booking-transactions) dan klik **Approve** pada kode yang sama. Konfirmasi untuk menandai lunas dan meminta WhatsApp kedua.
6. Ulangi **Check booking** saja. Nilai **is_paid** menjadi 1 atau true. Untuk mengecek transaksi lama, isi kode dan nomor pemesan secara manual tanpa membuat booking lagi.

## Baca hasilnya

| Hasil | Arti dan tindakan |
| --- | --- |
| 201 dan accepted | Penyedia menerima permintaan WhatsApp. Periksa ponsel penerima atau dasbor penyedia untuk memastikan pesan sampai. |
| 201 dan not_configured | Booking sudah ada. Periksa pilihan penyedia dan kredensial di .env. |
| 201 dan failed | Booking sudah ada. Cek koneksi, dasbor penyedia, nomor, dan sesi Sandbox bila memakai Twilio. |
| 422 pada Create booking | Periksa errors dalam respons. Jalankan List offices lagi jika kantor tidak tersedia. |
| 404 pada Check booking | Cocokkan kode transaksi dan nomor pemesan. |
| Permintaan dilewati | Periksa Postman Console dan isi variabel yang belum lengkap. |

Tes WhatsApp di Postman hanya lulus saat penyedia menerima permintaan. **Jangan mengulangi Create booking untuk mengirim ulang pesan.** Setiap pemanggilan yang berhasil menyimpan transaksi baru.

Untuk menguji integrasi tanpa mengirim WhatsApp, jalankan pengujian Laravel berikut dengan database SQLite pengujian bawaan proyek dan konfigurasi yang tidak di-cache.

~~~powershell
php artisan test --filter=BookingWhatsAppTest
~~~
