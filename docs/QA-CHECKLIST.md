# Checklist QA dan UAT Narindra POS

Dokumen ini dipakai untuk verifikasi sebelum rilis `v1.0.0` dan saat onboarding klien baru. Centang (`[x]`) hanya jika sudah dijalankan; isi kolom tanggal, hasil (`LULUS` / `GAGAL` / `TERTUNDA`), dan catatan bila ada temuan. Jangan menandatangani UAT sebelum simulasi dengan perangkat dan pengguna asli selesai.

## 1. Informasi sesi

| Item | Isi |
| --- | --- |
| Versi aplikasi | `v1.0.0` |
| Tanggal pengujian | ____________ |
| Penguji | ____________ |
| Lokasi / kedai | ____________ |
| URL aplikasi | ____________ |
| Database uji atau produksi? | ____________ |
| Printer yang dipakai | ____________ |

## 2. Pengujian otomatis (sudah dijalankan pengembang)

| No | Pemeriksaan | Perintah | Hasil |
| --- | --- | --- | --- |
| A1 | Format kode | `docker compose exec -T app ./vendor/bin/pint --test` | LULUS — isi jumlah file pada kolom catatan saat menjalankan ulang: ______ |
| A2 | Seluruh test | `docker compose exec -T app php artisan test` | LULUS — ______ passed / ______ assertions |
| A3 | Build aset | `docker compose exec -T node node node_modules/vite/bin/vite.js build` | LULUS |
| A4 | Cache produksi | `docker compose exec -T app php artisan optimize` lalu `optimize:clear` | LULUS |
| A5 | Alur penuh | `php artisan test --filter=FullFlowTest` | LULUS |
| A6 | Data demo | `php artisan test --filter=DemoSeederTest` | LULUS |
| A7 | Backup & restore | `php artisan backup:database` + prosedur [RESTORE.md](RESTORE.md) | LULUS di Docker; ulangi di hosting: ______ |
| A8 | Sintaks skrip rilis | `bash -n scripts/build-release.sh` | LULUS |

Catatan A: angka lengkap tercantum di [PHASE-12.md](PHASE-12.md).

## 3. Matriks perangkat, browser, dan orientasi

Lakukan alur Kasir → Barista → Owner minimal sekali pada setiap baris. Perhatikan tidak ada scroll horizontal pada body, tombol utama mudah diketuk (minimum 44 px), teks terbaca, dan tidak ada tombol yang saling menimpa.

| No | Perangkat | Browser | Lebar | Orientasi | Tanggal | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- | --- | --- |
| B1 | HP Android | Chrome | 360 px | Portrait | ____ | ____ | ____ |
| B2 | HP Android | Firefox / Brave | 360 px | Portrait | ____ | ____ | ____ |
| B3 | HP Android | Chrome | 640 px | Landscape | ____ | ____ | ____ |
| B4 | iPhone | Safari | 375–430 px | Portrait | ____ | ____ | ____ |
| B5 | iPhone | Safari | 812–932 px | Landscape | ____ | ____ | ____ |
| B6 | Tablet Android | Chrome | 768 px | Portrait | ____ | ____ | ____ |
| B7 | Tablet Android | Chrome | 1024–1194 px | Landscape | ____ | ____ | ____ |
| B8 | iPad | Safari | 768 px | Portrait | ____ | ____ | ____ |
| B9 | iPad | Safari | 1024–1194 px | Landscape | ____ | ____ | ____ |
| B10 | Laptop/owner | Chrome atau Edge | ≥1280 px | Landscape | ____ | ____ | ____ |

- [ ] Tidak ada scroll horizontal pada body di semua baris di atas.
- [ ] Form input tidak tertutup keyboard virtual saat mengetuk field.
- [ ] Status memakai ikon **dan** teks, bukan hanya warna.
- [ ] Tombol aksi merusak memunculkan konfirmasi.

## 4. Skenario fungsional

### 4.1 Kasir

| No | Langkah | Hasil yang diharapkan | Tanggal | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| C1 | Login sebagai `kasir1`, salah password 5 kali | Akun terkunci sementara; percobaan gagal tercatat di audit | ____ | ____ | ____ |
| C2 | Buka shift dengan modal `150.000` | Modal tersimpan; transaksi sebelum shift ditolak | ____ | ____ | ____ |
| C3 | Cari menu dan ganti kategori | Hasil muncul cepat (<1 detik); menu habis/nonaktif tidak bisa dipesan | ____ | ____ | ____ |
| C4 | Tambah 2 item, ubah qty, isi catatan item | Subtotal berubah langsung; catatan tampil di struk/barista | ____ | ____ | ____ |
| C5 | Pilih dine-in tanpa meja | Validasi menolak; isi meja lalu lanjut | ____ | ____ | ____ |
| C6 | Buat order takeaway atas nama pelanggan | Nama pelanggan tersimpan | ____ | ____ | ____ |
| C7 | Bayar tunai `50.000` untuk total `40.000` | Kembalian `10.000`; uang kurang ditolak; tombol uang pas tersedia | ____ | ____ | ____ |
| C8 | Bayar QRIS dan transfer dengan referensi | Kembalian `0`; referensi tercatat | ____ | ____ | ____ |
| C9 | Buka struk, lalu cetak ulang dari riwayat | Struk berisi nama toko, no order, item, total, metode, waktu; salinan bertanda `SALINAN` dan tercatat di audit | ____ | ____ | ____ |
| C10 | Batalkan order menunggu bayar | Status dibatalkan; tidak masuk antrean/rekap | ____ | ____ | ____ |
| C11 | Coba batalkan order lunas | Ditolak; hanya owner/admin yang bisa dengan alasan | ____ | ____ | ____ |
| C12 | Hitung pecahan, tutup shift | Selisih dihitung otomatis; selisih bukan nol wajib catatan; shift terkunci | ____ | ____ | ____ |

### 4.2 Barista

| No | Langkah | Hasil yang diharapkan | Tanggal | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| D1 | Buka `/barista` saat ada order lunas | Antrean tampil dengan nomor, meja/nama, item, catatan, dan timer | ____ | ____ | ____ |
| D2 | Tekan **Mulai Proses** pada kartu antre | Status menjadi Proses, tombol berubah, tidak bisa diketuk dua kali | ____ | ____ | ____ |
| D3 | Tekan **Selesai** | Status Selesai dan waktu selesai tercatat | ____ | ____ | ____ |
| D4 | Coba proses ulang kartu yang sudah diproses | Konflik 409 ditampilkan; status tetap benar | ____ | ____ | ____ |
| D5 | Order dibatalkan owner | Kartu pembatalan menampilkan alasan dan tombol **Mengerti** | ____ | ____ | ____ |
| D6 | Aktifkan suara | Bunyi notifikasi muncul saat order baru (jika browser mengizinkan audio) | ____ | ____ | ____ |

### 4.3 Owner dan Admin

| No | Langkah | Hasil yang diharapkan | Tanggal | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| E1 | Buka rekap hari ini | Omzet, transaksi, rata-rata, per metode, produk terlaris tampil | ____ | ____ | ____ |
| E2 | Cocokkan rekap dengan struk | Angka rekap = penjumlahan order lunas tidak dibatalkan | ____ | ____ | ____ |
| E3 | Ganti periode dan ekspor CSV | Filter bekerja; CSV terbuka di Excel tanpa rusak | ____ | ____ | ____ |
| E4 | Buka detail order dan audit log | Item, pembayaran, dan aksi tercatat | ____ | ____ | ____ |
| E5 | Admin ubah harga lalu buat order baru | Order lama memakai snapshot harga lama | ____ | ____ | ____ |
| E6 | Admin nonaktifkan menu/produk | Menu hilang dari daftar kasir | ____ | ____ | ____ |
| E7 | Admin ubah nama toko, logo, footer struk | Berubah tanpa deploy; struk dan manifest ikut berubah | ____ | ____ | ____ |
| E8 | Admin jalankan backup manual dan unduh | File `.sql.gz` terunduh; halaman status menunjukkan backup terakhir | ____ | ____ | ____ |
| E9 | Buka `/install` setelah pemasangan | Halaman tidak bisa dibuka lagi (404) | ____ | ____ | ____ |

## 5. Cetak struk

| No | Pemeriksaan | Tanggal | Hasil | Catatan |
| --- | --- | --- | --- | --- |
| F1 | Cetak dari browser ke PDF, kertas 58 mm | ____ | ____ | ____ |
| F2 | Cetak dari browser ke PDF, kertas 80 mm | ____ | ____ | ____ |
| F3 | Cetak ke printer sungguhan (jika sudah tersedia) | ____ | ____ | ____ |
| F4 | Teks tidak terpotong; rata kanan untuk angka | ____ | ____ | ____ |
| F5 | Cetak ulang berlabel `SALINAN` | ____ | ____ | ____ |
| F6 | Nama toko, alamat, telepon, dan footer sesuai pengaturan | ____ | ____ | ____ |

> Model printer belum final (asumsi H-01). Rilis ini memakai dialog cetak browser/PDF. Integrasi ESC/POS atau Bluetooth masuk rekomendasi Fase 2.

## 6. Polling tiga perangkat

Siapkan tiga perangkat yang sama-sama membuka aplikasi: satu kasir, satu barista, satu owner/admin yang membuka halaman barista (lihat saja).

| No | Langkah | Hasil yang diharapkan | Tanggal | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| G1 | Ketiga perangkat membuka halaman barista | Semua menampilkan daftar yang sama | ____ | ____ | ____ |
| G2 | Kasir membuat + membayar satu order | Order muncul di ketiga perangkat dalam 3–5 detik tanpa refresh | ____ | ____ | ____ |
| G3 | Barista menekan Mulai Proses | Perubahan status muncul di perangkat lain dalam 3–5 detik | ____ | ____ | ____ |
| G4 | Amati respons `/barista/orders` | Saat tidak ada perubahan, server mengembalikan `304 Not Modified` | ____ | ____ | ____ |
| G5 | Biarkan halaman terbuka 10 menit | Tidak ada memory leak, spinner, atau duplikasi notifikasi | ____ | ____ | ____ |

## 7. Koneksi terputus dan pemulihan

| No | Langkah | Hasil yang diharapkan | Tanggal | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| H1 | Matikan Wi-Fi/data, buka halaman yang sudah terbuka | Banner/offline state muncul; tombol aksi dinonaktifkan | ____ | ____ | ____ |
| H2 | Coba kirim order saat offline | Tidak ada order setengah jadi; pengguna diminta mencatat manual | ____ | ____ | ____ |
| H3 | Catat transaksi di buku sesuai [PANDUAN-INTERNET-MATI.md](PANDUAN-INTERNET-MATI.md) | Buku berisi waktu, meja/nama, item, qty, catatan, metode, uang diterima | ____ | ____ | ____ |
| H4 | Pulihkan koneksi, input ulang transaksi | Order baru dibuat dengan catatan `INPUT ULANG`; tidak ada pembayaran ganda | ____ | ____ | ____ |
| H5 | Tutup shift setelah pemulihan | Uang fisik termasuk transaksi manual; selisih/catatan sesuai kondisi | ____ | ____ | ____ |

## 8. Keamanan dan data

| No | Pemeriksaan | Hasil yang diharapkan | Tanggal | Hasil | Catatan |
| --- | --- | --- | --- | --- | --- |
| I1 | Akses halaman kasir sebagai barista/owner/admin | 403 | ____ | ____ | ____ |
| I2 | Akses `/owner`, `/admin`, `/barista/orders/start` sebagai role salah | 403 | ____ | ____ | ____ |
| I3 | Akses halaman tanpa login | Redirect ke `/login` | ____ | ____ | ____ |
| I4 | Coba kirim harga dari browser (devtools) | Server tetap memakai harga database | ____ | ____ | ____ |
| I5 | Kirim ulang `client_token` order/pembayaran/closing | Tidak ada duplikasi | ____ | ____ | ____ |
| I6 | Coba buka `/storage/app/backups/...` dan `/uploads/../.env` | 404 | ____ | ____ | ____ |
| I7 | Periksa header HTTPS/HSTS di produksi | HTTPS aktif; HSTS aktif hanya di produksi | ____ | ____ | ____ |

## 9. Simulasi UAT pengguna asli

Sesuai checklist penerimaan Phase 12, lakukan satu sesi jam sibuk dengan kasir dan barista asli **tanpa bantuan pengembang**. Sediakan skrip singkat: buka shift → 3 order (tunai, QRIS, transfer) → barista proses → selesai → closing → owner cek rekap → cetak ulang satu struk.

| Peran | Nama | Tanggal | Lulus / Tidak | Catatan | Tanda tangan |
| --- | --- | --- | --- | --- | --- |
| Kasir | ____________ | ____ | ____ | ____ | ____________ |
| Barista | ____________ | ____ | ____ | ____ | ____________ |
| Owner | ____________ | ____ | ____ | ____ | ____________ |

**Pernyataan penerimaan owner:**

> Saya telah melihat simulasi alur kasir, barista, closing, dan rekap. Saya menyetujui hasilnya untuk dipakai operasional / saya meminta perbaikan berikut: __________________________________________________

Tanda tangan owner: ____________________ Tanggal: ____________

> Status saat dokumen ini dibuat: simulasi dan tanda tangan di atas **belum diisi** karena memerlukan pengguna asli di perangkat nyata. Lihat [PHASE-12.md](PHASE-12.md).

## 10. Ringkasan temuan

| ID | Temuan | Tingkat (Critical/High/Medium/Low) | Status | Tindak lanjut |
| --- | --- | --- | --- | --- |
| T1 | ____________ | ____ | ____ | ____ |
| T2 | ____________ | ____ | ____ | ____ |
| T3 | ____________ | ____ | ____ | ____ |
