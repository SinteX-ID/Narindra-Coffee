# Dokumen Prompt Vibecoding — Narindra POS (Versi Hosting)

Versi 0.1 (Draft) · 15 November 2026 · Pelengkap Paket Dokumen Pra-Coding · Stack: Laravel + MySQL di shared hosting, Docker untuk lokal

## 0. Keputusan final dan cara memakai dokumen ini

### 0.1 Keputusan yang dikunci

| Aspek | Keputusan |
| --- | --- |
| Deployment | Shared hosting (cPanel), dibuka lewat browser di tablet dan HP. Docker hanya untuk pengembangan di laptop |
| Backend | Laravel (PHP), versi mengikuti PHP yang tersedia di hosting |
| Frontend | Blade + Alpine.js + Tailwind CSS. CSS dan JS di-build di laptop, server tidak butuh Node. Tanpa React atau Vue |
| Database | MySQL atau MariaDB, dikelola lewat phpMyAdmin |
| Dashboard | 4 dashboard: Kasir (pesan, bayar, struk), Barista, Owner (rekap), Admin (menu, pengguna, pengaturan) |
| Alur | Bayar dulu, baru pesanan masuk antrean barista |
| Pembayaran | Tunai: uang diterima dan kembalian dihitung. QRIS dan transfer bank hanya penanda metode, tanpa payment gateway |
| Closing kas | Masuk versi pertama: buka shift, hitung pecahan, selisih |
| Realtime barista | Polling AJAX 3–5 detik (bukan WebSocket atau SSE) |
| Struk | Cetak lewat browser dengan CSS 58/80 mm; model printer menyusul |
| Tampilan | Hitam-putih, responsif HP (mulai 360 px) dan tablet, siap white-label |
| Bahasa dan format | Indonesia, Rupiah, WIB |

### 0.2 Yang berubah dari paket dokumen sebelumnya

| Dokumen | Sebelumnya | Sekarang |
| --- | --- | --- |
| 07 ADR-001 | Local-first, server di kedai | Hosting; Docker hanya untuk lokal |
| 07 ADR-002 | Stack terbuka (opsi A/B/C) | Laravel + MySQL + Blade/Alpine/Tailwind |
| 07 ADR-004 | Layanan cetak lokal ESC/POS | Cetak lewat browser dulu; ESC/POS atau aplikasi printer menyusul setelah model printer diketahui |
| 07 ADR-005 | Server-Sent Events | Polling 3–5 detik, karena shared hosting tidak cocok untuk koneksi terbuka lama |
| 09 Keamanan | Jaringan tertutup | Sistem publik: HTTPS wajib, pembatasan percobaan login, CSRF, hardening, backup terjadwal |
| 11 Deployment | Server lokal, UPS | Shared hosting, installer wizard, paket build siap upload |
| 04 NFR-03 | Berjalan tanpa internet | Tidak berlaku lagi; diganti prosedur manual cadangan saat internet mati |
| 04 / 09 | Login PIN | Login username dan password per akun |

> **Keputusan tambahan (21 November 2026).** Target PHP diubah ke **8.3** dengan **Laravel 13**. Laravel 13 mensyaratkan PHP minimal 8.3, sementara PHP 8.2 berhenti menerima security fix pada 31 Desember 2026. `composer.json` memakai `config.platform.php = "8.3.0"`. Setiap penyebutan "PHP 8.2" di dokumen ini dan paket pra-coding dibaca sebagai "PHP 8.3". Kebutuhan hosting di Bagian 1 mengikuti penyesuaian ini.

User story, aturan bisnis, desain database, dan test case di Dokumen 03, 04, 08, dan 10 tetap menjadi acuan. Bila ada yang bertentangan, dokumen ini yang berlaku.

### 0.3 Cara memakai prompt

1. Siapkan repositori kosong dan alat coding AI (Claude Code, Cursor, atau sejenisnya).
2. Simpan Konteks Global (Bagian 2) sebagai AGENTS.md atau CLAUDE.md di akar repositori agar terbaca otomatis di setiap sesi.
3. Jalankan prompt Phase 0 sampai 12 secara berurutan, satu phase per sesi. Jangan melompat.
4. Setelah tiap phase: jalankan test, centang checklist penerimaan, uji di HP dan tablet sungguhan (atau emulasi lebar layar 360, 768, 1194 px), lalu commit dan beri tag phase.
5. Jika AI keluar dari scope, hentikan dan tulis: “Kerjakan hanya Phase N.”
6. Jika hasil belum sesuai, pakai prompt perbaikan di Lampiran.
7. Referensi tampilan: file Figma “Narindra Coffee” (https://www.figma.com/design/vmkv3L48ZQArqha2LIUN13/Narindra-Coffee). Figma hanya berisi layout tablet, jadi layout HP mengikuti aturan responsif di Konteks Global.

## 1. Rekomendasi hosting

Penyedia tidak disebut karena harga dan paketnya sering berubah. Pilih paket yang memenuhi semua baris “Minimum”, dan utamakan yang menyediakan SSH.

| Kebutuhan | Minimum | Disarankan | Alasan |
| --- | --- | --- | --- |
| Versi PHP | 8.2, bisa dipilih di cPanel | 8.3 atau lebih baru | Syarat Laravel; cek requirement versi Laravel yang dipakai saat setup |
| Ekstensi PHP | pdo\_mysql, mbstring, openssl, tokenizer, xml, ctype, json, fileinfo, curl, gd | Ditambah bcmath dan zip | Dibutuhkan Laravel dan pemrosesan gambar menu |
| Database | MySQL 8 atau MariaDB 10.6+ | phpMyAdmin tersedia | Sesuai kebutuhan dan lingkungan Docker |
| Akses SSH dan Composer | Opsional | Sangat disarankan | Mempermudah migrate, cache, dan update. Tanpa SSH tetap bisa (lihat Phase 11) |
| Document root | Bisa diarahkan ke folder public atau memakai subdomain | Subdomain khusus, misalnya pos.namakedai.com | Kode aplikasi tidak berada di folder publik |
| SSL | Gratis dan otomatis | Ditambah paksa HTTPS | Melindungi login dan data penjualan |
| Cron job | Minimal 1 | Beberapa | Backup harian dan tugas terjadwal |
| Penyimpanan | SSD 5 GB | 10 GB atau lebih | Database kecil, gambar menu dikompres |
| Batas proses PHP bersamaan | Tanyakan ke penyedia | Tidak terlalu ketat | Polling 5 perangkat tiap 4 detik sekitar 75 permintaan per menit; ringan, tetapi tiap permintaan memakai satu proses singkat |
| Backup penyedia | Harian otomatis | Ditambah backup sendiri (Phase 11) | Lapisan perlindungan ganda |
| Lokasi server | Indonesia atau Singapura | Indonesia | Latensi lebih rendah |

**Catatan.** Hindari paket yang hanya menawarkan versi PHP kaku dan tanpa SSH. Bandingkan harga dan paket terbaru langsung di situs penyedia; kalau mau, saya bisa bantu membandingkan beberapa penyedia. Jika kelak batas shared hosting terasa sempit, VPS kecil dengan Docker adalah jalur naik yang mulus karena stack-nya sama.

## 2. Konteks Global (simpan sebagai AGENTS.md)

Tempel isi blok ini di awal setiap sesi, atau simpan sebagai AGENTS.md atau CLAUDE.md di akar repositori.

```text
# AGENTS.md — Narindra POS

## Proyek
POS web untuk kedai kopi UMKM, dipakai dari HP dan tablet lewat browser, berjalan di shared hosting. Produk akan dijual ulang ke UMKM lain, jadi harus white-label: nama, logo, dan teks struk dari pengaturan, tidak ada nama klien di kode.

## Stack (jangan diganti)
- Laravel (PHP) versi stabil yang kompatibel dengan PHP target hosting (default 8.2). composer.json memakai config.platform.php sesuai target.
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
```

## 3. Prompt per phase

Setiap phase berisi tujuan, prasyarat, prompt siap tempel, dan checklist penerimaan. Jangan lanjut ke phase berikutnya sebelum checklist terpenuhi.

### Phase 0 — Setup proyek dan Docker

**Tujuan.** Kerangka Laravel yang berjalan di Docker lokal dan sudah siap di-deploy ke shared hosting.

**Prasyarat.** Docker terpasang di laptop; AGENTS.md sudah disimpan.

```text
Kerjakan HANYA Phase 0 (Setup proyek dan Docker). Ikuti AGENTS.md.

1. Buat proyek Laravel baru di repo ini (versi stabil yang kompatibel dengan PHP 8.2). Set config.platform.php di composer.json ke versi PHP target hosting (default 8.2.0) supaya dependency yang terpasang pasti kompatibel dengan hosting.
2. Buat setup Docker untuk lokal. docker-compose.yml berisi: app (PHP-FPM dengan ekstensi pdo_mysql, mbstring, gd, bcmath, zip), web (Nginx), db (MariaDB LTS), phpmyadmin (port 8081), dan node (untuk npm install, npm run dev, npm run build). Aplikasi dibuka di http://localhost:8080.
3. Buat .env.example (DB_HOST=db) dan README.md berisi perintah: start, stop, composer, artisan, npm, migrate, seed, test.
4. Pasang Tailwind CSS dan Alpine.js lewat Vite. Jangan pasang React, Vue, Livewire, atau library UI lain.
5. Pasang Pest (atau PHPUnit) dan Laravel Pint. Tambahkan satu feature test yang memeriksa halaman awal.
6. Buat halaman awal hitam-putih sederhana yang menampilkan APP_NAME dan status koneksi database.
7. Atur timezone Asia/Jakarta dan locale id.

Jangan membuat fitur lain. Setelah selesai jalankan test dan Pint, lalu laporkan daftar file, perintah yang dipakai, dan asumsi.
```

**Checklist penerimaan.**

- `docker compose up -d` membuat aplikasi terbuka di localhost:8080.
- phpMyAdmin terbuka di localhost:8081 dan bisa login ke database.
- Test lulus dan Pint bersih.
- `npm run build` menghasilkan folder public/build.
- composer.json memuat config.platform.php sesuai hosting.
- Tidak ada React, Vue, atau Livewire di dependency.

### Phase 1 — Database, model, dan seeder

**Tujuan.** Seluruh skema data sesuai Dokumen 08, disederhanakan untuk versi hosting.

**Prasyarat.** Phase 0 lulus.

```text
Kerjakan HANYA Phase 1 (Database). Ikuti AGENTS.md.

Buat migration, model, enum, factory, dan seeder untuk tabel berikut. Semua uang memakai unsignedBigInteger (rupiah, tanpa desimal). Semua tabel punya timestamps.

- users: name, username (unik), password, role (enum: kasir, barista, owner, admin), is_active, last_login_at.
- settings: key (unik), value (text atau json). Default: store_name, store_address, store_phone, logo_path, receipt_footer, paper_width (58 atau 80, default 58), denominations (json: 100000, 50000, 20000, 10000, 5000, 2000, 1000), late_threshold_minutes (10), poll_interval_seconds (4), catalog_version (1).
- categories: name, sort_order, is_active.
- products: category_id, name, code (nullable, unik), price, image_path (nullable), is_active, is_sold_out, sort_order, softDeletes.
- shifts: cashier_id, business_date, opened_at, opening_cash, closed_at (nullable), expected_cash, counted_cash, variance, variance_note, status (open atau closed).
- shift_denominations: shift_id, denomination, quantity.
- orders: shift_id, business_date, order_no (nullable, diisi saat lunas), order_type (dine_in, takeaway), table_label (nullable), customer_name (nullable), note (nullable), status (menunggu_bayar, antre, proses, selesai, dibatalkan), subtotal, total, created_by, paid_at, queued_at, started_at, done_at, cancelled_at, cancelled_by, cancel_reason, client_token (unik).
- order_items: order_id, product_id, name_snapshot, price_snapshot, quantity, note (nullable), line_total.
- payments: order_id, method (tunai, qris, transfer), amount_due, amount_tendered, change_amount, reference (nullable), received_by, paid_at.
- order_counters: business_date (unik), last_no.
- audit_logs: user_id (nullable), action, entity_type, entity_id, meta (json), ip, created_at.

Indeks: unik (business_date, order_no) pada orders (MySQL mengizinkan banyak NULL), (status, queued_at), (shift_id), products(name), audit_logs(created_at).
Seeder: 4 pengguna contoh (kasir1, barista1, owner1, admin1; password sementara dari .env dan wajib diganti), 4 kategori, 10 produk contoh dengan harga seperti di Figma (Nasi Goreng 15000, Mix Plater 15000, Kentang Goreng 10000, Butterscotch 17000, Coffee Latte 15000, Americano 10000, Hazelnut 15000, Caramelo 15000, Cappuccino 15000, dan satu lagi), serta settings default.
Tulis test untuk relasi model dan constraint unik. Jangan membuat controller atau halaman.
```

**Checklist penerimaan.**

- `php artisan migrate:fresh --seed` berhasil di MariaDB Docker.
- Semua tabel terlihat di phpMyAdmin dengan indeks yang benar.
- Tidak ada kolom desimal atau float untuk uang.
- Test relasi dan constraint lulus.

### Phase 2 — Autentikasi, role, dan kerangka tampilan

**Tujuan.** Login per akun, pengalihan per role, dan app shell responsif hitam-putih beserta komponen dasar.

**Prasyarat.** Phase 1 lulus.

```text
Kerjakan HANYA Phase 2 (Autentikasi, role, dan kerangka tampilan). Ikuti AGENTS.md.

1. Login dengan username dan password. Batasi 5 percobaan gagal per menit per kombinasi username dan IP, pesan error bahasa Indonesia. Hanya user aktif yang bisa masuk. Logout lewat POST.
2. Setelah login arahkan sesuai role: kasir ke /kasir, barista ke /barista, owner ke /owner, admin ke /admin. Buat middleware role dan halaman placeholder tiap dashboard. Akses ke dashboard role lain mengembalikan 403. Route / mengarah ke login atau dashboard.
3. Buat layout Blade mobile-first: header berisi nama toko dan logo dari settings, nama user, tombol keluar, dan tanggal WIB. Navigasi bawah (bottom nav) di HP dan navigasi header di tablet.
4. Buat design system hitam-putih sesuai AGENTS.md: CSS variables untuk token warna; komponen Blade untuk button (primer, sekunder, bahaya), card, input, select, textarea, badge, modal konfirmasi, toast, empty state, dan stepper kuantitas. Font di-bundle lokal tanpa CDN. Target tap minimal 44 px.
5. Buat helper format Rupiah ('Rp 15.000') dan tanggal Indonesia ('Rabu, 14 Okt 2026'), serta pembacaan settings dengan cache yang dibersihkan saat settings berubah.
6. Tulis feature test: login benar dan salah, rate limit, redirect per role, 403 lintas role, user nonaktif ditolak.
```

**Checklist penerimaan.**

- Empat akun contoh masuk ke dashboard yang benar dan tidak bisa membuka dashboard lain.
- Percobaan login ke-6 dalam semenit ditolak.
- Layout rapi di 360, 768, dan 1194 px tanpa scroll horizontal.
- Komponen dasar tampil benar di halaman contoh internal.

### Phase 3 — Dashboard Admin (menu, pengguna, pengaturan)

**Tujuan.** Admin bisa mengelola menu, pengguna, dan pengaturan toko; perubahan langsung terbaca oleh Kasir.

**Prasyarat.** Phase 2 lulus.

```text
Kerjakan HANYA Phase 3 (Dashboard Admin). Ikuti AGENTS.md. Hanya role admin yang boleh mengakses.

1. Kategori: tambah, ubah, urutkan, aktif atau nonaktif.
2. Produk: tambah, ubah, hapus (soft delete, tidak menghapus riwayat order). Field: nama, kode opsional, harga, kategori, gambar, aktif, urutan. Upload gambar JPG, PNG, atau WebP maksimal 2 MB, di-resize maksimal 800 px dan dikompres memakai GD bawaan PHP tanpa library tambahan, disimpan di storage/app/public. Tombol cepat 'Habis' atau 'Tersedia' tanpa memuat ulang halaman. Pencarian dan filter kategori.
3. Pengguna: tambah, ubah, aktif atau nonaktif, reset password. Admin tidak boleh menonaktifkan atau menghapus dirinya sendiri. Pengguna yang sudah punya transaksi tidak boleh dihapus, hanya dinonaktifkan.
4. Pengaturan toko: nama, alamat, telepon, logo (upload), footer struk, lebar kertas struk (58 atau 80 mm), daftar pecahan uang untuk closing, ambang terlambat barista (menit), interval polling (detik). Perubahan langsung berlaku tanpa deploy.
5. Sinkron dengan Kasir: setiap perubahan kategori atau produk menaikkan nilai catalog_version di settings dan membersihkan cache katalog. Sediakan service ProductCatalog yang dipakai Kasir di Phase 4.
6. Setiap perubahan harga, pengguna, dan pengaturan dicatat di audit_logs dengan nilai lama dan baru.
7. Responsif: di HP tabel menjadi daftar kartu dan form satu kolom; di tablet dua kolom.
8. Test: validasi, otorisasi per role, soft delete, audit log, upload gambar, kenaikan catalog_version.
```

**Checklist penerimaan.**

- Tambah menu baru, ubah harga, dan tandai habis berfungsi.
- Role selain admin mendapat 403 pada semua route admin.
- Logo dan nama toko yang diubah langsung tampil di header.
- Audit log mencatat perubahan harga.
- Seluruh halaman nyaman dipakai di HP.

### Phase 4 — Dashboard Kasir: buka shift dan pemesanan

**Tujuan.** Kasir membuka shift lalu menyusun pesanan lengkap dengan catatan pelanggan; menu tersinkron dengan Admin.

**Prasyarat.** Phase 3 lulus.

```text
Kerjakan HANYA Phase 4 (Dashboard Kasir: buka shift dan pemesanan). Ikuti AGENTS.md.

1. Buka shift: jika kasir belum punya shift open, /kasir menampilkan form Buka Shift (modal awal laci; input Rupiah dengan format ribuan dan keypad numerik di HP). Satu kasir hanya boleh punya satu shift open. Hari bisnis = tanggal buka shift. Tanpa shift open, halaman pemesanan tidak bisa diakses.
2. Halaman Pemesanan (/kasir):
   - Daftar menu dari database lewat ProductCatalog. Kategori sebagai tab atau filter, pencarian nama atau kode. Kartu menu: gambar (placeholder bila kosong), nama, harga. Menu habis tampil nonaktif dan tidak bisa ditambah; menu nonaktif tidak tampil.
   - Ketuk kartu menambah 1 item; stepper +/- di kartu dan di keranjang.
   - Keranjang: daftar item dengan qty, catatan per item (teks bebas, misalnya 'less sugar'), catatan order (teks bebas), subtotal, dan total. Di tablet landscape keranjang berada di panel kanan; di HP berupa bottom sheet dengan bar ringkas 'N item - Rp xx' yang bisa dibuka.
   - Tipe order Dine-in atau Takeaway. Dine-in wajib nomor atau nama meja; Takeaway boleh mengisi nama pelanggan.
   - Keranjang disimpan sebagai draft di localStorage perangkat (aman saat halaman dimuat ulang) dan dibersihkan setelah order dibuat.
   - Perubahan dari Admin muncul otomatis: cek catalog_version tiap 30 detik, segarkan daftar menu tanpa menghapus keranjang, tandai item yang harganya berubah, dan hitung ulang total.
3. Tombol 'Lanjut ke Pembayaran' mengirim keranjang dan client_token ke server. Server memvalidasi, menghitung ulang harga dari database, menolak item habis atau nonaktif dengan pesan jelas, membuat order berstatus menunggu_bayar beserta order_items (snapshot), lalu mengarahkan ke halaman pembayaran (placeholder dulu, dibuat di Phase 5). Klik ganda tidak boleh membuat order ganda.
4. Tampilkan daftar 'Menunggu bayar' milik kasir agar bisa dilanjutkan atau dibatalkan oleh kasir sendiri.
5. Test: harga dihitung ulang di server, item habis ditolak, idempotency client_token, dine-in wajib meja, akses tanpa shift ditolak, satu shift per kasir.
```

**Checklist penerimaan.**

- Buka shift, susun pesanan dengan catatan, lalu lanjut ke pembayaran berjalan di HP dan tablet.
- Mengubah harga di Admin tampil di Kasir dalam kurang lebih 30 detik tanpa kehilangan keranjang.
- Mengubah harga lewat manipulasi browser tidak memengaruhi total (server menghitung ulang).
- Klik ganda tidak menghasilkan dua order.
- Menu habis tidak bisa dipesan.

### Phase 5 — Pembayaran dan cetak struk

**Tujuan.** Kasir menerima pembayaran (kembalian otomatis), order masuk antrean barista, lalu struk bisa dicetak.

**Prasyarat.** Phase 4 lulus.

```text
Kerjakan HANYA Phase 5 (Pembayaran dan cetak struk). Ikuti AGENTS.md.

1. Halaman pembayaran /kasir/pembayaran/{order}: hanya untuk order berstatus menunggu_bayar milik shift kasir yang sedang open. Tampilkan ringkasan order (item, catatan, tipe dan meja, total).
2. Pilih metode: Tunai, QRIS, Transfer Bank.
   - Tunai: input uang diterima (keypad numerik di HP), tombol cepat 'Uang pas' dan nominal pecahan umum, kembalian tampil real-time. Tombol bayar nonaktif bila uang kurang dari total.
   - QRIS dan Transfer: hanya penanda metode. Nomor referensi opsional. Tombol 'Tandai Lunas'. Tanpa integrasi payment gateway.
3. Konfirmasi pembayaran lewat PaymentService dalam satu DB transaction: validasi ulang total dari database; hitung kembalian di server; simpan payments; beri order_no berikutnya untuk business_date lewat order_counters dengan lockForUpdate; ubah status menunggu_bayar menjadi antre; isi paid_at dan queued_at. Idempotent: pembayaran yang diulang untuk order yang sama tidak boleh membuat payment ganda, cukup mengembalikan hasil sebelumnya.
4. Setelah lunas arahkan ke /kasir/struk/{order}. Struk memuat: nama toko, logo opsional, alamat, telepon, nomor order, tanggal dan jam WIB, nama kasir, tipe dan meja atau nama, daftar item (qty, harga, catatan), subtotal, total, metode bayar, uang diterima, kembalian, dan footer dari settings.
5. Cetak: tombol 'Cetak Struk' memanggil window.print(). Buat CSS print khusus: @page dengan lebar 58 mm atau 80 mm sesuai paper_width di settings, margin kecil, font monospace, hanya struk yang tercetak (tanpa header dan navigasi). Tambahkan setting 'cetak otomatis setelah lunas' di halaman Pengaturan Admin (migration kecil bila perlu). Tombol 'Pesanan Baru' kembali ke halaman pemesanan.
6. Halaman struk harus bisa dipakai ulang oleh Phase 9 untuk cetak ulang dengan label SALINAN.
7. Test: kembalian benar, uang kurang ditolak, pembayaran ganda tidak menghasilkan dua payment, nomor order berurutan dan tidak ganda saat dua pembayaran hampir bersamaan, order dari shift lain ditolak, QRIS dan transfer menyimpan kembalian 0.
```

**Checklist penerimaan.**

- Tunai Rp50.000 untuk total Rp32.000 menampilkan kembalian Rp18.000 dan tersimpan.
- QRIS dan transfer tersimpan sebagai penanda metode.
- Setelah lunas, order berstatus antre dan bernomor urut harian.
- Tombol cetak menghasilkan struk 58 mm atau 80 mm yang rapi (cek lewat pratinjau cetak atau Save as PDF).
- Klik bayar dua kali hanya menghasilkan satu pembayaran.

### Phase 6 — Dashboard Barista

**Tujuan.** Barista melihat pesanan yang sudah lunas, tahu apa dan berapa yang harus dibuat, dan mengubah statusnya.

**Prasyarat.** Phase 5 lulus.

```text
Kerjakan HANYA Phase 6 (Dashboard Barista). Ikuti AGENTS.md. Akses: barista (ubah status), owner dan admin (hanya melihat).

1. /barista menampilkan order hari bisnis berjalan yang sudah lunas dalam tab ANTRE, PROSES, SELESAI dengan jumlah di tiap tab. Order menunggu_bayar tidak pernah tampil. Referensi Figma: 'Daftar pesanan - Antre', 'Pesanan - Dalam proses', 'Riwayat pesanan - Selesai'.
2. Endpoint JSON ringan GET /barista/orders (hanya kolom yang diperlukan, query terindeks pada status dan queued_at, eager loading item) yang dipanggil tiap poll_interval_seconds dari settings. Pakai parameter since atau ETag sederhana agar respons kecil bila tidak ada perubahan. Polling dijeda saat tab browser tidak aktif dan dilanjutkan saat aktif kembali.
3. Kartu order: nomor order besar, tipe (Dine-in atau Takeaway) beserta meja atau nama, timer elapsed (dihitung di browser dari waktu server, bukan jam perangkat), daftar item dengan qty besar, catatan per item dan catatan order ditonjolkan.
4. Tombol 'Proses Pesanan' memindahkan antre ke proses; tombol 'Selesai' memindahkan proses ke selesai. Hanya transisi valid; cek status terkini di server (jika sudah diubah perangkat lain, tampilkan pesan dan segarkan). Isi started_at dan done_at.
5. Notifikasi suara untuk order baru memakai file audio lokal. Karena browser memblokir suara otomatis, sediakan tombol 'Aktifkan suara' yang diketuk sekali dan ingat pilihannya di perangkat.
6. Order yang menunggu lebih lama dari late_threshold_minutes disorot dengan ikon dan teks 'Terlambat' (bukan hanya warna).
7. Pencarian nomor order atau meja. Tab SELESAI hanya menampilkan hari bisnis berjalan.
8. Siapkan tampilan 'DIBATALKAN' pada kartu (pembatalan dibuat di Phase 9) yang tetap tampil sampai barista menekan 'Mengerti'.
9. Jika polling gagal, tampilkan banner 'Tidak terhubung, mencoba lagi' tanpa menghapus data yang sudah tampil.
10. Responsif: HP satu kolom, tablet portrait dua kolom, tablet landscape tiga kolom; teks cukup besar dibaca dari sekitar 1 meter pada tablet.
11. Test: hanya order lunas yang tampil, transisi status valid dan tidak valid, konflik dua perangkat, otorisasi, struktur respons endpoint.
```

**Checklist penerimaan.**

- Order yang baru dibayar di tablet kasir muncul di barista dalam sekitar 5 detik tanpa muat ulang.
- Catatan pelanggan terlihat jelas pada kartu.
- Status berpindah Antre, Proses, Selesai dan jumlah tab ikut berubah.
- Dua perangkat barista tidak saling menimpa.
- Layar HP dan tablet nyaman dipakai.

### Phase 7 — Closing kas

**Tujuan.** Kasir menutup shift dengan menghitung uang fisik per pecahan dan melihat selisih.

**Prasyarat.** Phase 5 dan 6 lulus.

```text
Kerjakan HANYA Phase 7 (Closing kas). Ikuti AGENTS.md. Referensi Figma: 'Closing - Cek Kas', 'Closing - Hitung Uang', 'Closing - Dialog Konfirmasi', 'Closing - Selesai'.

1. Stepper 3 langkah: Cek Kas, Hitung Uang, Selesai.
2. Langkah Cek Kas: tampilkan modal awal, total penjualan tunai shift (order lunas yang tidak dibatalkan), dan total seharusnya = modal awal + penjualan tunai. Tampilkan juga total QRIS dan transfer sebagai informasi. Jika ada order menunggu_bayar, blokir dan minta diselesaikan atau dibatalkan. Jika ada order antre atau proses, tampilkan peringatan (boleh lanjut setelah konfirmasi).
3. Langkah Hitung Uang: stepper jumlah lembar atau koin per pecahan dari settings (denominations), subtotal tiap pecahan, total uang fisik, dan selisih real-time terhadap total seharusnya dengan label 'Sesuai', 'Lebih', atau 'Kurang' (ikon dan teks). Selisih bukan nol mewajibkan catatan.
4. Dialog konfirmasi sebelum final. Closing berjalan dalam DB transaction dan idempotent: simpan shift_denominations, expected_cash, counted_cash, variance, variance_note, closed_at, status closed. Shift yang sudah closed tidak bisa diubah.
5. Langkah Selesai: ringkasan closing dan tombol 'Cetak Ringkasan' (CSS print seperti struk). Setelah closing, kasir tidak bisa bertransaksi sampai membuka shift baru.
6. Catat closing dan selisih ke audit_logs.
7. Responsif di HP dan tablet; keypad numerik di HP untuk input jumlah.
8. Test: perhitungan expected dengan campuran tunai, QRIS, transfer, dan order dibatalkan; selisih; catatan wajib; blokir bila ada menunggu_bayar; shift terkunci setelah closing.
```

**Checklist penerimaan.**

- Modal Rp500.000 ditambah penjualan tunai Rp1.500.000 menghasilkan total seharusnya Rp2.000.000, dan hitungan fisik yang sama menampilkan “Sesuai”.
- Selisih tidak nol memaksa catatan.
- QRIS dan transfer tidak masuk hitungan uang laci.
- Setelah closing, transaksi baru ditolak sampai buka shift lagi.

### Phase 8 — Dashboard Owner (rekap harian sampai bulanan)

**Tujuan.** Owner melihat hasil penjualan dari harian hingga bulanan, termasuk rincian per metode pembayaran.

**Prasyarat.** Phase 5 dan 7 lulus.

```text
Kerjakan HANYA Phase 8 (Dashboard Owner: rekap). Ikuti AGENTS.md. Akses: hanya role owner.

1. Filter periode berdasarkan business_date: Hari ini, Kemarin, 7 hari terakhir, Bulan ini, Bulan lalu, dan rentang kustom. Default: Hari ini.
2. Kartu ringkasan: omzet (total order lunas yang tidak dibatalkan), jumlah transaksi, rata-rata per transaksi, serta jumlah dan nilai pesanan dibatalkan.
3. Rincian per metode bayar (tunai, QRIS, transfer): jumlah transaksi, nominal, dan persentase. QRIS dan transfer hanya tampil sebagai penanda metode.
4. Grafik: omzet per hari untuk periode multi-hari dan omzet per jam untuk satu hari. Gunakan Chart.js yang dibundel lewat Vite (tanpa CDN) atau grafik SVG sederhana, pilih yang paling ringan dan sebutkan alasannya. Setiap grafik wajib punya tabel angka pendamping agar terbaca di HP.
5. Produk terlaris (qty dan omzet, 10 teratas) dan ringkasan per kategori.
6. Rekap per shift dan kasir: waktu buka dan tutup, modal awal, penjualan tunai, selisih kas, dan catatan.
7. Daftar transaksi dengan filter metode dan status, paginasi, dan detail order.
8. Ekspor CSV untuk periode terpilih yang aman dibuka di Excel (UTF-8 dengan BOM, pemisah titik koma).
9. Performa: query agregasi di ReportService dengan indeks pada business_date, status, dan payments; hindari N+1; hasil periode yang sudah lewat boleh di-cache beberapa menit.
10. Responsif: kartu satu kolom di HP; tabel lebar discroll di dalam container-nya, bukan di body.
11. Test: angka rekap cocok dengan data seed, order dibatalkan tidak dihitung, pembagian per metode, batas periode, otorisasi.
```

**Checklist penerimaan.**

- Omzet harian dan bulanan cocok dengan hitungan manual dari data seed.
- Rincian tunai, QRIS, dan transfer menjumlah ke omzet total.
- Grafik dan tabel nyaman dibaca di HP.
- Ekspor CSV terbuka rapi di Excel.
- Role selain owner mendapat 403.

### Phase 9 — Riwayat, pembatalan, dan audit log

**Tujuan.** Pesanan bisa dilacak, dicetak ulang, dan dibatalkan dengan kontrol yang jelas.

**Prasyarat.** Phase 5 sampai 8 lulus.

```text
Kerjakan HANYA Phase 9 (Riwayat, pembatalan, audit log). Ikuti AGENTS.md.

1. Riwayat /kasir/riwayat: kasir melihat order shift sendiri; owner dan admin melihat semua dengan filter tanggal, status, metode, kasir, dan pencarian nomor order atau meja. Halaman detail menampilkan item, catatan, pembayaran, dan riwayat status.
2. Cetak ulang memakai halaman struk yang sama dengan label SALINAN, dan dicatat di audit_logs.
3. Pembatalan:
   - Kasir hanya boleh membatalkan order menunggu_bayar milik sendiri.
   - Order yang sudah lunas hanya boleh dibatalkan owner atau admin, dengan alasan wajib dan konfirmasi dua langkah. Isi cancelled_by, cancelled_at, cancel_reason; status menjadi dibatalkan; tidak lagi dihitung di rekap dan expected_cash.
   - Order pada shift yang sudah closed tidak bisa dibatalkan di versi 1.
   - Barista melihat kartu 'DIBATALKAN' (tampilan dari Phase 6).
4. Halaman Audit Log untuk owner dan admin: filter aksi, pengguna, dan tanggal. Tidak ada tombol ubah atau hapus.
5. Test: otorisasi pembatalan per role, alasan wajib, pengaruh ke rekap dan expected_cash, larangan pada shift closed, audit tercatat, label SALINAN.
```

**Checklist penerimaan.**

- Kasir tidak bisa membatalkan order yang sudah lunas.
- Pembatalan oleh owner mengubah angka rekap dan tercatat di audit log.
- Struk cetak ulang selalu berlabel SALINAN.

### Phase 10 — Responsif, aksesibilitas, dan hardening

**Tujuan.** Seluruh aplikasi rapi di HP dan tablet, aman, dan cepat.

**Prasyarat.** Phase 0 sampai 9 lulus.

```text
Kerjakan HANYA Phase 10 (Penyempurnaan dan hardening). Ikuti AGENTS.md. Jangan menambah fitur baru.

1. Audit responsif seluruh halaman pada lebar 360, 390, 768, 1024, dan 1194 px, portrait dan landscape. Perbaiki overflow, ukuran tap, dan keterbacaan.
2. State lengkap: kosong, memuat (skeleton), error, dan banner offline global. Saat koneksi terputus, tombol aksi kritis dinonaktifkan dengan pesan jelas; draft keranjang tetap aman.
3. Aksesibilitas: kontras teks, label form, fokus terlihat, atribut aria untuk modal dan tab.
4. Keamanan: tulis test yang mencoba setiap route dengan empat role dan tanpa login; periksa CSRF, XSS (escape output), mass assignment, upload (cek mime dan ekstensi, nama file acak), rate limit; header keamanan (X-Frame-Options, X-Content-Type-Options, Referrer-Policy, HSTS di produksi); cookie secure, httpOnly, SameSite; password minimal 8 karakter; SESSION_LIFETIME wajar.
5. Performa: tinjau indeks, eager loading, cache settings dan katalog, kompatibilitas perintah config:cache, route:cache, view:cache, dan ukuran aset.
6. PWA ringan: manifest.webmanifest (nama, ikon, tampilan standalone) agar bisa 'Tambahkan ke layar utama' dan tampil layar penuh di tablet. Jangan membuat service worker offline.
7. Halaman error 403, 404, 419, dan 500 hitam-putih berbahasa Indonesia. Hapus kode mati.
8. Laporan singkat temuan dan perbaikannya.
```

**Checklist penerimaan.**

- Tidak ada scroll horizontal pada body di semua lebar uji.
- Test matriks role dan route lulus.
- Tanpa login, semua dashboard mengarah ke halaman login.
- Aplikasi bisa ditambahkan ke layar utama tablet atau HP.

### Phase 11 — Backup dan deployment ke shared hosting

**Tujuan.** Aplikasi bisa dipasang di shared hosting oleh siapa pun (termasuk klien baru) dan datanya terlindungi.

**Prasyarat.** Phase 10 lulus; hosting sudah dipilih (Bagian 1).

```text
Kerjakan HANYA Phase 11 (Backup dan deployment). Ikuti AGENTS.md.

1. Backup database: Artisan command backup:database yang menghasilkan file .sql.gz di storage/app/backups, memakai mysqldump bila tersedia dan fallback dump murni PHP (PDO) bila tidak. Retensi 14 backup harian dan 8 mingguan. Jadwalkan lewat Laravel scheduler (cron tiap menit memanggil schedule:run). Halaman admin 'Backup': daftar, jalankan manual, unduh (hanya admin; folder backup tidak bisa diakses publik), dan peringatan jika backup terakhir lebih dari 36 jam.
2. docs/RESTORE.md: langkah pemulihan lewat phpMyAdmin dan CLI. Uji sekali di Docker.
3. scripts/build-release.sh: composer install --no-dev --optimize-autoloader, npm run build, kecualikan node_modules, .git, tests, dan .env, lalu hasilkan zip release-vX.Y.Z.zip.
4. docs/DEPLOY.md untuk shared hosting dengan dua jalur: (A) dengan SSH: unggah atau clone, composer, .env, key:generate, migrate --force, storage:link, cache; (B) tanpa SSH: unggah zip lewat File Manager atau FTP, impor database lewat phpMyAdmin, jalankan installer. Struktur aman: kode aplikasi di luar folder publik, atau document root diarahkan ke folder public. Bila symlink storage tidak tersedia, sediakan fallback paling sederhana dan aman untuk menayangkan gambar. Atur izin folder storage dan bootstrap/cache. Paksa HTTPS lewat .htaccess, blokir akses ke .env dan file sensitif. Cron tiap menit: php artisan schedule:run.
5. Installer wizard /install, terkunci setelah selesai (file penanda dan cek database): periksa persyaratan (versi PHP, ekstensi, izin tulis), form koneksi database yang disimpan ke .env, jalankan migrasi, buat akun admin pertama dan data toko (nama, logo, alamat), opsi memuat menu contoh. Setelah selesai, /install mengembalikan 404.
6. Halaman status sistem untuk admin: versi aplikasi, versi PHP, koneksi database, ruang disk, status backup terakhir.
7. docs/UPDATE.md: backup dulu, unggah rilis baru, migrate, bersihkan cache, rollback.
8. Test untuk command backup (di Docker) dan penjaga installer.
```

**Checklist penerimaan.**

- Zip rilis dibuat dengan satu perintah dan terpasang di hosting percobaan lewat installer.
- Backup otomatis berjalan lewat cron dan file bisa dipulihkan lewat phpMyAdmin.
- Folder aplikasi, .env, dan backup tidak bisa diakses dari browser.
- Seluruh akses memakai HTTPS.
- /install tidak bisa dibuka lagi setelah selesai.

### Phase 12 — QA, UAT, dan dokumentasi

**Tujuan.** Siap dipakai di Narindra dan siap dipasang ke klien berikutnya.

**Prasyarat.** Phase 11 lulus.

```text
Kerjakan HANYA Phase 12 (QA, UAT, dokumentasi). Ikuti AGENTS.md. Jangan menambah fitur baru.

1. Lengkapi feature test untuk alur penuh: buka shift, pesan, bayar (tunai, QRIS, transfer), barista memproses, selesai, closing, rekap; pembatalan; otorisasi; kecocokan angka rekap.
2. Buat seeder demo berisi transaksi dua hari yang bervariasi untuk uji rekap dan demo ke owner atau klien.
3. Tulis docs/QA-CHECKLIST.md: uji manual di HP (Android dan iOS) dan tablet, beberapa browser, cetak struk di printer sungguhan atau PDF, polling dengan tiga perangkat, koneksi terputus, portrait dan landscape.
4. Panduan pengguna berbahasa Indonesia per role (Kasir, Barista, Owner, Admin) masing-masing 1-2 halaman; panduan 'Jika internet mati' (catat manual di buku, input ulang setelah pulih); panduan onboarding klien baru (ganti nama, logo, footer struk, menu).
5. README final, CHANGELOG, dan tag v1.0.0.
6. Laporan akhir: kecocokan dengan user story di Dokumen 03 (terpenuhi, belum, alasannya) dan rekomendasi Fase 2.
```

**Checklist penerimaan.**

- Seluruh test otomatis lulus dan QA checklist terisi.
- Kasir dan barista asli menjalankan simulasi satu sesi tanpa bantuan.
- Owner menandatangani UAT.

## Lampiran

### A. Prompt perbaikan bug

```text
Ada bug di Phase N. Gejala: [tulis apa yang terjadi, di perangkat dan lebar layar apa]. Seharusnya: [perilaku yang benar]. Langkah mereproduksi: [langkah]. Cari akar masalahnya, tulis dulu test yang gagal, perbaiki dengan perubahan sekecil mungkin, pastikan seluruh test lulus, dan jelaskan penyebab serta file yang diubah. Jangan mengubah fitur lain.
```

### B. Prompt tinjauan sebelum phase dinyatakan selesai

```text
Tinjau pekerjaan Phase N terhadap AGENTS.md dan checklist penerimaan phase ini. Periksa: (1) apakah ada hal di luar scope, (2) otorisasi tiap route, (3) apakah harga dan total selalu dihitung server, (4) idempotency dan DB transaction, (5) tampilan di 360, 768, dan 1194 px, (6) kecocokan dengan MySQL dan MariaDB serta PHP 8.2, (7) test yang belum ada. Beri daftar temuan berurutan menurut tingkat keparahan, lalu perbaiki yang Critical dan High.
```

### C. Prompt jika AI keluar jalur

```text
Berhenti. Kamu keluar dari scope. Phase saat ini adalah Phase N dan hanya itu yang dikerjakan. Batalkan perubahan di luar Phase N, jelaskan apa yang kamu ubah di luar scope, dan lanjutkan hanya tugas Phase N sesuai AGENTS.md.
```

### D. Template laporan akhir phase

Minta AI menutup setiap phase dengan format ini: (1) daftar file baru dan yang diubah, (2) perintah untuk menjalankan dan menguji, (3) hasil test, (4) cara uji manual di HP dan tablet, (5) asumsi yang diambil, (6) yang belum dikerjakan atau ditunda.

### E. Di luar versi pertama (Fase 2)

Diskon dan promo, pajak dan service charge, split payment, void oleh kasir dengan persetujuan manajer, kas masuk dan keluar, stok bahan dan resep, printer ESC/POS atau Bluetooth (misalnya lewat aplikasi cetak Android) setelah model printer diketahui, status “siap diambil”, beberapa station (bar dan dapur), ekspor PDF, dan multi outlet.

### F. Asumsi dan hal yang masih perlu dikonfirmasi

| ID | Hal | Asumsi saat ini |
| --- | --- | --- |
| H-01 | Model printer struk dan cara menyambungkannya | Cetak lewat browser dulu; ditinjau ulang setelah printer dipilih |
| H-02 | Apakah owner juga boleh mengelola menu | Tidak; menu hanya oleh admin |
| H-03 | Pajak dan service charge | Tidak dipakai di versi pertama, ditambahkan di Fase 2 bila perlu |
| H-04 | Jumlah perangkat dan kasir | 1–2 tablet atau HP kasir, 1 tablet barista, 1 perangkat owner |
| H-05 | Kebijakan password | Username dan password per akun, minimal 8 karakter |
| H-06 | Penyedia hosting | Belum dipilih; ikuti checklist di Bagian 1 |
| H-07 | Prosedur saat internet mati | Pencatatan manual di buku lalu input ulang setelah pulih |
| H-08 | Pembatalan setelah closing | Tidak bisa di versi pertama |
