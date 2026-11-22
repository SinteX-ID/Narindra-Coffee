# Panduan Restore Database

## Lokasi backup

Backup dibuat oleh perintah:

```bash
php artisan backup:database
```

File disimpan di `storage/app/backups/` dengan format `backup-YYYY-MM-DD_HHmmss-xxxxxx.sql.gz`. Folder ini tidak termasuk document root dan tidak bisa diakses lewat URL. Admin dapat mengunduh file lewat **Admin → Backup Database → Unduh**.

Strategi dump:

1. Jika koneksi memakai MySQL/MariaDB dan `mysqldump` tersedia, perintah itu dipakai dengan `--single-transaction`, `--quick`, `--routines`, `--triggers`, dan `--no-tablespaces`.
2. Jika tidak tersedia, aplikasi memakai dump PDO murni: struktur tabel + `INSERT` untuk semua baris, dikompres dengan `gzencode`. Keduanya menghasilkan file `.sql.gz` yang bisa diimpor lewat phpMyAdmin atau `mariadb`.

Retensi otomatis: 14 backup harian terakhir dan 8 backup mingguan. Penghapusan terjadi setiap kali backup dijalankan, termasuk backup manual.

## Restore di shared hosting lewat SSH

Ganti nama file dan kredensial sesuai hosting.

```bash
cd ~/narindra
LATEST=$(ls -t storage/app/backups/*.sql.gz | head -1)
gunzip -c "$LATEST" > /tmp/narindra-restore.sql

mysql -h localhost -u db_user -p db_name < /tmp/narindra-restore.sql

rm -f /tmp/narindra-restore.sql
php artisan optimize:clear
php artisan migrate --force
```

Bila database akan dibuat ulang:

```bash
mysql -h localhost -u db_user -p -e \
  "CREATE DATABASE db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

Untuk hosting tanpa SSH:

1. Unduh backup dari halaman Admin → Backup Database.
2. Ekstrak `.gz` menjadi `.sql`.
3. Buka phpMyAdmin → database target → **Import** → pilih file `.sql` → jalankan.
4. Buka `https://domainanda/owner` dan pastikan data kembali.

Setelah restore, verifikasi jumlah user, produk, order, dan pengaturan toko. Bila restore dipakai untukrollback versi aplikasi, kembalikan juga kode/`.env` dari rilis lama sesuai [UPDATE.md](UPDATE.md).

## Uji restore sekali di Docker

Perintah berikut sudah dijalankan saat Phase 11. Backup dibuat dari database Docker `narindra`, lalu diimpor ke database sementara `narindra_restore_test`.

```bash
# 1. Buat backup dari database lokal
docker compose exec -T app php artisan backup:database

# 2. Salin file backup ke container database
docker compose cp app:/var/www/storage/app/backups/backup-YYYY-MM-DD_HHmmss-xxxxxx.sql.gz ./backup-test.sql.gz
docker compose cp ./backup-test.sql.gz db:/tmp/backup-test.sql.gz

# 3. Buat database sementara dan impor
docker compose exec -T db mariadb -uroot -prootsecret -e "DROP DATABASE IF EXISTS narindra_restore_test"
docker compose exec -T db mariadb -uroot -prootsecret -e "CREATE DATABASE narindra_restore_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
docker compose exec -T db sh -c 'gunzip -c /tmp/backup-test.sql.gz | mariadb -uroot -prootsecret narindra_restore_test'

# 4. Verifikasi
docker compose exec -T db mariadb -uroot -prootsecret -N -e \
  "SELECT COUNT(*) FROM narindra_restore_test.users; SELECT COUNT(*) FROM narindra_restore_test.products;"

# 5. Bersihkan
docker compose exec -T db mariadb -uroot -prootsecret -e "DROP DATABASE narindra_restore_test"
docker compose exec -T db rm -f /tmp/backup-test.sql.gz
rm -f ./backup-test.sql.gz
```

Hasil uji: impor berhasil, tabel `users` berisi 4 akun seed dan `products` berisi 9 produk, sama seperti database sumber. Database sementara dan file hasil salinan sudah dihapus.

## Pemeriksaan setelah restore

- /kasir bisa membuka shift dan membuat order uji.
- /barista menerima order setelah pembayaran.
- /owner menampilkan rekap sesuai tanggal bisnis.
- Admin → Status Sistem menunjukkan koneksi database `[✓] Terhubung`.
- Admin → Backup Database menunjukkan backup terakhir dalam batas 36 jam setelah backup baru dibuat.
