# Changelog

Semua perubahan penting dicatat di sini. Format mengikuti [Keep a Changelog](https://keepachangelog.com/id/1.1.0/) dan proyek memakai [Semantic Versioning](https://semver.org/lang/id/).

## [1.0.0] - 2026-11-22

Rilis pertama siap untuk UAT dan pemasangan klien. Fokus versi ini adalah alur kasir–barista–owner–admin yang lengkap, backup/restore, deployment shared hosting, dan dokumentasi pengguna.

### Added

- Autentikasi peran (`kasir`, `barista`, `owner`, `admin`), pembatasan percobaan login, dan audit log.
- Shift kasir: buka shift dengan modal, transaksi hanya saat shift aktif, dan tutup shift dengan hitungan pecahan serta catatan selisih wajib.
- Pembuatan order dengan snapshot item, harga dihitung ulang di server, dine-in/takeaway, catatan item, dan idempotensi `client_token`.
- Pembayaran tunai dengan kembalian server, QRIS dan transfer dengan referensi, nomor order harian dengan row lock, dan struk dengan cetak ulang.
- Riwayat order dengan filter, pembatalan order menunggu bayar oleh kasir, pembatalan order lunas oleh owner/admin dengan alasan wajib.
- Antrean barista via polling AJAX 3–5 detik, status Antre → Proses → Selesai, timer keterlambatan, notifikasi suara, dan kartu pembatalan.
- Rekap owner: omzet, transaksi, rata-rata, per metode bayar, produk/kategori terlaris, rekap shift, detail order, dan ekspor CSV aman untuk Excel.
- Admin: kategori, produk, harga, status habis, pengguna, pengaturan toko/branding, backup database, status sistem, dan audit log.
- Backup `.sql.gz` otomatis harian via cron dengan retensi 14 harian + 8 mingguan, backup manual, dan unduhan admin.
- Wizard `/install` white-label untuk koneksi database, admin pertama, identitas toko, dan menu contoh; terkunci setelah selesai.
- Manifest PWA dinamis, fallback upload aman, header keamanan, HTTPS/.htaccess, dan skrip `scripts/build-release.sh`.
- Seeder demo dua hari (`DemoSeeder`) untuk latihan dan verifikasi rekap.
- Dokumentasi: `DEPLOY.md`, `RESTORE.md`, `UPDATE.md`, `QA-CHECKLIST.md`, panduan per peran, panduan internet mati, panduan onboarding klien, dan laporan akhir `PHASE-12.md`.
- Test otomatis alur penuh, pembatalan, otorisasi lintas peran, kecocokan angka rekap, dan seed data demo.

### Changed

- Nama toko default seeder memakai `Kedai Kopi`, bukan nama klien, untuk memenuhi aturan white-label.
- Disk `local` memakai `serve => false`; file privat tidak bisa diakses lewat web.
- Session cookie memakai `secure=true` secara default; HSTS aktif hanya di lingkungan produksi.

### Fixed

- Middleware installer memanggil service secara eksplisit agar pengecekan berjalan sebelum dependency injection middleware.
- Installer membuat file SQLite kosong sebelum reconnect saat pengujian otomatis.
- Formatter `.env` mengizinkan `+` dan `=` sehingga `APP_KEY=base64:` tidak ter-quote salah.
- Password uji `AuthTest` disesuaikan dengan kebijakan minimal 8 karakter.

### Security

- Validasi Form Request, CSRF, Blade escape, mass assignment dijaga, dan prioritas middleware role sebelum binding model.
- Upload dibatasi oleh ekstensi, MIME, dan `getimagesize()`; nama file memakai UUID.
- Route backup, status sistem, dan audit hanya dapat diakses owner/admin sesuai perannya.

## [0.1.0] - 2026-11-22 (internal)

Tag internal `phase-10` dan `phase-11` sebelum rilis `v1.0.0`.
