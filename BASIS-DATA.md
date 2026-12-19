# Rancangan Basis Data Sistem Penyewaan Kendaraan

Rancangan ini mencakup ERD, skema relasional, kamus data, normalisasi, aturan integritas, dan dataset uji. Tipe data mengacu pada rencana MySQL. DDL fisik tersedia pada database/migrations/001_schema.sql dan sudah diuji dengan MySQL 8.4.3 Laragon serta MySQL 8.4.13 Docker. Aturan bisnis dan kriteria penerimaan ada di [PRD.md](PRD.md).

## 1. ERD logis

```mermaid
erDiagram
    KATEGORI_MOBIL ||--o{ MOBIL : mengelompokkan
    PENGAJUAN ||--|{ DETAIL_SEWA : mencakup
    MOBIL ||--o{ DETAIL_SEWA : dirujuk
    KATEGORI_MOBIL |o--o{ DETAIL_SEWA : direkam_saat_sewa
    PETUGAS |o--o{ DETAIL_SEWA : menyetujui
    PETUGAS |o--o{ PENGAJUAN : menyerahkan
    PETUGAS |o--o{ RIWAYAT_PENGAJUAN : mencatat
    PEMBAYARAN |o--o| PEMBAYARAN : refund_DP
    PENGAJUAN ||--o{ PEMBAYARAN : memiliki
    PETUGAS ||--o{ PEMBAYARAN : mencatat
    PENGAJUAN ||--o{ RIWAYAT_PENGAJUAN : memiliki
    DETAIL_SEWA ||--o{ PERPANJANGAN : memperoleh
    PETUGAS ||--o{ PERPANJANGAN : menyetujui
    DETAIL_SEWA ||--o| PENGEMBALIAN : ditutup
    PETUGAS ||--o{ PENGEMBALIAN : memeriksa
    DETAIL_SEWA ||--o| ALOKASI_AKTIF : mengunci
    MOBIL ||--o| ALOKASI_AKTIF : dialokasikan
```

Setiap pengajuan memiliki satu kode pelacakan dan paling sedikit satu detail mobil. Detail menyimpan keputusan setiap unit, termasuk unit yang ditolak dan alasan keputusan jika diperlukan. Permintaan awal dan tawaran akhir tetap bisa dibedakan. Pengajuan menjadi induk pembayaran karena DP, pelunasan, dan pengembalian DP dicatat untuk kelompok mobil.

Data nama dan nomor HP ditempatkan pada pengajuan sebagai rekaman kontak yang diberikan pelanggan saat transaksi. Pelanggan dapat mengajukan lagi dengan nomor yang sama. Model ini menghindari perlunya menautkan pengajuan baru ke profil pelanggan yang bisa diubah dari formulir publik. Jika dosen meminta entitas master pelanggan, identitas serta riwayat kontak bisa dibahas terpisah saat contoh laporan diterima.

## 2. Skema relasional dan kamus data

Rancangan menggunakan `BIGINT UNSIGNED` sebagai tipe ID, `DATETIME` untuk waktu, `DECIMAL(12,0)` untuk nilai uang rupiah bulat, dan bilangan bulat nonnegatif untuk odometer dalam kilometer. Waktu transaksi diinterpretasikan dalam WIB. Pengaturan jam tutup menggunakan `TIME`. Kolom bersifat wajib kecuali ditandai opsional. Nama teknis pada draf ini dapat diselaraskan dengan format UTS.

| Tabel | Kunci dan atribut utama | Validasi atau nilai awal |
| --- | --- | --- |
| `kategori_mobil` | `id` PK, `nama VARCHAR(60)` unik. | Nama kategori wajib diisi. |
| `mobil` | `id` PK, `kategori_id` FK, `kode_unit VARCHAR(32)` unik, `nomor_polisi VARCHAR(16)` unik, `merek VARCHAR(60)`, `model VARCHAR(60)`, `tarif_harian`, `aktif BOOLEAN`. | Tarif lebih dari nol. Default usulan `aktif = true`. Ketersediaan ditentukan oleh status aktif dan alokasi. Petugas dapat menonaktifkan unit saat perawatan. |
| `petugas` | `id` PK, `nama VARCHAR(100)`, `username VARCHAR(100)` unik, `password_hash VARCHAR(255)`, `aktif BOOLEAN`. | Simpan hash kata sandi. Default usulan `aktif = true`. |
| `pengajuan` | `id` PK, `kode VARCHAR(48)` unik, `nama_pelanggan VARCHAR(100)`, `nomor_hp VARCHAR(24)`, `diajukan_pada`, `status VARCHAR(32)`, `durasi_diminta_menit INT UNSIGNED`, `durasi_disetujui_menit INT UNSIGNED` opsional, `batas_dp_pada` opsional, `dikonfirmasi_pada` opsional, `serah_terima_pada` opsional, `petugas_serah_terima_id` FK opsional. | Status awal `DIAJUKAN`. Durasi diminta dan disetujui positif. Waktu serah terima diisi sekali untuk seluruh unit yang dibayar. |
| `detail_sewa` | `id` PK, `pengajuan_id` FK, `mobil_id` FK, `keputusan VARCHAR(24)`, `tarif_harian_disetujui` opsional, `petugas_persetujuan_id` FK opsional, `disetujui_pada` opsional, `tenggat_awal_pada` opsional, `kategori_serah_terima_id` FK opsional, `kondisi_keluar TEXT` opsional, `odometer_keluar` opsional. | Kombinasi pengajuan dan mobil unik. Kombinasi `(id, mobil_id)` juga unik agar dapat dirujuk oleh alokasi aktif. Keputusan awal `DIMINTA`. Tarif diisi untuk unit yang disetujui. Tenggat awal, kategori historis, dan kondisi keluar dicatat hanya untuk unit yang diserahterimakan. |
| `alokasi_aktif` | `mobil_id` PK/FK, `detail_sewa_id` FK unik, `dikunci_pada`. | Satu mobil memiliki maksimal satu alokasi aktif. Gunakan FK gabungan agar ID mobil pada alokasi sama dengan ID mobil detailnya. Baris dihapus saat pembatalan diproses atau pengembalian unit selesai diperiksa. |
| `perpanjangan` | `id` PK, `detail_sewa_id` FK, `petugas_id` FK, `disetujui_pada`, `tenggat_baru_pada`. | Persetujuan terjadi sebelum tenggat efektif saat itu, untuk unit yang masih disewa. Tenggat baru harus lebih akhir dan diperiksa ketersediaannya. |
| `pengembalian` | `id` PK, `detail_sewa_id` FK unik, `petugas_id` FK, `kembali_pada`, `diperiksa_pada`, `kondisi_kembali TEXT`, `odometer_kembali`, `denda_final`. | Maksimal satu pengembalian per detail. Simpan denda final agar tagihan bisa diaudit jika kebijakan berubah. Pemeriksaan melepas alokasi unit. |
| `pembayaran` | `id` PK, `pengajuan_id` FK, `petugas_id` FK, `jenis VARCHAR(24)`, `jumlah`, `dicatat_pada`, `pembayaran_asal_id` FK opsional. | Jenis `DP`, `PELUNASAN`, atau `REFUND_DP`. Jumlah disimpan positif. Refund merujuk DP dari pengajuan yang sama. Rancangan satu catatan per jenis per pengajuan mengikuti satu DP, satu pelunasan, dan refund penuh jika batal. |
| `riwayat_pengajuan` | `id` PK, `pengajuan_id` FK, `petugas_id` FK opsional, `peristiwa VARCHAR(32)`, `terjadi_pada`, `catatan TEXT` opsional. | Mencatat perubahan status, konfirmasi atau permintaan pembatalan pelanggan, serta keputusan petugas. Petugas opsional untuk tindakan pelanggan atau sistem. |
| `pengaturan_rental` | `id` PK, `jam_tutup TIME`. | Satu konfigurasi untuk satu lokasi, nilai awal simulasi 21.00 WIB. |

PK adalah kunci primer. FK adalah kunci asing. Penyimpanan riwayat revisi tawaran dapat memakai catatan peristiwa pada draf ini. Jika daftar unit lama harus dapat direkonstruksi secara terstruktur, tambahkan data versi penawaran dengan detail unit sebelum menetapkan skema fisik.

## 3. Normalisasi

| Tahap | Contoh dan perubahan |
| --- | --- |
| Data awal | Formulir manual dapat memiliki kolom `mobil_1`, `mobil_2`, `mobil_3`, rangkaian pembayaran dalam satu sel, dan rincian kondisi mobil di satu catatan. Jumlah mobil dan pembayaran berubah antartransaksi. |
| 1NF | Pisahkan unit menjadi satu baris per pasangan pengajuan dan mobil, serta pembayaran menjadi satu baris per kejadian. Setiap isian memiliki nilai tunggal. |
| 2NF | Dengan pasangan pengajuan dan mobil sebagai kunci alami detail, nama, nomor HP, serta waktu pengajuan bergantung pada pengajuan. Identitas kendaraan bergantung pada mobil. Tarif yang disetujui dan kondisi keluar bergantung pada detail sewa. |
| 3NF | Nama kategori bergantung pada ID kategori. Profil petugas disimpan di tabel petugas. Detail merujuk mobil dan petugas lewat FK. Riwayat perpanjangan dan pembayaran disimpan di tabel yang terkait dengan kunci induknya. |

Tarif persetujuan adalah nilai historis untuk satu detail. Kategori serah terima juga merekam keadaan unit saat diserahkan sehingga histori tetap konsisten ketika kategori katalog berubah. Biaya dasar bisa dihitung dari tarif yang disetujui dan durasi akhir. Saldo tagihan dapat dihitung dari transaksi dan pembayaran sehingga perubahannya dapat diperiksa.

## 4. Integritas transaksi dan indeks

- Pengajuan dibuat bersama semua detail. Jika salah satu detail gagal divalidasi, pengajuan tidak tersimpan setengah jadi.
- Persetujuan tidak membuat alokasi. Saat menerima DP, proses memeriksa status, konfirmasi pengajuan, tenggat DP, serta ketersediaan semua unit dalam satu transaksi MySQL. Kunci baris yang relevan dengan urutan ID mobil konsisten, lalu simpan DP dan alokasi. Kunci unik mobil menjadi pembatas akhir bila permintaan bersamaan. Jika ada konflik, batalkan transaksi dan proses tawaran ulang tanpa mencatat DP.
- Jika persetujuan telah lewat batas DP, tampilkan status kedaluwarsa dan tolak pembayaran meskipun proses pembaruan status belum berjalan. Acuan hari pengajuan dan jam tutup menggunakan WIB.
- Saat serah terima, catat waktu pengambilan aktual, tenggat awal, dan kategori setiap unit saat diserahkan. Tenggat efektif setelah itu adalah tenggat terbaru dari perpanjangan sah, atau tenggat awal jika belum diperpanjang.
- Saat pembatalan pelanggan diproses, periksa waktu permintaannya. Jika masuk sebelum jam tutup, ubah status, catat refund apabila ada DP, dan lepas alokasi dalam satu transaksi basis data. Jika pelanggan tidak datang dan tidak meminta batal sebelum jam tutup, catat peristiwa DP hangus dan lepas alokasi saat petugas membatalkan. Kas dari DP yang hangus tetap berasal dari catatan DP awal. Saat pengembalian unit diperiksa, simpan hasil pemeriksaan sekaligus melepas alokasinya. Pelunasan baru dapat diproses ketika seluruh unit yang diserahkan sudah kembali.
- Rancangan indeks awal meliputi `pengajuan(status, diajukan_pada)` untuk antrean, `pengajuan(serah_terima_pada)` untuk dashboard, `pembayaran(dicatat_pada, jenis)` untuk arus kas, dan `perpanjangan(detail_sewa_id, tenggat_baru_pada)` untuk mencari tenggat efektif. Kode pengajuan, daftar unit, dan alokasi memakai kunci unik yang dijelaskan di kamus data.
- Gunakan kebijakan referensial yang menjaga riwayat pembayaran dan penyewaan. Mobil yang pernah dirujuk transaksi dapat dinonaktifkan dari katalog.

## 5. Rumus dan contoh transaksi

| Ukuran | Rumus |
| --- | --- |
| Biaya dasar awal | Per unit, bulatkan durasi disetujui ke atas per 24 jam, lalu kalikan tarif terkunci dan jumlahkan seluruh unit yang akan disewa. |
| DP | 30% × biaya dasar awal, dibulatkan ke rupiah terdekat dengan pecahan 0,5 dibulatkan ke atas. |
| Biaya dasar akhir | Per unit, gunakan rentang dari serah terima aktual sampai tenggat efektif terakhir. Bulatkan total durasinya ke atas per 24 jam, lalu kalikan tarif terkunci. |
| Denda | `ceil(max(0, waktu_kembali − tenggat_efektif − 15 menit) / 60 menit) × Rp25.000` per unit. |
| Pelunasan | Jumlah biaya dasar akhir dan denda seluruh unit, dikurangi DP yang tercatat. |

Contoh mengambil dua mobil pada 10 Januari pukul 09.00 WIB dengan durasi awal 24 jam. Tarif terkunci mobil A Rp600.000 dan mobil B Rp500.000 per hari. Biaya dasar awal Rp1.100.000 dan DP Rp330.000.

| Mobil | Tenggat efektif dan waktu kembali | Biaya dasar akhir | Denda |
| --- | --- | ---: | ---: |
| A | Diperpanjang dua kali masing-masing 2 jam. Tenggat 11 Januari pukul 13.00. Kembali pukul 12.45. | Rp1.200.000 | Rp0 |
| B | Tenggat 11 Januari pukul 09.00. Kembali pukul 09.45. | Rp500.000 | Rp25.000 |
| **Total** | **Tagihan Rp1.725.000. Pelunasan setelah DP Rp1.395.000.** | **Rp1.700.000** | **Rp25.000** |

Dashboard menghitung satu sewa dan dua pemakaian mobil. Arus kas contoh adalah Rp330.000 pada tanggal pencatatan DP dan Rp1.395.000 pada tanggal pencatatan pelunasan.

## 6. Dataset dan validasi grafik

| Skenario simulasi | Hasil yang diperiksa |
| --- | --- |
| Satu pengajuan dengan dua mobil di kategori berbeda. | Jumlah sewa keseluruhan bertambah satu. Filter kategori menghitung pengajuan sekali pada tiap tampilan yang cocok. Peringkat setiap mobil bertambah satu. Pembayaran hanya ikut filter tanggal. |
| Pengajuan dengan satu unit disetujui dan satu ditolak. | Hanya unit yang diserahkan menghasilkan pemakaian. Detail yang ditolak tetap terlihat pada rekam pengajuan. |
| DP dicatat pada akhir bulan dan dikembalikan pada awal bulan berikutnya. | Bulan pertama bertambah sebesar DP. Bulan kedua berkurang sebesar refund. Jumlah sewa tetap jika belum serah terima. |
| Permintaan batal sebelum tutup diproses setelah tutup. | DP dikembalikan sesuai waktu permintaan. Arus kas refund dicatat menurut waktu pengembalian dan unit dilepas saat proses selesai. |
| Sudah DP dan pelanggan tidak datang sampai jam tutup. | DP tetap masuk arus kas pada tanggal terima. Pengajuan dibatalkan petugas, DP hangus tercatat di riwayat, dan alokasi unit dilepas. |
| Mobil pindah dari kategori A ke kategori B setelah sewa selesai. | Sewa lama tetap ikut kategori A. Penggunaan berikutnya masuk kategori B jika kategori itu berlaku saat serah terima berikutnya. |
| Mobil dinonaktifkan untuk perawatan. | Unit tidak muncul sebagai tersedia. Riwayat sewa dan kategori dari transaksi sebelumnya tetap dapat dibaca. |
| Dua pengajuan yang sama-sama mencoba membayar untuk satu mobil. | Hanya ada satu alokasi aktif untuk mobil tersebut. Pengajuan kedua tidak mempunyai catatan DP baru dari upaya yang gagal. |
| Mobil kembali tepat saat toleransi berakhir atau satu menit setelahnya. | Denda masing-masing Rp0 dan Rp25.000. |
| Periode dashboard kosong. | Backend dan grafik menunjukkan keadaan kosong atau nilai nol dengan satuan yang jelas. |

Target dataset adalah 12 mobil dalam 3 kategori dan sekitar 120 pengajuan selama 6 bulan. Gunakan nama fiktif dan nomor kontak simulasi. Sebarkan persetujuan penuh dan sebagian, penolakan, pembatalan dengan refund, DP hangus, perpanjangan, keterlambatan, dan pengembalian normal dalam rentang tersebut.

## 7. Penyelarasan skema fisik implementasi

DDL 001 adalah referensi fisik lengkap termasuk tipe data, PK, FK, UNIQUE, NOT NULL, CHECK, default dan indeks. `schema_migrations` menyimpan hash migrasi terpasang; `pembatas_akses` adalah tabel teknis pembatas percobaan login/pelacakan (migrasi 002).

| Kolom tambahan | Tipe dan aturan | Fungsi |
|---|---|---|
| pengajuan.versi_tawaran | INT UNSIGNED, NOT NULL, default 0 | Menghitung versi keputusan petugas. |
| pengajuan.versi_dikonfirmasi | INT UNSIGNED, NULL | Konfirmasi hanya sah jika sama dengan versi saat ini. |
| pengajuan.minta_batal_pada | DATETIME, NULL | Waktu permintaan pelanggan menentukan refund. |
| pengajuan.alasan_batal | VARCHAR(500), NULL | Alasan opsional. |
| pengajuan.asal | ENUM SEED, DEMO, OPERASIONAL | Membedakan data historis/demo dan transaksi operasional. |
| pengajuan.fingerprint_sumber | CHAR(64), NULL | Hash data sumber historis untuk import idempoten. |
| pembayaran.jenis_asal | ENUM DP, PELUNASAN, REFUND_DP, NULL | FK gabungan pembayaran asal, pengajuan, jumlah dan jenis memastikan refund penuh dari DP induk. |

`batas_dp_pada` wajib dan di-snapshot saat pengajuan. Status dan keputusan menggunakan ENUM sesuai rencana implementasi. FK tanpa ON DELETE/UPDATE memakai tindakan restriktif InnoDB. Aplikasi mengunci tarif saat keputusan dan kategori saat serah terima. Riwayat tawaran versi dan daftar ID detail tersimpan dalam catatan riwayat. Detail data lengkap dan indeks aktual dapat diperiksa di `docs/bukti/mysql-integritas.txt`.

### Contoh normalisasi dengan nilai

Data manual: `SW-CONTOH, Sari, 081234567890, MB-A Toyota Avanza MPV Rp600.000, MB-B Honda BR-V SUV Rp500.000, DP Rp330.000, Pelunasan Rp1.395.000`.

1NF: tabel detail awal memiliki baris `(SW-CONTOH, MB-A, Sari, 081234567890, MPV, 600000)` dan `(SW-CONTOH, MB-B, Sari, 081234567890, SUV, 500000)`. Pembayaran dipisahkan menjadi `(SW-CONTOH, DP, 330000)` serta `(SW-CONTOH, PELUNASAN, 1395000)`.

2NF: pasangan `(kode_pengajuan, kode_unit)` menentukan keputusan dan tarif terkunci. `kode_pengajuan → nama, nomor_hp, waktu_pengajuan`; `kode_unit → merek, model, kategori, tarif_katalog`. Pisahkan pengajuan `(SW-CONTOH, Sari, 081234567890)` dari mobil dan detail. Pembayaran memakai kunci alami `(pengajuan_id, jenis)`.

3NF: `kategori_id → nama_kategori` dan `petugas_id → nama, username`, sehingga kategori/petugas menjadi master tersendiri. Detail mengacu ID pengajuan/mobil dan kategori historis. Tarif terkunci merupakan fakta pada pasangan pengajuan-mobil, kategori historis adalah fakta saat serah terima. Keduanya sah sebagai snapshot dan menjaga histori saat katalog berubah. Alokasi aktif menjamin keunikan mobil yang sedang terkunci; perpanjangan dan pengembalian menjadi tabel terpisah dengan kardinalitas sesuai ERD.