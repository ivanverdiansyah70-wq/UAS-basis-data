<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/domain.php';

/** Import terminal synthetic records. Source values are preserved, missing metadata is synthetic. */
function importHistory(PDO $db, array $data, int $staff, string $origin = 'SEED'): array {
    requireThat(($data['timezone'] ?? null) === 'Asia/Jakarta', 'Zona waktu fixture harus Asia/Jakarta.');
    foreach (['fleet','applications','details','payments'] as $key) requireThat(isset($data[$key]) && is_array($data[$key]), "Fixture $key tidak valid.");
    return atomic($db, function () use ($db,$data,$staff,$origin) {
        $vehicles = $categories = $applications = $details = $payments = [];
        foreach ($data['fleet'] as $i=>$v) {
            $code = inputText($v['id'] ?? null, 32, 'Kode unit');
            requireThat(!isset($vehicles[$code]), 'Kode unit duplikat.');
            $category = inputText($v['category'] ?? null, 60, 'Kategori');
            $model = inputText($v['model'] ?? null, 60, 'Model');
            $rate = inputInt($v['dailyRate'] ?? null, 1, 100000000, 'Tarif');
            $cat = row($db,'SELECT id FROM kategori_mobil WHERE nama=?',[$category]);
            $categories[$category] = $cat?(int)$cat['id']:insert($db,'kategori_mobil',['nama'=>$category]);
            $existing = row($db,'SELECT id FROM mobil WHERE kode_unit=? FOR UPDATE',[$code]);
            $vehicles[$code] = $existing?(int)$existing['id']:insert($db,'mobil',[
                'kategori_id'=>$categories[$category],'kode_unit'=>$code,'nomor_polisi'=>'SIM ' . strtoupper(substr(hash('sha256',$code),0,9)),
                'merek'=>explode(' ',$model)[0],'model'=>$model,'tarif_harian'=>$rate,'aktif'=>1]);
        }
        foreach ($data['applications'] as $a) {
            $code = inputText($a['id'] ?? null,48,'Kode pengajuan');
            requireThat(!isset($applications[$code]), 'Kode pengajuan duplikat.');
            $applications[$code] = $a;
        }
        foreach ($data['details'] as $d) {
            requireThat(isset($applications[$d['applicationId']],$vehicles[$d['vehicleId']]), 'Referensi detail tidak valid.');
            requireThat(!isset($details[$d['applicationId']][$d['vehicleId']]), 'Detail duplikat.');
            $details[$d['applicationId']][$d['vehicleId']] = $d;
        }
        foreach ($data['payments'] as $p) {
            requireThat(isset($applications[$p['applicationId']]) && in_array($p['type'],['DP','PELUNASAN','REFUND_DP'],true), 'Referensi pembayaran tidak valid.');
            requireThat(!isset($payments[$p['applicationId']][$p['type']]), 'Pembayaran duplikat.');
            $payments[$p['applicationId']][$p['type']] = $p;
        }
        $count = ['inserted'=>0,'skipped'=>0];
        foreach ($applications as $code=>$a) {
            $ds = $details[$code] ?? [];
            $ps = $payments[$code] ?? [];
            requireThat(count($ds)>0, "Pengajuan $code tanpa detail.");
            ksort($ds); ksort($ps);
            $digest = hash('sha256',json_encode([$a,$ds,$ps],JSON_THROW_ON_ERROR));
            $existing = row($db,'SELECT id,fingerprint_sumber FROM pengajuan WHERE kode=? FOR UPDATE',[$code]);
            if ($existing) {
                requireThat(hash_equals($existing['fingerprint_sumber'] ?? '', $digest), "Kode $code sudah ada dengan data sumber berbeda.",409);
                $count['skipped']++;
                continue;
            }
            if ($origin === 'DEMO') requireThat(str_starts_with($code,'SIM-'), 'Import demo hanya menerima kode SIM- baru.');
            $status = ['Selesai'=>'SELESAI','Dibatalkan'=>'DIBATALKAN','Ditolak'=>'DITOLAK'][$a['status'] ?? ''] ?? null;
            requireThat($status !== null, "Status historis $code tidak valid.");
            $submitted = timestamp($a['submittedAt'] ?? null);
            $handover = empty($a['handedOverAt'])?null:timestamp($a['handedOverAt']);
            requireThat(($status==='SELESAI') === ($handover!==null) && (!$handover || ($handover >= $submitted && substr($handover,0,10)===substr($submitted,0,10))), 'Serah terima historis tidak valid.');
            $minutes = inputInt($a['durationDays'] ?? null,1,365,'Durasi')*1440;
            $approved = count(array_filter($ds,fn($d)=>$d['decision']==='Disetujui'));
            $close = substr($submitted,0,10).' 21:00:00';
            $dp = $ps['DP'] ?? null;
            $refund = $ps['REFUND_DP'] ?? null;
            $approvalTime = $submitted;
            $cancelRequest = $refund ? min(timestamp($refund['recordedAt']),plusSeconds($close,-60)) : null;
            $id = insert($db,'pengajuan',['kode'=>$code,'nama_pelanggan'=>'Pelanggan simulasi '.$code,'nomor_hp'=>'089000000000',
                'diajukan_pada'=>$submitted,'status'=>$status,'durasi_diminta_menit'=>$minutes,'durasi_disetujui_menit'=>$approved?$minutes:null,
                'versi_tawaran'=>1,'versi_dikonfirmasi'=>$approved?1:null,'dikonfirmasi_pada'=>$approved?$approvalTime:null,
                'batas_dp_pada'=>$close,'minta_batal_pada'=>$cancelRequest,'serah_terima_pada'=>$handover,
                'petugas_serah_terima_id'=>$handover?$staff:null,'asal'=>$origin,'fingerprint_sumber'=>$digest]);
            history($db,$id,'DIAJUKAN',$submitted,null,'Metadata simulasi historis');
            history($db,$id,$approved?'PENAWARAN':'DITOLAK',$approvalTime,$staff,'Keputusan historis sintetis');
            $base = $total = 0;
            $lastReturn = $handover;
            foreach ($ds as $unit=>$d) {
                $decision = ['Disetujui'=>'DISETUJUI','Ditolak'=>'DITOLAK'][$d['decision']??''] ?? null;
                requireThat($decision!==null,'Keputusan detail invalid.');
                $rate = inputInt($d['dailyRate']??null,1,100000000,'Tarif historis');
                $delivered = !empty($d['categoryAtHandover']);
                requireThat($delivered===($handover!==null && $decision==='DISETUJUI'),'Kategori historis tidak konsisten.');
                $initial = $delivered?plusSeconds($handover,$minutes*60):null;
                $categoryId = null;
                if ($delivered) {
                    $catName = inputText($d['categoryAtHandover'],60,'Kategori historis');
                    if (!isset($categories[$catName])) {
                        $cat = row($db,'SELECT id FROM kategori_mobil WHERE nama=?',[$catName]);
                        $categories[$catName] = $cat?(int)$cat['id']:insert($db,'kategori_mobil',['nama'=>$catName]);
                    }
                    $categoryId=$categories[$catName];
                }
                $extension=inputInt($d['extensionHours']??0,0,8760,'Perpanjangan');
                $fine=inputInt($d['penalty']??0,0,99999999999,'Denda');
                requireThat($delivered || (empty($d['returnedAt']) && $extension===0 && $fine===0),'Detail belum diserahkan memiliki pengembalian.');
                if ($decision==='DISETUJUI') $base += daysFor($minutes*60)*$rate;
                $detail = insert($db,'detail_sewa',['pengajuan_id'=>$id,'mobil_id'=>$vehicles[$unit],'keputusan'=>$decision,
                    'tarif_harian_disetujui'=>$decision==='DISETUJUI'?$rate:null,'petugas_persetujuan_id'=>$staff,'disetujui_pada'=>$approvalTime,
                    'tenggat_awal_pada'=>$initial,'kategori_serah_terima_id'=>$categoryId,'kondisi_keluar'=>$delivered?'Baik (simulasi)':null,'odometer_keluar'=>$delivered?10000:null]);
                if (!$delivered) continue;
                $returned=timestamp($d['returnedAt']??null);
                $due=plusSeconds($initial,$extension*3600);
                requireThat($returned >= $handover && penalty($returned,$due)===$fine,'Pengembalian/denda historis tidak valid.');
                requireThat(!row($db,'SELECT d.id FROM detail_sewa d JOIN pengajuan p ON p.id=d.pengajuan_id LEFT JOIN pengembalian r ON r.detail_sewa_id=d.id WHERE d.mobil_id=? AND d.id<>? AND d.kategori_serah_terima_id IS NOT NULL AND p.serah_terima_pada<? AND (r.kembali_pada IS NULL OR r.kembali_pada>?)',[$vehicles[$unit],$detail,$returned,$handover]),"Interval historis bertabrakan untuk $unit.",409);
                requireThat(!row($db,'SELECT mobil_id FROM alokasi_aktif WHERE mobil_id=?',[$vehicles[$unit]]),"Unit $unit sedang dialokasikan.",409);
                if ($extension) insert($db,'perpanjangan',['detail_sewa_id'=>$detail,'petugas_id'=>$staff,'disetujui_pada'=>plusSeconds($initial,-60),'tenggat_baru_pada'=>$due]);
                insert($db,'pengembalian',['detail_sewa_id'=>$detail,'petugas_id'=>$staff,'kembali_pada'=>$returned,'diperiksa_pada'=>$returned,'kondisi_kembali'=>'Baik (simulasi)','odometer_kembali'=>10100,'denda_final'=>$fine]);
                $total += daysFor(strtotime($due)-strtotime($handover))*$rate+$fine;
                $lastReturn=max($lastReturn,$returned);
            }
            requireThat(($dp!==null) === ($approved>0 && $status!=='DITOLAK'),"DP historis $code tidak konsisten.");
            if ($dp) requireThat((int)$dp['amount']===dpAmount($base),'Nilai DP historis tidak konsisten.');
            requireThat(isset($ps['PELUNASAN'])===($status==='SELESAI'),'Pelunasan historis tidak konsisten.');
            if (isset($ps['PELUNASAN'])) requireThat((int)$ps['PELUNASAN']['amount']===$total-(int)$dp['amount'],'Pelunasan historis berbeda.');
            if ($refund) requireThat($status==='DIBATALKAN' && $dp && (int)$refund['amount']===(int)$dp['amount'],'Refund historis tidak konsisten.');
            $dpId=null;
            foreach (['DP','PELUNASAN','REFUND_DP'] as $type) {
                if (!isset($ps[$type])) continue;
                $payment=$ps[$type]; $at=timestamp($payment['recordedAt']);
                requireThat($at >= $submitted && ($type!=='PELUNASAN' || $at >= $lastReturn),'Tanggal kas tidak konsisten.');
                $paymentId=recordPayment($db,$id,$staff,$type,inputInt($payment['amount'],1,999999999999,'Jumlah pembayaran'),$at,$type==='REFUND_DP'?$dpId:null);
                if ($type==='DP') $dpId=$paymentId;
                history($db,$id,$type,$at,$staff);
            }
            if ($handover) history($db,$id,'DALAM_SEWA',$handover,$staff);
            if ($cancelRequest) history($db,$id,'MINTA_BATAL',$cancelRequest,null,'Permintaan sintetis');
            history($db,$id,$status==='DIBATALKAN'&&!$refund?'DP_HANGUS':$status,$refund?timestamp($refund['recordedAt']):($lastReturn??($status==='DIBATALKAN'?$close:$submitted)),$staff);
            $count['inserted']++;
        }
        return $count;
    });
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $db = db();
    $staff = row($db,"SELECT id FROM petugas WHERE username='seed-history'");
    $staffId = $staff?(int)$staff['id']:insert($db,'petugas',['nama'=>'Petugas simulasi historis','username'=>'seed-history','password_hash'=>password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),'aktif'=>0]);
    $path = $argv[1] ?? dirname(__DIR__).'/data/penyewaan.json';
    $data = json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
    $result=importHistory($db,$data,$staffId,isset($argv[1])?'DEMO':'SEED');
    echo json_encode($result,JSON_THROW_ON_ERROR).PHP_EOL;
}
