# PRD Sistem Penyewaan Kendaraan

> Implementasi memakai satu panel petugas untuk seluruh pengujian, termasuk pembuatan pengajuan, pelacakan dan konfirmasi pelanggan, transaksi lengkap, master CRUD, dashboard MySQL dan inovasi ketersediaan/keterlambatan. Rincian menjalankan aplikasi ada di [README](README.md).

Dokumen ini mencatat rancangan produk berdasarkan keputusan diskusi. Referensi UI panel petugas dan susunan dashboard dijelaskan di bagian navigasi. Rancangan basis data ada di [BASIS-DATA.md](BASIS-DATA.md).

## 1. Tujuan dan lingkup

Website melayani penyewaan mobil lepas kunci di satu lokasi. Pelanggan dapat memilih beberapa mobil untuk mulai disewa pada hari yang sama. Petugas memproses pengajuan, mencatat DP, serah terima, pengembalian, perpanjangan, dan pelunasan. Dashboard petugas merangkum hasil penyewaan dari MySQL dengan dataset simulasi.

| Pengguna | Kebutuhan |
| --- | --- |
| Pelanggan | Melihat katalog dan tarif, memilih unit, mengirim pengajuan dengan nama dan nomor HP, serta memantau status memakai kode pengajuan dan nomor HP. |
| Petugas | Login, mengelola armada, memutuskan pengajuan, memproses pembayaran dan penggunaan tiap mobil, serta memeriksa dashboard. |

Ketentuan utama adalah aplikasi PHP native dengan PDO, HTML dan JavaScript murni, serta Tailwind CSS. Elemen grafik memakai shadcn/ui Chart dengan React dan Recharts. MySQL berjalan melalui Laragon saat pengembangan dan website ditargetkan berjalan dengan Docker di server rumah.

## 2. Alur bisnis

```mermaid
flowchart TD
    A["Pelanggan memilih unit dan mengirim pengajuan hari ini"] --> B["Petugas memeriksa dan memutuskan unit yang disetujui"]
    B -->|Semua ditolak| R["Ditolak"]
    B -->|Sebagian| C["Pelanggan mengonfirmasi daftar unit"]
    B -->|Semua| D["Menunggu DP"]
    C --> D
    D -->|Melewati jam tutup| E["Persetujuan kedaluwarsa"]
    D -->|Sebelum jam tutup| F{"Semua unit masih tersedia?"}
    F -->|Ada konflik| G["Petugas menawarkan unit yang masih tersedia"]
    G -->|Ada unit untuk ditawarkan| C
    G -->|Semua tidak tersedia| R
    F -->|Tersedia| H["Petugas mencatat DP dan mengunci unit"]
    H -->|Serah terima| I["Serah terima bersama dan catat tenggat tiap unit"]
    H -->|Pembatalan pelanggan diproses| X["Catat pengembalian DP dan lepas unit"]
    H -->|Tidak datang hingga jam tutup| Y["Petugas mencatat DP hangus dan melepas unit"]
    I --> J["Catat pengembalian tiap unit atau setujui perpanjangan sebelum tenggat"]
    J -->|Ada unit masih disewa| J
    J -->|Mobil terakhir kembali| K["Petugas menghitung dan mencatat pelunasan"]
    K --> L["Selesai"]
```

Pelanggan dapat meminta pembatalan sebelum serah terima, termasuk saat pengajuan belum disetujui. Jika DP telah tercatat dan permintaan disampaikan sebelum jam tutup, petugas mengembalikan DP dan melepas unit saat memprosesnya, termasuk setelah tutup. Jika pelanggan tidak datang hingga jam tutup setelah membayar DP dan tidak meminta batal sebelum tutup, petugas membatalkan pengajuan, mencatat DP hangus, dan melepas unit.

| Status pengajuan | Arti dan transisi |
| --- | --- |
| Diajukan | Menunggu petugas. Petugas dapat menyetujui, menawarkan sebagian unit, atau menolak. |
| Menunggu konfirmasi | Pelanggan memeriksa daftar unit yang diusulkan. Konfirmasi membawa pengajuan ke tahap menunggu DP. |
| Menunggu DP | Menampilkan unit yang akan disewa dan besaran DP. Jika ada konflik, petugas menawarkan ulang unit yang tersedia. |
| Siap serah terima | DP tercatat dan seluruh unit yang dikonfirmasi terkunci. |
| Dalam sewa | Semua unit telah diserahkan bersama. Petugas dapat mencatat perpanjangan atau pengembalian per unit. |
| Menunggu pelunasan | Mobil terakhir telah kembali. Tagihan akhir sudah dapat dihitung. |
| Selesai | Seluruh unit kembali dan jumlah tagihan sudah dibayar. |
| Ditolak, dibatalkan, atau kedaluwarsa | Pengajuan ditutup sesuai penyebab. Pembatalan pelanggan dan ketidakhadiran dibedakan dalam riwayat karena perlakuan DP berbeda. |

## 3. Aturan bisnis

| ID | Aturan |
| --- | --- |
| B01 | Pengajuan dan awal sewa berada pada hari operasional yang sama di WIB. Persetujuan yang belum dibayar berakhir saat jam tutup, dengan nilai simulasi 21.00 WIB yang disimpan sebagai pengaturan. |
| B02 | Pelanggan memilih unit fisik. Tarif per unit dikunci saat petugas menyetujui unit. Persetujuan sebagian dan tawaran ulang setelah konflik memerlukan konfirmasi pelanggan atas daftar final. |
| B03 | DP sebesar 30% dari tagihan dasar unit yang dikonfirmasi. Bulatkan hasil ke rupiah terdekat dengan pecahan 0,5 dibulatkan ke atas. Petugas memeriksa ulang semua unit sebelum menerima DP. Pencatatan DP dan penguncian seluruh unit harus berhasil dalam satu transaksi basis data. Jika ada konflik atau proses gagal, daftar unit dan pembayaran pengajuan lain tetap utuh. |
| B04 | Semua mobil diserahkan bersama. Tenggat awal dihitung dari waktu serah terima aktual ditambah durasi yang telah disetujui. Pergeseran waktu serah terima mempertahankan durasi awal dan tarif. Kondisi dan odometer dicatat per unit saat serah terima serta pengembalian. |
| B05 | Lama bayar per unit dihitung dari serah terima aktual hingga tenggat efektif yang disetujui. Jumlah hari dibulatkan ke atas per 24 jam. Perpanjangan disetujui petugas sebelum tenggat unit setelah memeriksa ketersediaan. Hitung ulang jumlah hari dari total durasi setelah perpanjangan terakhir. |
| B06 | Berlaku toleransi keterlambatan 15 menit per unit. Denda Rp25.000 untuk tiap jam yang dimulai setelah toleransi. Unit dapat dilepas setelah petugas memeriksa pengembaliannya. Denda dihitung dari tenggat efektif masing-masing unit. |
| B07 | Pelunasan dicatat sekaligus setelah mobil terakhir kembali. Tagihan akhir adalah jumlah biaya dasar setiap unit ditambah denda. Sisa tagihan dihitung dari tagihan akhir dikurangi pembayaran sewa yang telah tercatat. |
| B08 | Permintaan batal sebelum serah terima dan sebelum jam tutup mendapat refund penuh jika DP telah dibayar, meskipun diproses setelah jam tutup. Catat waktu permintaan dan waktu refund terpisah. Jika pelanggan tidak datang dan tidak meminta batal sebelum tutup, petugas membatalkan, mencatat DP hangus, dan melepas unit. DP hangus tetap tercatat sebagai kas yang diterima pada tanggal bayar. |
| B09 | Pelanggan melacak dengan kombinasi kode pengajuan dan nomor HP. Konsistensi format nomor HP dipakai untuk membandingkan masukan. Petugas perlu sesi login untuk halaman dan tindakan administrasi. |

## 4. Kebutuhan fungsional dan penerimaan

| ID | Kebutuhan | Bukti penerimaan |
| --- | --- | --- |
| F01 | Katalog dan pengajuan beberapa mobil. | Pelanggan memilih dua unit berbeda dan menerima satu kode untuk dua detail. Pengajuan dengan unit yang sama dua kali atau tanggal mulai mendatang ditolak. |
| F02 | Pelacakan, konfirmasi, dan permintaan pembatalan pelanggan. | Pasangan kode dan nomor HP yang benar membuka pengajuan. Tawaran sebagian harus dikonfirmasi sebelum masuk tahap DP. Pengajuan yang telah serah terima tidak bisa dibatalkan lewat jalur sebelum serah terima. |
| F03 | Pengelolaan data armada oleh petugas. | Petugas bisa menambah, melihat, mengubah, dan menonaktifkan mobil. Mobil yang dirawat dinonaktifkan agar tidak tersedia untuk pengajuan baru. Draf aturan CRUD mengizinkan penghapusan permanen untuk unit tanpa riwayat yang merujuknya. |
| F04 | Antrean petugas, persetujuan, dan penguncian melalui DP. | Dua pengajuan dapat sama-sama disetujui sebatas penawaran. Saat keduanya mencoba mengunci unit yang sama secara bersamaan, satu pembayaran DP berhasil dan yang lain perlu ditinjau ulang. Pelanggan mengonfirmasi tawaran baru. Persetujuan yang melewati jam tutup tidak dapat menerima DP. |
| F05 | Serah terima bersama dan pengembalian per mobil. | Penyerahan aktual 10.00 dengan durasi 24 jam menghasilkan tenggat awal 10.00 esok hari. Mobil pertama yang kembali dan selesai diperiksa tersedia kembali saat mobil kedua masih disewa. |
| F06 | Perpanjangan per mobil dan denda per jam. | Perpanjangan satu mobil mengubah tenggat mobil itu saja. Durasi 24 jam yang diperpanjang dua kali masing-masing 2 jam dihitung dua hari. Terlambat tepat 15 menit bebas denda dan 16 menit dikenai Rp25.000. |
| F07 | Pelunasan dan penanganan DP ketika pengajuan dibatalkan. | Petugas bisa mencatat satu pelunasan saat mobil terakhir kembali. Permintaan batal pukul 20.55 WIB yang diproses pukul 21.10 WIB tetap menghasilkan refund penuh. DP pelanggan yang tidak datang dan tidak meminta batal sebelum tutup dinyatakan hangus. Kedua proses melepas unit. |
| F08 | Dashboard dengan filter rentang tanggal dan kategori sesuai indikator. | Angka cocok dengan hasil kueri pembanding untuk filter sama. Satu pengajuan tiga mobil menambah jumlah sewa satu, serta menambah masing-masing mobil satu pemakaian. |
| F09 | Tampilan ketersediaan hari ini dan penanda keterlambatan di panel petugas. | Setelah DP berhasil, unit yang terkunci tidak tampil sebagai tersedia. Setelah pengembalian diperiksa, unit tampil tersedia kembali jika masih aktif. Untuk unit yang belum kembali, penanda terlambat mengikuti tenggat efektif unit. |

Untuk layar kecil, formulir pengajuan, status, dan dashboard harus bisa dibaca serta digunakan tanpa bergantung pada warna saja. Server memvalidasi isian, hak akses, status transaksi, dan jumlah pembayaran sebelum menyimpan. Perubahan yang melibatkan pembayaran dan ketersediaan unit harus tercatat atau gagal bersama-sama. Data pelanggan asli tidak diperlukan untuk dataset demo.

## 5. Navigasi dan kontrak data

| Area | Layar dan tindakan yang direncanakan |
| --- | --- |
| Panel petugas — pengujian pelanggan | Pilihan unit tersedia, formulir multi-unit, bukti kode pengajuan, serta pelacakan dan konfirmasi tawaran dalam panel setelah login. |
| Petugas | Login, dashboard, CRUD mobil dan kategori, antrean pengajuan, rincian pembayaran dan aktivitas setiap unit, serta pengaturan jam tutup. |

### Referensi UI panel petugas

- **Shadcnblocks Admin** menjadi acuan penempatan kartu ringkasan di atas dan grafik pendapatan sebagai fokus utama dashboard. [Ecommerce Dashboard 1](https://shadcnblocks-admin.vercel.app/ecommerce/dashboard-1)
- **Shadcn Admin** menjadi acuan sidebar dan pola tabel operasional dengan pencarian, filter status, dan paginasi. [Demo Shadcn Admin](https://shadcn-admin.netlify.app/) · [Repositori sumber](https://github.com/satnaing/shadcn-admin) · [Sumber tabel](https://github.com/satnaing/shadcn-admin/blob/main/src/features/users/components/users-table.tsx)

### Usulan susunan dashboard

| Area | Isi dan perilaku |
| --- | --- |
| Sidebar | Dashboard, Mobil, Pengajuan, Penyewaan, dan Pengaturan. Sidebar dapat dibuka lewat tombol menu pada layar kecil. |
| Ringkasan | Pendapatan kas dan jumlah sewa mengikuti periode pilihan. Mobil tersedia dan pengembalian terlambat diberi label “Saat ini”. |
| Grafik | Tren pendapatan kas tampil selebar area konten. Jumlah sewa per bulan dan mobil terlaris tampil berdampingan pada layar lebar dan bertumpuk pada layar kecil. |
| Filter | Rentang tanggal berlaku pada tiga grafik. Letakkan filter kategori di bagian jumlah sewa dan mobil terlaris agar cakupannya terlihat. |
| Tindak lanjut petugas | Tampilkan kode pengajuan, mobil, status, dan tenggat pada daftar pengembalian. Sorot status terlambat dengan teks yang jelas. Baris membuka rincian penyewaan. Daftar pengajuan dan mobil memakai pencarian dan filter status sesuai kebutuhan. |

Bangun komponen panel dengan PHP native, HTML, JavaScript, dan Tailwind CSS. Gunakan React serta Recharts khusus untuk grafik shadcn/ui. Susunan konten, label, dan aksi disesuaikan dengan alur penyewaan.

Backend menangani transaksi dan menyediakan hasil agregasi untuk komponen grafik. Draf respons memuat periode, kategori jika relevan, indikator, seri periode, label, satuan, dan nilai numerik. Antarmuka menampilkan keadaan berhasil, kosong, dan gagal. Komponen React mencakup area grafik saja.

| Permukaan aplikasi | Data masuk | Data keluar dan kontrol |
| --- | --- | --- |
| Formulir pengajuan dan pelacakan | Daftar ID mobil, durasi, nama, nomor HP, serta kode pada formulir pelacakan. | Pengajuan memberikan satu kode. Pelacakan menggunakan kode dan nomor HP yang dikirim lewat formulir. Tampilkan status, rincian unit, dan tindakan yang berlaku untuk pengajuan itu. |
| Tindakan petugas | ID pengajuan atau detail, status yang diharapkan, tindakan, serta data pembayaran atau pemeriksaan sesuai kebutuhan. | Perubahan berhasil atau pesan penolakan yang dapat ditindaklanjuti. Server memeriksa sesi, validitas status saat ini, dan transaksi yang mungkin sudah diproses. |
| Data grafik | Awal dan akhir periode serta kategori bila dipilih. | Satu nilai per periode, pengajuan, atau unit sesuai indikator. Hasil pendapatan terpisah dari filter kategori. |

## 6. Definisi dashboard

| Indikator | Definisi dan cara baca | Filter | Grafik usulan |
| --- | --- | --- | --- |
| Pendapatan | Jumlah DP dan pelunasan diterima dikurangi pengembalian DP, menurut tanggal pencatatan arus kas. Label konteks yang diusulkan adalah “Pendapatan kas”. Pengembalian di periode lain mengurangi periode ketika dikembalikan. | Rentang tanggal. | Garis per bulan. |
| Jumlah sewa | Jumlah pengajuan yang sudah serah terima, menurut tanggal serah terima. Saat difilter kategori, pengajuan yang memiliki minimal satu unit dalam kategori itu tetap dihitung sekali. | Rentang tanggal dan kategori. | Batang per periode. |
| Mobil terlaris | Jumlah pemakaian per unit dari pengajuan yang sudah serah terima. Hanya unit yang benar-benar ikut diserahkan masuk hitungan. | Rentang tanggal serah terima dan kategori. | Batang horizontal terurut. |

Dashboard mengambil hasil MySQL setiap halaman atau filter dimuat. Pembayaran tercatat per pengajuan, sehingga filter kategori berlaku pada jumlah sewa dan mobil terlaris. Simpan kategori tiap unit saat serah terima. Perubahan kategori di katalog berlaku pada transaksi berikutnya sehingga statistik sewa sebelumnya tetap sama.

## 7. Verifikasi dan pengumpulan

Skenario demo utama adalah pengajuan dua mobil, konfirmasi unit, pencatatan DP, serah terima, perpanjangan satu unit, pengembalian terpisah, pelunasan, dan pemeriksaan dashboard. Skenario kedua memperlihatkan dua petugas berusaha mengunci mobil yang sama. Skenario ketiga menunjukkan pengembalian DP yang terjadi pada tanggal berbeda dari penerimaan. Fitur inovasi yang ditonjolkan adalah ketersediaan unit hari ini dan penanda keterlambatan di panel petugas.

Hasil penilaian meliputi laporan Bab I–V, repo GitHub berisi frontend, backend, dan laporan, serta PPT dan video demo. [Agenda perancangan](PERANCANGAN.md) memuat format yang masih menunggu contoh dosen dan keputusan akses ke server.

## 8. Detail terbuka

| Detail | Status untuk rancangan |
| --- | --- |
| Pilihan rancangan awal | Persetujuan penuh langsung masuk tahap menunggu DP. Konfirmasi pelanggan dipakai untuk keputusan sebagian atau tawaran ulang. Penghapusan permanen mobil hanya tersedia sebelum mobil dirujuk riwayat. |
| Aset dan akses | Detail identitas visual, contoh laporan, tanggal pengumpulan, dan akses dosen ke server rumah akan dilengkapi. |
