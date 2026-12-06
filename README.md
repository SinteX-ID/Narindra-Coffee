# Narindra POS (Versi Hosting)

POS web untuk kedai kopi UMKM. Dipakai dari HP dan tablet lewat browser. Dibangun dengan Laravel 13, Blade + Alpine.js + Tailwind CSS, dan MySQL/MariaDB. Docker hanya dipakai untuk pengembangan lokal; server produksi tidak membutuhkan Node.

## Prasyarat lokal

- Docker Desktop dengan Compose v2 (backend WSL2 di Windows)
- Container Traefik dari folder `_proxy` harus berjalan (memegang port `80`)

PHP, Composer, dan Node **tidak perlu dipasang di host** — semuanya dijalankan lewat container.

## Menjalankan

```bash
# Pertama kali / setelah mengubah Dockerfile atau composer.json
docker compose up -d --build

# Harian
docker compose up -d
docker compose down
```

- Aplikasi: http://narindra.localhost
- phpMyAdmin: http://db.narindra.localhost (server `db`, user `narindra`, password `secret`, database `narindra`)

## Perintah umum

Semua perintah PHP/Composer dijalankan di container `app`; perintah Node di container `node`.

```bash
# Composer
docker compose exec app composer install
docker compose exec app composer require --dev pestphp/pest

# Artisan
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate:fresh --seed
docker compose exec app php artisan route:list

# NPM / Vite
docker compose exec node npm install
docker compose exec node npm run dev      # hot reload (opsional)
docker compose exec node npm run build    # menghasilkan public/build

# Test & formatting
docker compose exec app php artisan test
docker compose exec app ./vendor/bin/pest
docker compose exec app ./vendor/bin/pint
docker compose exec app ./vendor/bin/pint --test
```

Ringkasan: `start` = `docker compose up -d`, `stop` = `docker compose down`.

Pada Docker Desktop Windows, bind mount membuat boot Laravel tiap request lebih lama. Jalankan sekali setelah `up` untuk mengaktifkan cache config/route/view:

```bash
docker compose exec app php artisan optimize
```

Jalankan `docker compose exec app php artisan optimize:clear` setelah mengubah `.env`, route, atau file Blade.

Image lokal memakai `docker/php-opcache.ini` dengan `opcache.revalidate_freq=30` supaya tidak melakukan stat ribuan file lewat bind mount pada setiap request. Dampaknya: perubahan kode PHP baru terlihat maksimal 30 detik setelah disimpan, dan request pertama setelah container `app` direstart lebih lama saat OPcache dipanaskan.

## Konfigurasi

Salin `.env.example` menjadi `.env` bila belum ada, lalu sesuaikan. Nilai default sudah mengarah ke container Docker (`DB_HOST=db`). `APP_TIMEZONE=Asia/Jakarta` dan `APP_LOCALE=id`.

`composer.json` memakai `config.platform.php = 8.3.0` agar dependency yang terpasang tetap kompatibel dengan shared hosting target (PHP 8.3).

## Status

**v1.0.0** — rilis pertama siap untuk UAT dan pemasangan klien. Semua fase 0–12 selesai. Detail kecocokan user story, asumsi, dan rekomendasi Fase 2 ada di [docs/PHASE-12.md](docs/PHASE-12.md). Perubahan lengkap ada di [CHANGELOG.md](CHANGELOG.md).

## Deployment dan pemasangan

- [docs/DEPLOY.md](docs/DEPLOY.md) — pasang aplikasi di shared hosting dengan SSH atau tanpa SSH.
- [docs/RESTORE.md](docs/RESTORE.md) — restore database dari file `.sql.gz`, termasuk uji di Docker.
- [docs/UPDATE.md](docs/UPDATE.md) — update dan rollback rilis.
- [docs/PANDUAN-ONBOARDING-KLIEN.md](docs/PANDUAN-ONBOARDING-KLIEN.md) — checklist pemasangan untuk klien baru.
- [docs/PHASE-10.md](docs/PHASE-10.md), [docs/PHASE-11.md](docs/PHASE-11.md), [docs/PHASE-12.md](docs/PHASE-12.md) — laporan fase terakhir.

Buat arsip rilis dengan:

```bash
bash scripts/build-release.sh v1.0.0
```

Aset frontend di-build di lokal (`npm run build`) dan hasilnya ikut dikirim ke hosting. Server produksi tidak menjalankan Node.

## Data demo (lokal/UAT saja)

Untuk latihan dan verifikasi rekap dengan transaksi dua hari:

```bash
docker compose exec -T app php artisan db:seed --class=DemoSeeder
```

Seeder ini menghapus dan membuat ulang hanya data berlabel demo. **Jangan dijalankan di produksi.**

## QA, UAT, dan panduan pengguna

- [docs/QA-CHECKLIST.md](docs/QA-CHECKLIST.md) — matriks HP Android/iOS, tablet, browser, cetak struk, polling tiga perangkat, koneksi putus, portrait/landscape, dan berita acara UAT owner.
- [docs/PANDUAN-KASIR.md](docs/PANDUAN-KASIR.md) — shift, pesanan, pembayaran, struk, riwayat, closing.
- [docs/PANDUAN-BARISTA.md](docs/PANDUAN-BARISTA.md) — antrean, status, timer, dan notifikasi.
- [docs/PANDUAN-OWNER.md](docs/PANDUAN-OWNER.md) — rekap, ekspor, pembatalan, audit.
- [docs/PANDUAN-ADMIN.md](docs/PANDUAN-ADMIN.md) — menu, pengguna, branding, backup, status sistem.
- [docs/PANDUAN-INTERNET-MATI.md](docs/PANDUAN-INTERNET-MATI.md) — prosedur catat manual dan input ulang.
