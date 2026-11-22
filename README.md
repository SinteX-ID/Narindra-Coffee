# Narindra POS (Versi Hosting)

POS web untuk kedai kopi UMKM. Dipakai dari HP dan tablet lewat browser. Dibangun dengan Laravel 13, Blade + Alpine.js + Tailwind CSS, dan MySQL/MariaDB. Docker hanya dipakai untuk pengembangan lokal; server produksi tidak membutuhkan Node.

## Prasyarat lokal

- Docker Desktop dengan Compose v2 (backend WSL2 di Windows)
- Port `8080` (aplikasi) dan `8081` (phpMyAdmin) tidak dipakai proses lain

PHP, Composer, dan Node **tidak perlu dipasang di host** — semuanya dijalankan lewat container.

## Menjalankan

```bash
# Pertama kali / setelah mengubah Dockerfile atau composer.json
docker compose up -d --build

# Harian
docker compose up -d
docker compose down
```

- Aplikasi: http://localhost:8080
- phpMyAdmin: http://localhost:8081 (server `db`, user `narindra`, password `secret`, database `narindra`)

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

## Konfigurasi

Salin `.env.example` menjadi `.env` bila belum ada, lalu sesuaikan. Nilai default sudah mengarah ke container Docker (`DB_HOST=db`). `APP_TIMEZONE=Asia/Jakarta` dan `APP_LOCALE=id`.

`composer.json` memakai `config.platform.php = 8.3.0` agar dependency yang terpasang tetap kompatibel dengan shared hosting target (PHP 8.3).

## Status

Phase 11 — backup dan deployment ke shared hosting. Fitur bisnis Phase 0–10 sudah tersedia.

## Deployment dan pemasangan

- [docs/DEPLOY.md](docs/DEPLOY.md) — pasang aplikasi di shared hosting dengan SSH atau tanpa SSH.
- [docs/RESTORE.md](docs/RESTORE.md) — restore database dari file `.sql.gz`, termasuk uji di Docker.
- [docs/UPDATE.md](docs/UPDATE.md) — update dan rollback rilis.
- [docs/PHASE-11.md](docs/PHASE-11.md) — laporan phase ini.

Buat arsip rilis dengan:

```bash
bash scripts/build-release.sh v1.0.0
```

Aset frontend di-build di lokal (`npm run build`) dan hasilnya ikut dikirim ke hosting. Server produksi tidak menjalankan Node.
