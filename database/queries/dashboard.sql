-- Ganti periode dan kategori sesuai dashboard. Batas akhir eksklusif.
SET @awal = '2026-06-01 00:00:00';
SET @akhir = '2026-12-01 00:00:00';
SET @kategori = NULL;

-- Pendapatan kas bulanan: pembayaran hanya dihitung sekali.
SELECT DATE_FORMAT(dicatat_pada,'%Y-%m') AS bulan,
       SUM(CASE WHEN jenis='REFUND_DP' THEN -jumlah ELSE jumlah END) AS kas,
       COUNT(*) AS pembayaran
FROM pembayaran WHERE dicatat_pada>=@awal AND dicatat_pada<@akhir
GROUP BY bulan ORDER BY bulan;

-- Jumlah pengajuan yang pernah diserahterimakan.
SELECT DATE_FORMAT(p.serah_terima_pada,'%Y-%m') AS bulan, COUNT(DISTINCT p.id) AS sewa
FROM pengajuan p JOIN detail_sewa d ON d.pengajuan_id=p.id
WHERE p.serah_terima_pada>=@awal AND p.serah_terima_pada<@akhir
  AND d.kategori_serah_terima_id IS NOT NULL
  AND (@kategori IS NULL OR d.kategori_serah_terima_id=@kategori)
GROUP BY bulan ORDER BY bulan;

-- Pemakaian per unit dan peringkat lima teratas.
SELECT m.kode_unit,m.model,COUNT(*) AS pemakaian
FROM pengajuan p JOIN detail_sewa d ON d.pengajuan_id=p.id JOIN mobil m ON m.id=d.mobil_id
WHERE p.serah_terima_pada>=@awal AND p.serah_terima_pada<@akhir
  AND d.kategori_serah_terima_id IS NOT NULL
  AND (@kategori IS NULL OR d.kategori_serah_terima_id=@kategori)
GROUP BY m.kode_unit,m.model ORDER BY pemakaian DESC,m.kode_unit LIMIT 5;

-- Join dengan kas yang sudah diagregasi pada kunci induknya (satu baris per pengajuan).
SELECT p.kode,m.kode_unit,m.model,d.keputusan,d.tarif_harian_disetujui,kas.kas_bersih
FROM pengajuan p JOIN detail_sewa d ON d.pengajuan_id=p.id JOIN mobil m ON m.id=d.mobil_id
LEFT JOIN (SELECT pengajuan_id,SUM(CASE WHEN jenis='REFUND_DP' THEN -jumlah ELSE jumlah END) AS kas_bersih
           FROM pembayaran GROUP BY pengajuan_id) kas ON kas.pengajuan_id=p.id
WHERE p.kode='SW-0001';

-- Ketersediaan saat ini.
SELECT m.kode_unit,m.model,k.nama,CASE WHEN m.aktif=0 THEN 'Nonaktif'
   WHEN a.mobil_id IS NULL THEN 'Tersedia' WHEN p.status='SIAP_SERAH_TERIMA' THEN 'Terkunci DP'
   ELSE 'Dalam sewa' END AS ketersediaan
FROM mobil m JOIN kategori_mobil k ON k.id=m.kategori_id LEFT JOIN alokasi_aktif a ON a.mobil_id=m.id
LEFT JOIN detail_sewa d ON d.id=a.detail_sewa_id LEFT JOIN pengajuan p ON p.id=d.pengajuan_id;
