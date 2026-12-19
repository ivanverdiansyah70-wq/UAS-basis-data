<?php
declare(strict_types=1);
require_once __DIR__.'/rental.php';

function datasetMeta(PDO $db): array {
    $range=row($db,"SELECT MIN(t) AS start_at,MAX(t) AS end_at FROM (SELECT diajukan_pada AS t FROM pengajuan UNION ALL SELECT serah_terima_pada FROM pengajuan UNION ALL SELECT dicatat_pada FROM pembayaran) dates");
    $today=date('Y-m-d');
    return ['start'=>substr($range['start_at']??$today,0,7).'-01','end'=>date('Y-m-t',strtotime($range['end_at']??$today)),
        'fleetCount'=>(int)query($db,'SELECT COUNT(*) FROM mobil')->fetchColumn(),'applicationCount'=>(int)query($db,'SELECT COUNT(*) FROM pengajuan')->fetchColumn()];
}
function periodFilter(PDO $db,array $input): array {
    $meta=datasetMeta($db);
    $start=dateValue($input['start']??$meta['start']); $end=dateValue($input['end']??$meta['end']);
    requireThat($start <= $end && strtotime($end)-strtotime($start)<=366*86400*20,'Rentang tanggal tidak valid (maksimal 20 tahun).');
    $category=null;
    if (isset($input['category_id']) && $input['category_id']!=='') {
        $category=row($db,'SELECT id,nama FROM kategori_mobil WHERE id=?',[idValue($input['category_id'])]);
        requireThat($category!==null,'Kategori tidak ditemukan.');
    }
    return [$start,$end,$start.' 00:00:00',plusSeconds($end.' 00:00:00',86400),$category,$meta];
}
function dashboard(PDO $db,array $input): array {
    return atomic($db,function()use($db,$input){
        [$start,$end,$lower,$upper,$category,$meta]=periodFilter($db,$input);
        $months=[];
        $labels=['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        for ($cursor=new DateTimeImmutable(substr($start,0,7).'-01');$cursor->format('Y-m')<=substr($end,0,7);$cursor=$cursor->modify('+1 month')) {
            $key=$cursor->format('Y-m'); $months[$key]=['month'=>$key,'label'=>$labels[(int)$cursor->format('n')-1],'revenue'=>0,'rentals'=>0];
        }
        $cash=rows($db,"SELECT DATE_FORMAT(dicatat_pada,'%Y-%m') AS month,SUM(CASE WHEN jenis='REFUND_DP' THEN -jumlah ELSE jumlah END) AS revenue,COUNT(*) AS payment_count FROM pembayaran WHERE dicatat_pada>=? AND dicatat_pada<? GROUP BY month",[$lower,$upper]);
        $revenue=$paymentCount=$rentalCount=0;
        foreach($cash as $r) { $months[$r['month']]['revenue']=(int)$r['revenue']; $revenue+=(int)$r['revenue']; $paymentCount+=(int)$r['payment_count']; }
        $where='WHERE p.serah_terima_pada>=? AND p.serah_terima_pada<? AND d.kategori_serah_terima_id IS NOT NULL'; $params=[$lower,$upper];
        if ($category) { $where.=' AND d.kategori_serah_terima_id=?'; $params[]=$category['id']; }
        $rentals=rows($db,"SELECT DATE_FORMAT(p.serah_terima_pada,'%Y-%m') AS month,COUNT(DISTINCT p.id) AS rentals FROM pengajuan p JOIN detail_sewa d ON d.pengajuan_id=p.id $where GROUP BY month",$params);
        foreach($rentals as $r) { $months[$r['month']]['rentals']=(int)$r['rentals']; $rentalCount+=(int)$r['rentals']; }
        $ranked=rows($db,"SELECT m.kode_unit AS id,COUNT(*) AS count,m.model AS label FROM pengajuan p JOIN detail_sewa d ON d.pengajuan_id=p.id JOIN mobil m ON m.id=d.mobil_id $where GROUP BY m.kode_unit,m.model ORDER BY count DESC,m.kode_unit ASC",$params);
        foreach($ranked as &$r) $r['count']=(int)$r['count']; unset($r);
        return ['period'=>['start'=>$start,'end'=>$end],'category'=>$category['nama']??'','revenue'=>$revenue,'paymentCount'=>$paymentCount,'rentalCount'=>$rentalCount,
            'months'=>array_values($months),'ranked'=>$ranked,'dataset'=>$meta,'categories'=>categories($db)];
    });
}
function rawData(PDO $db,array $input,bool $payment): array {
    [$start,$end,$lower,$upper,$category]=periodFilter($db,$input);
    $q=inputText($input['q']??'',100,'Pencarian',true); $like='%'.$q.'%';
    $page=inputInt($input['page']??1,1,100000,'Halaman'); $offset=($page-1)*8;
    if ($payment) {
        $from="FROM pembayaran b JOIN pengajuan p ON p.id=b.pengajuan_id WHERE b.dicatat_pada>=? AND b.dicatat_pada<? AND (p.kode LIKE ? OR b.jenis LIKE ? OR CASE b.jenis WHEN 'DP' THEN 'Uang muka' WHEN 'REFUND_DP' THEN 'Refund DP' ELSE 'Pelunasan' END LIKE ?)";
        $params=[$lower,$upper,$like,$like,$like];
        $select="SELECT p.kode AS id,b.dicatat_pada,b.jenis,CASE WHEN b.jenis='REFUND_DP' THEN -b.jumlah ELSE b.jumlah END AS kas";
        $order=' ORDER BY b.dicatat_pada DESC,b.id DESC';
    } else {
        $from="FROM pengajuan p WHERE COALESCE(p.serah_terima_pada,p.diajukan_pada)>=? AND COALESCE(p.serah_terima_pada,p.diajukan_pada)<? AND (p.kode LIKE ? OR p.status LIKE ? OR EXISTS(SELECT 1 FROM detail_sewa d JOIN mobil m ON m.id=d.mobil_id WHERE d.pengajuan_id=p.id AND (m.model LIKE ? OR m.kode_unit LIKE ?)))";
        $params=[$lower,$upper,$like,$like,$like,$like];
        if ($category) { $from.=' AND EXISTS(SELECT 1 FROM detail_sewa d WHERE d.pengajuan_id=p.id AND d.kategori_serah_terima_id=?)'; $params[]=$category['id']; }
        $select="SELECT p.kode AS id,p.diajukan_pada,p.serah_terima_pada,p.status,p.durasi_diminta_menit,
            (SELECT GROUP_CONCAT(m.model ORDER BY d.id SEPARATOR ', ') FROM detail_sewa d JOIN mobil m ON m.id=d.mobil_id WHERE d.pengajuan_id=p.id) AS mobil,
            COALESCE((SELECT SUM(CASE WHEN b.jenis='REFUND_DP' THEN -b.jumlah ELSE b.jumlah END) FROM pembayaran b WHERE b.pengajuan_id=p.id),0) AS kas";
        $order=' ORDER BY COALESCE(p.serah_terima_pada,p.diajukan_pada) DESC,p.id DESC';
    }
    return atomic($db,function()use($db,$from,$params,$select,$order,$offset,$page){
        $total=(int)query($db,"SELECT COUNT(*) $from",$params)->fetchColumn();
        return ['items'=>rows($db,"$select $from $order LIMIT 8 OFFSET $offset",$params),'total'=>$total,'page'=>$page];
    });
}
function isoTime(?string $value): ?string { return $value===null?null:str_replace(' ','T',$value); }
function statusLabel(string $status): string { return ucfirst(strtolower(str_replace('_',' ',$status))); }
function exportData(PDO $db): array {
    return atomic($db,function()use($db){
        $fleet=rows($db,'SELECT m.kode_unit AS id,m.model,k.nama AS category,m.tarif_harian AS dailyRate FROM mobil m JOIN kategori_mobil k ON k.id=m.kategori_id ORDER BY m.kode_unit');
        foreach($fleet as &$m) $m['dailyRate']=(int)$m['dailyRate']; unset($m);
        $applications=[];
        foreach(rows($db,'SELECT kode,diajukan_pada,serah_terima_pada,status,durasi_diminta_menit FROM pengajuan ORDER BY id') as $p) $applications[]=['id'=>$p['kode'],'submittedAt'=>isoTime($p['diajukan_pada']),'handedOverAt'=>isoTime($p['serah_terima_pada']),'status'=>statusLabel($p['status']),'durationDays'=>(int)ceil($p['durasi_diminta_menit']/1440)];
        $details=[];
        $result=rows($db,'SELECT p.kode AS applicationId,m.kode_unit AS vehicleId,k.nama AS categoryAtHandover,d.keputusan AS decision,COALESCE(d.tarif_harian_disetujui,m.tarif_harian) AS dailyRate,r.kembali_pada,d.tenggat_awal_pada,COALESCE((SELECT MAX(tenggat_baru_pada) FROM perpanjangan e WHERE e.detail_sewa_id=d.id),d.tenggat_awal_pada) AS due,r.denda_final FROM detail_sewa d JOIN pengajuan p ON p.id=d.pengajuan_id JOIN mobil m ON m.id=d.mobil_id LEFT JOIN kategori_mobil k ON k.id=d.kategori_serah_terima_id LEFT JOIN pengembalian r ON r.detail_sewa_id=d.id ORDER BY d.id');
        foreach($result as $d) $details[]=['applicationId'=>$d['applicationId'],'vehicleId'=>$d['vehicleId'],'categoryAtHandover'=>$d['categoryAtHandover'],'decision'=>statusLabel($d['decision']),'dailyRate'=>(int)$d['dailyRate'],'returnedAt'=>isoTime($d['kembali_pada']),'extensionHours'=>$d['due']?(strtotime($d['due'])-strtotime($d['tenggat_awal_pada']))/3600:0,'lateMinutes'=>$d['kembali_pada']?max(0,(strtotime($d['kembali_pada'])-strtotime($d['due']))/60):0,'penalty'=>(int)$d['denda_final']];
        $payments=[];
        foreach(rows($db,'SELECT p.kode,b.jenis,b.jumlah,b.dicatat_pada FROM pembayaran b JOIN pengajuan p ON p.id=b.pengajuan_id ORDER BY b.id') as $b) $payments[]=['applicationId'=>$b['kode'],'type'=>$b['jenis'],'amount'=>(int)$b['jumlah'],'recordedAt'=>isoTime($b['dicatat_pada'])];
        return ['timezone'=>'Asia/Jakarta','fleet'=>$fleet,'applications'=>$applications,'details'=>$details,'payments'=>$payments];
    });
}
function lateVehicles(PDO $db,?string $now=null): array {
    $now=$now??date('Y-m-d H:i:s');
    $result=rows($db,"SELECT p.id AS pengajuan_id,p.kode,m.kode_unit,m.model,d.id AS detail_sewa_id,COALESCE((SELECT MAX(tenggat_baru_pada) FROM perpanjangan e WHERE e.detail_sewa_id=d.id),d.tenggat_awal_pada) AS tenggat
        FROM alokasi_aktif a JOIN detail_sewa d ON d.id=a.detail_sewa_id JOIN pengajuan p ON p.id=d.pengajuan_id JOIN mobil m ON m.id=d.mobil_id WHERE p.status='DALAM_SEWA' HAVING tenggat<? ORDER BY tenggat",[$now]);
    foreach($result as &$r) { $r['terlambat_menit']=(int)ceil((strtotime($now)-strtotime($r['tenggat']))/60); $r['estimasi_denda']=penalty($now,$r['tenggat']); } unset($r);
    return $result;
}
function simulate(PDO $db,int $staff,array $input,?string $now=null): array {
    requireThat(config('APP_DEMO')==='1','Mode simulasi belum diaktifkan.',403);
    $unit=idValue($input['mobil_id']??null);
    $days=inputInt($input['days']??null,1,30,'Lama sewa');
    $now=$now??date('Y-m-d H:i:s');
    return atomic($db,function()use($db,$staff,$unit,$days,$now){
        $vehicles=lockMobil($db,[$unit]); available($db,$vehicles); $v=$vehicles[$unit];
        $finished=min($now,substr($now,0,10).' 10:00:00'); $start=plusSeconds($finished,-$days*86400);
        $submitted=substr($start,0,10).' 00:00:00';
        requireThat(!row($db,'SELECT d.id FROM detail_sewa d JOIN pengajuan p ON p.id=d.pengajuan_id LEFT JOIN pengembalian r ON r.detail_sewa_id=d.id WHERE d.mobil_id=? AND d.kategori_serah_terima_id IS NOT NULL AND p.serah_terima_pada<? AND (r.kembali_pada IS NULL OR r.kembali_pada>?)',[$unit,$finished,$start]),'Interval simulasi bertabrakan dengan sewa historis.',409);
        $code='SIM-'.strtoupper(bin2hex(random_bytes(8))); $total=$days*(int)$v['tarif_harian']; $dp=dpAmount($total);
        $id=insert($db,'pengajuan',['kode'=>$code,'nama_pelanggan'=>'Pelanggan demo','nomor_hp'=>'089000000000','diajukan_pada'=>$submitted,'status'=>'SELESAI','durasi_diminta_menit'=>$days*1440,'durasi_disetujui_menit'=>$days*1440,'versi_tawaran'=>1,'versi_dikonfirmasi'=>1,'dikonfirmasi_pada'=>$submitted,'batas_dp_pada'=>substr($start,0,10).' 21:00:00','serah_terima_pada'=>$start,'petugas_serah_terima_id'=>$staff,'asal'=>'DEMO']);
        $detail=insert($db,'detail_sewa',['pengajuan_id'=>$id,'mobil_id'=>$unit,'keputusan'=>'DISETUJUI','tarif_harian_disetujui'=>$v['tarif_harian'],'petugas_persetujuan_id'=>$staff,'disetujui_pada'=>$submitted,'tenggat_awal_pada'=>$finished,'kategori_serah_terima_id'=>$v['kategori_id'],'kondisi_keluar'=>'Baik (demo)','odometer_keluar'=>10000]);
        insert($db,'pengembalian',['detail_sewa_id'=>$detail,'petugas_id'=>$staff,'kembali_pada'=>$finished,'diperiksa_pada'=>$finished,'kondisi_kembali'=>'Baik (demo)','odometer_kembali'=>10100,'denda_final'=>0]);
        recordPayment($db,$id,$staff,'DP',$dp,$submitted); recordPayment($db,$id,$staff,'PELUNASAN',$total-$dp,$finished);
        foreach(['DIAJUKAN'=>$submitted,'MENUNGGU_DP'=>$submitted,'SIAP_SERAH_TERIMA'=>$submitted,'DALAM_SEWA'=>$start,'PENGEMBALIAN'=>$finished,'SELESAI'=>$finished] as $event=>$at) history($db,$id,$event,$at,$staff,'Simulasi backend');
        return ['id'=>$id,'kode'=>$code,'total'=>$total];
    });
}
