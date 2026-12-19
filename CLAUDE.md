# Sistem Penyewaan Kendaraan

Proyek UAS Sistem Basis Data dan Web untuk mengelola penyewaan kendaraan dan menampilkan grafik yang mudah dibaca.

Lingkup implementasi mencakup panel petugas tunggal untuk pengujian alur pelanggan, CRUD, transaksi PHP/MySQL dan dashboard 36 bulan. Gunakan [README.md](README.md) untuk menjalankan aplikasi.

## Dokumen proyek

- [KONTEKS.md](KONTEKS.md) memuat tujuan, ketentuan UAS, dan bukti yang akan disiapkan untuk penilaian.
- [PERANCANGAN.md](PERANCANGAN.md) memuat agenda diskusi, opsi rancangan, daftar keputusan bernomor, dan rencana verifikasi.
- [PRD.md](PRD.md) memuat alur kerja, aturan bisnis, kriteria penerimaan, dan penerapan referensi Shadcnblocks Admin serta Shadcn Admin pada panel petugas.
- [BASIS-DATA.md](BASIS-DATA.md) memuat ERD, kamus data, normalisasi, integritas transaksi, dan data uji.

## Ketentuan teknis

- Modelkan penyewaan mobil lepas kunci di satu lokasi. Pelanggan memilih satu atau beberapa unit untuk mulai disewa pada hari pengajuan. Pelanggan memakai kode pengajuan dan nomor HP untuk pelacakan. Petugas login untuk memproses pengajuan.
- Kunci tarif per unit saat persetujuan dan kunci ketersediaan setelah DP tercatat. Patuhi aturan pergantian status, pengembalian per unit, denda, perpanjangan, serta pembaruan pembayaran dan ketersediaan di PRD dan rancangan basis data.
- Gunakan MySQL dengan Laragon untuk pengembangan lokal. Target deploy adalah Docker di server rumah pengguna. Cara akses penilai masih dibahas.
- Gunakan PHP native dengan PDO, HTML dan JavaScript murni, serta Tailwind CSS untuk aplikasi utama. Pakai shadcn/ui Chart dengan React dan Recharts khusus untuk grafik.
- Sediakan website CRUD dan grafik pendapatan, jumlah sewa, serta mobil terlaris dari data simulasi. Pilihan visualisasi yang disepakati adalah shadcn/ui Chart.
- Targetkan data simulasi 12 mobil, 3 kategori, dan sekitar 120 pengajuan selama enam bulan. Tonjolkan ketersediaan hari ini dan penanda keterlambatan pada panel petugas.
- Siapkan repo GitHub berisi frontend, backend, dan laporan Bab I–V. PPT dan video adalah bagian dari pengumpulan.

## Cara melanjutkan

1. Baca catatan keputusan dan acuan dosen sebelum mengubah lingkup atau teknologi.
2. Cocokkan setiap perubahan dengan PRD dan rancangan basis data. Catat keputusan yang mengubah ERD, kamus data, rancangan UI, atau definisi grafik.
3. Lacak fitur dari kebutuhan ke model data, halaman yang menjalankannya, dan kriteria penerimaan.
4. Setelah implementasi dimulai, verifikasi perubahan melalui alur aplikasi dan cocokkan angka grafik dengan kueri MySQL yang memakai periode serta filter yang sama. Simpan hasil yang relevan untuk laporan dan demo.
