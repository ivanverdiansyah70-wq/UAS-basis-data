# Rencana implementasi UAS Sistem Basis Data dan Web — Roda

**Workspace:** E:\A-Tugas\UAS data-web  
**Studi kasus:** Sistem penyewaan mobil lepas kunci pada satu lokasi  
**Tujuan:** Menyelesaikan aplikasi CRUD berbasis database relasional, website pelanggan dan petugas, dashboard transaksi, hosting, serta berkas pengumpulan UAS.

Dokumen ini disusun berdasarkan ketentuan soal yang diberikan pengguna, rancangan yang sudah disepakati dalam proyek, dan pemeriksaan kode serta dataset pada 20 Desember 2026. Seluruh pekerjaan implementasi dalam dokumen ini merupakan rencana untuk sesi berikutnya.

## 1. Cara menggunakan dokumen ini di percakapan baru

Buka workspace yang sama dan kirim instruksi berikut.

> Gunakan mode dev. Baca RENCANA-IMPLEMENTASI-UAS.md, KONTEKS.md, PRD.md, BASIS-DATA.md, PERANCANGAN.md, README.md, dan kode yang relevan. Eksekusi rencana implementasi UAS Roda secara bertahap sampai kriteria penerimaan terpenuhi. Lingkup pekerjaan mengikuti dokumen rencana ini, dengan pengecualian integrasi Data Studio. Pertahankan tampilan dan hasil analitik dashboard yang sudah ada. Mulai dari pemeriksaan lingkungan dan baseline, lanjutkan implementasi database, backend, CRUD, alur transaksi, dashboard, pengujian, serta persiapan deploy. Catat keputusan dan bukti pengujian di workspace. Tanyakan hanya informasi atau persetujuan yang benar-benar diperlukan. Untuk deployment ke server dan publikasi repositori, periksa keadaan aktual serta akses yang diberikan. Siapkan laporan, PPT, dan materi video setelah fungsi utama terverifikasi.

Agen pada sesi baru perlu memeriksa keadaan terbaru karena file, konfigurasi, dan layanan mungkin sudah berubah. Gunakan dokumen ini sebagai urutan implementasi dan kriteria selesai. Jika ada perubahan aturan bisnis yang dikonfirmasi pengguna, perbarui bagian yang terdampak pada PRD, rancangan database, kode, tes, dan dokumentasi.

## 2. Acuan soal dan target pekerjaan

| Ketentuan soal | Target hasil |
| --- | --- |
| A.1 Studi kasus dosen | Sistem penyewaan mobil lepas kunci sesuai studi kasus yang tercatat di KONTEKS.md. |
| A.2 Business process dan perancangan basis data | Alur pelanggan/petugas, enterprise rules, identifikasi entitas, atribut, PK/FK, kardinalitas, normalisasi, ERD, skema MySQL, dan kamus data sesuai rancangan akhir. |
| A.3 Website CRUD, frontend dan backend | Website publik serta panel petugas dengan backend PHP native/PDO dan MySQL. CRUD master mobil/kategori, pengajuan dan pemrosesan transaksi, autentikasi petugas. |
| A.4 Visualisasi grafik | Dashboard web dengan tiga grafik yang mengambil data aktual dari MySQL, filter periode/kategori, dan penelusuran transaksi sumber. Integrasi Data Studio dikecualikan atas instruksi pengguna. |
| B. Pengerjaan kelompok dan format UTS | Simpan pembagian kerja dan sesuaikan notasi serta susunan perancangan dengan contoh UTS saat diberikan. |
| C. Penilaian | UI, rancangan database, grafik, fungsionalitas, inovasi, deployment. Setiap aspek memiliki bukti pada bagian 15. |
| D. Pengumpulan | Laporan Bab I–V, repo GitHub berisi frontend/backend/laporan, PPT, video penjelasan, serta tautan demo yang dapat digunakan penilai. |

### Batas lingkup teknis

- PHP native dengan PDO, MySQL (InnoDB), HTML, JavaScript, dan Tailwind CSS. React, Recharts, serta komponen shadcn/ui dipakai di area grafik seperti implementasi sekarang.
- Satu lokasi, penyewaan mobil lepas kunci, pengajuan pada hari mulai yang sama, transaksi simulasi rupiah, dan zona waktu WIB (Asia/Jakarta).
- Dua aktor utama: pelanggan publik (tanpa akun pelanggan) dan petugas (login). Identitas pelanggan dicatat pada pengajuan. Entitas pelanggan terpisah hanya diperlukan bila ketentuan dosen mengharuskannya.
- Pembayaran dicatat oleh petugas sebagai simulasi DP, pelunasan, dan refund. Payment gateway, aplikasi mobile, peta, GPS, serta layanan notifikasi otomatis berada di luar lingkup tugas ini.

## 3. Kondisi awal yang sudah diperiksa

| Komponen | Keadaan pada saat rencana ditulis |
| --- | --- |
| Desain website | Dashboard HTML/Tailwind, JavaScript, React/Recharts pada grafik. File utama: index.html, src/dashboard.js, src/charts.jsx, src/shadcn-chart.tsx, assets/dashboard.css. |
| Kalkulasi | src/analytics.js menghitung pendapatan kas, jumlah sewa per pengajuan dan peringkat pemakaian unit. Src/simulation.js menghitung simulasi transaksi selesai. |
| Sumber data | data/penyewaan.json, dihasilkan ulang secara deterministik oleh scripts/seed.js. |
| Simulasi aktif | Penambahan transaksi selesai, DP 30%, pelunasan, penyimpanan localStorage dan unduh JSON. |
| Pengujian | Perintah npm.cmd test berhasil dengan 6 tes lulus dan 0 gagal pada test/analytics.test.js dan test/simulation.test.js. |
| Server | scripts/serve.js melayani file statis melalui Node HTTP. Backend transaksi PHP dan persistensi MySQL belum tersedia. |
| Rancangan | PRD.md berisi alur/aturan/F01–F09. BASIS-DATA.md berisi 11 tabel logis, kunci, normalisasi, dan rumus. Belum ditemukan file SQL atau PHP pada daftar file proyek. |
| Hosting | compose.yaml menyediakan Nginx statis di 127.0.0.1:4173, alias rental-uas di jaringan eksternal horizone_default. README mencatat target VM 103 dan rental.horidev.my.id. Keadaan VM, tunnel, dan akses publik belum diverifikasi. |
| Git | git rev-parse --show-toplevel menghasilkan fatal: not a git repository. Repo GitHub yang mungkin ada di lokasi lain belum diverifikasi. |
| Lingkungan | Node v24.13.0 dan npm 11.6.2 terdeteksi. Perintah php dan mysql tidak terdeteksi pada PATH sesi ini. Laragon dan versi PHP/MySQL perlu diperiksa. Binary Docker/Git terdeteksi. Daemon Docker belum diperiksa. |
| Berkas akademik | Ada dokumen perancangan internal. Laporan akhir, PPT dan video belum ditemukan pada workspace. |

### Baseline dataset untuk pengujian regresi

Dataset saat ini menjadi data historis awal bagi MySQL. Ukuran ini telah diverifikasi dengan membaca JSON serta menjalankan fungsi analyze dari src/analytics.js.

| Indikator | Seluruh periode (1 Des 2023–30 Nov 2026) | 1 Jun–30 Nov 2026 |
| --- | ---: | ---: |
| Pengajuan berdasarkan tanggal pengajuan | 709 | 120 |
| Jumlah sewa berdasarkan serah terima | 574 | 98 |
| Pendapatan kas bersih | Rp401.354.000 | Rp69.020.500 |
| Catatan pembayaran dalam periode | 1.286 | 219 |
| Bulan pada seri grafik | 36 | 6 |

Data penuh memiliki 12 mobil dari kategori MPV, City Car, SUV, serta 885 detail pengajuan dan 680 detail yang diserahterimakan. Terdapat 574 pengajuan selesai, 92 dibatalkan, dan 43 ditolak. Catatan pembayarannya meliputi 666 DP, 574 pelunasan, 46 refund. Lima unit teratas menurut baseline:

| Kode unit | Model | Jumlah pemakaian |
| --- | --- | ---: |
| MB-01 | Toyota Avanza | 113 |
| MB-03 | Mitsubishi Xpander | 88 |
| MB-05 | Honda Brio | 84 |
| MB-07 | Daihatsu Ayla | 59 |
| MB-08 | Suzuki Ignis | 50 |

> Angka ini berlaku untuk seed awal sebelum aktivitas demo pengguna. Simpan sebagai fixture pembanding. Saat migrasi, hasil seluruh periode dan enam bulan, rentang tanggal, ranking, serta nilai setiap bulan harus cocok.

Jalankan pembandingan baseline dari akar workspace dengan PowerShell.

~~~powershell
npm.cmd test
node --input-type=module -e "import fs from 'node:fs'; import { analyze, datasetRange } from './src/analytics.js'; const data = JSON.parse(fs.readFileSync('data/penyewaan.json', 'utf8')); console.log(JSON.stringify({ full: analyze(data, datasetRange(data)), recent: analyze(data, { start: '2026-06-01', end: '2026-11-30' }) }, null, 2))"
~~~

**Sumber fakta:** README.md, package.json, compose.yaml, scripts/serve.js, scripts/seed.js, src/analytics.js, src/dashboard.js, src/simulation.js, data/penyewaan.json dan hasil npm.cmd test pada sesi perencanaan.

## 4. Arsitektur target

Admin dan pelanggan menggunakan browser. PHP merender halaman HTML dan menerima permintaan operasi serta data dashboard. PDO mengakses MySQL. Semua perubahan operasional disimpan di MySQL. Data JSON awal menjadi fixture untuk migrasi dan verifikasi.

~~~mermaid
flowchart LR
    P[Pelanggan] --> W[Website Roda]
    A[Petugas] --> W
    W --> PHP[PHP native: halaman, API dan layanan transaksi]
    PHP --> PDO[PDO dan prepared statement]
    PDO --> DB[(MySQL / InnoDB)]
    PHP --> J[Respons JSON dashboard]
    J --> G[JavaScript + shadcn/ui Chart / Recharts]
    G --> W
    S[Dataset JSON awal] --> I[CLI import seed]
    I --> DB
~~~

### Susunan file yang direncanakan

Susunan berikut dapat disesuaikan dengan struktur aktual selama nama tanggung jawab dan direktori publik jelas. Hindari membuat framework internal yang kompleks.

~~~text
UAS data-web/
├── public/
│   ├── index.php                # Halaman publik/petugas
│   ├── api.php                  # Dispatcher endpoint JSON
│   └── assets/                  # CSS, JS hasil build, aset desain
├── app/
│   ├── bootstrap.php            # Konfigurasi, koneksi, sesi, waktu WIB
│   ├── database.php             # PDO
│   ├── auth.php                 # Autentikasi, otorisasi, CSRF
│   ├── rental.php               # Aturan dan transaksi penyewaan
│   ├── fleet.php                # CRUD armada/kategori
│   ├── analytics.php            # Kueri indikator dan data mentah
│   └── views/                   # Layout, katalog, admin, form, dashboard
├── database/
│   ├── migrations/              # DDL berurutan, skema dan revisi
│   ├── queries/                 # Kueri pembanding untuk laporan dan tes
│   └── seed.php                 # CLI import dataset dan inisialisasi
├── data/penyewaan.json          # Fixture historis asli
├── src/                         # Frontend saat ini dan sumber build
├── scripts/                     # Build, seed generator, alat uji
├── test/                        # Tes JS dan integrasi PHP/MySQL
├── docs/                        # Bukti, laporan, PPT, naskah video
├── .env.example                 # Nama variabel dan contoh tanpa rahasia
├── .gitignore
├── Dockerfile
├── compose.yaml
├── package.json
├── README.md
├── PRD.md
├── BASIS-DATA.md
└── RENCANA-IMPLEMENTASI-UAS.md
~~~

Keputusan implementasi yang diusulkan:

- Gunakan halaman PHP server-rendered dan endpoint JSON di origin yang sama. Jalur sederhana seperti /index.php?page=... dan /api.php?resource=... dapat dipakai baik di Laragon maupun server PHP. Router kecil dengan daftar rute tetap merupakan pilihan lain jika URL yang rapi dibutuhkan.
- Jadikan public/ satu-satunya document root. Simpan konfigurasi, source PHP internal, file SQL, fixture asli, dan skrip CLI di luar document root.
- Pertahankan source grafik dan logika tampilan yang sudah ada. Sesuaikan scripts/build.js dan src/tailwind.css agar aset menuju public/assets dan class pada template PHP serta sumber JS ikut terdeteksi. Pastikan cache busting ikut diperbarui ketika hasil build berubah.
- Gunakan tipe uang rupiah integer pada PHP/JavaScript dan DECIMAL(12,0) pada MySQL. Tetapkan zona waktu PHP dan interpretasi DATETIME di WIB, serta validasi tanggal lokal. Gunakan ID numerik internal dan pertahankan kode seperti MB-01 / SW-0001 untuk UI dan migrasi.
- Pin versi PHP/MySQL/image setelah kondisi Laragon dan VM diverifikasi. Jalankan aplikasi lokal melalui Laragon atau server PHP yang diarahkan ke public/. Node tetap dipakai untuk build dan tes JS.

## 5. Urutan kerja dan titik selesai

Kerjakan sesuai dependensi berikut. Setiap fase selesai setelah bukti penerimaannya tersedia.

| Fase | Pekerjaan utama | Bukti selesai | Prioritas / estimasi sesi fokus |
| --- | --- | --- | --- |
| 0 | Verifikasi lingkungan dan dokumentasi baseline | Catatan versi, tes awal, data pembanding | P0 / 1 |
| 1 | Skema SQL, migrasi, seed dan verifikasi relasi | MySQL terisi, angka cocok | P0 / 1–2 |
| 2 | Fondasi backend, login dan CRUD master | Create/Read/Update/Delete teruji di database | P0 / 1–2 |
| 3 | Katalog, pengajuan, pelacakan dan keputusan | Pengajuan beberapa unit berhasil sampai DP | P0 / 1–2 |
| 4 | DP, alokasi, serah terima, perpanjangan, pengembalian, pelunasan dan pembatalan | Siklus transaksi serta konflik teruji | P0 / 2–3 |
| 5 | Dashboard MySQL, data mentah, inovasi, simulasi backend | Grafik cocok dengan SQL dan berubah setelah transaksi | P0 / 1–2 |
| 6 | Pengujian lengkap, UI, integrasi dan perbaikan | Matriks penerimaan lulus dan screenshot | P0 / 1–2 |
| 7 | Docker, deployment, GitHub dan reproduksibilitas | Aplikasi dapat diakses, data bertahan, repo lengkap | P0 / 1–2 |
| 8 | Laporan, PPT, video dan paket pengumpulan | Seluruh berkas akademik siap dan konsisten | P0 / 1–2 |

P0 berarti pekerjaan inti yang dibutuhkan untuk lingkup UAS ini. Estimasi adalah perkiraan blok kerja, karena kecepatan aktual bergantung pada lingkungan, pengujian dan masukan kelompok. Dokumentasi teknis serta pengambilan bukti dapat dikerjakan sambil mengimplementasikan tiap fase.

## 6. Fase 0 — Pemeriksaan awal

- Baca KONTEKS.md, PRD.md, BASIS-DATA.md, PERANCANGAN.md, README.md, kode sumber dan file konfigurasi. Catat perbedaan antara prototipe sekarang dan target lengkap.
- Periksa apakah ada pekerjaan baru atau perubahan dari percakapan sebelumnya. Jaga salinan dataset dan tampilan awal sebagai pembanding.
- Jalankan npm.cmd test dan npm.cmd run build pada workspace pada awal implementasi. Simpan hasil dan selesaikan regresi yang ditemukan.
- Periksa versi dengan node --version, npm.cmd --version, php -v, php -m, mysql --version, dan SELECT VERSION() saat MySQL dapat diakses. Jika PHP/MySQL di Laragon tersedia di luar PATH, temukan melalui direktori instalasi yang diketahui atau minta lokasi dari pengguna.
- Verifikasi ekstensi pdo_mysql, koneksi database lokal, zona waktu, versi MySQL, dan port yang dipakai. Buat database pengembangan khusus (misalnya roda_uas_dev) dan database tes terpisah.
- Periksa docker compose version dan docker info bila Docker dibutuhkan. Periksa status Git dengan git status dan git remote -v. Catat hanya informasi yang relevan tanpa mencetak kredensial.
- Jalankan/akses dashboard awal secara lokal, ambil screenshot baseline desktop dan mobile, dan catat keadaan fitur filter, pencarian, pagination, grafik, unduh, dan simulasi.
- Konfirmasi bila tersedia: format perancangan UTS, aturan studi kasus dari dosen, identitas kelompok, tenggat, kebutuhan bukti deploy. Implementasi inti dapat dilanjutkan dengan rancangan yang sudah ada meskipun data identitas akademik belum tersedia.

## 7. Fase 1 — Basis data MySQL

### 7.1 Model dan skema fisik

Turunkan DDL dari BASIS-DATA.md. Gunakan InnoDB, utf8mb4, PK/FK, unique constraint, NOT NULL dan CHECK untuk aturan yang dapat diterapkan pada versi MySQL terverifikasi. Validasi lintas tabel tetap dilakukan pada backend. Perubahan skema melalui migrasi bernomor. Tabel berikut adalah dasar.

| Tabel | Fungsi dan kunci utama |
| --- | --- |
| kategori_mobil | Master kategori dengan id PK dan nama unik. |
| mobil | Unit fisik dengan id PK, kategori_id FK, kode_unit dan nomor_polisi unik, merek, model, tarif_harian, aktif. |
| petugas | Akun petugas dengan id PK, username unik, password_hash, nama dan aktif. |
| pengajuan | Induk transaksi dengan kode pelacakan unik, nama/kontak snapshot, waktu, status, durasi, konfirmasi, batas DP, waktu serah terima, petugas serah terima. |
| detail_sewa | Satu unit dalam pengajuan dengan FK pengajuan dan mobil, keputusan, tarif terkunci, petugas/waktu persetujuan, tenggat awal, kategori historis, kondisi dan odometer keluar. Unik (pengajuan_id, mobil_id). |
| alokasi_aktif | PK mobil_id, detail_sewa_id unik, dikunci_pada. FK gabungan (detail_sewa_id, mobil_id) mengikat alokasi ke detail yang benar. |
| perpanjangan | Riwayat perubahan tenggat per detail, petugas, waktu persetujuan, tenggat baru. |
| pengembalian | Satu catatan per detail dengan detail_sewa_id unik, petugas, waktu kembali/pemeriksaan, kondisi, odometer, denda final. |
| pembayaran | FK pengajuan/petugas, jenis, jumlah positif, waktu kas, FK pembayaran asal untuk refund. Unik (pengajuan_id, jenis) untuk satu DP, pelunasan, dan refund penuh. |
| riwayat_pengajuan | Catatan perubahan status dan peristiwa, waktu, petugas jika relevan dan catatan. |
| pengaturan_rental | Konfigurasi satu lokasi dengan jam_tutup bernilai awal 21:00 WIB. |

- Tambahkan FK pengajuan.petugas_serah_terima_id pada ERD akhir bila dipakai sesuai kamus data. Konsistenkan kardinalitas minimum/maksimum, terutama satu pengajuan memiliki minimal satu detail, serta satu detail maksimal satu pengembalian/alokasi aktif.
- Indeks minimal: pengajuan(status,diajukan_pada), pengajuan(serah_terima_pada), pembayaran(dicatat_pada,jenis), perpanjangan(detail_sewa_id,tenggat_baru_pada), detail_sewa(mobil_id), dan foreign key yang perlu indeks. Validasi indeks memakai SHOW INDEX dan EXPLAIN pada kueri utama.
- Gunakan RESTRICT untuk penghapusan master yang memiliki riwayat. Hilangkan alokasi aktif melalui transaksi bisnis. Pembayaran dan transaksi tertutup dipertahankan sebagai riwayat.
- Tetapkan kode status dan keputusan konsisten dengan bagian 10. Apabila kebutuhan riwayat tawaran terstruktur muncul, pilih penyimpanan versi tawaran atau nomor versi dan catatan daftar unit yang memadai untuk memeriksa konfirmasi terhadap tawaran terbaru. Dokumentasikan pilihan di BASIS-DATA.md.
- Catat atribut seperti nomor HP sebagai string. Gunakan nilai yang dinormalisasi untuk pencarian. Tanggal/jumlah/status harus memenuhi aturan aplikasi. Pertimbangkan kolom asal data (misalnya SEED, DEMO, OPERASIONAL) pada pengajuan jika diperlukan untuk mengidentifikasi data simulasi dan transaksi aplikasi.

### 7.2 Migrasi 36 bulan dari JSON

Buat skrip PHP CLI untuk mengimpor file sumber yang sama dengan data dashboard saat ini. Jalankan pada database pengembangan kosong. Skrip perlu dapat diulang secara deterministik tanpa menggandakan transaksi. Gunakan transaksi import. Jika kode sumber historis sudah ada, verifikasi kesesuaian atau hentikan dengan pesan konflik. Jalankan validasi sebelum commit. Pisahkan inisialisasi/migrasi skema dari transaksi import data.

| Data sumber | Mapping relasional |
| --- | --- |
| fleet[].id, model, category, dailyRate | kategori_mobil dan mobil (kode_unit, merek/model, tarif harian). Pertahankan kode asli. |
| applications[] | pengajuan.kode, diajukan_pada, serah_terima_pada, status dan durasi_diminta_menit = durationDays × 1.440. Durasi disetujui jika ada unit disetujui. |
| details[] | detail_sewa berdasarkan applicationId dan vehicleId dengan decision, dailyRate historis ketika disetujui, serta kategori historis hanya jika diserahkan. |
| details[].extensionHours | Buat catatan perpanjangan bila positif. Tenggat awal = waktu serah terima + durasi awal. Tenggat baru = tenggat awal + extensionHours. |
| details[].returnedAt / penalty | Catatan pengembalian untuk detail yang diserahkan. Simpan waktu kembali, hasil pemeriksaan sintetis, dan denda final asli. |
| payments[] | pembayaran dengan jenis asli, amount dan recordedAt. REFUND_DP ditautkan ke DP pengajuan yang sama. |
| status Dibatalkan | Bedakan pembatalan refund dan DP hangus berdasarkan ada/tidaknya catatan REFUND_DP. Simpan peristiwa sintetis yang sesuai. |
| data yang tidak ada dalam JSON | Isi identitas pelanggan, nomor polisi, petugas, kondisi/odometer dan waktu persetujuan/konfirmasi sintetis yang jelas terdokumentasi dan konsisten. Pilih kode/nilai deterministik. |

Poin penting:

- Terdapat 82 detail dengan perpanjangan dan 72 detail dengan keterlambatan. Bentuk catatan historis dari nilai tersebut tanpa mengarang riwayat yang berasal dari kejadian nyata. Waktu rinci yang tidak ada di JSON merupakan metadata simulasi. Jam permintaan batal dapat disintesis sebelum jam tutup jika ada refund, termasuk refund yang tercatat lewat jam tutup.
- Seluruh transaksi seed berstatus terminal. alokasi_aktif harus kosong setelah import seed awal. Pengembalian dibuat hanya untuk unit yang diserahterimakan. Nilai pembayaran dan tanggal kas sumber harus dipertahankan. Riwayat status, kategori historis, waktu, dan tarif historis perlu konsisten.
- Lakukan pemeriksaan referensi kode, tanggal, duplikat, pengembalian, denda, perhitungan pembayaran, dan interval penggunaan untuk setiap unit. Sesi awal tidak menemukan overlap serah-terima sampai kembali maupun pembayaran bernilai nol/negatif pada JSON.
- Pertahankan rentang 36 bulan. Data 6 bulan terbaru tetap menjadi contoh pembandingan dengan target lama 120 pengajuan.
- Data localStorage browser dari demo pengguna mungkin ada di luar file sumber. Sediakan jalur import eksplisit berbasis file JSON hasil unduh lama jika pengguna memerlukan historinya. Validasi format, cegah duplikasi kode, dan dokumentasikan hasil. Hindari menghapus data browser sebelum migrasi yang diperlukan selesai.

### 7.3 Validasi fase database

- SHOW TABLES, SHOW CREATE TABLE dan kueri COUNT sesuai baseline.
- Uji FK invalid, kode/kunci ganda, refund tanpa DP, satu detail duplikat, dan alokasi yang merujuk unit berbeda.
- Pastikan seluruh kategori, status, jumlah detail, jumlah pembayaran, agregasi kas, jumlah sewa, dan peringkat cocok dengan JSON. Bandingkan per bulan, kategori, serta periode enam bulan.
- Buat contoh data awal → 1NF → 2NF → 3NF dengan nilai sintetis realistis. Sertakan ketergantungan fungsional, kunci alami, hasil tabel, serta alasan atribut snapshot. Perbarui ERD logis/fisik dan kamus data sesuai DDL aktual.
- Hasilkan kueri pembanding eksplisit di database/queries/ untuk pendapatan, jumlah sewa, ranking, contoh join pengajuan-detail-mobil-pembayaran tanpa menggandakan agregasi pembayaran, serta pemeriksaan ketersediaan.

## 8. Fase 2 — Fondasi backend, autentikasi dan CRUD

### Backend

- Konfigurasi DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD, APP_ENV dan APP_TIMEZONE. Sediakan .env.example, baca konfigurasi lingkungan dengan mekanisme yang sesuai Laragon/Docker, dan abaikan file nilai nyata dalam Git.
- Gunakan PDO DSN MySQL dengan utf8mb4, exception mode, fetch associative dan prepared statements. Terapkan transaksi beginTransaction/commit/rollBack pada operasi gabungan. Gunakan user database dengan hak yang dibutuhkan aplikasi, serta akun migrasi terpisah bila perlu.
- Buat respons API konsisten, misalnya {"success":true,"data":...} dan {"success":false,"error":{"code":"...","message":"..."}}. Gunakan 400 untuk permintaan rusak, 401 autentikasi, 403 izin/CSRF, 404 data tidak ditemukan, 409 konflik status/unik/ketersediaan, 422 validasi, 500 kesalahan internal.
- Validasi tipe, panjang, batas, format, tanggal, daftar nilai yang diizinkan, serta status di server. Escape output HTML. Gunakan textContent untuk data dinamis. Siapkan pesan kesalahan bahasa Indonesia.
- Sesi login PHP dengan password_hash/password_verify, session ID baru setelah login, cookie HttpOnly/SameSite dan Secure pada HTTPS. Semua halaman/API petugas memeriksa sesi dan akun aktif. Form atau tindakan mutasi memakai token CSRF, termasuk tindakan pelacakan yang mengubah status. Logout melalui POST. Kata sandi seed dibuat secara lokal melalui CLI/konfigurasi aman. Lindungi jalur login/pelacakan dari percobaan berulang.
- Sediakan endpoint pemeriksaan aplikasi sederhana yang menguji kesiapan koneksi database tanpa mengungkap rincian konfigurasi.

### CRUD armada dan kategori

| Operasi | Mobil | Kategori |
| --- | --- | --- |
| Create | Kode unit, nomor polisi, merek, model, kategori, tarif harian, aktif. | Nama kategori unik. |
| Read | Daftar, detail, cari, filter kategori/status aktif, ketersediaan, paginasi. | Daftar dan jumlah unit terkait. |
| Update | Ubah identitas, tarif, kategori dan status aktif. Snapshot transaksi lama tetap berdasarkan nilai historis. | Ubah nama bila tidak mengaburkan histori kategori. Untuk perubahan klasifikasi historis yang berbeda, buat kategori baru. |
| Delete | Hapus permanen hanya unit yang belum dirujuk detail/riwayat. Untuk unit dengan histori pakai nonaktif. Unit yang memiliki alokasi aktif tidak boleh dinonaktifkan/hapus sampai alokasi selesai. | Hapus bila belum dirujuk mobil atau detail historis. Jika dirujuk, tampilkan konflik. |

Form menampilkan validasi wajib, tarif positif, data unik, kategori valid, serta konfirmasi sebelum aksi penghapusan. Uji dengan unit dummy baru agar seed dan sejarah transaksi tetap utuh.

### Penerimaan

- Login berhasil, login salah ditolak, logout dan akses tanpa sesi ditolak.
- CRUD kategori/mobil tersimpan dan dapat diverifikasi melalui SELECT di MySQL.
- Uji edit tarif lalu pastikan transaksi lama masih menggunakan tarif terkunci.
- Uji hapus unit baru tanpa riwayat, hapus unit dengan riwayat mendapat konflik, dan unit nonaktif tidak tersedia pada katalog.

## 9. Fase 3–4 — Website dan transaksi penyewaan

### Halaman yang perlu tersedia

| Area | Halaman dan fitur |
| --- | --- |
| Publik | Katalog mobil aktif & tersedia, kategori/tarif, detail/seleksi beberapa unit, formulir nama/nomor HP/durasi, bukti kode pengajuan, pelacakan status, konfirmasi tawaran dan permintaan pembatalan. |
| Login petugas | Form username + password, notifikasi validasi, logout. |
| Dashboard | Ringkasan periode, grafik, simulasi demo, tabel data mentah, ketersediaan dan keterlambatan. |
| Master | Daftar dan form CRUD kategori/mobil. |
| Pengajuan | Antrean berdasarkan status/waktu, pencarian kode, detail per unit, keputusan penuh/sebagian/tolak/tawaran ulang, riwayat. |
| Penyewaan | Pengajuan yang sudah DP, tindakan serah terima, tenggat dan daftar unit aktif, perpanjangan, input pengembalian/pemeriksaan per unit, penyelesaian tagihan. |
| Pembayaran | Rincian DP, pelunasan, refund, tanggal kas dan riwayat. Dapat berada di detail pengajuan/penyewaan. |
| Pengaturan | Jam tutup, informasi operasional. |

Pertahankan sidebar, kartu, grafik, font, aksesibilitas dan pola tabel pada dashboard sekarang. Buat layar baru dengan gaya yang konsisten. Form dan navigasi dapat dipakai pada layar kecil. Setiap aksi yang menulis data menampilkan hasil yang jelas.

### Kontrak endpoint minimum

Contoh berikut menggunakan GET /api.php?resource=... untuk data dan metode POST/PATCH/DELETE untuk mutasi. Implementasi dapat memakai URL yang setara. Nama dan payload akhir harus dicatat pada README setelah kode selesai.

| Method dan resource | Akses | Data/tindakan |
| --- | --- | --- |
| GET katalog | Publik | Kategori, unit aktif tersedia dan tarif. |
| POST pengajuan | Publik | nama, nomor_hp, mobil_ids[], durasi_menit. Buat pengajuan dan detail. Kembalikan kode. |
| POST lacak | Publik | kode + nomor_hp. Kembalikan rincian/status/tindakan yang diizinkan. Gunakan POST agar kontak tidak berada pada query string. |
| POST konfirmasi | Pelanggan terautentikasi untuk pengajuan tersebut | kode, nomor_hp atau bukti sesi pelacakan, versi tawaran/daftar unit final. Catat konfirmasi jika masih berlaku. |
| POST minta-batal | Pelanggan terautentikasi untuk pengajuan tersebut | kode/bukti sesi, alasan opsional. Catat waktu permintaan. |
| POST login, POST logout | Publik/petugas | Autentikasi dan sesi. |
| GET/POST/PATCH/DELETE kategori | Petugas | id pada edit/hapus, nama kategori. |
| GET/POST/PATCH/DELETE mobil | Petugas | id pada edit/hapus dan atribut CRUD. |
| GET pengajuan-admin, GET detail-pengajuan | Petugas | Filter/pencarian/status/pagination, detail dan riwayat. |
| POST putuskan, POST tawar-ulang | Petugas | pengajuan_id, keputusan per unit, durasi disetujui dan versi/status yang dilihat petugas. |
| POST dp | Petugas | pengajuan_id, status/versi yang diharapkan. Nominal dihitung kembali server, rekam DP + alokasi. |
| POST serah-terima | Petugas | pengajuan_id, kondisi/odometer keluar per unit. Waktu aktual dibentuk server. |
| POST perpanjangan | Petugas | detail_sewa_id, tenggat baru/durasi tambahan, status/tenggat yang diharapkan. |
| POST pengembalian | Petugas | detail_sewa_id, waktu kembali yang valid, kondisi dan odometer, catat inspeksi. Denda server. |
| POST pelunasan | Petugas | pengajuan_id, jumlah yang dikonfirmasi. Server hitung saldo dan simpan sekali. |
| POST proses-batal / no-show | Petugas | pengajuan_id dan kondisi pembatalan. Refund atau DP hangus sesuai waktu/status. |
| GET/PATCH pengaturan | Petugas | Jam tutup. |
| GET ketersediaan, GET keterlambatan | Petugas | Unit dan status menurut waktu saat ini. |
| GET dashboard | Petugas | start, end, category_id opsional. Metrik, seri bulanan, ranking dan periode. |
| GET data-pengajuan, GET data-pembayaran | Petugas | Filter yang disetujui, pencarian, pagination. |
| GET export | Petugas | Dataset dari MySQL untuk analisis/pembandingan. Bentuk historis kompatibel dengan kebutuhan dashboard. |
| POST simulasi-selesai | Petugas pada mode demo | Kode unit, durasi hari. Buat transaksi simulasi lengkap yang valid di MySQL. |

## 10. Status, transisi dan aturan integritas

Gunakan enum/kode status internal yang disepakati, dengan label Indonesia pada UI. Daftar ini menyelaraskan PRD B01–B09.

| Status internal | Transisi yang diizinkan |
| --- | --- |
| DIAJUKAN | MENUNGGU_DP (semua unit disetujui), MENUNGGU_KONFIRMASI (sebagian), DITOLAK (semua ditolak), atau DIBATALKAN oleh proses pembatalan sebelum serah terima. |
| MENUNGGU_KONFIRMASI | MENUNGGU_DP setelah konfirmasi tawaran terkini atau DITOLAK/DIBATALKAN/KEDALUWARSA sesuai kondisi. |
| MENUNGGU_DP | SIAP_SERAH_TERIMA setelah DP berhasil, MENUNGGU_KONFIRMASI jika tawaran ulang setelah konflik, atau DITOLAK/DIBATALKAN/KEDALUWARSA sesuai kondisi. |
| SIAP_SERAH_TERIMA | DALAM_SEWA saat serah terima bersama atau DIBATALKAN setelah pembatalan/refund atau no-show diproses. |
| DALAM_SEWA | MENUNGGU_PELUNASAN setelah seluruh unit yang diserahkan kembali dan diperiksa. Perpanjangan dan pengembalian sebagian mempertahankan status DALAM_SEWA. |
| MENUNGGU_PELUNASAN | SELESAI setelah pelunasan atau penutupan saldo yang valid. |
| SELESAI, DITOLAK, DIBATALKAN, KEDALUWARSA | Status terminal. Dapat dibaca untuk histori dan dashboard. |

Keputusan detail: DIMINTA, DISETUJUI, DITOLAK. Riwayat harus mencatat perubahan dan penyebab, termasuk permintaan batal, hasil penawaran, DP, konflik, serah terima, pengembalian, DP hangus dan refund.

### 10.1 Pengajuan dan persetujuan

- Pelanggan memilih minimal satu unit berbeda dan durasi valid pada hari pengajuan (WIB). Server memeriksa unit aktif, tersedia saat diminta, dan batas jam operasional. Simpan pengajuan beserta detail dalam satu transaksi.
- Petugas menilai unit satu per satu, mengunci tarif per unit yang disetujui, menetapkan durasi dan batas DP. Persetujuan penuh menuju MENUNGGU_DP. Sebagian memerlukan konfirmasi atas tawaran terkini. Konfirmasi lama harus ditolak jika penawaran sudah direvisi.
- Persetujuan belum mengalokasikan unit. Setelah batas DP, server menolak pembayaran dan menampilkan kedaluwarsa. Status dapat diperbarui lazily saat diakses dan/atau lewat pekerjaan rutin. Perubahan jam tutup berlaku untuk pengajuan baru sesuai snapshot batas DP transaksi.
- Permintaan batal pelanggan dicatat dengan waktu aktual server. Jika permintaan masih perlu ditangani petugas, cegah transaksi lanjut yang bertentangan hingga selesai diproses.

### 10.2 DP dan persaingan unit

- Mulai transaksi database. Kunci baris pengajuan, detail yang relevan, dan baris mobil yang diperlukan menurut urutan ID konsisten. Gunakan locking read SELECT ... FOR UPDATE pada InnoDB.
- Validasi ulang status MENUNGGU_DP, konfirmasi bila diwajibkan, batas DP, persetujuan unit, dan ketersediaan setiap mobil. Kunci master mobil juga dipakai oleh operasi penonaktifan/penghapusan dan mutasi lain yang berpengaruh terhadap ketersediaan.
- Hitung DP dari tarif historis dan durasi yang disetujui. Simpan pembayaran DP (satu per pengajuan), masukkan satu alokasi aktif per unit, pindahkan status ke SIAP_SERAH_TERIMA, catat riwayat, lalu commit.
- Jika satu unit tidak tersedia, rollback seluruh pembayaran/alokasi upaya tersebut. Kembalikan konflik serta unit terkait. Pada operasi berikutnya, petugas meninjau ketersediaan, menawarkan ulang secara atomik, dan pelanggan mengonfirmasi versi baru. Dua upaya bersamaan terhadap unit sama hanya boleh menghasilkan satu DP yang berhasil.
- Jika permintaan diulang karena klik ganda atau jaringan, cek status/unique constraint dan hasil transaksi sebelumnya. Jangan mencatat DP/pelunasan/refund ganda. Saat deadlock, rollback dan tangani dengan percobaan ulang terbatas yang memvalidasi kondisi lagi, atau pesan konflik yang aman.

### 10.3 Serah terima

- Satu pengajuan SIAP_SERAH_TERIMA, seluruh unit yang disetujui memiliki alokasi yang cocok, dan DP tercatat. Serah terima dilakukan bersama sebelum batas operasional hari pengajuan.
- Simpan waktu serah terima server, petugas, kondisi/odometer keluar, kategori historis, tenggat awal setiap unit (waktu serah terima + durasi disetujui), status DALAM_SEWA dan riwayat secara atomik.
- Setelah serah terima, edit tarif katalog, kategori katalog, atau perubahan jam tutup tidak mengubah perhitungan transaksi historis.

### 10.4 Perpanjangan dan pengembalian

- Perpanjangan untuk unit yang sedang disewa, belum dikembalikan, memiliki alokasi dan diajukan/disetujui sebelum tenggat efektif saat itu. Tenggat baru wajib lebih akhir. Karena studi kasus pengajuan hari ini dan tanpa reservasi mendatang, validasi ketersediaan mengikuti alokasi aktif. Dokumentasikan batasan ini.
- Tenggat efektif = tenggat perpanjangan terakhir yang sah, atau tenggat awal. Perpanjangan berulang menghitung durasi total dari serah terima, bukan pembulatan tambahan masing-masing.
- Petugas mencatat waktu kembali <= waktu pemeriksaan dan >= serah terima, kondisi, odometer kembali yang valid, serta denda final. Satu detail maksimal satu pengembalian. Selama pemeriksaan belum selesai unit tetap dialokasikan. Untuk alur demo satu aksi pencatatan dapat sekaligus menyelesaikan pemeriksaan.
- Dalam transaksi yang sama, simpan pengembalian/pemeriksaan dan denda, lepas alokasi unit itu, update status induk ke MENUNGGU_PELUNASAN jika seluruh unit yang diserahkan telah selesai. Catat riwayat.
- Unit yang selesai diperiksa tersedia kembali meski unit lain dari pengajuan yang sama masih disewa, selama unit aktif.

### 10.5 Pelunasan, pembatalan dan DP hangus

- Pelunasan hanya tersedia ketika seluruh unit yang seharusnya diserahkan sudah kembali dan diperiksa. Hitung total biaya dasar akhir dan denda, kurangi DP, cocokkan nominal yang diterima, simpan catatan pelunasan yang diperlukan sekali, status SELESAI dan riwayat.
- Bila pelanggan meminta batal sebelum serah terima dan sebelum jam tutup, refund penuh atas DP yang telah diterima. Gunakan waktu permintaan untuk kelayakan refund dan waktu pencatatan refund untuk arus kas. Refund dapat diproses setelah jam tutup.
- Jika pelanggan telah membayar DP, belum datang hingga jam tutup, dan belum memiliki permintaan batal sebelum jam tutup, petugas dapat memproses no-show. DP tetap tercatat sebagai kas awal dan peristiwa hangus tercatat di riwayat.
- Untuk pembatalan setelah DP, perubahan status, refund bila berlaku, pelepasan semua alokasi dan riwayat harus terjadi dalam satu transaksi. Pembatalan sebelum DP cukup menyelesaikan status/riwayat. Verifikasi keadaan terkini agar pembatalan tidak berlomba dengan serah terima.
- Pembayaran yang tercatat dipertahankan, termasuk refund. Penanganan koreksi pembayaran di luar alur yang sudah disepakati perlu diputuskan jika menjadi kebutuhan tugas.

### Rumus server

| Ukuran | Rumus |
| --- | --- |
| Hari awal | ceil(durasi_disetujui_menit / 1440). |
| Biaya awal | Jumlah hari awal × tarif harian disetujui terhadap unit yang disetujui. |
| DP | 30% × biaya awal, dibulatkan setengah ke atas ke rupiah terdekat (hitung dengan aritmetika integer). |
| Hari efektif per unit | ceil((tenggat efektif − serah terima aktual) / 24 jam). |
| Denda per unit | ceil(max(0, waktu kembali − tenggat efektif − 15 menit) / 60 menit) × Rp25.000. Gunakan selisih presisi waktu yang konsisten. |
| Tagihan akhir | Jumlah biaya dasar efektif ditambah seluruh denda final. |
| Pelunasan | Tagihan akhir dikurangi DP tercatat. |

Uji contoh 2 mobil dari BASIS-DATA.md: mobil A Rp600.000/hari, mobil B Rp500.000/hari, durasi awal 24 jam, DP Rp330.000. Perpanjangan A dua kali 2 jam, B terlambat 45 menit, A dalam tenggat. Tagihan Rp1.725.000 dan pelunasan Rp1.395.000. Jumlah sewa bertambah satu, pemakaian setiap unit bertambah satu.

## 11. Fase 5 — Integrasi dashboard dan inovasi

### 11.1 Sumber data dan kontrak respons

- Jadikan MySQL sumber seluruh metrik yang tampil dalam aplikasi utama. PHP membaca database untuk grafik dan tabel. Kode analitik JS saat ini berguna sebagai pembanding independen terhadap fixture dan sebagai acuan format respons.
- Endpoint dashboard menerima start/end YYYY-MM-DD inklusif di WIB dan kategori opsional yang valid. Untuk SQL gunakan interval [awal 00:00, hari setelah akhir 00:00) supaya rentang bekerja dengan indeks.
- Pertahankan pilihan periode seluruh, 12 bulan, 6 bulan, 3 bulan, bulan terakhir, dan kustom. Rentang dataset dihitung dari tanggal pengajuan serta kas seperti datasetRange yang ada. Pertimbangkan serah terima kalau alur transaksi baru dapat melewati rentang itu. Perbarui periode setelah hasil mutasi.
- Gunakan kueri untuk ketiga indikator secara terpisah agar join dengan detail tidak menggandakan pendapatan. Bentuk hasil bulanan yang mengisi bulan kosong dengan nol. Ambil ketiga indikator dari pembacaan database yang konsisten, dan kirim total yang sesuai dengan seri.
- Format respons yang sesuai komponen lama: {period:{start,end}, category, revenue, paymentCount, rentalCount, months:[{month,label,revenue,rentals}], ranked:[{id,count,label}], dataset:{start,end,fleetCount,applicationCount}}. ranked urut jumlah menurun dan kode unit naik untuk nilai sama. Grafik top 5 menggunakan urutan ini.
- Pertahankan format mata uang Rp dan label satuan, kondisi loading/kosong/gagal, respons filter yang konsisten serta tabel aksesibel. Untuk permintaan filter yang beruntun, abaikan respons lama yang tiba terlambat.

| Indikator | Kueri/definisi yang harus diterapkan |
| --- | --- |
| Pendapatan kas total dan bulanan | SUM dengan CASE refund dikurangkan pada pembayaran.dicatat_pada. Kategori tidak memengaruhi kas. |
| Jumlah sewa total dan bulanan | COUNT(DISTINCT pengajuan.id) untuk pengajuan dengan serah_terima_pada dan minimal satu detail berkategori historis valid. Filter kategori memakai detail_sewa.kategori_serah_terima_id. |
| Mobil terlaris | Hitung detail unit yang benar-benar diserahkan dalam periode serah terima. Kelompokkan kode unit dan model. Filter kategori historis. Tampilkan 5 teratas. |

### 11.2 Data mentah dan fitur lama

- Tabel pengajuan dan pembayaran membaca database, dengan pencarian, filter, urutan terbaru dan pagination. Periode serta aturan kategori mengikuti perilaku saat ini. Pengajuan memakai tanggal serah terima atau tanggal pengajuan bila belum diserahkan. Tabel pembayaran memakai tanggal kas dan seluruh kategori.
- Pada tabel pengajuan, kas bersih pengajuan adalah total pembayaran terkait dikurangi refund. Untuk filter periode, jelaskan bahwa nilai kas pengajuan dihitung atas riwayat pengajuan tersebut, sementara grafik kas mengikuti tanggal masing-masing pembayaran.
- Unduh JSON yang bersumber dari database, kompatibel dengan struktur lama sejauh diperlukan (fleet, applications, details, payments), tanpa menyertakan informasi kontak pelanggan yang tidak dibutuhkan analitik. Dashboard memperbarui ringkasan dan tabel setelah operasi transaksi berhasil.
- Pindahkan fitur simulasi penyewaan yang sudah berjalan ke endpoint backend mode demo. Pengguna memilih unit dan hari, server menghitung tarif serta DP/pelunasan, transaksi selesai pada hari ini WIB seperti perilaku sekarang. Simpan semua tabel yang diperlukan secara atomik, beri penanda DEMO, dan cek interval historis maupun alokasi aktif agar data simulasi tidak menimpa penggunaan unit yang sudah tercatat. Fitur demo tersebut dapat dinyalakan dengan konfigurasi yang disengaja. Gunakan input tanggal/jam relatif yang valid dan tampilkan pesan jika ada bentrok.
- Untuk aplikasi utama, pembaruan grafik bergantung pada transaksi MySQL yang telah commit. Jika ada data lama dari localStorage yang perlu dipindahkan, gunakan prosedur import pada fase 1.

### 11.3 Inovasi

- Ketersediaan saat ini = mobil aktif tanpa alokasi_aktif. Tampilkan jumlah, daftar dan status unit beserta kategori. Petugas dapat melihat alasan unit tidak tersedia (dalam penggunaan, DP mengunci unit, nonaktif).
- Status terlambat ditentukan pada unit yang diserahterimakan, masih belum kembali, dan waktu saat ini telah melampaui tenggat efektif. Tampilkan waktu tenggat, keterlambatan, estimasi denda setelah toleransi, serta tautan detail. Pisahkan informasi "saat ini" dari filter historis dashboard.
- Uji perubahan indikator segera setelah DP, pengembalian satu unit, perpanjangan, pembatalan, penonaktifan, dan pelunasan.

## 12. Fase 6 — Rencana pengujian dan penerimaan

Gunakan database tes terpisah. Tes otomatis yang sudah ada dipertahankan sesuai semantik fungsi yang relevan. Tambahkan pengujian PHP/MySQL untuk regresi perhitungan, integritas, transaksi, autentikasi, API, dan kueri. Tes integrasi dapat berupa skrip CLI PHP dengan assertion dan status keluar yang jelas. Gunakan harness yang cocok dengan proyek.

| ID | Skenario | Hasil yang harus dibuktikan |
| --- | --- | --- |
| T01 | Import fixture dua kali | Jumlah tidak bertambah ganda, baseline tetap cocok. |
| T02 | Login benar, salah, logout, tanpa sesi dan CSRF salah | Akses valid berhasil, yang tidak berhak ditolak. Data tetap utuh. |
| T03 | CRUD kategori dan unit dummy | Create, Read, Update, Delete terbukti dengan SQL. Kode ganda ditolak. |
| T04 | Hapus unit dengan histori / nonaktif unit dialokasikan | Konflik. Histori dan alokasi tetap utuh. |
| T05 | Pengajuan dua unit dan pelacakan | Satu kode untuk dua detail. Nomor HP salah ditolak. Unit duplikat atau durasi tidak valid gagal tanpa data parsial. |
| T06 | Persetujuan penuh, sebagian, ditolak | Status benar. DP sebagian harus menunggu konfirmasi. |
| T07 | Penawaran direvisi saat pelanggan mengonfirmasi versi lama | Konfirmasi ditolak, tafsir tawaran terkini jelas. |
| T08 | Dua koneksi mencoba DP untuk mobil sama | Hanya satu menghasilkan pembayaran dan alokasi. Upaya lain gagal utuh. |
| T09 | DP lewat jam tutup / klik ganda | Kedaluwarsa ditolak. Pembayaran tetap satu. |
| T10 | Tarif/kategori katalog diubah setelah persetujuan/serah terima | Harga terkunci dan kategori historis tetap benar. |
| T11 | Serah terima 24 jam, perpanjang dua kali 2 jam | Tenggat dan dua hari efektif akurat. |
| T12 | Dua mobil kembali terpisah | Alokasi satu unit lepas, pelunasan masih tertahan hingga unit terakhir kembali. |
| T13 | Keterlambatan 15 menit, 16 menit, 75 menit, 76 menit | Denda Rp0, Rp25.000, Rp25.000, Rp50.000. |
| T14 | Contoh tarif dua unit dari bagian 10 | DP Rp330.000, tagihan Rp1.725.000, pelunasan Rp1.395.000. |
| T15 | Batal sebelum serah terima, permintaan 20.55 dan diproses 21.10 | Refund penuh, kas sesuai tanggal pencatatan, alokasi lepas. |
| T16 | No-show hingga tutup tanpa permintaan batal | DP hangus, histori jelas, alokasi lepas, kas DP dipertahankan. |
| T17 | Simulasi rollback di tengah DP, refund, pengembalian | Tidak ada status, pembayaran, atau alokasi yang terpisah secara inkonsisten. |
| T18 | Dataset 36 bulan dan 6 bulan | Angka tepat sesuai baseline. Cocok per bulan, kategori dan top 5. |
| T19 | Pengajuan multi-unit berbeda kategori | Satu sewa keseluruhan. Masing-masing kategori mengikuti detail historis. Kas tidak terpengaruh kategori. |
| T20 | Refund pada bulan berikutnya dan periode kosong | Kas negatif di periode refund bila sesuai. Bulan kosong 0. Ranking kosong ditangani. |
| T21 | Tambah transaksi baru / simulasi dari server | Data terlihat setelah refresh, browser lain dengan sesi petugas, serta di SQL/grafik. |
| T22 | Tanggal, kuantitas, ID dan input teks tidak valid | Ditolak secara terkontrol, data tersimpan tetap konsisten dan output tidak mengeksekusi input sebagai HTML. |
| T23 | UI desktop dan mobile | Form dapat digunakan, tabel terbaca, filter dan pagination berfungsi, pesan loading/error/empty jelas. |
| T24 | Aplikasi dibuka setelah restart container/server | Data tetap tersedia, autentikasi dan seluruh jalur utama bekerja. |

Pengujian konkurensi T08 memakai dua koneksi PDO independen/proses terpisah dengan koordinasi waktu yang jelas. Untuk skenario jam tutup, denda, dan tanggal, gunakan waktu uji yang dapat diinjeksikan pada logika domain/fixture pengujian tanpa mengubah waktu sistem.

### Skenario demo untuk dosen

1. Petugas login, buat kategori/unit dummy, tampilkan dan edit datanya, lalu hapus unit dummy yang belum memiliki riwayat (bukti CRUD).
2. Pelanggan pilih dua mobil dari kategori berbeda, kirim pengajuan, dapat kode, lalu lacak dengan nomor HP.
3. Petugas menyetujui sebagian pada percobaan demonstrasi atau menyetujui dua unit untuk skenario utama. Pelanggan mengonfirmasi penawaran sebagian.
4. Catat DP, tunjukkan dua unit terkunci, buat percobaan lain yang berkaitan untuk menunjukkan konflik dan respon aplikasi.
5. Serah terima, perpanjang satu unit, catat pengembalian satu per satu, lihat unit yang sudah kembali tersedia, selesaikan pelunasan.
6. Tampilkan dashboard sebelum/sesudah, ubah periode dan kategori, cocokkan satu angka dengan kueri MySQL dan tabel sumber.
7. Tunjukkan inovasi ketersediaan dan keterlambatan memakai fixture/mode demo yang waktunya sesuai. Tunjukkan refund dalam skenario terpisah jika diperlukan.
8. Akses URL demo dan jelaskan deployment.

Simpan matriks tes berisi ID, tanggal, data uji, hasil diharapkan, hasil aktual, status, dan bukti. Rekam perintah dan hasil seperti npm test, php ... untuk integrasi, SELECT hasil, serta screenshot yang benar. Bersihkan hanya data tes pada database khusus melalui prosedur yang memang ditetapkan.

## 13. Fase 7 — Deploy dan pengumpulan repo

### Pengembangan dan Docker

Target praktis adalah aplikasi PHP + MySQL yang berjalan di VM 103. Konfigurasi yang diusulkan memakai satu web service PHP/Apache (image resmi dengan pdo_mysql) dan satu service MySQL di jaringan internal. Peralihan dari container Nginx statis ke PHP/Apache menyederhanakan konfigurasi aplikasi PHP. Alternatif Nginx/PHP-FPM dapat dipilih bila lingkungan VM mengharuskan topologi yang sudah ada.

- Gunakan Dockerfile untuk membangun aset Node/Tailwind secara reproducible (npm ci dan npm run build) dan menyiapkan image PHP dengan ekstensi database. DocumentRoot web diarahkan ke public/. Tentukan versi image berdasarkan PHP/MySQL yang diuji lokal. Catat perubahan versi.
- MySQL berjalan pada jaringan privat Compose dengan volume data persisten. Environment DB dan konfigurasi aplikasi di luar repo. Jangan publikasikan port MySQL ke internet. Tambahkan healthcheck database, penanganan readiness, dan migrasi/seed terpisah yang dapat dijalankan ulang secara aman.
- Saat menjalankan lokal, gunakan profil/override yang tidak bergantung pada jaringan tunnel eksternal. Di VM, verifikasi port 4173, service/alias rental-uas dan jaringan horizone_default sebagaimana konfigurasi lama. Web service dapat dipertahankan pada 127.0.0.1:4173 dan alias rental-uas di jaringan tunnel jika masih sesuai dengan setting aktual. Hanya web yang perlu masuk jaringan tunnel.
- Periksa kondisi deploy lama, buat cadangan data sebelum mengganti layanan, dan pilih cutover yang dapat dibalik. Siapkan pengujian di port atau stack terisolasi bila memungkinkan. Akses VM/tunnel perlu tersedia dan operasi di server dilakukan dengan otorisasi pengguna yang berlaku.
- Urutan target: verifikasi docker compose config, docker compose build, docker compose up -d di lingkungan development/staging, docker compose ps dan logs, jalankan migrasi serta seed menggunakan CLI dalam web container, periksa health endpoint dan website. Perintah nama service final dicatat di README.
- Uji akses lokal, login, CRUD, transaksi contoh, grafik, persistensi setelah restart, lalu akses HTTPS dari luar jaringan sesuai cara dosen akan membuka. Verifikasi tunnel dan route rental.horidev.my.id apabila itu yang dipakai. Pastikan data demo yang ditampilkan sintetis dan akun petugas demo diberikan kepada penilai secara terkontrol.
- Siapkan backup/restore MySQL dengan mysqldump dan pemulihan ke database tes. Uji hasil restore. Dokumentasikan prosedur rollback versi aplikasi serta migrasi sebelum melakukan penggantian deploy aktif.
- Bukti deploy: output docker compose ps, health sukses, kondisi MySQL, screenshot website dari URL target, dan catatan akses. Keberhasilan URL hanya diklaim setelah diuji.

### GitHub

- Saat implementasi mulai, tentukan apakah menggunakan repo yang sudah ada atau inisialisasi repo lokal yang tepat di workspace setelah status Git diperiksa. Tautan/visibilitas repo dan akun pemilik perlu disepakati jika belum tersedia.
- Tambahkan .gitignore untuk .env/nilai rahasia, log, dump database operasional, node_modules, cache dan sandbox. Sertakan .env.example, source frontend/backend, migrasi, fixture sintetis, tes, konfigurasi Docker, dokumentasi serta laporan sesuai kebutuhan dosen. Tentukan apakah build assets disertakan berdasarkan cara menjalankan yang didokumentasikan. Proses `npm ci` dan `npm run build` harus dapat direproduksi.
- README final berisi gambaran studi kasus, skema/diagram, kebutuhan versi, konfigurasi, instalasi lokal, migrasi/seed, login demo melalui mekanisme yang aman, build, test, deploy, tautan dokumen laporan dan demo.
- Setiap commit mengikuti fase yang diverifikasi. Periksa git diff, git status, dan isi repo dari checkout bersih. Pastikan instruksi dapat mereproduksi aplikasi dan baseline.
- Setelah repo dan akun/izin publikasi ditetapkan, push ke GitHub dan pastikan akses penilai sesuai ketentuan. URL publik/privat dan publikasi aset eksternal memerlukan akses yang jelas.

## 14. Fase 8 — Laporan, PPT, video

Laporan Bab I–V mengikuti ketentuan soal. Contoh laporan apotek yang diberikan pengguna berisi Bab I Pendahuluan, Bab II Dasar Teori, Bab III Pengolahan Data dan Analisa (entitas, kamus data, enterprise rules, atribut, tabel, kardinalitas dan ERD), Bab IV Kesimpulan. Pada laporan Roda, tambahkan implementasi/pengujian sebagai Bab IV dan penutup sebagai Bab V sesuai soal UAS. Kesesuaian format perancangan UTS perlu dikonfirmasi dari bahan dosen.

| Bagian | Isi | Bukti/sumber |
| --- | --- | --- |
| Sampul dan awal | Judul usulan "Perancangan dan Implementasi Sistem Penyewaan Kendaraan Berbasis Web dengan Dashboard Visualisasi Data". Identitas kampus, prodi, dosen, anggota/NIM, kata pengantar, daftar isi, daftar tabel/gambar bila perlu. | Identitas dari pengguna/kelompok. Contoh format. |
| Bab I Pendahuluan | Latar belakang masalah pada studi kasus, rumusan masalah, batasan, tujuan, manfaat. | Studi literatur dan PRD. |
| Bab II Landasan Teori | Sistem informasi, basis data relasional, entitas/atribut/relasi/kardinalitas, PK/FK, normalisasi, query, CRUD, PHP/PDO, MySQL, dashboard dan visualisasi. | Buku dan artikel ilmiah, dokumentasi resmi yang relevan. |
| Bab III Analisis & Perancangan | Studi kasus, aktor, proses bisnis, aturan bisnis, kebutuhan, normalisasi 1NF–3NF, ERD konseptual/logis/fisik sesuai format UTS, kamus data dan relasi, arsitektur, desain UI dan definisi indikator. | PRD/BASIS-DATA yang sudah diselaraskan dengan implementasi. |
| Bab IV Implementasi & Pengujian | Lingkungan terverifikasi, skema SQL dan data demo, halaman publik/petugas, CRUD, proses transaksi, visualisasi dengan definisi dan sumber, inovasi, skenario pengujian dan hasil aktual, deploy. | Screenshot, perintah, hasil kueri, hasil tes, URL terverifikasi. |
| Bab V Penutup | Kesimpulan yang menjawab rumusan masalah, capaian yang benar-benar selesai, saran pengembangan. | Hasil Bab IV. |
| Daftar pustaka & lampiran | Sitasi sesuai format kampus. Tabel pengujian, cuplikan SQL, skema/diagram, tautan repo dan demo jika diperlukan. | Referensi terverifikasi dan bukti aktual. |

Buat naskah laporan yang dapat diedit (misalnya DOCX) dan PDF bila format pengumpulan sewajarnya membutuhkannya. Isi identitas akademik dan persyaratan tata tulis sesuai konfirmasi dari kelompok. Ketika bukti belum tersedia, tandai bagian itu sampai bukti nyata didapatkan.

### Referensi awal untuk laporan

- Watt, A., & Eng, N. (2014). *Database Design – 2nd Edition*. BCcampus. https://opentextbc.ca/dbdesign01/ — konsep relasional, ERD, constraint, dependensi fungsional, normalisasi.
- Anisa, A. N., Andriani, R., Seimahuira, N., & Fauzan, M. A. (2020). *Perancangan Sistem Informasi Rental Mobil pada Perusahaan 86 Rentcar*. Intechno Journal. https://doi.org/10.24076/intechnojournal.2020v2i1.1535 — studi kasus sejenis dan model ERD/LRS.
- Raihan, N., & Eviyanti, A. (2022). *Perancangan sistem informasi penyewaan mobil berbasis web menggunakan framework CodeIgniter*. ZONAsi, 4(1), 31–41. https://doi.org/10.31849/zn.v4i1.9547 — latar belakang pengelolaan rental.
- Rizki, E. I., Safitri, A. A., Servanda, Y., & Sudinugraha, T. (2025). *Analisis dan Visualisasi Data Penjualan Menggunakan Tableau untuk Mendukung Keputusan Strategis*. Jurnal Sistem Informasi Galuh, 3(2), 61–71. https://doi.org/10.25157/jsig.v3i2.4996 — visualisasi indikator transaksi.
- MySQL Documentation. *Locks Set by Different SQL Statements in InnoDB*. https://dev.mysql.com/doc/refman/8.4/en/innodb-locks-set.html — dasar rancangan penguncian baris. Gunakan dokumentasi yang sesuai versi yang dipasang.
- PHP Documentation. *PDO* — https://www.php.net/manual/en/book.pdo.php — dasar akses database PHP.
- shadcn/ui Documentation. *Chart*. https://ui.shadcn.com/docs/components/chart — penggunaan grafik berbasis Recharts.
- Docker Documentation. *Control startup and shutdown order in Compose*. https://docs.docker.com/compose/how-tos/startup-order/ — kesiapan layanan database.

Gunakan sumber untuk mendukung teori dan alasan pemilihan desain. Proyek Roda adalah studi kasus simulasi, sehingga hindari klaim hasil observasi atau wawancara lapangan yang tidak dilakukan. Verifikasi bibliografi dan format sitasi saat menyiapkan laporan final.

### Rancangan PPT (susunan usulan 10–12 slide)

1. Judul dan anggota kelompok.
2. Latar belakang dan masalah.
3. Tujuan, lingkup, serta pengguna sistem.
4. Business process pelanggan/petugas.
5. ERD serta kardinalitas penting.
6. Normalisasi dan skema relasional.
7. Arsitektur dan teknologi aktual.
8. Tampilan website/CRUD dan proses transaksi.
9. Dashboard, definisi grafik dan pembandingan SQL.
10. Inovasi ketersediaan/keterlambatan.
11. Pengujian serta deployment.
12. Kesimpulan, tautan demo/repo dan tanya jawab.

### Naskah video (durasi disesuaikan ketentuan dosen)

- Pembuka: anggota, judul, masalah dan tujuan.
- Perancangan: business process, ERD, PK/FK, normalisasi.
- Demo: login, CRUD kategori/mobil, pengajuan, persetujuan, DP, serah terima, pengembalian hingga pelunasan.
- Visualisasi: grafik/indikator, ubah filter, cocokkan angka dari SQL/transaksi. Tampilkan inovasi.
- Penutup: pengujian, URL hosting, repo, kesimpulan.

Gunakan aplikasi yang sudah lolos pengujian, data demo sintetis, dan alur rekaman yang diulang lebih dahulu. Dapatkan persetujuan kelompok untuk narasi/identitas yang diperlukan. Periksa hasil video dan berkas PPT agar terbuka dan terbaca.

## 15. Checklist bukti penilaian dan definisi selesai

| Aspek | Bukti minimal | Kriteria penerimaan |
| --- | --- | --- |
| UI/tampilan | Screenshot katalog, login, dashboard, CRUD, detail transaksi, desktop dan mobile | Navigasi konsisten, form valid, pesan gagal/kosong, fungsi visual terbaca. |
| Database | ERD, normalisasi, skema DDL, kamus data, relasi dan hasil kueri MySQL | Semua FK/kunci dan integritas relevan bekerja, seed sesuai baseline, skema cocok dengan laporan. |
| Grafik | Screenshot 3 grafik, filter dan kueri pembanding | Pendapatan, jumlah sewa dan ranking sesuai sumber MySQL. Data baru memperbarui nilai. |
| Fungsionalitas | Video/screenshot CRUD, alur transaksi, tes konkurensi/refund/perpanjangan/pengembalian | CRUD lengkap master, satu siklus utuh, kegagalan parsial ditangani, pembayaran dan alokasi konsisten. |
| Inovasi | Ketersediaan sekarang dan penanda keterlambatan | Dinamis sesuai DP, pengembalian, status aktif dan tenggat efektif. |
| Hosting | Docker Compose, health, URL dan screenshot akses | Layanan web dan database sehat, data tetap ada setelah restart, URL dapat diakses sesuai kebutuhan dosen. |
| Pengumpulan | Laporan Bab I–V, GitHub, PPT, video | Berkas lengkap, dapat dibuka, tautan dapat dipakai, deskripsi sesuai hasil aktual. |

Keadaan selesai berarti semua butir target soal pada bagian 2 yang termasuk lingkup pekerjaan telah diimplementasikan dan diverifikasi, seluruh tes yang relevan berhasil, petunjuk README dapat direproduksi, serta berkas pengumpulan bisa digunakan. Jika ada bagian yang membutuhkan input pengguna/kelompok (misalnya kredensial/akses deploy, identitas akademik, repositori, atau format UTS), catat status dan bukti blokernya secara spesifik dan teruskan fase independen yang masih dapat dikerjakan.

## 16. Catatan keputusan dan informasi yang masih diperlukan

| Keputusan / informasi | Penanganan |
| --- | --- |
| Studi kasus dan aturan bisnis | Ikuti keputusan PRD/BASIS-DATA yang sudah tersedia. Bagian 10 menyelaraskannya. |
| Format UTS, notasi ERD, format laporan | Minta contoh dosen bila diperlukan. Sementara gunakan model relasional serta kardinalitas yang sudah tersedia. |
| Versi PHP/MySQL dan Laragon | Verifikasi pada fase 0. Sesuaikan DDL dan image. |
| Struktur aplikasi | PHP server-rendered + API JSON dan public document root merupakan usulan implementasi yang dapat direvisi bila lingkungan mengharuskan. |
| Data 36 bulan | Pertahankan JSON sebagai sumber historis dan angka baseline. Pembaruan transaksi dari MySQL. |
| Simulasi lama | Pertahankan sebagai demo backend dengan penanda simulasi, validasi dan opsi import data lama yang diperlukan. |
| Penanganan waktu operasional | Gunakan WIB, batas DP per pengajuan sebagai snapshot, perpanjangan individual dan jam tutup konfigurabel. |
| Konfirmasi pelanggan / revisi tawaran | Gunakan versi/status penawaran agar konfirmasi lama tidak berlaku lagi. Selaraskan ERD bila menambah atribut. |
| Deployment | VM 103, route dan jaringan dari README/compose lama adalah usulan target yang perlu diperiksa. Otorisasi dan akses aktual diperlukan untuk deploy eksternal. |
| GitHub | Konfirmasi identitas repo, visibilitas, akses penilai, serta kebutuhan publikasi jika belum ada. |
| Berkas akademik | Nama kampus, prodi, dosen, kelompok, NIM, tenggat dan durasi video perlu dilengkapi sebelum final. |

Selama eksekusi, catat fase yang selesai, file yang berubah, keputusan, perintah dan hasil tes, serta pekerjaan berikutnya pada dokumen progres ringkas (misalnya docs/PROGRES-UAS.md). Perbarui ketika setiap fase selesai agar percakapan berikutnya dapat melanjutkan pekerjaan dengan konteks dan bukti terbaru.

## 17. Acuan proyek

- KONTEKS.md — ketentuan UAS dan lingkup.
- PRD.md — alur bisnis, B01–B09 dan F01–F09.
- BASIS-DATA.md — ERD/skema, normalisasi, integritas transaksi dan rumus.
- PERANCANGAN.md — catatan keputusan sebelumnya.
- README.md — implementasi dashboard awal, perintah dan target hosting.
- src/analytics.js, src/simulation.js, src/dashboard.js, src/charts.jsx, scripts/seed.js — perilaku yang perlu dipertahankan/dimigrasi.
- test/analytics.test.js, test/simulation.test.js — enam tes baseline.
- data/penyewaan.json — sumber fixture 36 bulan.
- compose.yaml — konfigurasi deployment awal.
- PDF contoh: C:\Users\Kitsui\Downloads\335987509-Laporan-Sistem-Basis-Data-Apotik.pdf, terutama daftar isi (halaman PDF 3), Bab III (halaman PDF 26–31), dan Bab IV (halaman PDF 32).

