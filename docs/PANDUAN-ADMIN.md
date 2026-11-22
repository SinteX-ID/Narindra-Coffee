# Panduan Admin

Panduan singkat untuk peran **Admin sistem** / teknisi klien. Halaman utama: `/admin`. Admin bertanggung jawab atas data master, branding, pengguna, dan pemeliharaan aplikasi.

## 1. Kategori dan menu

1. Buka **Admin → Kategori** untuk menambah/mengubah urutan kategori atau menonaktifkannya.
2. Buka **Admin → Produk** untuk mengisi kode, nama, kategori, harga, gambar, dan urutan.
3. Gunakan tombol **Habis** untuk menandai menu yang sedang tidak tersedia tanpa menghapusnya.
4. Nonaktifkan produk/kategori bila tidak dipakai; keduanya akan hilang dari daftar kasir.

Perubahan harga **tidak mengubah order lama** karena tiap item order menyimpan snapshot nama dan harga. Setiap perubahan harga tercatat di audit log.

## 2. Pengguna

1. Buka **Admin → Pengguna** untuk menambah pengguna baru.
2. Isi nama, username, peran (`kasir`, `barista`, `owner`, `admin`), dan status aktif.
3. Password minimal 8 karakter. Gunakan **Reset Password** bila pengguna lupa.
4. Pengguna yang sudah memiliki transaksi **tidak bisa dihapus**; cukup dinonaktifkan.
5. Anda tidak bisa menonaktifkan atau menghapus akun sendiri.

## 3. Pengaturan toko (branding)

Buka **Admin → Pengaturan**:

| Field | Fungsi |
| --- | --- |
| Nama toko | Muncul di struk, manifest PWA, dan antarmuka |
| Alamat & telepon toko | Muncul di struk |
| Logo | Muncul di antarmuka/struk; JPG/PNG/WebP maksimal 2 MB |
| Footer struk | Teks penutup struk |
| Lebar kertas | 58 mm atau 80 mm |
| Cetak otomatis | Membuka dialog cetak setelah pembayaran |
| Pecahan uang | Daftar nominal untuk hitung closing |
| Ambang terlambat | Menit sebelum kartu barista ditandai Terlambat |
| Interval polling | 3–5 detik disarankan |

Perubahan langsung berlaku tanpa deploy ulang. Pastikan tidak ada nama klien yang ditanam di kode; semua identitas toko diisi di sini atau lewat wizard `/install`.

## 4. Backup dan status sistem

1. Buka **Admin → Backup Database** untuk melihat daftar file `.sql.gz`.
2. Tekan **Jalankan Backup** bila perlu backup manual.
3. Tekan **Unduh** untuk menyimpan file backup ke komputer Anda. Simpan juga salinan di luar server.
4. Buka **Admin → Status Sistem** untuk melihat versi aplikasi/PHP, koneksi database, ruang disk, dan backup terakhir.
5. Backup otomatis berjalan via cron `schedule:run` tiap hari pukul 02.00 WIB. Retensi: 14 backup harian + 8 mingguan.

Prosedur pemulihan ada di [RESTORE.md](RESTORE.md). Uji restore secara berkala pada data uji, bukan langsung pada produksi.

## 5. Audit log

Halaman **Audit Log** mencatat login gagal, ubah harga, ubah pengguna, ubah pengaturan, pembatalan, cetak ulang, dan closing. Gunakan filter sebelum menelusuri. Log bersifat read-only.

## 6. Pemasangan dan update

- Untuk klien baru, ikuti [PANDUAN-ONBOARDING-KLIEN.md](PANDUAN-ONBOARDING-KLIEN.md) dan [DEPLOY.md](DEPLOY.md).
- Untuk update versi, ikuti [UPDATE.md](UPDATE.md).
- `/install` hanya tersedia sebelum pemasangan selesai, lalu terkunci otomatis.
- Data demo untuk latihan: `php artisan db:seed --class=DemoSeeder` — **jangan dijalankan di produksi**.

## 7. Kebersihan operasional

- Simpan `.env` di luar document root dan jangan pernah membagikannya.
- Pastikan `APP_DEBUG=false` di produksi dan seluruh akses memakai HTTPS.
- Pastikan cron hosting tidak terhapus saat panel di-update.
- Beri tahu owner bila peringatan backup basi (>36 jam) muncul.
