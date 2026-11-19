# Praktikum P9 — Unggah dan Verifikasi Pembayaran DP

## Fitur yang ditambahkan
1. Penyewa membuka menu **Pembayaran DP** untuk melihat tagihan DP dari transaksi checkout.
2. Penyewa mengunggah bukti transfer berupa JPG, PNG, atau WEBP dengan ukuran maksimal 3 MB.
3. Sistem memeriksa kepemilikan tagihan berdasarkan sesi penyewa, memvalidasi MIME dan gambar, lalu menyimpan nama file acak.
4. Admin membuka menu **Verifikasi Pembayaran** untuk memeriksa bukti.
5. Admin dapat menerima atau menolak pembayaran. Pembayaran valid mengubah status sewa `diajukan` menjadi `disetujui`. Pembayaran ditolak tetap berstatus sewa `diajukan`, sehingga penyewa dapat mengirim ulang bukti.
6. Proses perubahan status menggunakan prepared statement dan transaksi database. Aksi POST menggunakan token CSRF dan pola Post-Redirect-Get.

## File yang ditambahkan/diubah
- `application/models/Pembayaran_model.php`
- `application/controllers/Pembayaran_controller.php`
- `application/views/pembayaran/penyewa.php`
- `application/views/admin/verifikasi_pembayaran.php`
- `application/config/routes.php`
- `application/views/templates/sidebar.php`
- `application/views/katalog/navbar.php`
- `uploads/pembayaran/.htaccess`

## Persiapan
1. Ekstrak proyek ke `C:\laragon\www\dpwl-2522500026`.
2. Jalankan Apache dan MySQL melalui Laragon.
3. Pastikan database `db_dpwl_seldelio026` sudah diimpor dari file SQL proyek yang digunakan pada praktikum sebelumnya.
4. Pastikan akun database di `application/config/database.php` sesuai konfigurasi Laragon.
5. Pastikan folder `uploads/pembayaran` dapat ditulis oleh PHP. Folder dibuat otomatis saat unggah pertama.
6. Buka `http://localhost/dpwl-2522500026/`.

## Skenario pengujian
| No | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Penyewa belum login membuka `/pembayaran` | Dialihkan ke halaman login penyewa |
| 2 | Penyewa checkout transaksi | Satu tagihan DP 30% berstatus `pending` tercatat |
| 3 | Penyewa mengunggah JPG/PNG/WEBP valid maksimal 3 MB | Nama file bukti tersimpan dan status tetap `pending` |
| 4 | Penyewa mengunggah file selain gambar atau lebih dari 3 MB | Unggahan ditolak |
| 5 | Penyewa mencoba mengunggah bukti milik akun lain | Tidak dapat mengubah pembayaran akun lain |
| 6 | Admin belum login membuka verifikasi | Dialihkan ke login admin |
| 7 | Admin menerima pembayaran yang memiliki bukti | Status pembayaran `valid`, status sewa `disetujui` |
| 8 | Admin menolak pembayaran yang memiliki bukti | Status pembayaran `invalid`; penyewa dapat kirim ulang |
| 9 | Admin memproses pembayaran yang sudah diverifikasi | Ditolak karena status bukan `pending` |
| 10 | POST tanpa token CSRF yang benar | Ditolak dengan HTTP 403 |

> Catatan: Isi kolom hasil aktual, tanggal pengujian, dan lampirkan tangkapan layar setelah menjalankan pengujian pada komputer sendiri. Pengujian runtime belum dapat dilakukan di lingkungan Laragon pengguna.

## Git
```bash
git add .
git commit -m "menambahkan unggah dan verifikasi pembayaran DP P9"
git push origin main
```
