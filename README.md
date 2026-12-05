# Portal Karier PT Putra Kusuma Agung

Portal karier berbasis Laravel 12 untuk melihat posisi, membuat profil kandidat, menyimpan CV PDF secara privat, dan mengirim lamaran. Tampilan menggunakan CSS dan JavaScript tanpa proses build frontend tambahan.

> **Penting:** sembilan posisi awal disusun dari poster rekrutmen yang diberikan. Poster tidak mencantumkan gaji atau batas lamaran, sehingga kedua informasi tersebut dibiarkan kosong. Konfirmasi kembali masa berlaku dan kriteria usia/gender yang tercantum sebelum publikasi.

## Fitur

- Halaman lowongan publik dengan pencarian, filter divisi, detail, dan posisi terkait.
- Sembilan posisi dari poster rekrutmen awal: enam posisi farmasi, Staff Administrasi & Finance, Operator Sprayman, dan Operator Sample Maker Finishing. Poster ditampilkan pada kartu dan halaman detail lowongan.
- HRD dapat memilih poster pada formulir lowongan; aset visual tersimpan di `public/images/jobs/`.
- Registrasi, login, dashboard kandidat, dan status lamaran.
- Profil kandidat/CV dengan unggah PDF privat (maksimal 5 MB), pratinjau PDF di browser, dan unduh hanya oleh pemilik akun.
- Form biodata kandidat mencakup identitas, pendidikan formal, tiga riwayat kerja, kontak keluarga darurat, serta unggahan KTP, ijazah, sertifikat, dan berkas lain. HRD dapat melihat/mencetak PDF atau gambar melalui browser, dan mengunduh berkas kandidat.
- Kandidat dan HRD dapat mengatur posisi fokus foto dengan kontrol geser dan pratinjau langsung.
- NIK, alamat rinci, data lahir, gender, dan kontak keluarga darurat dienkripsi di database; dokumen disimpan di disk privat dan hanya dapat diakses pemilik akun atau HRD berwenang.
- Pencegahan lamaran ganda pada posisi yang sama.
- Dashboard HRD dengan kontrol akses berbasis peran dan halaman terpisah untuk ringkasan, lowongan, lamaran, inbox, akun kandidat, serta data karyawan.
- HRD dapat mengalihkan kandidat yang telah menyetujui pemrosesan data menjadi karyawan dengan jabatan dan tanggal kerja/kontrak. Karyawan memperoleh halaman privat untuk arsip absensi dan kontrak; HRD mengunggah serta memperbarui dokumen, sedangkan karyawan dapat mengirim permintaan koreksi absensi.
- Arsip PDF dapat dipratinjau dan dicetak dari browser; Excel/Word diunduh untuk dibuka dengan aplikasi yang sesuai (tidak ada konversi dokumen eksternal).
- CRUD akun kandidat dengan detail profil, foto dan CV privat, persyaratan lowongan, serta riwayat lamaran. Akun dapat dinonaktifkan atau diaktifkan kembali tanpa menghapus riwayat.
- Percakapan HRD-kandidat per lamaran dengan pembatasan pengiriman pesan, serta widget FAQ otomatis berbasis aturan lokal tanpa API eksternal.
- Tinjauan lamaran, pengelolaan status, unduhan CV privat, dan tautan email/WhatsApp untuk HRD.
- Email pemberitahuan lamaran baru ke alamat HRD dan email status seleksi kepada kandidat.
- Pembatasan lima percobaan login gagal per kombinasi alamat email/IP serta dua puluh percobaan per IP dalam satu menit, rotasi sesi setelah login, dan validasi kata sandi minimal 12 karakter dengan kombinasi huruf besar/kecil, angka, dan simbol.
- Verifikasi Cloudflare Turnstile wajib pada registrasi dan login; token CAPTCHA diverifikasi di server dan hostname harus cocok dengan host aplikasi.
- Rekomendasi posisi dihitung secara lokal dari kecocokan keahlian, disimpan pada database, dan ditampilkan kembali pada dashboard kandidat. Hasilnya adalah petunjuk, bukan keputusan otomatis rekrutmen.
- Banner full-bleed memakai foto perusahaan yang dikoreksi perspektif, dilengkapi globe SVG yang berputar melalui CSS serta tata letak responsif yang menghormati pengaturan reduced motion.

## Menjalankan Laravel di XAMPP

PHP 8.2 atau lebih baru dan Composer diperlukan. Pastikan modul **Apache** dan **MySQL** aktif di XAMPP.

```powershell
cd C:\xampp\htdocs\PKAWEBS
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
```

Buat database kosong bernama `pka_careers` di phpMyAdmin (`http://localhost/phpmyadmin`) atau jalankan perintah `CREATE DATABASE pka_careers CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` di MariaDB. Konfigurasi development XAMPP pada `.env.example` memakai host `127.0.0.1`, port `3306`, dan akun lokal XAMPP `root` tanpa kata sandi; sesuaikan dengan kredensial lokal Anda.

```powershell
php artisan migrate --seed
```

Buka `http://localhost/PKAWEBS/public/` melalui Apache XAMPP. CSS dan JavaScript tersedia di `public/`; Node.js, Vite, dan Python tidak diperlukan. `php artisan serve` dapat dipakai untuk pengembangan terpisah dari Apache.

## Pengujian

```powershell
php artisan test
```

Workflow GitHub Actions `.github/workflows/tests.yml` menjalankan suite Laravel pada push dan pull request.

Jangan gunakan CV atau data kandidat sungguhan pada lingkungan demonstrasi. Konfigurasikan HTTPS, email, penyimpanan, dan kebijakan retensi data sebelum penggunaan produksi.

Saat memperbarui aplikasi di Railway, pastikan `APP_KEY` yang sudah digunakan tetap sama dan jalankan `php artisan migrate --force` setelah deployment. Migrasi enkripsi biodata kandidat lama akan mengenkripsi kolom sensitif yang masih tersimpan sebagai teks biasa; buat backup database terlebih dahulu dan jangan mengganti `APP_KEY` setelahnya.

Jika migrasi melaporkan data terenkripsi tidak dapat dibuka (`The MAC is invalid`), hentikan percobaan migrasi berulang. Pulihkan `APP_KEY` lama dari riwayat/backup Railway atau tambahkan key lama ke `APP_PREVIOUS_KEYS` (pisahkan beberapa key dengan koma), tanpa membagikan key atau mengganti `APP_KEY` saat ini. Redeploy agar konfigurasi terbaru dimuat, lalu jalankan `php artisan config:clear` dan `php artisan migrate --force`. Data yang sudah terenkripsi tidak dapat dipulihkan tanpa key yang cocok; jangan menghapus atau mengenkripsi ulang nilainya sebagai teks biasa.

Untuk mengaktifkan CAPTCHA, buat widget **Cloudflare Turnstile** untuk hostname aplikasi, lalu isi `TURNSTILE_SITE_KEY` dan `TURNSTILE_SECRET_KEY` pada `.env`. Setelah mengubah konfigurasi, jalankan `php artisan config:clear`. Kedua nilai wajib tersedia; tanpa secret key, login dan registrasi ditolak.

Pemulihan kata sandi tersedia melalui tautan **Lupa kata sandi** pada halaman login. Verifikasi email dikirim saat registrasi dan dapat dikirim ulang dari halaman `/email/verify`. Kedua fitur memerlukan konfigurasi email nyata agar tautan diterima pengguna.

## Admin HRD dan email

Setelah migrasi, buat akun admin tanpa kredensial bawaan menggunakan perintah interaktif:

```powershell
php artisan hrd:create-admin
```

Masukkan nama, email `putrakusumaagung@gmail.com` (atau email admin lain), dan kata sandi unik yang kuat. Perintah menolak email yang sudah terdaftar dan tidak menyimpan kata sandi awal di source code. Jangan membagikan akun admin kepada kandidat.

Notifikasi aplikasi diarahkan ke `HRD_EMAIL` (default `putrakusumaagung@gmail.com`). Untuk pengiriman email sebenarnya, isi `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS` dengan kredensial SMTP yang sah pada `.env`, lalu jalankan `php artisan config:clear`. Nilai bawaan `MAIL_MAILER=log` hanya mencatat email ke log dan bukan mengirimkannya.

Admin HRD dapat membuka **Dashboard HRD** untuk mengelola lowongan, melihat lamaran, mengunduh CV, mengubah status (termasuk sedang diproses dan diterima), serta mengirim pesan melalui chat portal. Tombol email membuka aplikasi email dan tombol WhatsApp membuka percakapan WhatsApp kandidat jika nomor telepon tersedia; pengiriman WhatsApp otomatis memerlukan integrasi WhatsApp Business API yang dikonfigurasi terpisah.

## Privasi dan data kandidat

Portal meminta persetujuan eksplisit beserta versi pemberitahuan privasi saat kandidat menyimpan profil/dokumen atau mengirim lamaran. Waktu dan versi persetujuan disimpan pada profil kandidat. Data profil dan dokumen kandidat lama tanpa catatan persetujuan tidak ditampilkan atau dapat diunduh HRD sampai kandidat menyetujui dan mengirim ulang datanya. HRD dapat memperbarui biodata dan mengganti/menghapus berkas pada detail kandidat; akses dan perubahan berkas dicatat pada log aplikasi.

Pemberitahuan privasi tersedia di `/privacy-notice` dan merujuk UU No. 27 Tahun 2022. Teks tersebut merupakan draf operasional dan perlu ditinjau penasihat hukum serta disesuaikan dengan praktik, kontak pengendali, dasar pemrosesan, dan jadwal retensi perusahaan. Penghapusan/anonimisasi setelah masa retensi merupakan tanggung jawab proses operasional; aplikasi belum menjalankan penghapusan otomatis.

Setelah deploy versi ini ke Railway, set `APP_URL=https://pka-webs-production.up.railway.app`, `APP_ENV=production`, `APP_DEBUG=false`, dan `DB_CONNECTION=pgsql`. Tambahkan `DATABASE_URL` sebagai **Reference Variable** dari service PostgreSQL Railway. Laravel membaca `DATABASE_URL` langsung untuk koneksi PostgreSQL. Jalankan `php artisan railway:doctor` dari terminal service untuk memeriksa konfigurasi; perintah ini hanya membaca konfigurasi/status migrasi dan tidak mengubah variabel atau database. Buat backup terlebih dahulu lalu jalankan `php artisan migrate --force` secara manual agar tabel karyawan, arsip, permintaan koreksi, dan pengaturan fokus foto dibuat. Jangan memakai `migrate:fresh` atau menghapus database. Jangan mengganti `APP_KEY` yang sedang digunakan karena dapat membuat biodata terenkripsi lama tidak terbaca.

Unggahan kandidat dan karyawan memakai `PRIVATE_FILESYSTEM_DISK` (default `local`). Untuk menyimpannya melintasi redeploy, pasang Railway Volume di `storage/app/private` dan pastikan service mempunyai akses tulis; atau konfigurasi `PRIVATE_FILESYSTEM_DISK=s3` beserta kredensial bucket privat. Pemeriksa `railway:doctor` memberi peringatan jika disk lokal tidak berada di bawah path volume Railway.

Form profil menerima foto JPG/PNG/WebP hingga 3 MB, CV PDF hingga 5 MB, dan setiap dokumen pendukung PDF/JPG/PNG/WebP hingga 5 MB. Arsip karyawan menerima PDF, XLS/XLSX/CSV, atau DOC/DOCX hingga 20 MB per dokumen. Atur batas runtime PHP `upload_max_filesize` minimal `20M`, `post_max_size` minimal `32M`, serta batas request web server (misalnya `client_max_body_size`) minimal `32M`; satu kiriman profil dapat menyertakan beberapa berkas sekaligus. Pastikan juga storage privat dapat ditulis dan tetap tersedia setelah redeploy.

## Layanan matcher Python

Laravel menggunakan algoritma lokal sebagai fallback. Untuk mengaktifkan FastAPI matcher, jalankan `python -m uvicorn services.matcher.main:app --host 127.0.0.1 --port 8000`, lalu set `MATCHER_URL=http://127.0.0.1:8000` pada `.env` dan jalankan `php artisan config:clear`. Jika layanan tidak tersedia atau tidak merespons, Laravel otomatis memakai pencocokan keahlian lokal.
