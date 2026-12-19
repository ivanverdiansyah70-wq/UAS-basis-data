# Matriks penerimaan Roda

Tanggal pengujian 20 Desember 2026 (WIB). Data pengujian operasional menggunakan database `roda_uas_test`, waktu domain terinjeksi dan unit dummy beridentitas acak. Dataset historis pengembangan tetap utuh.

| ID | Skenario dan bukti aktual | Status |
|---|---|---|
| T01 | Import pertama 709; kedua 0 ditambah, 709 dilewati di dev dan test. | Lulus |
| T02 | HTTP login salah 401, token salah 403, akses tanpa sesi ke dashboard, katalog, pengajuan, lacak, konfirmasi dan batal 401; demo/demo berhasil dan logout; `http-test.txt`. | Lulus |
| T03 | CRUD kategori dan mobil, duplikasi ditolak, SELECT sesudah edit, hapus dummy; PHP dan HTTP. | Lulus |
| T04 | Unit historis tak terhapus, nonaktif ketika alokasi ditolak. | Lulus |
| T05 | Dua detail satu kode, lacak dengan HP benar, HP salah dan duplikasi ditolak tanpa data parsial. | Lulus |
| T06 | Persetujuan penuh/sebagian/tolak; DP sebagian tertahan sampai konfirmasi. | Lulus |
| T07 | Versi tawaran lama ditolak, versi terkini berhasil. | Lulus |
| T08 | Dua proses PHP/PDO memakai baris mobil terkunci; satu DP/alokasi berhasil, lainnya konflik. | Lulus |
| T09 | DP pukul 21.00 ditolak; klik ganda tidak menduplikasi. | Lulus |
| T10 | Tarif terkunci Rp600.000; perubahan kategori setelah serah terima menjaga kategori historis. | Lulus |
| T11 | Tenggat awal 09.00 esok hari, dua kali +120 menit menghasilkan 13.00. | Lulus |
| T12 | Unit kembali terpisah, satu alokasi tersisa; pelunasan sebelum unit terakhir ditolak. | Lulus |
| T13 | Denda pada 15/16/75/76 menit = Rp0/25.000/25.000/50.000. | Lulus |
| T14 | DP Rp330.000, tagihan Rp1.725.000, pelunasan Rp1.395.000. | Lulus |
| T15 | Permintaan 20.55, proses 21.10: refund penuh, tanggal kas 21.10, alokasi lepas. | Lulus |
| T16 | No-show setelah tutup: satu DP dipertahankan, alokasi lepas. | Lulus |
| T17 | Trigger khusus DB tes memaksa error saat insert alokasi/delete alokasi; DP/refund/pengembalian rollback konsisten. | Lulus |
| T18 | SQL dan JS cocok seluruh periode, 6 bulan, tiga kategori, setiap bulan dan ranking; `baseline-test.txt` dan `mysql-dashboard.txt`. | Lulus |
| T19 | Pengajuan multi-unit dua kategori, masing-masing satu sewa kategori; kas sama. | Lulus |
| T20 | Refund lintas bulan mengurangi kas bulan berikutnya; periode kosong seri nol/ranking kosong. | Lulus |
| T21 | Simulasi server menambah total dan satu sewa, bentrok ditolak; CRUD terbaca melalui sesi petugas independen. | Lulus |
| T22 | Tanggal invalid, durasi pecahan, ID tidak ada ditolak; browser menyimpan dan menampilkan nama demo berisi `<b>contoh</b>` sebagai teks literal tanpa elemen HTML. | Lulus |
| T23 | Chrome headless CDP: layar katalog, login, CRUD, detail, dashboard, filter enam bulan, pagination, cari refund, lebar mobile 390; `browser.txt` dan PNG. | Lulus |
| T24 | Docker MySQL 8.4.13 dan PHP 8.3.38; backup/restore 709 pengajuan, 885 detail, kas Rp401.354.000; restart dan baseline kembali lulus. | Lulus |

Tes tambahan FK menolak detail duplikat, alokasi merujuk mobil berbeda, dan refund tanpa DP induk. Enam tes JavaScript awal juga lulus. Log utama: `integration.txt`, `http-test.txt`, `baseline-test.txt`, `npm-test.txt`, `browser.txt`, `mysql-integritas.txt` di `docs/bukti/`.

Bukti screenshot berupa tangkapan browser aktual. Database operasional untuk uji web lokal berada di `roda_uas_dev` dan data transaksi uji tidak digunakan pada database hosting.

Siklus lengkap melalui UI pada database tes juga lulus, kode SW-7614AA24B8D81969. Bukti `browser-workflow.txt` dan `alur-*.png` menunjukkan pengajuan, pelacakan, keputusan, DP, serah terima, dua perpanjangan, pengembalian per unit, tagihan, dan pelunasan.

Hosting: https://rental.horidev.my.id/ telah lulus pengujian HTTPS publik, login cookie Secure, dashboard 36 dan 6 bulan, proteksi document root, serta screenshot katalog/dashboard/grafik. Docker Compose pada VM 103 web dan DB sehat. Lihat docs/bukti/vm-final.txt, public-http.txt, public-browser.txt dan hosting-*.png.

Revisi satu panel (20 Desember 2026): login adalah halaman awal, Buat pengajuan dan Lacak & konfirmasi tersedia di sidebar dashboard. Pengujian siklus transaksi dan screenshot diulang dengan akun demo. Endpoint operasional ditolak tanpa sesi. Hosting mengembalikan HTTP 302 ke login untuk root dan 401 untuk katalog tanpa sesi. Baseline historis tetap cocok; satu pengajuan tambahan pada VM disimpan sebagai data aktivitas pengguna.