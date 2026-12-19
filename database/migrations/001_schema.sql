CREATE TABLE IF NOT EXISTS kategori_mobil (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS mobil (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kategori_id BIGINT UNSIGNED NOT NULL,
    kode_unit VARCHAR(32) NOT NULL UNIQUE,
    nomor_polisi VARCHAR(16) NOT NULL UNIQUE,
    merek VARCHAR(60) NOT NULL,
    model VARCHAR(60) NOT NULL,
    tarif_harian DECIMAL(12,0) NOT NULL CHECK (tarif_harian > 0),
    aktif BOOLEAN NOT NULL DEFAULT TRUE CHECK (aktif IN (0,1)),
    FOREIGN KEY (kategori_id) REFERENCES kategori_mobil(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS petugas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    aktif BOOLEAN NOT NULL DEFAULT TRUE CHECK (aktif IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pengajuan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(48) NOT NULL UNIQUE,
    nama_pelanggan VARCHAR(100) NOT NULL,
    nomor_hp VARCHAR(24) NOT NULL,
    diajukan_pada DATETIME NOT NULL,
    status ENUM('DIAJUKAN','MENUNGGU_KONFIRMASI','MENUNGGU_DP','SIAP_SERAH_TERIMA','DALAM_SEWA','MENUNGGU_PELUNASAN','SELESAI','DITOLAK','DIBATALKAN','KEDALUWARSA') NOT NULL DEFAULT 'DIAJUKAN',
    durasi_diminta_menit INT UNSIGNED NOT NULL CHECK (durasi_diminta_menit > 0),
    durasi_disetujui_menit INT UNSIGNED NULL CHECK (durasi_disetujui_menit > 0),
    versi_tawaran INT UNSIGNED NOT NULL DEFAULT 0,
    versi_dikonfirmasi INT UNSIGNED NULL,
    batas_dp_pada DATETIME NOT NULL,
    dikonfirmasi_pada DATETIME NULL,
    minta_batal_pada DATETIME NULL,
    alasan_batal VARCHAR(500) NULL,
    serah_terima_pada DATETIME NULL,
    petugas_serah_terima_id BIGINT UNSIGNED NULL,
    asal ENUM('SEED','DEMO','OPERASIONAL') NOT NULL DEFAULT 'OPERASIONAL',
    fingerprint_sumber CHAR(64) NULL,
    FOREIGN KEY (petugas_serah_terima_id) REFERENCES petugas(id),
    INDEX idx_antrean (status,diajukan_pada),
    INDEX idx_serah_terima (serah_terima_pada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS detail_sewa (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pengajuan_id BIGINT UNSIGNED NOT NULL,
    mobil_id BIGINT UNSIGNED NOT NULL,
    keputusan ENUM('DIMINTA','DISETUJUI','DITOLAK') NOT NULL DEFAULT 'DIMINTA',
    tarif_harian_disetujui DECIMAL(12,0) NULL CHECK (tarif_harian_disetujui > 0),
    petugas_persetujuan_id BIGINT UNSIGNED NULL,
    disetujui_pada DATETIME NULL,
    tenggat_awal_pada DATETIME NULL,
    kategori_serah_terima_id BIGINT UNSIGNED NULL,
    kondisi_keluar TEXT NULL,
    odometer_keluar INT UNSIGNED NULL,
    UNIQUE KEY uq_detail (pengajuan_id,mobil_id),
    UNIQUE KEY uq_detail_mobil (id,mobil_id),
    FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id),
    FOREIGN KEY (mobil_id) REFERENCES mobil(id),
    FOREIGN KEY (petugas_persetujuan_id) REFERENCES petugas(id),
    FOREIGN KEY (kategori_serah_terima_id) REFERENCES kategori_mobil(id),
    CHECK (keputusan <> 'DISETUJUI' OR tarif_harian_disetujui IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS alokasi_aktif (
    mobil_id BIGINT UNSIGNED PRIMARY KEY,
    detail_sewa_id BIGINT UNSIGNED NOT NULL UNIQUE,
    dikunci_pada DATETIME NOT NULL,
    FOREIGN KEY (mobil_id) REFERENCES mobil(id),
    FOREIGN KEY (detail_sewa_id,mobil_id) REFERENCES detail_sewa(id,mobil_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS perpanjangan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    detail_sewa_id BIGINT UNSIGNED NOT NULL,
    petugas_id BIGINT UNSIGNED NOT NULL,
    disetujui_pada DATETIME NOT NULL,
    tenggat_baru_pada DATETIME NOT NULL,
    CHECK (tenggat_baru_pada > disetujui_pada),
    FOREIGN KEY (detail_sewa_id) REFERENCES detail_sewa(id),
    FOREIGN KEY (petugas_id) REFERENCES petugas(id),
    INDEX idx_tenggat (detail_sewa_id,tenggat_baru_pada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pengembalian (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    detail_sewa_id BIGINT UNSIGNED NOT NULL UNIQUE,
    petugas_id BIGINT UNSIGNED NOT NULL,
    kembali_pada DATETIME NOT NULL,
    diperiksa_pada DATETIME NOT NULL, CHECK (diperiksa_pada >= kembali_pada),
    kondisi_kembali TEXT NOT NULL,
    odometer_kembali INT UNSIGNED NOT NULL,
    denda_final DECIMAL(12,0) NOT NULL CHECK (denda_final >= 0),
    FOREIGN KEY (detail_sewa_id) REFERENCES detail_sewa(id),
    FOREIGN KEY (petugas_id) REFERENCES petugas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pembayaran (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pengajuan_id BIGINT UNSIGNED NOT NULL,
    petugas_id BIGINT UNSIGNED NOT NULL,
    jenis ENUM('DP','PELUNASAN','REFUND_DP') NOT NULL,
    jumlah DECIMAL(12,0) NOT NULL CHECK (jumlah > 0),
    dicatat_pada DATETIME NOT NULL,
    pembayaran_asal_id BIGINT UNSIGNED NULL,
    jenis_asal ENUM('DP','PELUNASAN','REFUND_DP') NULL,
    CHECK ((jenis = 'REFUND_DP' AND pembayaran_asal_id IS NOT NULL AND jenis_asal IS NOT NULL AND jenis_asal = 'DP') OR (jenis <> 'REFUND_DP' AND pembayaran_asal_id IS NULL AND jenis_asal IS NULL)),
    UNIQUE KEY uq_jenis (pengajuan_id,jenis),
    UNIQUE KEY uq_asal (id,pengajuan_id,jumlah,jenis),
    FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id),
    FOREIGN KEY (petugas_id) REFERENCES petugas(id),
    FOREIGN KEY (pembayaran_asal_id,pengajuan_id,jumlah,jenis_asal) REFERENCES pembayaran(id,pengajuan_id,jumlah,jenis),
    INDEX idx_arus_kas (dicatat_pada,jenis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS riwayat_pengajuan (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pengajuan_id BIGINT UNSIGNED NOT NULL,
    petugas_id BIGINT UNSIGNED NULL,
    peristiwa VARCHAR(32) NOT NULL,
    terjadi_pada DATETIME NOT NULL,
    catatan TEXT NULL,
    FOREIGN KEY (pengajuan_id) REFERENCES pengajuan(id),
    FOREIGN KEY (petugas_id) REFERENCES petugas(id),
    INDEX idx_riwayat (pengajuan_id,terjadi_pada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS pengaturan_rental (
    id TINYINT UNSIGNED PRIMARY KEY CHECK (id = 1),
    jam_tutup TIME NOT NULL DEFAULT '21:00:00' CHECK (jam_tutup >= '00:01:00' AND jam_tutup <= '23:59:00')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO pengaturan_rental(id,jam_tutup) VALUES (1,'21:00:00') ON DUPLICATE KEY UPDATE id=id;
