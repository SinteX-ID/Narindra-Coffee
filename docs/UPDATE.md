# Panduan Update Aplikasi

Update tidak boleh menimpa data. Selalu simpan backup database dan `.env` sebelum mengganti kode.

## 1. Persiapan

1. Buka **Admin → Backup Database**, klik **Jalankan backup sekarang**, lalu unduh file `.sql.gz` terbaru. Simpan salinan di luar folder aplikasi.
2. Simpan salinan `.env` dan isi `storage/app/public/` (logo, gambar produk) ke lokasi aman.
3. Catat versi saat ini di **Admin → Status Sistem**.
4. Jadwalkan update di luar jam ramai. Aplikasi tidak memakai queue worker, jadi tidak perlu menjeda worker.

## 2. Update dengan SSH

```bash
cd ~/narindra
php artisan down --render="errors::503" || true

# Simpan file yang tidak ikut di arsip
cp .env ~/backup/.env.sebelum-update
cp -a storage/app/public ~/backup/public-uploads.sebelum-update

# Ekstrak rilis baru ke direktori sementara, lalu salin kode
mkdir -p ~/narindra-baru
cd ~/narindra-baru
unzip -q ~/release-v1.0.1.zip

# Salin file aplikasi ke direktori aktif (tidak menyentuh storage/app/public)
rsync -a --exclude 'storage/app/public/' --exclude '.env' ~/narindra-baru/ ~/narindra/

# Kembalikan .env bila tidak ingin memakai .env bawaan rilis
cp ~/backup/.env.sebelum-update ~/narindra/.env

cd ~/narindra
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan storage:link || true
php artisan optimize
php artisan up
```

Bila `rsync` tidak tersedia, ekstrak ZIP langsung ke direktori aktif setelah memastikan `.env`, `storage/app/`, dan `storage/app/public/` tidak tertimpa. Arsip rilis sudah tidak menyertakan `.env`, backup, upload, dan log.

## 3. Update tanpa SSH

1. Unduh dan simpan backup database lewat **Admin → Backup Database**.
2. Unduh salinan `.env` dan folder `storage/app/public` lewat File Manager.
3. Upload `release-v1.0.1.zip`, ekstrak ke folder sementara.
4. Salin isi folder tersebut ke direktori aplikasi, kecuali `.env`, `storage/app/public`, dan `storage/app/backups`.
5. Lewat File Manager, ubah `.env` bila perlu dan kosongkan cache dengan menghapus isi `bootstrap/cache/` kecuali `.gitignore`.
6. Buka `https://domainanda/owner`; Laravel akan memakai kode baru. Bila halaman error, periksa `storage/logs/laravel.log` lewat File Manager.

Tanpa SSH, perintah `migrate` dan `optimize` tidak bisa dijalankan langsung. Karena itu, sebelum upload, minta penyedia hosting menjalankan:

```bash
php artisan migrate --force
php artisan optimize
```

Atau siapkan cron sementara yang memanggil `php artisan schedule:run` dan tambahkan perintah sekali pakai ke scheduler sesuai prosedur hosting.

## 4. Verifikasi setelah update

- Login sebagai admin, buka **Admin → Status Sistem**; versi aplikasi harus berubah.
- Buka **Admin → Backup Database**, jalankan backup pasca-update.
- Buat order uji dari `/kasir`, bayar tunai, lalu cek antrean `/barista`.
- Buka `/manifest.webmanifest`; nama toko masih mengikuti pengaturan.
- Cek halaman 404/403 dan pastikan tidak ada stack trace.
- Cek cron tetap aktif: backup baru harus muncul pada jam 02.00 WIB berikutnya.

## 5. Rollback

Bila update gagal:

1. Aktifkan mode maintenance.
2. Kembalikan kode dari arsip rilis lama.
3. Kembalikan `.env` lama.
4. Impor backup database pra-update sesuai [RESTORE.md](RESTORE.md).
5. Jalankan `php artisan optimize:clear` lalu `php artisan optimize`.
6. Nonaktifkan mode maintenance dan verifikasi alur kasir.

Jangan menghapus backup sampai rollback dinyatakan berhasil.
