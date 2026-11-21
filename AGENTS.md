# AGENTS.md — Narindra POS

## Proyek
POS web untuk kedai kopi UMKM, dipakai dari HP dan tablet lewat browser, berjalan di shared hosting. Produk akan dijual ulang ke UMKM lain, jadi harus white-label: nama, logo, dan teks struk dari pengaturan, tidak ada nama klien di kode.

## Stack (jangan diganti)
- Laravel 13 (PHP). Target hosting PHP 8.3 dan `composer.json` memakai `config.platform.php = "8.3.0"` supaya dependency yang terpasang pasti kompatibel dengan hosting. Laravel 13 mensyaratkan PHP minimal 8.3 (PHP 8.2 hanya didukung sampai Laravel 12).
- Blade + Alpine.js + Tailwind CSS lewat Vite. Aset di-build di lokal; server produksi TIDAK punya Node. Dilarang memakai React, Vue, Livewire, Inertia, atau framework SPA.
- MySQL/MariaDB. Migration dan seeder wajib. Hanya fitur SQL yang kompatibel dengan MySQL 8 dan MariaDB 10.6.
- Tanpa WebSocket, queue worker, Redis, atau proses background. Realtime = polling AJAX tiap 3-5 detik. Tugas terjadwal lewat cron (php artisan schedule:run).
- Docker hanya untuk lokal. Tambah dependency hanya bila benar-benar perlu dan sebutkan alasannya.

## Domain
Dashboard: /kasir (pesan, bayar, struk, riwayat, closing), /barista (antrean), /owner (rekap), /admin (menu, pengguna, pengaturan). Role: kasir, barista, owner, admin.
Alur: kasir menyusun pesanan lalu lanjut bayar. Order dibuat berstatus menunggu_bayar, setelah pembayaran sukses menjadi antre dan baru muncul di barista. Status: menunggu_bayar, antre, proses, selesai, dibatalkan.
Pembayaran: tunai (uang diterima, kembalian dihitung server); qris dan transfer hanya penanda metode tanpa payment gateway (amount_tendered = total, kembalian 0).
Nomor order: urut per hari bisnis mulai 1, diberikan saat lunas di dalam DB transaction dengan row lock agar tidak ganda. Hari bisnis = tanggal buka shift.
Closing: expected_cash = modal awal + total order tunai di shift itu yang tidak dibatalkan. variance = counted - expected. Jika variance bukan nol, catatan wajib.
Pembatalan: kasir hanya boleh membatalkan order menunggu_bayar. Order yang sudah lunas hanya boleh dibatalkan owner atau admin, dengan alasan wajib.

## Data dan keamanan
- Uang = integer rupiah, bukan float. Harga dan total SELALU dihitung ulang di server dari database; jangan percaya angka dari browser.
- order_items menyimpan snapshot nama dan harga produk.
- Operasi buat order, bayar, dan closing memakai DB transaction dan idempotent (client_token).
- Setiap route dilindungi middleware auth dan role. Validasi lewat Form Request, output Blade di-escape, CSRF aktif, mass assignment dijaga, login dibatasi percobaannya.
- Audit log untuk: login gagal, ubah harga, ubah pengguna, ubah pengaturan, pembatalan, cetak ulang, closing.
- Jangan commit .env atau rahasia. APP_DEBUG=false di produksi.

## UI/UX
- Mobile-first: nyaman di 360 px (HP), 768 px (tablet portrait), 1024-1194 px (tablet landscape). Tidak ada scroll horizontal pada body.
- Hitam-putih bersih. Token warna lewat CSS variables (bg #FAFAFA, surface #FFFFFF, border dan teks #111111, muted #6B6B6B, inverse #111111 dengan teks #FFFFFF). Status memakai ikon + teks, bukan hanya warna.
- Target tap minimal 44 px; tombol utama besar; aksi merusak selalu minta konfirmasi; tombol dinonaktifkan saat memproses agar tidak terklik ganda.
- Bahasa Indonesia, format 'Rp 15.000', tanggal 'Rabu, 14 Okt 2026', zona waktu Asia/Jakarta. Font di-bundle lokal, tanpa CDN.
- Referensi desain: Figma 'Narindra Coffee' (hanya tablet). Layout HP mengikuti aturan responsif di atas.

## Cara kerja
- Kerjakan HANYA phase yang diminta. Jangan ubah phase sebelumnya kecuali memperbaiki bug, dan sebutkan alasannya.
- Struktur: app/Services untuk logika bisnis (OrderService, PaymentService, ShiftService, ReportService), Form Requests, Policies atau middleware, Enum untuk status, teks di lang/id.
- Tulis test untuk logika uang, status, dan otorisasi. Jalankan test dan Pint sebelum menyatakan selesai.
- Commit kecil dengan pesan konvensional (feat, fix, test, docs, chore).
- Di akhir laporkan: file yang dibuat atau diubah, cara uji manual, asumsi, dan hal yang belum dikerjakan.
