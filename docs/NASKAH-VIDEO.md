# Materi video demo Roda

Gunakan rekaman yang menunjukkan proses dari browser serta bukti SQL di terminal. Login memakai akun demo yang dikelola kelompok. Seluruh data yang ditampilkan bersifat sintetis.

| Durasi usulan | Visual | Narasi |
|---|---|---|
| 0:00–0:30 | Login dan dashboard Roda | Sistem sewa mobil lepas kunci satu lokasi, pengajuan pada hari yang sama. |
| 0:30–1:20 | ERD dan DDL | Pengajuan memiliki banyak detail sewa. Alokasi aktif membatasi satu unit dalam satu transaksi aktif. Pembayaran merujuk pengajuan. |
| 1:20–2:10 | Login dan CRUD kategori/mobil | Tambah master dummy, baca, edit tarif, hapus jika belum memiliki histori. |
| 2:10–3:00 | Buat pengajuan, pilih dua unit dan lacak dari panel | Nama dan nomor HP bersama kode pengajuan digunakan untuk memeriksa status. |
| 3:00–4:00 | Petugas memutuskan, konfirmasi, DP | DP 30% dikunci bersama alokasi dalam satu transaksi. Persetujuan sebagian memerlukan konfirmasi versi terkini. |
| 4:00–5:30 | Serah terima, perpanjangan, pengembalian | Tenggat awal mengikuti waktu aktual, perpanjangan per unit. Unit kembali tersedia setelah diperiksa; saldo setelah unit terakhir kembali. |
| 5:30–6:30 | Dashboard dan filter | Pendapatan kas berdasarkan pembayaran, jumlah sewa berdasarkan serah terima, peringkat dari detail historis. Bandingkan enam bulan Rp69.020.500 dan 98 sewa. |
| 6:30–7:20 | Ketersediaan, keterlambatan, tes | T08 dua proses DP, T13 denda, T17 rollback, T24 restart. |
| 7:20–8:00 | URL hosting dan repository | Tampilkan health endpoint serta repo, simpulkan integritas data dan hasil. |

Untuk menunjukkan pengembalian penuh tanpa menunggu satu hari, gunakan database khusus tes atau demo backend pada dashboard; skenario integrasi contoh memanipulasi jam domain, bukan jam sistem. Jangan mengubah data historis untuk merekam video. Bahan visual tersedia di `docs/bukti/` dan perintah SQL di `database/queries/`.

Isi identitas kampus, prodi, dosen dan anggota pada rekaman kelompok sesuai ketentuan. PPT dan laporan dibuat oleh kelompok sesuai arahan pengguna pada sesi implementasi.

Tersedia video demonstrasi berteks [demo-roda.webm](demo-roda.webm) berisi 16 tangkapan aktual (sekitar 48 detik, 1920×1080). Playback telah diuji di Chrome. Video ini dapat digunakan sebagai sisipan visual; narasi suara dan identitas kelompok disesuaikan oleh kelompok.
