# Panduan Jika Internet Mati

Rilis ini berjalan di browser dan menyimpan data di server. **Tanpa koneksi ke server, aplikasi tidak bisa menerima order, pembayaran, atau closing.** Tidak ada mode offline yang menyimpan transaksi di perangkat lalu menyinkronkannya otomatis. Prosedur resminya: **catat manual di buku, lalu input ulang setelah koneksi pulih** (asumsi H-07).

## 1. Saat koneksi putus

Tanda-tandanya:

- banner/offline state muncul di halaman;
- tombol aksi dinonaktifkan;
- daftar barista berhenti diperbarui.

Yang **jangan** dilakukan:

- jangan menekan tombol pembayaran berulang kali;
- jangan mengira order sudah tersimpan hanya karena muncul di layar;
- jangan menutup halaman sebelum catatan manual selesai.

## 2. Catat manual di buku

Siapkan buku/kertas cadangan di kasir. Untuk setiap transaksi, tulis:

| Informasi | Contoh |
| --- | --- |
| Jam transaksi | 10:24 WIB |
| Tipe & meja/nama | Dine-in, Meja 3 / Takeaway, Bu Sari |
| Item + jumlah | 2 × Coffee Latte, 1 × Kentang Goreng |
| Catatan item | Kurang manis, tanpa gula |
| Catatan order | Tambah sedotan |
| Total | Rp 40.000 |
| Metode bayar | Tunai / QRIS / Transfer |
| Uang diterima & kembalian | Rp 50.000 → Rp 10.000 |
| Nomor referensi (non-tunai) | QR-12345 |
| Nama kasir | Kasir Satu |

Bila pembayaran sudah diterima secara fisik, tetap tandai di buku sebagai **SUDAH BAYAR** agar tidak ditagihkan dua kali saat input ulang.

## 3. Setelah koneksi pulih

1. Muat ulang halaman aplikasi.
2. Pastikan shift kasir masih terbuka. Buka shift baru bila belum ada.
3. Buat order baru seperti biasa lewat halaman `/kasir`.
4. Isi catatan order dengan awalan **`INPUT ULANG`** diikuti jam dan keterangan singkat, misalnya:
   `INPUT ULANG 10:24 - internet mati, buku hal. 12`.
5. Masukkan item, catatan item, meja/nama, dan metode bayar sesuai buku.
6. Untuk pembayaran tunai yang sudah diterima saat offline, tetap catat uang diterima dan kembalian yang benar. Uang fisik tidak berubah; yang berubah hanya waktu pencatatan di sistem.
7. Beri tahu barista bahwa order tersebut adalah input ulang agar tidak dibuat dua kali.
8. Beri tahu owner bila ada transaksi offline yang perlu diperiksa saat rekap.

## 4. Saat closing

- Uang fisik di laci tetap dihitung dari buku + transaksi online.
- Kas seharusnya di sistem hanya memasukkan order yang sudah lunas dan tidak dibatalkan. Jika ada transaksi offline yang belum sempat diinput, selesaikan input ulang **sebelum** closing.
- Jika tidak memungkinkan, isi catatan selisih dengan jelas, misalnya:
  `Rp 40.000 transaksi offline 10:24 belum terinput, buku hal. 12`.
- Owner harus menyetujui penjelasan selisih tersebut.

## 5. Pencegahan

- Pastikan Wi-Fi/data router kedai stabil sebelum jam buka.
- Sediakan buku cadangan dan pulpen di meja kasir.
- Cek halaman **Admin → Status Sistem** secara berkala.
- Simpan nomor kontak admin/penyedia internet untuk respons cepat.
- Untuk klien dengan koneksi tidak stabil, jadwalkan diskusi Fase 2 tentang antrean offline yang lebih kuat (misalnya penyimpanan lokal + sinkronisasi aman).
