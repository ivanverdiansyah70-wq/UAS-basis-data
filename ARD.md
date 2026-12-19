# ARD — Roda, Sistem Penyewaan Kendaraan

**Architecture Requirements Document**

| Metadata | Nilai |
|---|---|
| Versi dokumen | 1.0 |
| Tanggal | 20 Desember 2026 (WIB) |
| Aplikasi yang didokumentasikan | Commit `516375a` pada branch `main` |
| Status | Implementasi dan deployment terverifikasi |

## 1. Ringkasan sistem

Roda adalah aplikasi web UAS Sistem Basis Data dan Web untuk mengelola penyewaan mobil lepas kunci pada satu lokasi. Aplikasi menyimpan master armada, pengajuan, pembayaran, serah terima, perpanjangan, pengembalian, dan riwayat transaksi dalam MySQL. Petugas menggunakan dashboard untuk mengelola transaksi dan melihat hasil analitik dari data historis maupun aktivitas baru.

Sesuai revisi pengguna pada 20 Desember 2026, seluruh pengujian dilakukan di **satu panel petugas**. Setelah login, petugas dapat menguji peran pelanggan melalui menu Buat pengajuan dan Lacak & konfirmasi, kemudian memproses transaksi dari menu Pengajuan & sewa. Dashboard menjadi halaman awal setelah autentikasi.

| Informasi | Nilai |
|---|---|
| Nama aplikasi | Roda |
| Deklarasi akses demo | Username `demo`, kata sandi `demo` |
| Website | [rental.horidev.my.id](https://rental.horidev.my.id/) |
| Repository | [UAS-basis-data](https://github.com/ivanverdiansyah70-wq/UAS-basis-data) |
| Lingkungan pengembangan | PHP 8.3.33, MySQL 8.4.3, Node 24.13.0 (Laragon/Windows) |
| Lingkungan deployment | PHP 8.3.38 + Apache, MySQL 8.4.13, Docker Compose di VM 103 |
| Basis data | MySQL InnoDB, utf8mb4, zona waktu Asia/Jakarta |
| Bukti hasil | [Matriks pengujian](docs/MATRIKS-UJI.md), [progres](docs/PROGRES-UAS.md), [README](README.md) |

## 2. Tujuan dan lingkup kebutuhan

1. Menyediakan satu alur penyewaan yang dapat diuji dari pengajuan beberapa mobil sampai pelunasan.
2. Mengelola kategori dan unit mobil menggunakan operasi CRUD serta aturan integritas referensial.
3. Mencegah dua transaksi mengalokasikan mobil yang sama pada saat bersamaan.
4. Menyediakan pembayaran DP, pelunasan, refund, dan penanganan no-show yang dapat ditelusuri.
5. Menampilkan pendapatan kas, jumlah sewa, dan mobil terlaris berdasarkan kueri MySQL yang dapat diverifikasi.
6. Menyediakan data historis sintetis, lingkungan demo, dokumentasi teknis, serta deployment yang dapat direproduksi.

Parameter lingkup bisnis adalah satu lokasi rental, pengajuan untuk hari berjalan, satu atau beberapa unit per pengajuan, pembayaran simulasi dalam rupiah, dan waktu operasional WIB. PRD menetapkan dua peran bisnis, pelanggan dan petugas. Implementasi demo menyatukan akses keduanya melalui sesi petugas untuk kebutuhan pengujian.

### Aktor dan kebutuhan

| Aktor | Akses pada implementasi | Kegiatan |
|---|---|---|
| Petugas | Sesi login yang aktif | Master kategori/mobil, keputusan, pembayaran, serah terima, perpanjangan, pengembalian, pelunasan, pembatalan, pengaturan, analitik. |
| Pelanggan (peran simulasi di panel) | Menu Buat pengajuan serta Lacak & konfirmasi setelah login petugas | Memilih unit, mengisi identitas, melihat kode, melacak status, mengonfirmasi tawaran, meminta pembatalan. |
| Penguji UAS | Akun demo petugas | Menjalankan seluruh siklus dan membandingkan dashboard dengan data sumber. |

Acuan kebutuhan adalah [PRD.md](PRD.md), [KONTEKS.md](KONTEKS.md), dan [rencana implementasi awal](RENCANA-IMPLEMENTASI-UAS.md). Revisi akses tercatat di [PROGRES-UAS.md](docs/PROGRES-UAS.md).

## 3. Arsitektur aplikasi

Roda memakai arsitektur web monolitik dengan pemisahan tanggung jawab antara tampilan, layanan domain PHP, dan penyimpanan MySQL. Browser memuat halaman PHP serta aset yang dibangun sebelumnya. JavaScript mengirim permintaan JSON pada origin yang sama, lalu menampilkan hasil operasi. React dan Recharts digunakan pada komponen grafik dashboard.

```mermaid
flowchart LR
    U[Petugas / penguji] -->|HTTPS| B[Browser - panel Roda]
    B -->|Halaman HTML| P[public/index.php]
    B -->|JSON dan token CSRF| A[public/api.php]
    P --> V[Template PHP dan aset frontend]
    A --> S[Autentikasi dan validasi]
    S --> F[Master armada]
    S --> R[Layanan transaksi Rental]
    S --> G[Analitik dan ekspor]
    F --> D[PDO MySQL]
    R --> D
    G --> D
    D --> M[(MySQL InnoDB)]
    J[Fixture JSON sintetis] --> I[CLI migrasi dan seed]
    I --> M
```

### Komponen dan tanggung jawab

| Lapisan | Berkas utama | Tanggung jawab |
|---|---|---|
| Routing halaman | `public/index.php` | Halaman awal login/dashboard, pemilihan halaman panel, guard sesi. |
| Routing API | `public/api.php` | Metode HTTP, parsing JSON, CSRF, akses petugas, respons sukses dan kesalahan. |
| Tampilan | `app/views/page.php`, `app/views/dashboard.php` | Layout panel, sidebar, form, kartu, tabel dan kontainer grafik. |
| Interaksi frontend | `frontend/app.js`, `frontend/api-client.js`, `frontend/dashboard.js` | Form, panggilan API, navigasi, pencarian, filter, pagination, ekspor, simulasi. |
| Grafik | `src/charts.jsx`, `src/shadcn-chart.tsx` | Grafik garis kas, grafik batang sewa, peringkat lima mobil. |
| Autentikasi | `app/auth.php` | Login, verifikasi hash, sesi, token CSRF, rate limit, logout. |
| Master dan stok | `app/fleet.php` | CRUD kategori/mobil, penguncian baris, pemeriksaan ketersediaan, pengaturan jam tutup. |
| Logika penyewaan | `app/rental.php` | Status transaksi, penawaran, DP, alokasi, serah terima, perpanjangan, pengembalian, pelunasan dan pembatalan. |
| Aturan umum | `app/domain.php` | Normalisasi HP, validasi, penanganan error, rumus DP/denda, riwayat dan pembayaran. |
| Analitik | `app/analytics.php` | Agregat SQL, data mentah, ekspor, ketersediaan/terlambat, simulasi server. |
| Persistensi | `app/database.php` | Konfigurasi, PDO prepared statements, helper query, BEGIN/COMMIT/ROLLBACK. |
| Inisialisasi | `database/migrate.php`, `database/seed.php`, `database/create-admin.php` | Migrasi skema, import fixture, penyiapan akun demo. |
| Build | `frontend/build.mjs`, `package-lock.json`, `Dockerfile` | esbuild, Tailwind CSS, build aset dan image aplikasi yang dapat direproduksi. |

Document root adalah `public/`. Konfigurasi, backend internal, SQL, fixture JSON, dan skrip CLI berada di luar direktori yang dilayani HTTP.

## 4. Kebutuhan fungsional dan pemetaan implementasi

| ID | Kebutuhan yang diimplementasikan | Komponen/endpoint | Bukti penerimaan |
|---|---|---|---|
| RF-01 | Login dengan akun petugas aktif, otorisasi panel, logout. | `auth.php`; `login`, `logout`, `csrf` | T02 |
| RF-02 | CRUD kategori dan mobil, daftar unit aktif, pencegahan hapus histori/penonaktifan ketika dialokasikan. | `fleet.php`; `kategori`, `mobil`, `ketersediaan` | T03, T04 |
| RF-03 | Membuat satu pengajuan berisi beberapa unit dan kode pelacakan unik; identitas dan durasi tervalidasi. | `Rental::submit`; `katalog`, `pengajuan` | T05 |
| RF-04 | Pelacakan memakai kode dan HP; persetujuan penuh atau sebagian, revisi tawaran dan konfirmasi versi terkini. | `Rental::track`, `decide`, `confirm`; `lacak`, `putuskan`, `tawar-ulang`, `konfirmasi` | T06, T07 |
| RF-05 | DP 30%, penguncian seluruh unit secara atomik, pemeriksaan konflik dan waktu tutup. | `Rental::payDp`; `dp` | T08, T09, T17 |
| RF-06 | Serah terima bersama, snapshot kategori/tarif, kondisi dan odometer awal. | `Rental::handover`; `serah-terima` | T10, T11 |
| RF-07 | Perpanjangan dan pengembalian per unit, penghitungan hari/denda, pelepasan alokasi. | `Rental::extend`, `returnVehicle`; `perpanjangan`, `pengembalian` | T11, T12, T13, T17 |
| RF-08 | Pelunasan setelah semua unit kembali; pembatalan, refund DP penuh yang memenuhi syarat, no-show. | `Rental::settle`, `requestCancel`, `cancel`; `pelunasan`, `minta-batal`, `proses-batal`, `no-show` | T14, T15, T16, T17 |
| RF-09 | Dashboard kas, jumlah sewa, peringkat mobil, filter tanggal/kategori, data mentah, pencarian, pagination, ekspor JSON. | `analytics.php`, `dashboard.js`; `dashboard`, `data-pengajuan`, `data-pembayaran`, `export` | T18, T19, T20, T23 |
| RF-10 | Ketersediaan dan unit terlambat saat ini, pengaturan jam tutup, simulasi transaksi selesai untuk demo. | `fleet.php`, `analytics.php`; `ketersediaan`, `keterlambatan`, `pengaturan`, `simulasi-selesai` | T21, T23 dan bukti UI |
| RF-11 | Inisialisasi data sintetis, import ulang idempoten, migrasi skema yang dapat dilacak. | `database/migrate.php`, `database/seed.php` | T01, T18 |

### Halaman panel yang tersedia

| Halaman | URL | Fungsi |
|---|---|---|
| Login | `index.php?page=login` | Autentikasi petugas. Root mengarahkan pengguna tanpa sesi ke halaman ini. |
| Dashboard | `index.php?page=dashboard` | Ringkasan, 3 grafik, data mentah, simulasi sewa, ketersediaan dan keterlambatan. |
| Armada & kategori | `index.php?page=fleet` | CRUD master, pencarian dan filter unit. |
| Pengajuan & sewa | `index.php?page=applications` | Antrean, status, pencarian, pagination, akses detail. |
| Buat pengajuan | `index.php?page=catalog` | Pilihan unit dan pembuatan pengajuan di dalam sidebar panel. |
| Lacak & konfirmasi | `index.php?page=track` | Uji pelacakan, konfirmasi tawaran dan permintaan pembatalan. |
| Detail pengajuan | `index.php?page=detail&id=...` | Keputusan, DP, serah terima, perpanjangan, kembali, pelunasan, pembayaran dan riwayat. |
| Pengaturan | `index.php?page=settings` | Jam tutup WIB untuk pengajuan baru. |

Bukti UI terbaru tersedia pada [login hosting](docs/bukti/hosting-login.png), [dashboard hosting](docs/bukti/hosting-dashboard.png), [pengajuan dalam panel](docs/bukti/hosting-katalog.png), dan [detail transaksi](docs/bukti/alur-selesai.png).

## 5. Alur bisnis dan aturan domain

### Siklus status pengajuan

```mermaid
stateDiagram-v2
    [*] --> DIAJUKAN
    DIAJUKAN --> MENUNGGU_DP: Setujui penuh
    DIAJUKAN --> MENUNGGU_KONFIRMASI: Setujui sebagian / ubah durasi
    DIAJUKAN --> DITOLAK: Semua unit ditolak
    MENUNGGU_KONFIRMASI --> MENUNGGU_DP: Konfirmasi versi aktif
    MENUNGGU_DP --> MENUNGGU_KONFIRMASI: Revisi tawaran
    MENUNGGU_KONFIRMASI --> DITOLAK: Revisi ditolak
    MENUNGGU_DP --> DITOLAK: Revisi ditolak
    MENUNGGU_DP --> SIAP_SERAH_TERIMA: Catat DP dan alokasi
    SIAP_SERAH_TERIMA --> DALAM_SEWA: Serah terima bersama
    DALAM_SEWA --> DALAM_SEWA: Perpanjangan / kembali sebagian
    DALAM_SEWA --> MENUNGGU_PELUNASAN: Seluruh unit diperiksa kembali
    MENUNGGU_PELUNASAN --> SELESAI: Catat pelunasan
    DIAJUKAN --> DIBATALKAN: Proses permintaan batal
    MENUNGGU_KONFIRMASI --> DIBATALKAN: Proses permintaan batal
    MENUNGGU_DP --> DIBATALKAN: Proses permintaan batal
    SIAP_SERAH_TERIMA --> DIBATALKAN: Refund / no-show
    DIAJUKAN --> KEDALUWARSA: Batas waktu lewat
    MENUNGGU_KONFIRMASI --> KEDALUWARSA: Batas waktu lewat
    MENUNGGU_DP --> KEDALUWARSA: Batas waktu lewat
```

### Aturan bisnis aktual

- Pengajuan dibuat dalam satu transaksi bersama detail. Backend menerima 1–100 ID unit berbeda dan durasi 1–43.200 menit. Hanya unit aktif dan belum teralokasi yang dapat dipilih.
- Batas pembayaran diambil dari pengaturan jam tutup saat pengajuan dibuat. Default 21.00 WIB. Persetujuan yang belum dibayar dapat kedaluwarsa ketika dibaca setelah batas tersebut.
- Tarif disimpan pada saat keputusan untuk setiap unit yang disetujui. Kategori historis disimpan ketika serah terima. Perubahan tarif dan kategori master berikutnya mempertahankan makna data historis.
- Versi tawaran naik saat keputusan/revisi. Persetujuan sebagian, perubahan durasi, atau tawaran ulang membutuhkan konfirmasi terkini.
- DP disimpan bersama alokasi dan perubahan status. Baris pengajuan dan mobil dikunci, serta setiap mobil memiliki maksimal satu alokasi aktif.
- Serah terima bersama membutuhkan DP, alokasi yang sesuai, kondisi dan odometer setiap unit. Tenggat dihitung dari waktu serah terima aktual.
- Perpanjangan berlaku per unit sebelum tenggat efektif dengan total durasi paling banyak 365 hari. Pengembalian memvalidasi waktu dan odometer, menyimpan denda final, lalu melepaskan alokasi unit tersebut.
- Pelunasan diproses setelah semua unit yang diserahkan kembali dan nominal sesuai saldo tagihan. Permintaan batal yang memenuhi syarat waktu memperoleh refund penuh DP; no-show setelah tutup mempertahankan DP dan melepaskan alokasi.
- Riwayat pengajuan menyimpan peristiwa proses, petugas bila relevan, tanggal dan catatan untuk penelusuran.

### Rumus harga

| Komponen | Definisi |
|---|---|
| Hari awal | `ceil(durasi_disetujui_menit / 1440)` |
| Biaya dasar awal | Jumlah hari awal dikali total tarif harian unit disetujui |
| DP | 30% dari biaya dasar awal, pembulatan ke rupiah terdekat |
| Hari akhir per unit | `ceil((tenggat_efektif - serah_terima) / 24 jam)` |
| Denda per unit | `ceil(max(0, waktu_kembali - tenggat_efektif - 15 menit) / 60 menit) × Rp25.000` |
| Tagihan akhir | Jumlah biaya dasar akhir per unit dan seluruh denda |
| Pelunasan | Tagihan akhir dikurangi DP dan pembayaran pelunasan yang telah tercatat |

Contoh yang telah diuji pada T14 menghasilkan DP Rp330.000, tagihan akhir Rp1.725.000, dan pelunasan Rp1.395.000. Implementasi rumus terdapat di [app/domain.php](app/domain.php) dan perhitungan transaksi di [app/rental.php](app/rental.php).

## 6. Arsitektur data

MySQL menjadi sumber utama seluruh transaksi dan agregat. Implementasi menggunakan 11 tabel domain dan dua tabel teknis. Representasi fisik terdapat di [migrasi 001](database/migrations/001_schema.sql), [migrasi 002](database/migrations/002_rate_limit.sql), dan [dokumen rancangan basis data](BASIS-DATA.md).

```mermaid
erDiagram
    KATEGORI_MOBIL ||--o{ MOBIL : mengelompokkan
    MOBIL ||--o{ DETAIL_SEWA : dipilih
    PENGAJUAN ||--|{ DETAIL_SEWA : memiliki
    KATEGORI_MOBIL |o--o{ DETAIL_SEWA : kategori_historis
    DETAIL_SEWA ||--o| ALOKASI_AKTIF : dikunci
    MOBIL ||--o| ALOKASI_AKTIF : alokasi
    DETAIL_SEWA ||--o{ PERPANJANGAN : diperpanjang
    DETAIL_SEWA ||--o| PENGEMBALIAN : kembali
    PENGAJUAN ||--o{ PEMBAYARAN : bertransaksi
    PEMBAYARAN |o--o| PEMBAYARAN : refund_DP
    PENGAJUAN ||--o{ RIWAYAT_PENGAJUAN : direkam
    PETUGAS |o--o{ PENGAJUAN : menyerahkan
    PETUGAS |o--o{ DETAIL_SEWA : menyetujui
    PETUGAS ||--o{ PEMBAYARAN : mencatat
    PETUGAS ||--o{ PERPANJANGAN : menyetujui
    PETUGAS ||--o{ PENGEMBALIAN : memeriksa
    PETUGAS |o--o{ RIWAYAT_PENGAJUAN : mencatat
```

| Tabel | Peran dan aturan kunci |
|---|---|
| `kategori_mobil` | PK `id`, nama kategori unik. |
| `mobil` | PK `id`, FK kategori, kode unit dan nomor polisi unik, tarif positif dan status aktif. |
| `petugas` | PK `id`, username unik, hash kata sandi, aktif. |
| `pengajuan` | PK `id`, kode unik, kontak snapshot, status, durasi, versi tawaran, waktu batas DP, serah terima, asal data. |
| `detail_sewa` | FK pengajuan/mobil, pasangan unik pengajuan-mobil, keputusan, tarif dan kategori historis, kondisi keluar. |
| `alokasi_aktif` | PK `mobil_id`, `detail_sewa_id` unik, FK gabungan detail-mobil. |
| `perpanjangan` | FK detail dan petugas, waktu persetujuan dan tenggat baru, indeks tenggat. |
| `pengembalian` | FK detail unik dan petugas, waktu kembali/periksa, kondisi, odometer dan denda. |
| `pembayaran` | FK pengajuan dan petugas, jumlah positif, jenis unik per pengajuan; FK gabungan refund terhadap DP asal. |
| `riwayat_pengajuan` | FK pengajuan serta petugas opsional, peristiwa, waktu dan catatan. |
| `pengaturan_rental` | Satu baris konfigurasi lokasi, jam tutup. |
| `schema_migrations` | Nama migrasi sebagai PK dan hash file SQL terpasang. |
| `pembatas_akses` | Hash kunci percobaan akses, jumlah percobaan dan awal periode pembatasan. |

Model relasional memisahkan master, transaksi induk dan detail, perpanjangan, pengembalian serta pembayaran. FK, UNIQUE, CHECK, indeks, serta transaksi InnoDB mendukung integritas data. Contoh normalisasi 1NF hingga 3NF dan kamus atribut tersedia di [BASIS-DATA.md](BASIS-DATA.md).

### Data historis dan analitik

Fixture `data/penyewaan.json` digunakan untuk import sintetis 36 bulan, Desember 2023–November 2026. Import pertama membentuk 709 pengajuan, 885 detail, 12 unit, 3 kategori, 680 pengembalian, 82 perpanjangan dan 1.286 pembayaran. Import kedua melewati seluruh 709 record identik. Fitur simulasi demo dapat menambah transaksi melalui server; aktivitas penguji pada VM dapat menambah jumlah data setelah baseline tersebut.

| Indikator | Definisi SQL/aplikasi | Baseline historis | Juni–November 2026 |
|---|---|---:|---:|
| Pendapatan kas | DP + pelunasan − refund pada tanggal kas | Rp401.354.000 | Rp69.020.500 |
| Jumlah sewa | `COUNT(DISTINCT pengajuan.id)` yang sudah serah terima | 574 | 98 |
| Pengajuan | Jumlah pengajuan menurut tanggal pengajuan | 709 | 120 |
| Mobil terlaris | Jumlah pemakaian detail unit yang diserahterimakan, lima teratas | Toyota Avanza (113 kali) | Toyota Avanza (25 kali) |

Filter tanggal berlaku pada kas, sewa dan ranking. Filter kategori memakai kategori unit saat serah terima untuk sewa/ranking. Kas dihitung di kueri terpisah agar jumlahnya tidak tergandakan oleh join satu pengajuan dengan banyak detail. Periode kosong menghasilkan seri bulanan bernilai nol. Data mentah dan ekspor memperlihatkan sumber agregat yang dapat dibandingkan melalui [database/queries/dashboard.sql](database/queries/dashboard.sql).

## 7. Kontrak API

Semua endpoint memakai `api.php?resource=...`. GET digunakan untuk pembacaan dan POST/PATCH/DELETE untuk aksi sesuai resource. Body mutasi berbentuk JSON, token `X-CSRF-Token` diperlukan. Login merotasi sesi dan token CSRF. Setelah login, API operasional dapat diakses dengan sesi petugas aktif.

| Kelompok | Resource dan metode |
|---|---|
| Kesiapan dan autentikasi | GET `health`, `csrf`; POST `login`, `logout` |
| Master | GET/POST/PATCH/DELETE `kategori`, `mobil`; GET/PATCH `pengaturan` |
| Pengajuan | GET `katalog`, `pengajuan-admin`, `detail-pengajuan`; POST `pengajuan`, `lacak`, `konfirmasi`, `minta-batal`, `putuskan`, `tawar-ulang` |
| Proses transaksi | POST `dp`, `serah-terima`, `perpanjangan`, `pengembalian`, `pelunasan`, `proses-batal`, `no-show` |
| Analitik dan demo | GET `dashboard`, `data-pengajuan`, `data-pembayaran`, `ketersediaan`, `keterlambatan`, `export`; POST `simulasi-selesai` |

Contoh respons sukses dan gagal dalam implementasi.

```json
{"success":true,"data":{"status":"ready"}}
```

```json
{"success":false,"error":{"code":"AUTH","message":"Silakan login sebagai petugas."}}
```

HTTP 400 digunakan untuk input permintaan yang rusak, 401 untuk sesi tidak sah, 403 untuk penolakan CSRF atau mode demo, 404 untuk data/endpoint hilang, 409 untuk konflik transaksi, 422 untuk validasi domain, 429 untuk pembatasan akses, dan 500 untuk kesalahan internal. Payload tiap endpoint tersedia di [README.md](README.md#api-ringkas) dan dispatcher aktual di [public/api.php](public/api.php).

## 8. Kebutuhan nonfungsional dan keputusan arsitektur

| ID | Kebutuhan | Mekanisme yang diimplementasikan | Verifikasi |
|---|---|---|---|
| RNF-01 | Konsistensi transaksi | InnoDB, PDO transaction, `SELECT ... FOR UPDATE`, urutan ID mobil, batas UNIQUE/FK, rollback. | T08, T17, tes FK |
| RNF-02 | Autentikasi dan batas akses | Hash password, session ID regeneration, HttpOnly, SameSite=Lax, Secure pada HTTPS, CSRF, akun aktif, rate limit. | T02; HTTP HTTPS |
| RNF-03 | Keamanan input | Prepared statements PDO, validasi server, escaping template dan text node pada frontend, document root khusus. | T22; pengujian file internal |
| RNF-04 | Ketelusuran data | Tarif/kategori snapshot, riwayat status, waktu transaksi WIB, record pembayaran, data mentah dan kueri pembanding. | T10, T14–T20 |
| RNF-05 | Kegunaan | Layout responsif, sidebar, form validasi, pesan kosong/kesalahan, pagination, tabel aksesibel grafik. | T23, browser desktop/mobile |
| RNF-06 | Reproduksibilitas | Lockfile npm, build aset, image terpin, migrasi dengan hash, seed idempoten, konfigurasi contoh. | Checkout bersih, T01, T18 |
| RNF-07 | Persistensi dan pemulihan | Volume MySQL, backup mysqldump, restore teruji, healthcheck dan rollback ke versi sebelumnya. | T24, health hosting |

Akun `demo` merupakan keputusan khusus lingkungan UAS dengan data sintetis. Mode CLI `--demo` hanya mengizinkan kredensial tersebut saat `APP_DEMO=1`. Akun setup/migrasi dan akun runtime MySQL mempunyai tanggung jawab terpisah. Bukti pengujian menunjukkan skenario fungsional dan integritas yang tercantum pada matriks, sedangkan target SLA, throughput, dan uji beban berskala besar belum ditetapkan atau diverifikasi.

## 9. Arsitektur deployment

```mermaid
flowchart TB
    A[Browser pengguna] -->|HTTPS rental.horidev.my.id| C[Cloudflare Tunnel]
    subgraph VM[VM 103 - Docker Compose]
        C -->|horizone_default, rental-uas:80| W[web - Apache / PHP 8.3]
        W -->|backend privat, roda-mysql:3306| D[(db - MySQL 8.4)]
        D --- V[(Volume rental-db)]
        T[migration - CLI sesuai kebutuhan] -->|backend privat| D
        W --- F[Jaringan frontend / port loopback 4173]
    end
    S[Source proyek] -->|Build Docker: npm ci dan aset| W
```

| Unsur | Konfigurasi terverifikasi |
|---|---|
| Hosting | VM 103, project Compose `rental-uas-next` |
| Layanan web | Image `roda-uas-web:1.0`, Apache/PHP, document root `public/` |
| Layanan data | Image resmi MySQL 8.4 terpin digest, database `roda_uas` |
| Jaringan | `backend` privat untuk DB, `frontend` untuk web, tunnel eksternal `horizone_default` |
| Port dan alias | Loopback `127.0.0.1:4173`, alias `rental-uas` untuk tunnel dan `roda-mysql` untuk DB |
| Persistensi | Volume `rental-uas-next_rental-db` |
| Health endpoint | `/api.php?resource=health` |
| Backup | Dump MySQL dan backup prototipe sebelum cutover, restore dibuktikan pada DB tes. |
| Konfigurasi | [compose.yaml](compose.yaml), [compose.vm.yaml](compose.vm.yaml), [Dockerfile](Dockerfile), `.env.example`, `.env.docker.example` |

### Reproduksi deployment

1. Isi konfigurasi environment dari contoh dan siapkan password database runtime/migrasi yang sesuai.
2. Jalankan `npm ci` dan `npm run build` untuk pengembangan. Build Docker menjalankan tahap aset yang sama.
3. Jalankan `docker compose --env-file .env.docker up -d db web`, migrasi serta seed menggunakan service `migration`.
4. Buat akun petugas demo pada mode demo, kemudian periksa health dan login.
5. Pada VM gunakan override `compose.vm.yaml`, verifikasi koneksi alias database dan jalur HTTPS sebelum membuka layanan.

Source deployment ditransfer melalui SSH ke VM dan dibangun dengan Docker Compose. Perintah lengkap, backup, restore dan opsi rollback terdapat di [README.md](README.md#docker-dan-vm-103). Hasil deployment satu panel tercatat di [vm-single-panel.txt](docs/bukti/vm-single-panel.txt) dan [public-http.txt](docs/bukti/public-http.txt).

## 10. Verifikasi dan hasil pekerjaan

| Jenis verifikasi | Hasil pada sesi implementasi | Bukti |
|---|---|---|
| Tes JavaScript | 6/6 lulus | [npm-test.txt](docs/bukti/npm-test.txt) |
| Migrasi, seed dan baseline SQL | Import idempoten; grafik cocok 36 bulan dan 6 bulan, per kategori dan per bulan | [baseline-test.txt](docs/bukti/baseline-test.txt), [mysql-dashboard.txt](docs/bukti/mysql-dashboard.txt) |
| Tes integrasi | Siklus, konkurensi, rollback, validasi, FK, formula pembayaran | [integration.txt](docs/bukti/integration.txt) |
| HTTP dan autentikasi | Login demo, sesi, CSRF, CRUD, proteksi endpoint tanpa sesi, persistensi lintas sesi | [http-test.txt](docs/bukti/http-test.txt) |
| Siklus UI satu panel | Pengajuan multi-unit sampai pelunasan melalui browser; HTML input tampil sebagai teks | [browser-workflow.txt](docs/bukti/browser-workflow.txt) |
| UI desktop dan mobile | Filter, pagination, pencarian pembayaran, form dan layar utama | [browser.txt](docs/bukti/browser.txt), [bukti screenshot](docs/bukti/) |
| Docker dan pemulihan | Build berhasil, backup/restore dan restart mempertahankan angka baseline | [docker-local.txt](docs/bukti/docker-local.txt) |
| Hosting | Route root ke login, katalog tanpa sesi 401, login HTTPS, dashboard dan proteksi document root | [public-http.txt](docs/bukti/public-http.txt), [public-browser.txt](docs/bukti/public-browser.txt) |
| Repositori | Branch main dan commit implementasi tersinkronisasi | [GitHub](https://github.com/ivanverdiansyah70-wq/UAS-basis-data), [PROGRES-UAS.md](docs/PROGRES-UAS.md) |

Seluruh 24 skenario penerimaan T01–T24 tercatat lulus pada [MATRIKS-UJI.md](docs/MATRIKS-UJI.md). Setelah perubahan satu panel, pengujian login, otorisasi, siklus browser, hosting dan baseline diulang. Bukti ini merupakan hasil pengujian bertanggal 20 Desember 2026, sehingga angka data transaksi dapat bertambah melalui aktivitas demo berikutnya. Saat penyusunan ARD, health endpoint kembali memberikan `{"success":true,"data":{"status":"ready"}}` dan `git ls-remote --heads origin main` menunjukkan commit `516375ad9d02baefb66cedd771bdaaa18838f369`.

## 11. Deliverabel dan rujukan lanjutan

| Deliverabel | Lokasi |
|---|---|
| Source frontend/backend | `frontend/`, `src/`, `app/`, `public/` |
| Skema fisik, seed, SQL pembanding | `database/`, `data/penyewaan.json`, `docs/baseline.json` |
| Tes domain, API, browser dan JS | `test-suite/`, `test/` |
| Deployment dan instalasi | [README.md](README.md), [Dockerfile](Dockerfile), [compose.yaml](compose.yaml) |
| Rancangan bisnis | [PRD.md](PRD.md), [PERANCANGAN.md](PERANCANGAN.md) |
| ERD dan normalisasi | [BASIS-DATA.md](BASIS-DATA.md) |
| Pengujian | [MATRIKS-UJI.md](docs/MATRIKS-UJI.md), [docs/bukti/](docs/bukti/) |
| Demonstrasi | [Video demo berteks](docs/demo-roda.webm), [naskah video](docs/NASKAH-VIDEO.md) |

Laporan akademik dan PPT disusun oleh kelompok sesuai arahan pengguna. ARD ini menjadi referensi arsitektur aktual, pemetaan kebutuhan aplikasi, serta verifikasi yang dapat digunakan dalam penyusunan laporan dan presentasi.
