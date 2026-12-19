# Konteks UAS Sistem Basis Data dan Web

Lingkup implementasi mencakup aplikasi penyewaan lengkap dalam satu panel petugas, dashboard admin, data mentah, dan tiga grafik dari 36 bulan simulasi. Pengujian alur pelanggan dilakukan melalui panel yang sama setelah login. [README](README.md) menjelaskan cara menjalankan aplikasi dan dataset.

## Tujuan proyek

**Sistem Penyewaan Kendaraan** adalah studi kasus UAS untuk merancang basis data, membuat website yang mengelola transaksi penyewaan, dan menyajikan data dalam grafik yang mudah dibaca. Pengunjung dashboard perlu dapat memahami periode, satuan, dan arti setiap angka. Rancangan harus menjelaskan dari mana angka tersebut berasal dan bagaimana hasilnya dapat diperiksa dari transaksi sumber.

Sumber ketentuan tahap ini adalah instruksi tugas yang disampaikan di chat. Rincian studi kasus dari dosen dan contoh perancangan UTS masih perlu dikonfirmasi melalui diskusi atau dokumen yang diberikan kelompok.

## Ketentuan yang sudah diberikan

| Aspek | Ketentuan |
| --- | --- |
| Pengerjaan | Dikerjakan berkelompok. Studi kasus diberikan oleh dosen. Perancangan basis data mengikuti cara pengerjaan UTS. |
| Alur bisnis | Jelaskan proses bisnis dan turunkan kebutuhan data dari proses tersebut. |
| Aplikasi | Website CRUD dengan frontend dan backend. |
| Studi kasus | Penyewaan mobil lepas kunci di satu lokasi. Pelanggan memilih beberapa unit untuk mulai sewa pada hari pengajuan, lalu melacak dan mengonfirmasi tawaran dengan kode pengajuan dan nomor HP. Petugas login dan dapat menyetujui sebagian unit. |
| Tarif dan pembayaran | Tarif per unit dikunci saat persetujuan. DP 30% mengunci unit. Pelunasan dibayar setelah mobil terakhir kembali. Durasi efektif dibulatkan per 24 jam. Denda per mobil Rp25.000 per jam yang dimulai setelah toleransi 15 menit. Jam tutup simulasi 21.00 WIB. |
| Basis data dan hosting | Gunakan MySQL melalui Laragon saat pengembangan. Website ditargetkan berjalan di server rumah pengguna dengan Docker. |
| Batasan teknologi | Aplikasi utama memakai PHP native dengan PDO, HTML dan JavaScript murni, serta Tailwind CSS. Gunakan shadcn/ui Chart dengan React dan Recharts khusus untuk grafik. |
| Analitik | Gunakan data simulasi. Prioritaskan pendapatan, jumlah sewa, dan mobil terlaris. Menurut klarifikasi pengguna, Data Studio merupakan opsi visualisasi. Proyek ini memakai shadcn/ui Chart. |
| Data dan inovasi | Target 12 mobil dalam 3 kategori dan sekitar 120 pengajuan selama 6 bulan. Fitur inovasi yang ditonjolkan adalah ketersediaan unit hari ini dan penanda keterlambatan di panel petugas. |
| Penilaian | UI, rancangan basis data, visualisasi, fungsionalitas, serta inovasi dan hosting/deploy. |
| Pengumpulan | Laporan Bab I–V, repositori GitHub berisi frontend, backend, dan laporan, serta PPT dan video penjelasan. |

## Cakupan tahap ini

Tahap perancangan menghasilkan [agenda keputusan](PERANCANGAN.md), [PRD dan alur bisnis](PRD.md), [ERD dan rancangan basis data](BASIS-DATA.md), serta panduan proyek di [CLAUDE.md](CLAUDE.md). Aturan yang belum disepakati ditandai sebagai detail terbuka.

## Informasi yang dibutuhkan dari kelompok atau dosen

1. Referensi UI panel petugas sudah dicatat di [PRD](PRD.md#referensi-ui-panel-petugas). Contoh laporan dan ketentuan UTS untuk notasi ERD, tabel relasi, atau bukti normalisasi masih menyusul.
2. Tanggal pengumpulan, jumlah anggota, dan format khusus laporan, PPT, atau video.
3. Periode kalender untuk enam bulan data simulasi serta fitur tambahan yang diwajibkan dosen.
4. Cara dosen mengakses website pada server rumah.

## Pemetaan penilaian ke hasil yang akan ditunjukkan

| Aspek penilaian | Usulan bukti saat demo |
| --- | --- |
| UI | Tampilkan layar transaksi dan dashboard pada desktop dan layar kecil. Tunjukkan penggunaan filter dan tampilan saat data kosong. |
| Basis data | Tunjukkan ERD, hasil normalisasi, kamus data, dan contoh relasi transaksi yang dibaca dari MySQL. |
| Visualisasi | Jelaskan arti satu grafik, ubah periodenya, dan cocokkan salah satu angka dengan hasil kueri MySQL. |
| Fungsionalitas | Buat satu transaksi dari awal hingga selesai. Tunjukkan operasi CRUD yang disepakati dan respons saat data atau jadwal tidak valid. |
| Inovasi dan deploy | Demonstrasikan fitur inovasi yang disepakati dan akses aplikasi dari lingkungan penilaian yang disepakati. |
