# Panduan Owner

Panduan singkat untuk peran **Owner**. Fokus Anda adalah memastikan angka penjualan, kas, dan pembatalan sesuai dengan kondisi lapangan. Halaman utama: `/owner`.

## 1. Rekap penjualan

Buka **Rekap Penjualan**. Ringkasan menampilkan:

- **Omzet**: total order lunas yang tidak dibatalkan;
- **Transaksi**: jumlah order lunas;
- **Rata-rata** per transaksi;
- **Dibatalkan**: jumlah dan nilai order yang dibatalkan;
- **Per metode bayar**: Tunai, QRIS, Transfer Bank, lengkap dengan persentase;
- **Grafik** per jam (satu hari) atau per hari (rentang tanggal);
- **Produk terlaris**, **kategori**, dan rekap per shift.

Angka dihitung server dari database berdasarkan `business_date` (tanggal buka shift), bukan tanggal saat laporan dibuka.

## 2. Memilih periode

Gunakan filter **Hari ini**, **Kemarin**, **7 hari terakhir**, **Bulan ini**, **Bulan lalu**, atau **Rentang kustom**. Untuk rentang kustom, isi tanggal mulai dan akhir.

## 3. Transaksi dan detail order

- Daftar transaksi dibagi 15 order per halaman.
- Saring berdasarkan metode bayar atau status.
- Tekan salah satu baris untuk melihat detail: item, catatan, pembayaran, kasir, dan linimasa status.
- Tekan **Cetak Ulang Struk** bila pelanggan meminta salinan. Aksi ini tercatat di audit log.

## 4. Ekspor

Tekan **Ekspor CSV** untuk mengunduh rekap sesuai filter. File menggunakan BOM UTF-8 dan pemisah titik koma agar terbuka rapi di Excel. Format PDF/Excel asli belum tersedia di rilis ini.

## 5. Pembatalan order lunas

1. Buka **Riwayat** (`/kasir/riwayat`), cari order lunas yang akan dibatalkan.
2. Buka detail order, lalu isi **Alasan pembatalan**.
3. Centang konfirmasi, lalu tekan **Batalkan Order**.
4. Kasir **tidak bisa** melakukan ini; hanya owner/admin.
5. Setelah dibatalkan, order tidak masuk omzet dan tidak dihitung sebagai penjualan tunai saat closing.

Pembatalan pada shift yang sudah ditutup ditolak. Pembatalan selalu tercatat di audit log dengan nama pengguna, alasan, dan waktu.

## 6. Audit log

Buka **Audit Log** untuk melihat antara lain: login gagal, perubahan harga, perubahan pengguna, perubahan pengaturan, pembatalan, cetak ulang, dan closing. Gunakan filter aksi, pengguna, dan tanggal. Log hanya bisa dibaca, tidak bisa diubah atau dihapus.

## 7. Yang menjadi tanggung jawab admin

Sesuai kesepakatan proyek, **menu, kategori, harga, pengguna, branding, dan backup dikelola admin**, bukan owner. Jika Anda perlu perubahan, hubungi admin. Anda tetap bisa melihat halaman barista untuk pemantauan, tetapi tidak mengubah status order.

## 8. Rapat harian singkat

Disarankan mengecek:

1. omzet hari ini vs jumlah order di barista;
2. selisih kas pada ringkasan closing;
3. daftar order dibatalkan beserta alasannya;
4. order terlambat di antrean barista;
5. backup terakhir masih segar (halaman admin → Status Sistem).
