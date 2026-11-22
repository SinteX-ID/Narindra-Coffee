# Panduan Deployment Shared Hosting

Panduan ini ditujukan untuk orang yang memasang aplikasi di shared hosting baru, termasuk klien baru. Tidak ada nama klien yang perlu diubah di kode; semua identitas toko diisi lewat wizard `/install`.

## 1. Prasyarat hosting

| Kebutuhan | Minimal | Catatan |
| --- | --- | --- |
| PHP | 8.3 | Composer memakai `platform.php = 8.3.0` |
| Database | MySQL 8 atau MariaDB 10.6+ | Satu database khusus aplikasi |
| Ekstensi PHP | `pdo_mysql`, `openssl`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `zlib`, `gd` | `gd` dipakai resize logo/gambar produk |
| Web server | Apache + `mod_rewrite` | `.htaccess` pada `public/` sudah disiapkan |
| Cron | tersedia | Dipakai untuk `schedule:run` |
| Node | tidak perlu | Aset frontend sudah di-build sebelum upload |

Opsional: akses SSH dan `mysqldump`. Tanpa `mysqldump`, backup memakai dump PDO murni. Tanpa SSH, tetap bisa upload ZIP dan memakai File Manager, tetapi pembuatan cron serta pemeriksaan perizinan lebih mudah lewat SSH.

## 2. Struktur direktori yang aman

Document root domain **harus** menunjuk ke folder `public/`, bukan ke root proyek.

```text
/home/username/
├── narindra/                 <- kode aplikasi, TIDAK bisa diakses web
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── public/               <- document root domain
│   │   ├── .htaccess
│   │   ├── index.php
│   │   └── build/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   │   ├── app/
│   │   │   ├── backups/      <- file .sql.gz, privat
│   │   │   ├── private/      <- disk local, privat
│   │   │   └── public/       <- upload publik
│   │   └── logs/
│   ├── vendor/
│   ├── artisan
│   └── composer.json
└── backups-luar-app/         <- opsional, salinan backup di luar root aplikasi
```

Jika panel hosting hanya menyediakan `public_html`, upload seluruh aplikasi ke `/home/username/narindra`, lalu ubah document root ke `/home/username/narindra/public`. Jika tidak bisa mengubah document root, pindahkan isi `public/` ke `public_html/` dan sesuaikan `$basePath` di `public_html/index.php`; opsi ini kurang disarankan karena file aplikasi mudah terekspos.

File sensitif yang tidak boleh masuk document root: `.env`, `composer.json`, `composer.lock`, `storage/`, `database/`, `app/`, `config/`, `routes/`, `tests/`, dan file `.sql.gz`.

## 3. Membuat arsip rilis

Di komputer lokal (atau WSL/Git Bash pada Windows):

```bash
bash scripts/build-release.sh v1.0.0
```

Skrip akan:

1. menjalankan `composer install --no-dev --optimize-autoloader`;
2. menjalankan `npm ci` dan `npm run build` lewat container `node` bila Docker Compose terdeteksi;
3. membuat `release-v1.0.0.zip` berisi kode aplikasi, `vendor/`, `public/build/`, `.env.example`, dan dokumentasi;
4. mengecualikan `.git/`, `node_modules/`, `tests/`, `.env`, file `.sql.gz`, log, cache, dan file Docker.

Alternatif bila sudah berada di container aplikasi dan aset sudah di-build:

```bash
docker compose exec -T app bash scripts/build-release.sh v1.0.0
```

Flag `SKIP_COMPOSER=1` dan `SKIP_ASSET_BUILD=1` hanya untuk pengujian skrip; jangan dipakai untuk rilis produksi.

## 4. Upload dan ekstrak

### Dengan SSH

```bash
# Di komputer lokal
scp release-v1.0.0.zip username@host:~/
```

```bash
# Di server
mkdir -p ~/narindra
cd ~/narindra
unzip -q ~/release-v1.0.0.zip
```

### Tanpa SSH

1. Upload `release-v1.0.0.zip` lewat File Manager ke `/home/username/`.
2. Ekstrak ke `/home/username/narindra/`.
3. Pastikan isi `public/` (berisi `index.php` dan `.htaccess`) menjadi document root, atau disalin ke `public_html/` bila tidak bisa mengubah document root.

## 5. Perizinan

Lewat SSH:

```bash
cd ~/narindra
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
chmod -R 775 storage bootstrap/cache
chmod 600 .env 2>/dev/null || true
```

Ubah owner ke user web server bila diperlukan, misalnya `chown -R username:username .`. Hindari `777`.

## 6. Pemasangan lewat wizard

1. Buat database kosong di panel hosting (`utf8mb4`, collation `utf8mb4_unicode_ci`).
2. Buka `https://domainanda/install`.
3. Wizard akan memeriksa versi PHP, ekstensi, dan direktori yang bisa ditulis.
4. Isi koneksi database, nama/alamat/telepon toko, logo opsional, dan akun admin pertama.
5. Centang **Muat menu contoh** bila ingin kategori dan produk awal.
6. Setelah selesai, wizard menulis `.env`, kunci aplikasi, file penanda `storage/app/installed`, migrasi, akun admin, dan pengaturan toko.

Halaman `/install` akan mengembalikan **404** setelah pemasangan selesai. Kunci ini memakai dua pemeriksaan: file penanda dan keberadaan akun di database.

Bila instalasi gagal di tengah jalan, perbaiki penyebabnya lalu hapus `storage/app/installed` hanya jika file penanda sudah terbentuk. Jangan menghapus file penanda pada aplikasi yang sudah dipakai.

## 7. Storage dan symlink

Coba:

```bash
cd ~/narindra
php artisan storage:link
```

Jika panel hosting melarang symlink, jangan khawatir. Helper `upload_url()` otomatis memakai route aman `/uploads/{path}` saat `public/storage` tidak ada. Route ini hanya melayani file gambar di dalam `storage/app/public`, menolak `..`, backslash, dan ekstensi di luar daftar putih.

## 8. Cron dan backup

Tambahkan satu cron di panel hosting (setiap menit):

```cron
* * * * * /usr/bin/php /home/username/narindra/artisan schedule:run >> /dev/null 2>&1
```

Ganti path PHP sesuai hosting. Scheduler menjalankan `backup:database` setiap hari pukul **02.00 WIB**. Backup tersimpan di `storage/app/backups/` dengan nama `backup-YYYY-MM-DD_HHmmss-xxxxxx.sql.gz` dan tidak bisa diunduh publik. Halaman **Admin → Backup Database** menyediakan daftar, jalankan manual, unduh, dan peringatan bila backup terakhir lebih dari 36 jam.

 detail pemulihan ada di [RESTORE.md](RESTORE.md).

## 9. HTTPS dan keamanan

- Pasang sertifikat SSL di panel hosting.
- `public/.htaccess` sudah memaksa HTTPS untuk host selain `localhost`/`127.0.0.1` dan menolak file `.sql`, `.gz`, `.zip`, `.log`, `.ini` di document root.
- `.env` berada di luar document root dan dipasang dengan mode `600`.
- Cookie sesi memakai `secure=true`, `httpOnly`, dan `SameSite=lax`.
- Tidak perlu queue worker, Redis, WebSocket, atau proses background lain.

## 10. Optimasi dan verifikasi

```bash
cd ~/narindra
php artisan optimize
php artisan migrate --force
```

`optimize` mengaktifkan cache config/route/view. Jalankan `php artisan optimize:clear` hanya saat mengubah kode atau melakukan debug.

Daftar pemeriksaan:

- `/login` tampil dan bisa masuk dengan akun admin dari wizard.
- `/kasir`, `/barista`, `/owner`, `/admin` dapat diakses sesuai role.
- `/install` mengembalikan 404.
- `/manifest.webmanifest` menampilkan `store_name` dari pengaturan.
- Admin → Backup Database bisa membuat dan mengunduh backup.
- Admin → Status Sistem menampilkan versi PHP, koneksi database, disk, dan backup terakhir.
- Curl/header browser menunjukkan `X-Content-Type-Options: nosniff` dan HSTS saat HTTPS produksi.
- Tidak ada scroll horizontal di 360 px, 768 px, dan 1194 px.

## 11. Pembaruan

Lihat [UPDATE.md](UPDATE.md). Simpan backup sebelum dan sesudah update.
