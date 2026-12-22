# POS Dilla Dish

Aplikasi kasir (POS) berbasis PHP 8+ dan MySQL/MariaDB untuk Dilla Dish. Tampilan mengikuti sistem desain Stitch (Tailwind Play CDN, font Barlow Semi Condensed + Instrument Sans, Material Symbols), sehingga butuh koneksi internet saat halaman dibuka.

## Halaman

| Halaman | Akses | Fungsi |
| --- | --- | --- |
| `index.php` | publik | Masuk (tombol isi cepat hanya muncul untuk akun contoh yang benar-benar ada di basis data) |
| `install.php` | publik (hanya saat belum ada pengguna) | Membuat akun admin pertama; **hapus setelah terpasang** |
| `pos.php` | kasir & admin | Transaksi Baru: pilih menu, atur jumlah & diskon (keranjang disimpan di `sessionStorage` `dd_cart`) |
| `pembayaran.php` | kasir & admin | Ringkasan tagihan, Tunai / QRIS / Transfer, validasi uang kurang, potong stok dengan `FOR UPDATE` dalam satu transaksi |
| `struk.php` | kasir & admin | Struk transaksi + cetak (`window.print()`) |
| `riwayat.php` | kasir & admin | Riwayat transaksi dengan filter tanggal & pencarian nomor, dialog detail, cetak ulang |
| `dasbor.php` | admin | Ringkasan penjualan hari ini + daftar stok menipis/habis |
| `menu.php` | admin | Daftar menu, kategori, stok (tab Daftar Menu / Stok, filter Semua/Menipis/Habis), tambah/ubah/hapus (soft delete `aktif=0`), sesuaikan stok |
| `laporan.php` | admin | Laporan penjualan Harian/Mingguan/Bulanan, rentang tanggal, grafik tren, tabel + kartu seluler, ekspor CSV |
| `users.php` | admin | Tambah/ubah akun, ubah peran cepat, aktif/nonaktif (tidak bisa menurunkan/menonaktifkan akun sendiri) |

## Instalasi

1. Salin folder ini ke `htdocs/pos-dilla`.
2. Impor `database.sql` lewat phpMyAdmin (mis. basis data `pos_dilla`).
3. Sesuaikan koneksi basis data di `config.php` (default: `localhost`, port `3307`, pengguna `root`, tanpa kata sandi). Konstanta lain:
   - `PAJAK` — persen pajak (default `0`), dipakai di semua label pajak.
   - `STOK_MENIPIS` — ambang batas stok menipis (default `5`).
   - `REKENING_TUJUAN` — teks rekening tujuan untuk metode Transfer.
4. Buka `http://localhost/pos-dilla/install.php`, buat admin, lalu **HAPUS `install.php`**.
5. Ganti menu contoh dengan data asli.

## Data contoh yang sedang terpasang

Basis data lokal saat ini sudah berisi data contoh agar tampilan bisa langsung dicoba:

- Akun: `admin.dilla` / `admin123` — Resta Aldilla (Admin), `kasir.sari` / `kasir123` — Sari Wulandari (Kasir), `kasir.budi` / `kasir123` — Budi Santoso (Kasir).
- 3 kategori, 9 menu, dan beberapa transaksi contoh bertanggal 20–22 Des 2026.

Untuk memulai dari nol: impor ulang `database.sql`, atau kosongkan tabel `pengguna` lalu buka `install.php`.

## Catatan

- Semua formulir POST memakai token CSRF sesi; peran diperiksa di server (`wajib('admin')`).
- QRIS/transfer dikonfirmasi manual oleh kasir. Gunakan HTTPS bila diakses lewat jaringan.
- Cadangan harian: `mysqldump -u root pos_dilla > cadangan.sql` (jadwalkan).
