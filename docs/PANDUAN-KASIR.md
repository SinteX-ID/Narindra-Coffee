# Panduan Kasir

Panduan singkat untuk peran **Kasir**. Semua langkah dilakukan lewat browser di HP atau tablet. Bahasa Indonesia, format uang `Rp 15.000`, zona waktu `Asia/Jakarta`.

## 1. Masuk dan keluar

1. Buka alamat aplikasi yang diberikan admin.
2. Masukkan **username** dan **password** Anda, lalu tekan **Masuk**.
3. Jika salah terus menerus (5 kali), akun dikunci sementara. Hubungi admin jika perlu direset.
4. Untuk keluar, buka menu akun → **Keluar**.

> Jangan membagikan akun. Setiap transaksi tercatat atas nama pengguna yang login.

## 2. Buka shift

1. Di halaman `/kasir`, isi **Modal awal laci**, misalnya `150.000`.
2. Tekan **Buka Shift**.
3. Anda tidak bisa membuat order sebelum shift terbuka.
4. Hanya satu shift aktif per kasir. Jika sudah ada, lanjut ke pesanan.

## 3. Membuat pesanan

1. Tekan **Menu** / pilih kategori, lalu cari nama menu.
2. Ketuk menu untuk menambahnya ke keranjang. Menu yang habis atau nonaktif tidak bisa dipilih.
3. Di keranjang:
   - tekan **+** atau **−** untuk mengubah jumlah;
   - isi **Catatan item**, misalnya `less sugar`;
   - mengurangi sampai 0 akan menghapus item tersebut.
4. Pilih tipe pesanan:
   - **Dine-in**: wajib mengisi nomor/nama meja;
   - **Takeaway**: isi nama pelanggan bila ada.
5. Isi **Catatan order** bila perlu, lalu tekan **Lanjut ke Pembayaran**.

Subtotal dihitung otomatis oleh server dari harga di database. Harga yang Anda lihat sudah sesuai pengaturan admin terbaru.

## 4. Pembayaran

| Metode | Langkah |
| --- | --- |
| **Tunai** | Pilih Tunai, tekan nominal uang diterima atau ketik angka. Kembalian dihitung otomatis. Nominal kurang dari total ditolak. |
| **QRIS** | Pilih QRIS, isi nomor referensi bila ada. Kembalian `0`. |
| **Transfer** | Pilih Transfer Bank, isi nomor referensi. Kembalian `0`. |

Setelah berhasil, order mendapat nomor urut harian (misalnya `#0001`) dan langsung muncul di antrean barista.

## 5. Struk

1. Halaman struk tampil setelah pembayaran.
2. Tekan **Cetak** untuk membuka dialog cetak browser; pilih printer atau **Simpan sebagai PDF**.
3. Struk memuat nama toko, nomor order, item, total, metode bayar, kembalian, dan waktu.
4. Untuk cetak ulang, buka **Riwayat**, pilih order, lalu **Cetak Ulang Struk**. Struk akan bertanda `SALINAN` dan tercatat di audit log.

> Jika model printer belum tersedia, pakai dialog browser/PDF. Lihat asumsi H-01 di dokumen proyek.

## 6. Riwayat dan pembatalan

- **Riwayat** menampilkan order Anda sendiri. Owner dan admin bisa melihat semua order.
- Filter berdasarkan tanggal, status, metode, kasir, atau kata kunci (nomor order/meja).
- Anda **hanya** bisa membatalkan order berstatus **Menunggu bayar** milik sendiri.
- Order yang sudah lunas hanya bisa dibatalkan **owner/admin** dengan alasan wajib.

## 7. Tutup shift (closing)

1. Buka **Closing** dari halaman kasir.
2. Periksa ringkasan: modal, penjualan tunai, QRIS, transfer, dan **kas seharusnya**.
3. Selesaikan atau batalkan semua order yang masih menunggu bayar.
4. Hitung uang fisik per pecahan, lalu isi jumlahnya.
5. Jika uang fisik berbeda dengan kas seharusnya, isi **Catatan selisih** (wajib).
6. Jika masih ada order antre/proses, centang konfirmasi untuk tetap menutup.
7. Tekan **Tutup Shift**, lalu periksa ringkasan. Setelah ditutup, shift tidak bisa diubah.

## 8. Jika internet mati

Aplikasi tidak bisa menyimpan transaksi saat tidak terhubung ke server. Catat manual di buku lalu input ulang setelah pulih. Ikuti [PANDUAN-INTERNET-MATI.md](PANDUAN-INTERNET-MATI.md).

## 9. Tips cepat

- Siapkan meja/nama pelanggan sebelum menyusun keranjang panjang.
- Gunakan tombol uang pas untuk tunai agar tidak salah hitung.
- Periksa layar barista setelah pembayaran; jika order tidak muncul dalam 5 detik, beri tahu admin.
- Jangan menutup browser saat tombol berstatus memproses.
