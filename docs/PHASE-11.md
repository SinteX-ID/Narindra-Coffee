# Phase 11 — Backup dan Deployment ke Shared Hosting

## Ringkasan

Phase 11 menyiapkan aplikasi agar bisa dipasang dan dipelihara oleh siapa pun di shared hosting tanpa Node, queue worker, Redis, atau WebSocket. Fokusnya: backup database + retensi, halaman admin untuk backup/status, wizard pemasangan white-label, fallback upload aman, dan dokumentasi deployment/restore/update.

## Yang dikerjakan

| Area | Hasil |
| --- | --- |
| Backup | `php artisan backup:database` menghasilkan `.sql.gz` di `storage/app/backups`. Memakai `mysqldump` bila tersedia, fallback dump PDO bila tidak. Retensi 14 harian + 8 mingguan. |
| Scheduler | `backup:database` dijadwalkan harian 02.00 Asia/Jakarta lewat `schedule:run` (cron tiap menit). |
| Admin Backup | Daftar backup, jalankan manual, unduh (admin only), peringatan jika backup terakhir > 36 jam. Folder backup tidak bisa diakses publik. |
| Status sistem | Halaman admin berisi versi aplikasi, versi PHP, koneksi database, ruang disk, backup terakhir, dan syarat sistem. |
| Installer | `/install` memeriksa syarat, menulis `.env` + `APP_KEY`, migrasi, membuat admin pertama, mengisi pengaturan toko, dan opsional memuat menu contoh. Terkunci (404) setelah selesai via file penanda **dan** cek database. |
| White-label | Nama/alamat/telepon/logo toko diisi wizard. Seeder default diubah dari nama klien menjadi `Kedai Kopi` karena melanggar aturan white-label. |
| Storage fallback | Helper `upload_url()` memakai `/uploads/{path}` bila symlink `public/storage` tidak tersedia. Route hanya melayani gambar dalam disk `public` dan menolak path traversal. |
| HTTPS & .htaccess | Paksa HTTPS di hosting, tolak file `.sql/.gz/.zip/.log/.ini` di document root. Localhost tetap HTTP. |
| Rilis | `scripts/build-release.sh` menjalankan `composer install --no-dev`, `npm ci`, `npm run build`, lalu membuat `release-vX.Y.Z.zip` tanpa `.git`, `node_modules`, `tests`, `.env`, backup, log, dan cache. `zip` ditambahkan ke Dockerfile. |
| Dokumentasi | `docs/DEPLOY.md`, `docs/RESTORE.md`, `docs/UPDATE.md`, dan laporan ini. README diperbarui. |

## Perbaikan bug dari phase sebelumnya

- `database/seeders/SettingSeeder.php`: nilai `store_name` default diubah dari `Narindra Coffee` menjadi `Kedai Kopi`. Alasan: AGENTS.md melarang nama klien tertanam di kode; wizard Phase 11 sudah mengambil nama toko dari input pengguna, tetapi seeder masih menyimpan nama klien saat `db:seed` dijalankan manual.

## Uji otomatis

Perintah:

```bash
docker compose exec -T app ./vendor/bin/pint --dirty
docker compose exec -T app php artisan test
docker compose exec -T node node node_modules/vite/bin/vite.js build
docker compose exec -T app php artisan optimize
docker compose exec -T app php artisan optimize:clear
```

Hasil:

- Pint: **PASS**, 23 file.
- Pest: **123 passed / 826 assertions** (sebelumnya 113 / 760).
- Vite build: **PASS**.
- `php artisan optimize`: **PASS**, lalu dibersihkan dengan `optimize:clear`.

Tambahan test:

- `BackupTest`: dump gzip berisi struktur + data, retensi, deteksi backup basi, otorisasi admin, unduh backup, status sistem.
- `InstallerTest`: wizard lengkap, kunci file penanda, cek database, validasi, fallback upload aman.
- `RoleRouteMatrixTest`: matrix diperluas menjadi **52 route × 5 kondisi** (empat role + tamu), termasuk route backup dan status sistem.

## Uji manual / Docker yang sudah dijalankan

1. Backup MariaDB lokal:

   ```bash
   docker compose exec -T app php artisan backup:database
   # Backup dibuat: backup-2026-11-22_171612-pqjcq0.sql.gz
   ```

2. Restore ke database sementara `narindra_restore_test` menggunakan `docker compose cp` + `gunzip | mariadb`. Hasil: `users = 4`, `products = 9`, sama dengan sumber. Database sementara dan file salinan dihapus setelah uji.

3. Skrip rilis dijalankan di container dengan flag uji `SKIP_COMPOSER=1 SKIP_ASSET_BUILD=1`. Arsip `release-v0.0.1-test.zip` berisi `.env.example`, `artisan`, `public/build/manifest.json`, dan tidak berisi `.env`, `tests/`, `.git/`, `node_modules/`, atau file `.sql.gz`. Arsip uji dihapus setelah pemeriksaan.

4. `bash -n scripts/build-release.sh`: **PASS**.

## Cara uji manual di hosting

1. Ikuti [DEPLOY.md](DEPLOY.md) sampai wizard selesai.
2. Buka `/install` lagi — harus 404.
3. Masuk sebagai admin, buka **Admin → Backup Database**, jalankan backup manual, lalu unduh file `.sql.gz`.
4. Buka **Admin → Status Sistem** — versi PHP, database, disk, dan backup terakhir harus tampil.
5. Pastikan cron terpasang; besok pukul 02.00 WIB harus muncul backup baru.
6. Coba akses `/storage/app/backups/...` dan `/uploads/../.env` — keduanya harus 404.
7. Hapus symlink `public/storage` bila ada, unggah logo baru, dan pastikan gambar tetap tampil lewat `/uploads/...`.
8. Ikuti daftar verifikasi di `DEPLOY.md` untuk alur kasir, barista, owner, manifest, dan header keamanan.

## Asumsi

- Hosting mengizinkan document root diubah ke `public/`. Jika tidak, prosedur alternatif `public_html` sudah dijelaskan di `DEPLOY.md`.
- `mysqldump` opsional. Container Docker tidak memilikinya, sehingga uji memakai fallback PDO; di hosting disarankan mengaktifkannya untuk dump yang lebih cepat.
- Cron panel hosting bisa memanggil `artisan schedule:run`. Tanpa cron, backup manual tetap tersedia tetapi peringatan 36 jam akan terus muncul.
- Perintah `zip` tersedia di mesin build (sudah ditambahkan ke Dockerfile untuk build lewat container).
- Installer hanya menawarkan MySQL/MariaDB di UI. Opsi `sqlite` ada untuk pengujian otomatis.

## Belum dikerjakan

- Tidak ada notifikasi email/Slack bila backup gagal atau basi (tidak diminta phase ini).
- Tidak ada upload backup ke storage eksternal/offsite; backup disimpan privat di aplikasi dan bisa diunduh admin.
- Tidak ada enkripsi isi file `.sql.gz` selain kompresi standar.
- Tidak ada pengujian pada panel shared hosting nyata; verifikasi dilakukan di Docker dan lewat test otomatis.
- Phase 12 (QA, UAT, dan dokumentasi final) belum dikerjakan.

## Status

Phase 11 selesai dan siap ditag `phase-11`. Tidak ada remote push/PR yang dibuat.
