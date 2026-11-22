# Panduan Barista

Panduan singkat untuk peran **Barista**. Halaman utama adalah `/barista`, bisa dibuka di tablet di area bar. Daftar diperbarui otomatis lewat polling setiap 3–5 detik; tidak perlu menekan refresh.

## 1. Masuk

Gunakan username dan password yang diberikan admin. Jika Anda juga diberi akses melihat rekap, Anda tetap **tidak bisa** mengubah status order selain melalui tombol yang tersedia di halaman barista.

## 2. Membaca antrean

Kartu order menampilkan:

- nomor order (`#0001`) dan waktu masuk antre;
- tipe (Dine-in/Takeaway), nomor meja atau nama pelanggan;
- daftar item, jumlah, dan catatan seperti `less sugar`;
- status: **Antre**, **Proses**, **Selesai**, atau **Dibatalkan**;
- timer sejak order masuk. Order yang terlambat disorot dengan ikon dan teks **Terlambat**.

Urutannya dari order paling lama. Ikuti urutan ini kecuali ada kesepakatan lain dengan kasir/owner.

## 3. Memproses order

1. Tekan **Mulai Proses** pada kartu berstatus Antre.
2. Status berubah menjadi **Proses** dan waktu mulai tercatat.
3. Siapkan minuman/makanan sesuai catatan item.
4. Tekan **Selesai**. Waktu selesai tercatat dan kartu pindah ke grup Selesai.
5. Serahkan pesanan ke pelanggan/meja yang tertera.

Tombol akan dinonaktifkan saat sistem masih memproses. Jika dua perangkat menekan tombol yang sama bersamaan, salah satu akan menerima pesan konflik; muat ulang status dan lanjutkan sesuai kondisi terbaru.

## 4. Order dibatalkan

Jika owner/admin membatalkan order lunas, kartu akan menampilkan **Order dibatalkan** beserta alasannya. Tekan **Mengerti** untuk menutup kartu. Jangan menyiapkan pesanan tersebut.

## 5. Suara notifikasi

1. Tekan **Aktifkan suara** sekali setelah halaman dibuka (browser memerlukan interaksi pengguna).
2. Bunyi akan diputar saat ada order baru.
3. Jika suara tidak keluar, periksa volume perangkat dan izin audio browser.

## 6. Perilaku saat koneksi bermasalah

Jika indikator koneksi menunjukkan Offline, daftar tidak diperbarui dan tombol dinonaktifkan. Jangan menekan tombol berulang kali. Beri tahu kasir/owner, lalu muat ulang halaman setelah koneksi pulih. Untuk prosedur pencatatan manual, lihat [PANDUAN-INTERNET-MATI.md](PANDUAN-INTERNET-MATI.md).

## 7. Yang tidak bisa dilakukan barista

- Membuat atau membayar order.
- Membatalkan order.
- Mengubah status selain tombol **Mulai Proses** dan **Selesai**.
- Mengubah menu, harga, pengaturan, atau melihat rekap keuangan.

Jika ada menu habis, beri tahu admin agar ditandai **Habis** di pengaturan menu.
