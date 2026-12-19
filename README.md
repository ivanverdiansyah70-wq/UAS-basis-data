# Roda · Sistem Penyewaan Kendaraan

Aplikasi UAS pengelolaan sewa mobil lepas kunci dengan panel petugas yang mencakup pilihan unit, pengajuan beberapa mobil, pelacakan dan konfirmasi, CRUD master, DP dan alokasi, serah terima, perpanjangan, pengembalian per unit, pelunasan, pembatalan/refund, serta dashboard tiga grafik dari MySQL.

**Repo:** https://github.com/ivanverdiansyah70-wq/UAS-basis-data

## Arsitektur dan kebutuhan

- PHP native 8.3 + PDO MySQL, MySQL 8.4 (InnoDB, utf8mb4), zona waktu Asia/Jakarta.
- HTML/PHP, JavaScript, Tailwind, React dan Recharts untuk grafik shadcn/ui.
- Node 24 dan npm untuk `npm ci`, build serta tes JavaScript.
- DocumentRoot **public/**. SQL, konfigurasi, dataset asli dan source internal disimpan di luar document root.
- Laragon teruji PHP 8.3.33/MySQL 8.4.3. Image Docker teruji PHP 8.3.38/MySQL 8.4.13 dengan digest terpin di Dockerfile dan compose.yaml.

Lihat [ARD (arsitektur implementasi)](ARD.md), [PRD](PRD.md), [rancangan basis data](BASIS-DATA.md), [rencana implementasi](RENCANA-IMPLEMENTASI-UAS.md), [progres](docs/PROGRES-UAS.md), [matriks uji](docs/MATRIKS-UJI.md), [kueri pembanding](database/queries/dashboard.sql), dan [materi video](docs/NASKAH-VIDEO.md).

## Instalasi lokal (Laragon)

1. Jalankan MySQL dan pastikan `php -v`, `php -m` menampilkan PHP 8.3 dan `pdo_mysql`. Pada mesin pengembangan, PHP berada di `E:\A-Server\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe` (tambahkan ke PATH atau pakai path lengkap).
2. Buat database `roda_uas_dev` dengan utf8mb4; siapkan akun setup khusus database, serta akun runtime dengan hak SELECT, INSERT, UPDATE, DELETE. Salin `.env.example` menjadi `.env` dan isi kredensial runtime. Untuk migrasi dan import, set `DB_USER`/`DB_PASSWORD` sesi terminal ke akun setup terlebih dahulu, lalu gunakan kembali akun runtime.
3. Jalankan perintah berikut dari akar proyek.

```sh
npm ci
npm run build
php database/migrate.php
php database/seed.php
php database/seed.php
```

Import kedua akan melewati 709 record yang berasal dari fixture sama. CLI `php database/create-admin.php nama-petugas` membuat akun petugas dengan password dari environment `RODA_ADMIN_PASSWORD` (minimal 12 karakter). Untuk lingkungan demo UAS, set `APP_DEMO=1`, `RODA_ADMIN_PASSWORD=demo`, lalu jalankan `php database/create-admin.php demo --demo`. Akun demo dapat dibuat ulang tanpa duplikasi. APP_DEMO=1 juga mengaktifkan simulasi backend di dashboard. `npm start` atau `php -S 127.0.0.1:4173 -t public` menjalankan aplikasi. Buka `http://127.0.0.1:4173/`. Pada mesin pengembangan sesi ini, server dev juga tersedia di port 4180. Halaman awal mengarah ke login. Setelah masuk, dashboard, Buat pengajuan, Lacak & konfirmasi, master, dan penyewaan tersedia dalam navigasi panel petugas. Login demo UAS menggunakan username `demo` dan kata sandi `demo`.

Prototipe lama tetap dapat dijalankan dengan `npm run start:prototype` atau file `index.html`; `npm run build:prototype` membangun kembali prototipe. Aplikasi utama selalu memakai MySQL.

## Data dan definisi visualisasi

Dataset sintetis asli `data/penyewaan.json` tidak berubah. Import menyimpan 12 mobil, tiga kategori, 709 pengajuan, 885 detail, 680 pengembalian, 82 perpanjangan dan 1.286 pembayaran. Nama, HP, pelat, waktu keputusan, kondisi dan odometer yang tidak tersedia pada JSON adalah metadata simulasi deterministik. Akun `seed-history` nonaktif.

| Indikator | 1 Des 2023–30 Nov 2026 | Jun–Nov 2026 | Definisi |
|---|---:|---:|---|
| Pendapatan kas | Rp401.354.000 | Rp69.020.500 | DP + pelunasan − refund pada tanggal kas. |
| Sewa | 574 | 98 | Pengajuan yang telah serah terima, satu kali per pengajuan. |
| Pengajuan berdasarkan tanggal diajukan | 709 | 120 | Total pengajuan historis. |

Filter kategori memakai kategori unit saat serah terima dan berlaku untuk jumlah sewa serta ranking. Tabel sumber kas pengajuan mencakup semua pembayaran terkait. `Unduh data` mengunduh snapshot kompatibel dengan fixture tanpa kontak pelanggan. Untuk memigrasikan hasil unduhan prototipe lama, jalankan `php database/seed.php path/penyewaan-lama.json` pada database yang sudah di-seed. Hanya kode `SIM-` baru terminal dan valid yang dapat masuk; bentrok kode/interval ditolak. File lama tidak dihapus.

## API ringkas

URL `/api.php?resource=...`, GET untuk baca. Respons `{success,data}` atau `{success:false,error:{code,message}}`. Aksi tulis menerima JSON dan header `X-CSRF-Token` dari `GET csrf`; login menghasilkan token baru. Semua resource operasional memerlukan sesi petugas aktif; health, csrf dan login dapat digunakan sebelum autentikasi.

| Resource | Metode | Payload/parameter penting |
|---|---|---|
| `health`, `csrf` | GET | Pemeriksaan kesiapan dan token sebelum login. |
| `katalog` | GET | Petugas, pilihan unit tersedia untuk pengajuan. |
| `login`, `logout` | POST | username/password pada login. |
| `kategori`, `mobil` | GET, POST, PATCH, DELETE | id untuk edit/hapus; atribut master. |
| `pengajuan` | POST | nama, nomor_hp, mobil_ids[], durasi_menit. |
| `lacak`, `konfirmasi`, `minta-batal` | POST | kode, nomor_hp; versi_tawaran untuk konfirmasi, alasan untuk batal. |
| `pengajuan-admin`, `detail-pengajuan` | GET | q/status/page, id detail. |
| `putuskan`, `tawar-ulang` | POST | pengajuan_id, approved_ids[] (ID detail), durasi_menit, versi_tawaran. |
| `dp` | POST | pengajuan_id, versi_tawaran. |
| `serah-terima` | POST | pengajuan_id, inspections (objek ID detail → kondisi, odometer). |
| `perpanjangan` | POST | detail_sewa_id, tenggat_diharapkan, tambahan_menit. |
| `pengembalian` | POST | detail_sewa_id, kembali_pada opsional, kondisi, odometer. |
| `pelunasan`, `proses-batal`, `no-show` | POST | pengajuan_id; jumlah untuk pelunasan. |
| `pengaturan` | GET/PATCH | jam_tutup pada edit. |
| `dashboard`, `data-pengajuan`, `data-pembayaran` | GET | start, end, category_id opsional; q/page pada data mentah. |
| `ketersediaan`, `keterlambatan`, `export` | GET | Petugas. |
| `simulasi-selesai` | POST | mobil_id, days; APP_DEMO=1. |

## Pengujian

```sh
npm test
npm run build
php test-suite/baseline.php
```

Untuk integrasi, buat `roda_uas_test`, arahkan `DB_NAME` ke database itu (skrip menolak nama database tanpa sufiks `_test`), migrasikan dan seed, set `APP_DEMO=1`, lalu `php test-suite/integration.php`. T17 memakai trigger fault injection di DB tes; jika binary logging membatasi pembuatan trigger, siapkan `TEST_DDL_USER` dan `TEST_DDL_PASSWORD` untuk akun DDL terotorisasi. Tes tidak mengubah pengaturan global MySQL. `test-suite/http.mjs` dan `browser.mjs` memakai akun lokal dari `.env.admin` (tidak masuk repo), port test 4181 dan dev 4180. Browser CDP Chrome headless menggunakan port 9234.

Bukti aktual tersedia di [matriks penerimaan](docs/MATRIKS-UJI.md) dan [docs/bukti](docs/bukti/). Perintah pembanding independen di `database/queries/`.

## Docker dan VM 103

Salin `.env.docker.example` ke `.env.docker`, isi root, migration dan app password acak alfanumerik. Nilai tersebut harus terpisah dan tidak dikirim ke GitHub. `APP_HTTPS=0` untuk lokal dan `1` untuk host HTTPS melalui tunnel terpercaya. Jalankan:

```sh
docker compose --env-file .env.docker config --quiet
docker compose --env-file .env.docker build web
docker compose --env-file .env.docker up -d db web
docker compose --env-file .env.docker run --rm migration php database/migrate.php
docker compose --env-file .env.docker run --rm migration php database/seed.php
docker compose --env-file .env.docker run --rm migration php database/seed.php
docker compose --env-file .env.docker exec -T web php test-suite/baseline.php
docker compose --env-file .env.docker ps
```

Untuk akun demo UAS dengan APP_DEMO=1, jalankan `docker compose --env-file .env.docker run --rm -e RODA_ADMIN_PASSWORD=demo migration php database/create-admin.php demo --demo`. Endpoint `http://127.0.0.1:4173/api.php?resource=health` memeriksa kesiapan schema/koneksi. MySQL memakai volume persisten dan jaringan privat; web juga terhubung jaringan frontend. Untuk VM gunakan tambahan `-f compose.yaml -f compose.vm.yaml` untuk alias `rental-uas` pada jaringan `horizone_default`. Demo aktif: [rental.horidev.my.id](https://rental.horidev.my.id). Produksi berjalan di VM 103 dengan project `rental-uas-next`, direktori `~/rental-uas-next`, port loopback 4173, alias tunnel `rental-uas`, alias privat `roda-mysql`, dan volume `rental-uas-next_rental-db`. Health, login HTTPS, serta baseline publik telah diuji. Akun demo pendidikan pada server menggunakan username `demo` dan kata sandi `demo` sesuai permintaan pengguna. Kata sandi di MySQL tetap berupa hash. Lingkungan demo memakai data sintetis.

Backup database dengan `mysqldump --single-transaction --no-tablespaces` dari service db, simpan di luar repo dengan izin terbatas. Restore ke database tes terpisah dan bandingkan jumlah serta kas. Saat rollback ke prototipe lama, jalankan `docker compose --env-file .env.docker -f compose.yaml -f compose.vm.yaml -p rental-uas-next stop web` di `~/rental-uas-next`, lalu `docker compose start dashboard` di `~/rental-uas`. Data MySQL dipertahankan di volume persisten. Cadangan sebelum cutover berada di `~/rental-uas-backups/`. Untuk update biasa, backup terlebih dahulu, kemudian build web, jalankan migrasi idempoten, recreate web dan periksa health. Jangan menghapus volume data transaksi. Pada host Linux pastikan `deploy/mysql-init.sh` dapat dibaca oleh user MySQL di container (`chmod a+r deploy/mysql-init.sh`).

## Lisensi grafik

Komponen Chart mengikuti lisensi di [LICENSE-shadcn-ui.md](LICENSE-shadcn-ui.md). Seluruh data contoh adalah simulasi pendidikan.
