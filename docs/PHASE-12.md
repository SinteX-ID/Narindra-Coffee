# Phase 12 — QA, UAT, dan Dokumentasi (Laporan Akhir)

## Ringkasan

Phase 12 menutup rilis `v1.0.0`. Tidak ada fitur bisnis baru yang ditambahkan. Pekerjaan difokuskan pada pembuktian alur end-to-end dengan test otomatis, seeder demo dua hari untuk rekap, checklist QA/UAT yang bisa diisi di perangkat nyata, panduan pengguna per peran, panduan internet mati, panduan onboarding klien, README final, CHANGELOG, dan tag rilis.

Kesimpulan penting: **seluruh test otomatis lulus**, tetapi **UAT dengan kasir/barista asli dan tanda tangan owner belum dilakukan** karena membutuhkan perangkat dan pengguna di lokasi. Checklist sudah disiapkan di [QA-CHECKLIST.md](QA-CHECKLIST.md) dan berisi kolom berita acara yang masih kosong.

---

## 1. Daftar file baru dan yang diubah

### File baru

| File | Isi |
| --- | --- |
| `tests/Feature/FullFlowTest.php` | 4 test: alur penuh tunai/QRIS/transfer sampai rekap & closing; pembatalan order menunggu bayar; pembatalan order lunas oleh owner; matriks otorisasi lintas peran. |
| `tests/Feature/DemoSeederTest.php` | 2 test: angka rekap/closing data demo dua hari; idempotensi seeder saat dijalankan ulang. |
| `database/seeders/DemoSeeder.php` | Seeder demo 2 hari (hari ini & kemarin), 15 order, 13 pembayaran, 2 pembatalan, 2 shift closed, satu dengan selisih kas. Bersifat idempoten dan hanya menghapus data berlabel demo. |
| `docs/QA-CHECKLIST.md` | Matriks HP Android/iOS, tablet, browser, orientasi 360/768/1194 px, cetak struk, polling tiga perangkat, koneksi putus, keamanan, dan berita acara UAT. |
| `docs/PANDUAN-KASIR.md` | Panduan kasir 1–2 halaman. |
| `docs/PANDUAN-BARISTA.md` | Panduan barista 1–2 halaman. |
| `docs/PANDUAN-OWNER.md` | Panduan owner 1–2 halaman. |
| `docs/PANDUAN-ADMIN.md` | Panduan admin 1–2 halaman. |
| `docs/PANDUAN-INTERNET-MATI.md` | Prosedur catat manual di buku dan input ulang setelah pulih. |
| `docs/PANDUAN-ONBOARDING-KLIEN.md` | Checklist pemasangan, branding, pelatihan, UAT, go-live, dan serah terima. |
| `CHANGELOG.md` | Catatan perubahan rilis `1.0.0`. |
| `docs/PHASE-12.md` | Laporan akhir ini. |

### File diubah

| File | Perubahan |
| --- | --- |
| `README.md` | Status `v1.0.0`, tautan ke QA/UAT, seluruh panduan pengguna, dan perintah seeder demo. |

---

## 2. Perintah untuk menjalankan dan menguji

```bash
# Lingkungan lokal
docker compose up -d --build

# Migrasi + data dasar (tanpa demo)
docker compose exec -T app php artisan migrate --seed

# Data demo untuk latihan/UAT saja
docker compose exec -T app php artisan db:seed --class=DemoSeeder

# Test otomatis
docker compose exec -T app php artisan test
docker compose exec -T app php artisan test --filter=FullFlowTest
docker compose exec -T app php artisan test --filter=DemoSeederTest

# Format dan build aset
docker compose exec -T app ./vendor/bin/pint --test
docker compose exec -T node node node_modules/vite/bin/vite.js build

# Cache produksi lalu bersihkan
docker compose exec -T app php artisan optimize
docker compose exec -T app php artisan optimize:clear
```

Untuk pemasangan hosting baru, ikuti [DEPLOY.md](DEPLOY.md) dan [PANDUAN-ONBOARDING-KLIEN.md](PANDUAN-ONBOARDING-KLIEN.md). Arsip rilis dibuat dengan `bash scripts/build-release.sh v1.0.0`.

---

## 3. Hasil test

| Pemeriksaan | Hasil |
| --- | --- |
| `./vendor/bin/pint --test` | **PASS** — 156 file |
| `php artisan test` | **PASS** — 129 test, 1005 assertions, 111,80 detik |
| `php artisan test --filter=FullFlowTest` | **PASS** — 4 test |
| `php artisan test --filter=DemoSeederTest` | **PASS** — 2 test |
| `vite.js build` | **PASS** — manifest, CSS, dan JS dihasilkan |
| `php artisan optimize` | **PASS** — config/events/routes/views ter-cache |
| `php artisan optimize:clear` | **PASS** — semua cache dibersihkan |

Yang dibuktikan test alur penuh:

- modal shift `Rp 150.000` tercatat; order sebelum shift ditolak;
- order tunai `Rp 40.000` dibayar `Rp 50.000` → kembalian `Rp 10.000`; QRIS `Rp 27.000` dan transfer `Rp 30.000` → kembalian `0`;
- nomor order harian `0001`, `0002`, `0003` tidak ganda meski `client_token` order/pembayaran dikirim ulang;
- barista melihat tiga order, memproses, lalu menyelesaikannya lewat endpoint yang sesuai;
- rekap owner membuktikan `Rp 97.000` = penjumlahan `order_items.line_total` = penjumlahan `payments.amount_due` = jumlah per metode (`40.000 + 27.000 + 30.000`);
- struk menampilkan identitas toko dari pengaturan, cetak ulang owner menghasilkan satu entri audit;
- closing menghasilkan `expected_cash = 190.000`, `counted_cash = 190.000`, `variance = 0`, dan satu audit `shift_closed`;
- order menunggu bayar yang dibatalkan tidak masuk antrean rekap, namun tetap tampil di barista sebagai kartu pembatalan;
- order lunas hanya bisa dibatalkan owner/admin dengan alasan + konfirmasi; kasir mendapat 403, validasi tanpa alasan/konfirmasi ditolak, omzet dan kas seharusnya dikoreksi;
- peran salah mendapat 403 pada route kasir/barista/owner/admin, tamu diarahkan ke login.

Data demo terverifikasi menghasilkan: hari ini omzet `Rp 229.000` / 7 transaksi (tunai `Rp 97.000`, QRIS `Rp 72.000`, transfer `Rp 60.000`) dan kemarin `Rp 172.000` / 6 transaksi (tunai `Rp 85.000`, QRIS `Rp 55.000`, transfer `Rp 32.000`). Shift kemarin memiliki selisih `-Rp 2.000` beserta catatan.

---

## 4. Cara uji manual di HP dan tablet

Ikuti [QA-CHECKLIST.md](QA-CHECKLIST.md). Ringkasannya:

1. Isi identitas sesi (versi, tanggal, penguji, URL, printer).
2. Jalankan alur Kasir → Barista → Owner minimal sekali pada HP Android 360 px, iPhone 375–430 px, tablet 768 px portrait, dan tablet 1024–1194 px landscape.
3. Periksa tidak ada scroll horizontal, tombol minimal 44 px, teks terbaca, dan status memakai ikon + teks.
4. Cetak struk ke PDF 58/80 mm; jika printer sudah ada, uji cetak sungguhan.
5. Buka tiga perangkat bersamaan; buat satu order dan amati kemunculannya dalam 3–5 detik tanpa refresh.
6. Putuskan koneksi, pastikan aksi dinonaktifkan, lalu ikuti [PANDUAN-INTERNET-MATI.md](PANDUAN-INTERNET-MATI.md).
7. Lakukan simulasi jam sibuk dengan kasir dan barista asli tanpa bantuan pengembang, lalu minta owner menandatangani berita acara.

Status saat laporan ini dibuat: **bagian manual (perangkat nyata dan tanda tangan) belum diisi**, jadi checklist penerimaan “kasir dan barista asli” serta “owner menandatangani UAT” belum terpenuhi secara administratif. Bagian otomatis sudah ditandai LULUS.

---

## 5. Asumsi yang diambil

| ID | Asumsi | Dampak ke rilis ini |
| --- | --- | --- |
| H-01 | Model printer belum dipilih | Cetak memakai dialog browser / PDF, pengaturan lebar kertas 58/80 mm tersedia. ESC/POS/Bluetooth masuk Fase 2. |
| H-02 | Owner tidak mengelola menu | Menu, kategori, harga, dan pengguna ada di peran Admin. Owner hanya melihat rekap/audit dan menyetujui pembatalan lunas. |
| H-03 | Pajak & service charge tidak dipakai | Tidak ada field pajak; harga yang tampil adalah harga final. Direncanakan Fase 2 bila diminta. |
| H-04 | 1–2 kasir, 1 barista, 1 owner | Satu shift aktif per kasir; counter order harian bersama di satu kedai. |
| H-05 | Username + password, minimal 8 karakter | Tidak ada login PIN. Percobaan gagal dibatasi 5 kali dan tercatat di audit. |
| H-06 | Penyedia hosting belum dipilih | Ikuti checklist hosting di DEPLOY.md; tidak ada layanan berbayar wajib. |
| H-07 | Internet mati → catat manual | Tidak ada antrean offline tersinkron otomatis. Prosedur buku + input ulang didokumentasikan. |
| H-08 | Pembatalan setelah closing tidak bisa | Shift terkunci setelah ditutup; koreksi harus lewat prosedur yang ditentukan owner, bukan fitur rilis ini. |

Tambahan: Dokumen 03/07 pra-coding menggambarkan opsi **local-first**, tetapi prompt pengembangan proyek ini secara eksplisit memakai **Versi Hosting** dan AGENTS.md melarang WebSocket/queue/background worker. Konsekuensinya, target “order baru < 2 detik” (US-10) tidak dipenuhi persis; barista memakai polling 3–5 detik yang dapat diatur. Ini juga menjadi alasan H-07 memakai pencatatan manual.

---

## 6. Kecocokan user story Dokumen 03

Status: **Terpenuhi** = fungsi & kriteria utama tersedia; **Sebagian** = sebagian kriteria tidak sesuai/terikat asumsi; **Belum** = tidak diimplementasikan di rilis ini.

| ID | Prioritas | Status | Penjelasan |
| --- | --- | --- | --- |
| US-01 | Must | Sebagian | Role & kunci 5 percobaan gagal tersedia. Persisnya **PIN** dan **auto-logout idle** tidak ada; H-05 menetapkan username/password. |
| US-02 | Must | Terpenuhi | Buka shift dengan modal; transaksi ditolak tanpa shift aktif. Diuji di `FullFlowTest`. |
| US-03 | Must | Sebagian | Pencarian & filter kategori, menu habis nonaktif tersedia. Target <1 detik tidak diukur otomatis; perlu verifikasi manual di checklist B3/C3. |
| US-04 | Must | Belum | Catatan per item ada, tetapi **modifier wajib** dan **harga tambahan modifier** tidak ada modelnya. Masuk rekomendasi Fase 2. |
| US-05 | Must | Sebagian | Ubah qty, hapus item, dan subtotal langsung tersedia. Konfirmasi khusus saat keranjang dikosongkan belum ada. |
| US-06 | Must | Terpenuhi | Dine-in wajib meja; takeaway menyimpan nama pelanggan. |
| US-07 | Must | Terpenuhi | Kembalian dihitung server, uang kurang ditolak, tombol uang pas tersedia. Diuji tunai `50.000` untuk `40.000`. |
| US-08 | Must | Terpenuhi | QRIS & transfer menyimpan metode dan referensi; kembalian `0`. |
| US-09 | Must | Terpenuhi* | Struk berisi nama toko, no order, item, total, metode, waktu; cetak ulang tercatat. *) Media cetak masih browser/PDF sesuai H-01. |
| US-10 | Must | Sebagian | Antrean realtime via polling 3–5 detik + suara. Kriteria <2 detik tidak terpenuhi karena arsitektur hosting tanpa WebSocket. |
| US-11 | Must | Sebagian | Urutan Antre → Proses → Selesai dijaga, konflik dicegah, waktu tercatat. Penulis perubahan status barista belum disimpan pada order/audit khusus. |
| US-12 | Must | Sebagian | Timer & sorotan order terlama ada. Kolom “modifier jelas” belum ada karena US-04 belum diimplementasikan. |
| US-13 | Must | Sebagian | Order lunas butuh alasan + konfirmasi owner/admin dan tercatat. **PIN manajer** serta **pembatalan per item** belum ada. |
| US-14 | Must | Terpenuhi | Filter status/tanggal/pencarian meja/ID dan cetak ulang tersedia. |
| US-15 | Must | Terpenuhi | Selisih dihitung otomatis, catatan wajib bila bukan nol, shift terkunci setelah closing. |
| US-16 | Must | Terpenuhi | Omzet, transaksi, metode, produk terlaris, dan kecocokan angka dibuktikan test otomatis. |
| US-17 | Must | Sebagian | Admin mengelola menu/kategori/harga dan snapshot order lama aman. Modifier belum ada; peran pengelola adalah Admin sesuai H-02. |
| US-18 | Must | Terpenuhi | Pengguna/role dikelola admin; pengguna dengan transaksi hanya bisa dinonaktifkan. |
| US-19 | Must | Sebagian | Nama, logo, footer, kertas, dan auto-print dapat diubah tanpa deploy. **Pajak** tidak ada (H-03); **printer** masih browser/PDF (H-01). |
| US-20 | Must | Terpenuhi | Backup harian via cron, retensi, backup manual/unduh admin, dan restore teruji di Docker (Phase 11). |
| US-21 | Should | Belum | Diskon terbatas per role & persetujuan manajer tidak ada. |
| US-22 | Should | Belum | Hold/resume order tidak ada. |
| US-23 | Should | Sebagian | Ekspor CSV tersedia dan Excel-friendly; format **PDF/Excel asli** belum ada. |

Ringkasan: dari 23 user story, 12 terpenuhi penuh, 8 sebagian, dan 3 belum. Dari 8 yang sebagian, 5 di antaranya adalah penyimpangan sadar karena asumsi H-01/H-03/H-05 dan batasan arsitektur hosting; sisanya (modifier, konfirmasi kosongkan keranjang, pencatatan pengguna barista) adalah utang fitur yang perlu diputuskan di Fase 2.

---

## 7. Rekomendasi Fase 2

Berdasarkan Lampiran E dan user story `Should` yang belum tersedia, urutan yang disarankan:

1. **Modifier wajib + harga tambahan** (US-04) — ini satu-satunya `Must` yang benar-benar belum ada; berdampak langsung ke akurasi subtotal dan tiket barista.
2. **Diskon & promo dengan batas per role** (US-21), termasuk persetujuan manajer bila melewati batas.
3. **Hold/resume order** (US-22) agar order tidak hilang saat kasir logout/berganti perangkat.
4. **Ekspor PDF/Excel asli** (US-23) melengkapi CSV yang sudah ada.
5. **Stok bahan & resep (BOM)** dengan peringatan menipis dan stock opname, menggantikan tombol “habis” manual.
6. **Printer ESC/POS atau Bluetooth** setelah model printer klien diketahui; evaluasi aplikasi cetak Android atau jalur USB/LAN (H-01).
7. **Pajak & service charge** yang bisa diatur, default mati (H-03), termasuk kebijakan harga termasuk/exclude pajak.
8. **Void kasir dengan persetujuan manajer, split payment, kas masuk/keluar, dan laporan X/Z** sesuai Lampiran E.
9. **Status “siap diambil” + routing station bar/dapur** bila antrean sudah ramai dan beberapa station diperlukan.
10. **Multi outlet** baru dipertimbangkan setelah model penjualan terbukti; ini sebelumnya masuk Fase 3 dan berdampak besar pada counter order, shift, dan rekap.

Tidak direkomendasikan untuk langsung dikerjakan: payment gateway, member/poin, layar pelanggan, dan integrasi akuntansi eksternal — semua masih menunggu permintaan nyata klien kedua.

---

## 8. Yang belum dikerjakan atau ditunda

| Item | Alasan |
| --- | --- |
| Pengisian QA manual pada HP Android/iOS & tablet, pencetakan printer sungguhan, polling 3 perangkat fisik, dan simulasi koneksi putus | Membutuhkan perangkat, jaringan, dan pengguna asli. Checklist sudah siap; kolom hasil masih kosong. |
| Tanda tangan UAT owner | Menunggu simulasi jam sibuk selesai. Tidak boleh diisi oleh pengembang. |
| Uji restore di shared hosting klien | Phase 11 sudah menguji restore di Docker. Hosting belum dipilih (H-06), jadi harus diulang saat onboarding. |
| Push remote / pull request | Semua commit masih lokal di repository ini. |
| Fitur `Should`, modifier, printer fisik, pajak, auto-logout/PIN, dan PDF/Excel | Sesuai ruang lingkup Phase 12, tidak menambah fitur baru. Masuk rekomendasi Fase 2 di atas. |

---

## 9. Penutup

Rilis `v1.0.0` siap dipakai untuk **UAT dan pemasangan klien**, dengan catatan bahwa penerimaan final baru lengkap setelah owner menandatangani hasil simulasi di [QA-CHECKLIST.md](QA-CHECKLIST.md). Tidak ada perubahan pada Phase 10 atau Phase 11 selama Phase 12; hanya dokumentasi, seeder demo, test, README, dan CHANGELOG.
"})
[Tool result通透]