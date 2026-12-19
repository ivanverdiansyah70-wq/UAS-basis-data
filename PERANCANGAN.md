# Agenda Perancangan Sistem Penyewaan Kendaraan

Dokumen ini mencatat pertanyaan dan keputusan yang membentuk [PRD dan alur bisnis](PRD.md) serta [ERD dan rancangan basis data](BASIS-DATA.md). Status terkini setiap kelompok keputusan dicatat di bagian akhir.

## 1. Studi kasus dan lingkup produk

| ID | Keputusan yang diminta | Dampak rancangan |
| --- | --- | --- |
| K01 | Apakah ada modul kasus resmi atau contoh tugas UTS? Kapan batas pengumpulan, berapa anggota, dan apa format laporan, PPT, serta video? | Menentukan bentuk artefak dan pembagian pekerjaan. |
| K02 | Satu lokasi, khusus mobil lepas kunci dengan tarif per hari. | Menentukan cakupan inventaris dan layanan sewa. |
| K03 | Pelanggan memakai kode dan nomor HP untuk pelacakan. Petugas login untuk memproses pengajuan. Apakah ada akun pemilik dan batas tampilan pelacakan tambahan? | Menentukan izin dan halaman setiap aktor. |
| K04 | Data simulasi berisi 12 mobil dalam 3 kategori dan sekitar 120 pengajuan selama 6 bulan. | Menentukan cakupan dataset dan variasi skenario. |
| K05 | Pengembangan di Laragon dan target deploy Docker di server rumah. Bagaimana dosen mengakses website? | Menentukan pengaturan akses dan cara demo. |
| K06 | Tonjolkan tampilan ketersediaan unit hari ini dan penanda pengembalian terlambat di panel petugas. | Menentukan fitur inovasi yang ditunjukkan saat demo. |

Satu pengajuan dapat mencakup beberapa unit mobil. Pelanggan perlu melihat hasil pengajuan melalui kode pelacakan. Petugas perlu memeriksa ketersediaan setiap unit yang diajukan, memproses pembayaran, dan mencatat penyelesaian sewa. Durasi dataset simulasi masih akan dibahas.

## 2. Proses bisnis dan aturan transaksi

### Draf alur pengajuan sampai pelunasan

| Langkah | Aktor dan hasil | Keputusan yang memengaruhi langkah |
| --- | --- | --- |
| 1. Ajukan sewa | Pelanggan mengisi nama dan nomor HP, memilih satu atau beberapa unit untuk sewa hari itu, dan menerima kode pengajuan. | Kode dan nomor HP digunakan untuk pelacakan. |
| 2. Periksa pengajuan | Petugas menyetujui penuh, menyetujui sebagian, atau menolak. Tarif dikunci per unit. | Pelanggan mengonfirmasi tawaran sebagian atau tawaran ulang. |
| 3. Catat DP dan serah terima | Petugas mengecek unit dan mencatat DP 30% untuk mengunci ketersediaan. Pelanggan mengambil semua mobil bersama. | Persetujuan tanpa DP berakhir saat jam tutup. Tenggat awal mengikuti waktu serah terima aktual. |
| 4. Catat pengembalian | Petugas memeriksa mobil satu per satu dan melepas unit yang kembali. | Perpanjangan sebelum tenggat disetujui per unit. Denda dihitung per unit setelah toleransi 15 menit. |
| 5. Catat pelunasan | Petugas menetapkan tagihan akhir setelah mobil terakhir kembali dan mencatat pelunasan. | Data transaksi dan pembayaran menjadi sumber grafik. |

Cabang penolakan, konflik unit sebelum DP, pembatalan, dan perpanjangan dirinci di [PRD](PRD.md). Ukuran tagihan memakai durasi yang disepakati, termasuk perpanjangan, sehingga 24 jam menghasilkan satu hari dan 25 jam menghasilkan dua hari. Denda memakai selisih pengembalian aktual dan tenggat efektif.

| ID | Keputusan yang diminta | Dampak rancangan |
| --- | --- | --- |
| K07 | Unit dikunci saat DP. Persetujuan tanpa DP berakhir saat jam tutup. Ketidakhadiran pelanggan yang sudah membayar diproses petugas sebagai pembatalan dengan DP hangus. Perpanjangan diperiksa per unit sebelum tenggat. | Status transaksi, riwayat, dan pemeriksaan ketersediaan. |
| K08 | Pelanggan memilih unit fisik. Petugas dapat menyetujui sebagian dan pelanggan mengonfirmasi tawaran akhir. Konflik sebelum DP memicu tawaran ulang. | Detail pengajuan dan aturan persetujuan. |
| K09 | Serah terima bersama. Tenggat awal mengikuti waktu aktual ditambah durasi yang disetujui. Pengembalian dan perpanjangan dicatat per unit. Seluruh durasi efektif dibulatkan per 24 jam. | Letak kolom waktu dan perhitungan durasi tiap unit. |
| K10 | Tarif dikunci per unit saat persetujuan. Denda Rp25.000 per jam yang dimulai setelah toleransi 15 menit, per mobil. | Struktur tarif dan komponen tagihan. |
| K11 | DP 30% dari biaya dasar awal unit yang dikonfirmasi. Bulatkan ke rupiah terdekat, pecahan 0,5 ke atas. Pelunasan setelah semua unit kembali. Pembatalan pelanggan sebelum serah terima menghasilkan refund. | Arus kas, saldo, dan indikator pendapatan. |
| K12 | Catat kondisi dan odometer tiap mobil. Unit dilepas setelah kembali dan diperiksa. Untuk perawatan, petugas cukup menonaktifkan unit. | Riwayat kondisi dan ketersediaan. |
| K13 | Pelanggan mengajukan batal sebelum serah terima dan petugas memprosesnya. Draf CRUD mengizinkan penghapusan untuk mobil tanpa riwayat. | Matriks izin dan perlindungan riwayat. |

Skenario uji mencakup dua pengajuan dengan satu unit yang sama, satu mobil tidak tersedia dalam pengajuan beberapa mobil, tepat 24 jam dan lebih dari 24 jam, pengembalian terlambat, perubahan tarif setelah persetujuan, pembayaran awal, pelunasan, pembatalan, dan perpanjangan.

## 3. PRD dan rancangan aplikasi

PRD akan memuat tujuan, pengguna, lingkup, prioritas, alur utama dan alur pengecualian, kebutuhan fungsional dan nonfungsional, serta kriteria penerimaan yang dapat diuji. Matriks operasi akan mencatat siapa yang boleh melihat, menambah, mengubah, menghapus, membatalkan, atau menonaktifkan tiap jenis data sesuai kebijakan yang dipilih.

| ID | Keputusan yang diminta | Dampak rancangan |
| --- | --- | --- |
| K14 | PHP native dengan PDO, HTML dan JavaScript murni, serta Tailwind CSS. React dan Recharts dipakai untuk shadcn/ui Chart. | Teknologi dan dependensi. |
| K15 | Halaman apa saja yang wajib saat demo? Untuk pelanggan, pertimbangkan katalog, pengajuan, dan pelacakan status. Untuk petugas, pertimbangkan pengelolaan mobil, antrean pengajuan, transaksi, dan dashboard. | Peta halaman, wireframe, menu, dan formulir. |
| K16 | Gunakan Shadcnblocks Admin dan Shadcn Admin sebagai referensi UI panel petugas. Apa identitas visual kelompok dan perangkat penilaian yang akan dipakai? | Gaya UI, label, ukuran layar, dan pengujian tampilan. |

shadcn/ui Chart menggunakan Recharts dan dipakai sebagai komponen React. Pengguna mengizinkan kedua dependensi itu untuk komponen grafik. [Dokumentasi shadcn/ui Chart](https://ui.shadcn.com/docs/components/base/chart)

Rancangan aplikasi yang akan disusun mencakup peta halaman, wireframe dashboard dan formulir transaksi, validasi masukan, pesan gagal, tampilan kosong, struktur frontend/backend, serta kontrak antarbagian untuk formulir, filter, dan sumber data grafik. Rancangan juga akan menetapkan pengelolaan sesi sesuai aktor, validasi di server, kueri berparameter, dan penyimpanan konfigurasi koneksi di luar berkas yang dikumpulkan ke GitHub.

Contoh kriteria penerimaan untuk dibahas adalah dua persetujuan yang memerlukan unit yang sama tidak dapat sama-sama mengunci unit tersebut. Aturan persetujuan penuh atau sebagian menentukan apa yang terjadi pada unit lain dalam pengajuan yang berkonflik.

## 4. Rancangan basis data dan dataset

Model lengkap, tipe kolom, kunci, dan relasi dirangkum di [rancangan basis data](BASIS-DATA.md). Istilah dari contoh UTS akan diselaraskan setelah formatnya diterima.

| Kandidat | Alasan dipertimbangkan |
| --- | --- |
| Kendaraan dan kategori | Mengidentifikasi unit fisik serta mendukung pengelompokan armada. |
| Data pelanggan | Nama dan nomor HP tercatat sebagai kontak pengajuan. |
| Pengajuan sewa | Menyimpan satu kode pelacakan untuk satu pengajuan, beserta status dan waktu pengajuan. Penyimpanan peristiwa persetujuan dan penyewaan akan mengikuti model status final. |
| Detail pengajuan atau sewa | Satu pengajuan memiliki satu atau beberapa detail unit fisik. Tarif dikunci untuk unit yang disetujui. |
| Pembayaran | DP, pelunasan, dan pengembalian DP dicatat per pengajuan. |
| Pengembalian atau pemeriksaan | Waktu kembali, kondisi, odometer, dan denda dicatat per unit. |
| Akun petugas dan perawatan | Akun petugas diperlukan untuk login. Pencatatan status atau periode perawatan bergantung pada kebutuhan ketersediaan unit. |

| ID | Keputusan yang diminta | Dampak rancangan |
| --- | --- | --- |
| K17 | Apakah dosen meminta diagram konseptual, logis, dan fisik? Apakah langkah normalisasi sampai 3NF harus ditampilkan dari data awal? | Notasi, tingkat detail, dan isi laporan. |
| K18 | Aturan penyimpanan mana yang perlu dipertahankan sebagai riwayat, seperti tarif saat sepakat, perubahan status, dan pembayaran yang sudah tercatat? | Kunci, kolom historis, dan aturan perubahan atau penghapusan. |
| K19 | Dataset enam bulan dengan 12 mobil dari 3 kategori dan sekitar 120 pengajuan. Sertakan skenario penuh, sebagian, pembatalan, DP hangus, perpanjangan, dan terlambat. | Bentuk data simulasi dan keterbacaan grafik. |

Hasil perancangan yang direncanakan mencakup ERD dengan kardinalitas minimum dan maksimum, skema relasional, proses normalisasi mengikuti arahan dosen, dan kamus data. Untuk setiap tabel, kamus data memuat nama dan fungsi kolom, tipe, kewajiban isi, nilai awal, kunci, dan aturan validasi. Rancangan fisik akan mencakup indeks, aturan referensial, strategi penyimpanan transaksi, dan pemeriksaan konflik jadwal saat ada permintaan bersamaan. Tahap implementasi mengikuti dengan skema SQL, data uji yang bisa dimuat ulang, dan kueri untuk CRUD, pemeriksaan hasil, serta grafik.

Versi MySQL yang akan dipakai belum diverifikasi. Periksa dari sesi MySQL di Laragon dengan `SELECT VERSION();` sebelum menetapkan fitur SQL yang bergantung pada versi.

## 5. Grafik website

Menurut klarifikasi pengguna, Google Data Studio adalah salah satu opsi visualisasi. Proyek menggunakan shadcn/ui Chart. Usulan alur data adalah MySQL → kueri agregasi di backend → grafik website.

| Pertanyaan yang dijawab | Usulan visual | Definisi yang perlu disepakati |
| --- | --- | --- |
| Bagaimana tren pemasukan? | Garis per bulan | DP dan pelunasan dikurangi refund pada tanggal pencatatan masing-masing. |
| Bagaimana tren transaksi? | Batang per minggu atau bulan | Pengajuan yang sudah serah terima, dihitung sekali per pengajuan. |
| Unit mana yang paling diminati? | Batang horizontal terurut | Jumlah pemakaian per unit, dengan acuan tanggal serah terima. |

| ID | Keputusan yang diminta | Dampak rancangan |
| --- | --- | --- |
| K20 | Definisi pendapatan kas, jumlah sewa, dan mobil terlaris sudah dipilih. | Konsistensi angka dashboard, kueri, dan laporan. |
| K21 | Rentang tanggal berlaku pada seluruh indikator. Jumlah sewa dan mobil terlaris memakai kategori tiap unit saat serah terima. | Bentuk kueri dan cara membuktikan angka grafik. |
| K22 | Grafik memakai shadcn/ui Chart dan mengambil hasil MySQL ketika halaman atau filter dimuat. | Kontrak data antara backend dan grafik. |

Usulan standar keterbacaan adalah judul yang menyebutkan apa yang diukur, label satuan seperti rupiah atau transaksi, periode yang terlihat, dan warna yang tetap mudah dibedakan. Angka pada grafik dan hasil kueri pembanding akan diperiksa pada periode, filter, dan versi data yang sama. Pengujian perlu membedakan satu pengajuan dengan beberapa mobil dari beberapa pengajuan, serta memeriksa DP dan pengembaliannya pada periode yang berbeda.

## 6. Penilaian, deploy, dan pengumpulan

| ID | Keputusan yang diminta | Dampak rancangan |
| --- | --- | --- |
| K23 | Docker di server rumah adalah target deploy. Apakah dosen perlu URL yang dapat dibuka dari luar jaringan rumah? Apakah repo akan diakses publik atau dibatasi untuk tim dan dosen? | Rancangan deploy, izin akses, dan cara penguji membuka hasil. |
| K24 | Siapa mengerjakan basis data, backend, frontend, analitik, dan dokumentasi? Adakah format penamaan repo, pembagian bab, durasi video, dan prosedur pengumpulan dari dosen? | Jadwal kerja, pembagian penanggung jawab, dan kelengkapan pengumpulan. |

Urutan kerja yang diusulkan adalah menyepakati kasus dan aturan transaksi, menyusun PRD serta rancangan data, menyiapkan skema dan dataset, mengerjakan CRUD, membuat dashboard, lalu menguji dan menyiapkan pengumpulan. Item yang dapat dikerjakan bersamaan, seperti wireframe dan rancangan data, bisa dibagi setelah aturan bisnis utamanya disepakati.

| Tahap | Hasil dan titik pemeriksaan |
| --- | --- |
| Persiapan lokal | Periksa versi PHP dan MySQL di Laragon, susun skema serta seed, lalu buktikan satu pengajuan lengkap dapat dibaca kembali. |
| Implementasi aplikasi | Selesaikan katalog, formulir, alur kerja petugas, dan verifikasi transaksi pada dataset lokal. Bangun grafik setelah kueri acuan dapat diuji. |
| Deploy Docker | Rencanakan layanan web PHP dan MySQL, volume basis data, serta konfigurasi runtime di luar repo. Jalankan impor skema serta seed pada basis data demo dan periksa akses aplikasi serta keutuhan data. |
| Demo dan pengumpulan | Uji tautan dari lingkungan yang akan dipakai dosen setelah cara akses disepakati. Siapkan petunjuk menjalankan proyek, laporan, PPT, dan rekaman skenario utama beserta grafik. |

| Hasil | Isi yang akan disiapkan | Cara memeriksa |
| --- | --- | --- |
| Alur bisnis dan PRD | Aktor, proses, prioritas fitur, dan kriteria penerimaan | Jalankan skenario normal dan skenario konflik dari awal hingga selesai. |
| Dokumen basis data | ERD, skema, normalisasi, kamus data, dan rancangan dataset | Lacak setiap kebutuhan bisnis ke tabel, kolom, dan aturan yang mendukungnya. |
| Website | CRUD yang disepakati, filter, validasi, dan dashboard | Demo alur utama, data kosong, data tidak valid, akses sesuai peran, dan tampilan pada perangkat penilaian. |
| Visualisasi | Rumus indikator, kueri agregasi, dan dashboard shadcn/ui Chart | Cocokkan nilai grafik dengan transaksi sumber pada periode uji dan periksa grafik saat filter berubah. |
| Pengumpulan | Laporan Bab I–V, repo GitHub, PPT, video, dan bukti deploy sesuai ketentuan | Periksa kelengkapan berkas, jalankan panduan instalasi, dan uji tautan yang akan dikumpulkan. |

Usulan susunan laporan adalah Bab I Pendahuluan, Bab II Landasan Teori, Bab III Analisis dan Perancangan, Bab IV Implementasi dan Pengujian, serta Bab V Penutup. Judul dan susunan ini mengikuti konfirmasi format dosen.

## Catatan keputusan

| ID | Hasil pembahasan | Bagian yang masih terbuka |
| --- | --- | --- |
| K01, K17 | Contoh laporan akan menyusul. | Format UTS, format media, dan ketentuan laporan. |
| K02, K09, K10, K12 | Mobil lepas kunci di satu lokasi. Semua unit diserahkan bersama. Tenggat awal mengikuti waktu aktual dan dapat diperpanjang per unit. Tarif per unit terkunci, durasi dibulatkan per 24 jam, denda Rp25.000 per jam setelah toleransi 15 menit. Petugas menonaktifkan mobil yang dirawat. | Tampilan dan label status unit mengikuti referensi UI. |
| K03, K13 | Pelanggan mengisi nama dan nomor HP, serta melacak dengan kode dan nomor HP. Petugas login dan memproses pembatalan sebelum serah terima. | Detail izin dan akun pemilik bila diperlukan. |
| K04, K19–K21 | Data simulasi 12 mobil, 3 kategori, dan sekitar 120 pengajuan selama enam bulan. Jumlah sewa dan mobil terlaris memakai kategori historis saat serah terima. Pendapatan dihitung dari arus kas menurut tanggal. | Tanggal mulai dataset dan sebaran per skenario. |
| K05, K23 | MySQL melalui Laragon untuk pengembangan. Website ditargetkan berjalan di Docker pada server rumah. | Cara akses penilai. Kondisi server belum diperiksa. |
| K06 | Ketersediaan unit hari ini dan penanda keterlambatan menjadi fitur inovasi. | Tata letak mengikuti referensi UI. |
| K07, K08 | Pelanggan memilih beberapa unit untuk sewa hari itu. Petugas dapat menyetujui sebagian. Mobil dikunci saat DP. Persetujuan tanpa DP berakhir pada jam tutup konfigurabel dengan nilai awal 21.00 WIB. Permintaan batal sebelum tutup tetap mendapat refund jika diproses setelah tutup. DP pelanggan yang tidak datang tanpa permintaan batal sebelum tutup dinyatakan hangus. | Bentuk tampilan persetujuan, pembatalan, dan konfirmasi. |
| K11 | DP 30% dibulatkan ke rupiah terdekat dengan pecahan 0,5 ke atas. Pelunasan setelah unit terakhir kembali. Pembatalan pelanggan sebelum serah terima menghasilkan refund. | Detail koreksi pencatatan pembayaran jika diperlukan. |
| K14, K22 | PHP native dengan PDO, HTML dan JavaScript murni, serta Tailwind. shadcn/ui Chart dengan React dan Recharts merender agregat MySQL saat dashboard atau filter dimuat. | Desain visual dan detail bentuk data respons. |
| K16 | [Shadcnblocks Admin Dashboard 1](https://shadcnblocks-admin.vercel.app/ecommerce/dashboard-1) dan [Shadcn Admin](https://shadcn-admin.netlify.app/) dipilih sebagai referensi UI panel petugas. [Penerapan pada dashboard rental](PRD.md#referensi-ui-panel-petugas). | Identitas visual dan desain final layar. |

Ketika aturan baru dikonfirmasi, catat ID dan perbarui PRD, ERD, serta rencana pengujian yang terdampak.
