# Panduan Onboarding Klien Baru

Dokumen ini dipakai teknisi/partner saat memasang Narindra POS ke kedai kopi baru. Tidak ada nama klien yang perlu diubah di kode; semua identitas diisi lewat wizard `/install` dan pengaturan admin.

## 1. Sebelum kunjungan

| Item | Catatan |
| --- | --- |
| Hosting | PHP 8.3+, MySQL 8 / MariaDB 10.6+, Apache + mod_rewrite, cron tersedia |
| Domain & HTTPS | Siapkan domain/SNI dan sertifikat SSL |
| Database | Satu database kosong + user dengan hak penuh |
| Akun admin | Username/password awal yang akan dibuat di wizard |
| Identitas toko | Nama, alamat, telepon, logo, footer struk |
| Menu | Daftar kategori, produk, harga, status habis |
| Perangkat | 1–2 HP/tablet kasir, 1 tablet barista, 1 perangkat owner/admin |
| Printer | Model printer belum ditentukan; rilis ini memakai dialog browser/PDF |

Mintalah data di atas dalam satu formulir tertulis agar tidak bolak-balik.

## 2. Build dan upload

1. Di komputer lokal: `bash scripts/build-release.sh v1.0.0`.
2. Pastikan aset frontend sudah di-build; server hosting tidak perlu Node.
3. Upload ZIP ke hosting dan ekstrak sesuai [DEPLOY.md](DEPLOY.md).
4. Arahkan document root ke folder `public/`.
5. Pastikan `.env`, `storage/`, `app/`, `config/`, `routes/`, `database/`, dan `vendor/` tidak bisa diakses langsung dari web.

## 3. Wizard pemasangan

1. Buka `https://domain-anda/install`.
2. Periksa hasil cek syarat sistem. Jika ada yang merah, perbaiki dulu.
3. Isi koneksi database (host, nama, user, password).
4. Isi **Nama toko**, alamat, telepon, dan footer struk.
5. Buat akun admin pertama (username, password minimal 8 karakter).
6. Centang **Muat menu contoh** bila klien belum punya daftar menu final.
7. Kirim. Wizard akan menulis `.env` + `APP_KEY`, migrasi, membuat admin, dan menyimpan pengaturan toko.
8. Buka `/install` lagi — harus 404.

## 4. Branding white-label

- Nama toko, alamat, telepon, logo, dan footer struk diubah di **Admin → Pengaturan**.
- Logo: JPG/PNG/WebP, maksimal 2 MB.
- Manifest PWA mengambil nama toko dari pengaturan, jadi tidak perlu mengubah kode.
- Jangan memasukkan nama klien ke `README`, komentar kode, seeder, atau file rilis.

## 5. Menu dan pengguna

1. Buat kategori lalu produk di **Admin → Kategori/Produk**.
2. Isi harga dalam rupiah penuh, misalnya `15000`.
3. Tandai menu yang habis dengan tombol **Habis**.
4. Buat akun untuk kasir, barista, owner, dan admin bila diperlukan.
5. Pastikan setiap orang mendapat username/password sendiri. Jangan pakai satu akun bersama.

## 6. Konfigurasi operasional

| Pengaturan | Rekomendasi |
| --- | --- |
| Lebar kertas | Sesuai printer: 58 mm atau 80 mm |
| Cetak otomatis | Aktifkan bila dialog browser tidak mengganggu kasir |
| Ambang terlambat | 10 menit |
| Interval polling | 4 detik |
| Pecahan uang | Sesuai pecahan yang beredar, mis. 100000,…,1000 |
| Cron | `* * * * * php /path/artisan schedule:run >> /dev/null 2>&1` |

Uji backup manual di **Admin → Backup Database**, lalu unduh filenya. Jelaskan kepada klien bahwa salinan di luar hosting tetap tanggung jawab mereka.

## 7. Pelatihan dan UAT

1. Serahkan [PANDUAN-KASIR.md](PANDUAN-KASIR.md), [PANDUAN-BARISTA.md](PANDUAN-BARISTA.md), [PANDUAN-OWNER.md](PANDUAN-OWNER.md), dan [PANDUAN-ADMIN.md](PANDUAN-ADMIN.md).
2. Jelaskan [PANDUAN-INTERNET-MATI.md](PANDUAN-INTERNET-MATI.md) dan pastikan buku cadangan tersedia.
3. Isi [QA-CHECKLIST.md](QA-CHECKLIST.md) bersama klien pada HP Android, iPhone, dan tablet.
4. Lakukan simulasi satu sesi jam sibuk dengan kasir dan barista asli tanpa bantuan teknisi.
5. Minta owner menandatangani berita acara UAT di checklist.
6. Data latihan bisa dibuat dengan `php artisan db:seed --class=DemoSeeder` **hanya di lingkungan uji**, lalu dibersihkan sebelum go-live.

## 8. Go-live dan pilot

- Mulai dengan shift dan modal awal yang benar.
- Minggu pertama: tetap catat manual di buku sebagai cadangan.
- Pantau omzet rekap vs uang fisik setiap hari.
- Pantau selisih kas dan alasan pembatalan.
- Setelah 2 minggu operasional, evaluasi permintaan Fase 2 bersama owner.

## 9. Serah terima

Berikan kepada klien:

- URL aplikasi dan kredensial akun (terpisah, jangan di chat yang sama);
- prosedur backup/restore ([RESTORE.md](RESTORE.md)) dan update ([UPDATE.md](UPDATE.md));
- daftar perangkat yang sudah diuji;
- hasil QA/UAT yang sudah ditandatangani;
- kontak technician dan jam respons.
