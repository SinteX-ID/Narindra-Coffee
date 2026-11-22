# Phase 10 — Responsivitas, State, Aksesibilitas, dan Hardening

## Ringkasan
Phase ini menyempurnakan Phase 0–9 tanpa menambah fitur bisnis baru. Fokusnya adalah pengalaman di layar kecil, state UI yang jelas, aksesibilitas dasar, proteksi route/data, dan kesiapan hosting bersama.

## Temuan dan perbaikan

| Area | Temuan | Perbaikan |
| --- | --- | --- |
| Responsivitas | Konten bisa melebar di 360 px; media belum dibatasi | `overflow-x: hidden`, `max-width: 100%` pada media, grid 2 kolom di kasir, tombol minimum 44–48 px |
| State UI | Menu/antrean langsung kosong saat data belum selesai dimuat | Komponen skeleton `x-state.skeleton`; error memakai `x-state.error`; banner offline global |
| Offline | Tombol kritis masih bisa diklik saat koneksi putus | `data-critical` + `:disabled="!online || ..."` pada kasir, payment, closing, barista, riwayat, admin, login; guard `navigator.onLine` di JS |
| Draft keranjang | Halaman pembayaran menghapus keranjang sebelum pembayaran berhasil | Penghapusan dipindah ke halaman struk pembayaran pertama (`kasir.struk.show` tanpa `SALINAN`) |
| Aksesibilitas | Label/fokus/aria belum konsisten | `skip link`, `id="main-content"`, `:focus-visible`, label `for`/`id`, `role="tabpanel"`, `aria-current`, `aria-pressed`, dialog `aria-labelledby`/`aria-describedby` |
| Otorisasi | Role middleware berjalan setelah route model binding, sehingga user tanpa izin bisa membedakan 404 dan 403 | Prioritas middleware diubah: `EnsureUserHasRole` sebelum `SubstituteBindings` |
| Header | Header keamanan belum ada | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`; HSTS hanya saat `APP_ENV=production` |
| Cookie | Lifetime dan pengamanan cookie belum eksplisit | `SESSION_LIFETIME=30`, `http_only=true`, `SameSite=lax`, default `secure=true` dengan override `SESSION_SECURE_COOKIE=false` untuk lokal |
| Upload | Ekstensi/MIME/nama file belum diperketat | `extensions:` pada Form Request, cek MIME + `getimagesize()`, nama `Str::uuid()` |
| Storage | Laravel 13 local disk dapat mengekspos `/storage/{path}` | `serve => false` pada disk `local` |
| PWA | Belum ada manifest dan ikon | Route white-label `/manifest.webmanifest`, theme color, ikon 192/512 dan favicon lokal, tanpa service worker |
| Error | Halaman error generik | View 403/404/419/500 hitam-putih tanpa stack trace |
| Kode mati | Controller/view lama tidak dipakai | Hapus `DashboardController` generik, `dashboard.blade.php`, `welcome.blade.php`, `favicon.ico` kosong |
| Performa | ETag sudah ada di polling barista | ETag juga dipakai manifest; query dan ukuran halaman kasir dibatasi oleh test |

## Cara uji manual

1. **Responsivitas**: buka `/kasir`, `/barista`, `/owner`, `/admin` di 360, 390, 768, 1024, dan 1194 px (portrait & landscape). Pastikan tidak ada scroll horizontal body, tombol mudah diketuk, teks terbaca.
2. **State**: matikan Wi-Fi/data saat halaman kasir/barista/closing dibuka. Akan tampil banner offline, tombol kritis abu-abu, dan draft keranjang tidak hilang sampai pembayaran sukses.
3. **Aksesibilitas**: tab dari awal halaman; skip link harus muncul, fokus terlihat, dialog punya nama, tab barista bisa dibaca pembaca layar.
4. **Keamanan**: coba akses `/admin` sebagai kasir (403), kirim form tanpa CSRF (419), masukkan nama produk `<script>...</script>` (tertampil sebagai teks), unggah `.php` (ditolak).
5. **PWA**: buka `/manifest.webmanifest`; nama toko mengikuti Pengaturan → nama toko. Ikon tampil di `/icons/icon-192.png` dan `/icons/icon-512.png`. Tidak ada service worker.
6. **Error**: buka URL tidak ada (404), kirim form setelah sesi habis (419), dan pastikan halaman 500 tidak menampilkan stack trace.
7. **Caches produksi**: setelah deploy jalankan `php artisan config:cache`, `php artisan route:cache`, `php artisan view:cache`, lalu `php artisan optimize:clear` hanya saat butuh debug.

## Asumsi
- Tidak ada service worker karena hosting bersama dan realtime memakai polling 3–5 detik.
- Ikon dibuat generik (cangkir hitam-putih) agar tetap white-label.
- Font memakai stack sistem lokal; tidak ada CDN.
- HSTS hanya aktif jika `APP_ENV=production` dan situs diakses lewat HTTPS.

## Status
Semua perubahan Phase 10 sudah dicakup oleh `HardeningTest` dan `RoleRouteMatrixTest`. Phase sebelumnya tidak diubah kecuali perbaikan bug yang disebutkan di atas.
