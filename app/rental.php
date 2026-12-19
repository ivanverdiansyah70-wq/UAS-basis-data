<?php
declare(strict_types=1);
require_once __DIR__.'/fleet.php';

final class Rental {
    public function __construct(private PDO $db, private ?string $clock=null) {}
    public function now(): string { return $this->clock ?? date('Y-m-d H:i:s'); }

    private function application(int $id, bool $lock=false): array {
        $a=row($this->db,'SELECT * FROM pengajuan WHERE id=?'.($lock?' FOR UPDATE':''),[$id]);
        requireThat($a!==null,'Pengajuan tidak ditemukan.',404);
        return $a;
    }
    private function details(int $id,bool $lock=false): array {
        return rows($this->db,'SELECT * FROM detail_sewa WHERE pengajuan_id=? ORDER BY mobil_id'.($lock?' FOR UPDATE':''),[$id]);
    }
    private function approved(array $details): array { return array_values(array_filter($details,fn($d)=>$d['keputusan']==='DISETUJUI')); }
    private function checkStatus(array $a,array $statuses,bool $checkTime=false): void {
        requireThat(in_array($a['status'],$statuses,true),'Status transaksi sudah berubah.',409);
        requireThat(!$a['minta_batal_pada'],'Permintaan pembatalan menunggu petugas.',409);
        if ($checkTime) requireThat($this->now() < $a['batas_dp_pada'],'Batas operasional pengajuan telah lewat.',409);
    }
    private function checkVersion(array $a,array $input): void {
        requireThat((int)$a['versi_tawaran']===inputInt($input['versi_tawaran']??null,0,PHP_INT_MAX,'Versi tawaran'),'Tawaran sudah berubah. Muat ulang detail.',409);
    }
    private function transition(int $id,string $status,?int $staff=null,?string $note=null,array $changes=[]): void {
        update($this->db,'pengajuan',$id,['status'=>$status,...$changes]);
        history($this->db,$id,$status,$this->now(),$staff,$note);
    }
    public function expire(): void {
        $ids=rows($this->db,"SELECT id FROM pengajuan WHERE status IN ('DIAJUKAN','MENUNGGU_DP','MENUNGGU_KONFIRMASI') AND batas_dp_pada<=? AND minta_batal_pada IS NULL",[$this->now()]);
        foreach ($ids as $r) atomic($this->db,function()use($r){
            $a=$this->application((int)$r['id'],true);
            if (in_array($a['status'],['DIAJUKAN','MENUNGGU_DP','MENUNGGU_KONFIRMASI'],true) && !$a['minta_batal_pada'] && $a['batas_dp_pada'] <= $this->now()) {
                $this->transition((int)$a['id'],'KEDALUWARSA',null,'Jam tutup terlampaui');
            }
        });
    }
    public function submit(array $input): array {
        $name=inputText($input['nama']??null,100,'Nama pelanggan');
        $hp=phone($input['nomor_hp']??null);
        $duration=inputInt($input['durasi_menit']??null,1,43200,'Durasi (menit)');
        $list=$input['mobil_ids']??null;
        requireThat(is_array($list)&&count($list)>=1&&count($list)<=100,'Pilih 1 sampai 100 unit.');
        $ids=array_map('idValue',$list);
        requireThat(count(array_unique($ids))===count($ids),'Mobil yang sama dipilih lebih dari sekali.');
        $now=$this->now();
        if (isset($input['tanggal_mulai'])) requireThat(dateValue($input['tanggal_mulai'])===substr($now,0,10),'Sewa hanya dapat dimulai hari ini.');
        return atomic($this->db,function()use($name,$hp,$duration,$ids,$now){
            $close=substr($now,0,10).' '.settings($this->db)['jam_tutup'];
            requireThat($now<$close,'Pengajuan ditutup untuk hari ini.',409);
            available($this->db,lockMobil($this->db,$ids));
            $code='SW-'.strtoupper(bin2hex(random_bytes(8)));
            $id=insert($this->db,'pengajuan',['kode'=>$code,'nama_pelanggan'=>$name,'nomor_hp'=>$hp,'diajukan_pada'=>$now,
                'durasi_diminta_menit'=>$duration,'batas_dp_pada'=>$close]);
            foreach ($ids as $unit) insert($this->db,'detail_sewa',['pengajuan_id'=>$id,'mobil_id'=>$unit]);
            history($this->db,$id,'DIAJUKAN',$now);
            return ['id'=>$id,'kode'=>$code,'status'=>'DIAJUKAN'];
        });
    }
    private function customerId(array $input): int {
        $code=inputText($input['kode']??null,48,'Kode pengajuan');
        $hp=phone($input['nomor_hp']??null);
        $a=row($this->db,'SELECT id FROM pengajuan WHERE kode=? AND nomor_hp=?',[$code,$hp]);
        requireThat($a!==null,'Kode atau nomor HP tidak cocok.',404);
        return (int)$a['id'];
    }
    public function track(array $input): array {
        $id=$this->customerId($input);
        $this->expire();
        return $this->detail($id,true);
    }
    public function confirm(array $input): array {
        $id=$this->customerId($input);
        return atomic($this->db,function()use($id,$input){
            $a=$this->application($id,true);
            $this->checkStatus($a,['MENUNGGU_KONFIRMASI'],true);
            $this->checkVersion($a,$input);
            $this->transition($id,'MENUNGGU_DP',null,'Pelanggan mengonfirmasi tawaran',[
                'dikonfirmasi_pada'=>$this->now(),'versi_dikonfirmasi'=>$a['versi_tawaran']]);
            return ['id'=>$id,'status'=>'MENUNGGU_DP'];
        });
    }
    public function requestCancel(array $input): array {
        $id=$this->customerId($input);
        $reason=inputText($input['alasan']??'',500,'Alasan',true);
        return atomic($this->db,function()use($id,$reason){
            $a=$this->application($id,true);
            $this->checkStatus($a,['DIAJUKAN','MENUNGGU_KONFIRMASI','MENUNGGU_DP','SIAP_SERAH_TERIMA']);
            update($this->db,'pengajuan',$id,['minta_batal_pada'=>$this->now(),'alasan_batal'=>$reason]);
            history($this->db,$id,'MINTA_BATAL',$this->now(),null,$reason);
            return ['id'=>$id];
        });
    }
    public function decide(int $staff,array $input,bool $revise=false): array {
        $id=idValue($input['pengajuan_id']??null);
        $approved=$input['approved_ids']??null;
        requireThat(is_array($approved),'Daftar persetujuan tidak valid.');
        $approved=array_map('idValue',$approved);
        requireThat(count(array_unique($approved))===count($approved),'Detail persetujuan duplikat.');
        $minutes=inputInt($input['durasi_menit']??null,1,43200,'Durasi disetujui');
        return atomic($this->db,function()use($id,$approved,$minutes,$staff,$input,$revise){
            $a=$this->application($id,true);
            $this->checkStatus($a,$revise?['MENUNGGU_DP','MENUNGGU_KONFIRMASI']:['DIAJUKAN'],true);
            $this->checkVersion($a,$input);
            $details=$this->details($id,true);
            requireThat(!array_diff($approved,array_column($details,'id')),'Detail persetujuan tidak cocok.');
            $locked=lockMobil($this->db,array_map('intval',array_column($details,'mobil_id')));
            foreach ($details as $d) {
                $selected=in_array((int)$d['id'],$approved,true);
                if ($selected) available($this->db,[$locked[$d['mobil_id']]]);
                update($this->db,'detail_sewa',(int)$d['id'],['keputusan'=>$selected?'DISETUJUI':'DITOLAK',
                    'tarif_harian_disetujui'=>$selected?$locked[$d['mobil_id']]['tarif_harian']:null,
                    'petugas_persetujuan_id'=>$staff,'disetujui_pada'=>$this->now()]);
            }
            $version=(int)$a['versi_tawaran']+1;
            $status=!$approved?'DITOLAK':(($revise || count($approved)!==count($details) || $minutes!==(int)$a['durasi_diminta_menit'])?'MENUNGGU_KONFIRMASI':'MENUNGGU_DP');
            $this->transition($id,$status,$staff,json_encode(['versi'=>$version,'detail_disetujui'=>$approved,'durasi_menit'=>$minutes],JSON_THROW_ON_ERROR),[
                'durasi_disetujui_menit'=>$approved?$minutes:null,'versi_tawaran'=>$version,'versi_dikonfirmasi'=>$status==='MENUNGGU_DP'?$version:null,
                'dikonfirmasi_pada'=>$status==='MENUNGGU_DP'?$this->now():null]);
            return ['id'=>$id,'status'=>$status,'versi_tawaran'=>$version];
        });
    }
    public function payDp(int $staff,array $input): array {
        $id=idValue($input['pengajuan_id']??null);
        return atomic($this->db,function()use($id,$staff,$input){
            $a=$this->application($id,true);
            $this->checkStatus($a,['MENUNGGU_DP'],true);
            $this->checkVersion($a,$input);
            requireThat($a['versi_dikonfirmasi']!==null && (int)$a['versi_dikonfirmasi']===(int)$a['versi_tawaran'],'Tawaran belum dikonfirmasi.',409);
            $ds=$this->approved($this->details($id,true));
            available($this->db,lockMobil($this->db,array_map('intval',array_column($ds,'mobil_id'))));
            $base=daysFor((int)$a['durasi_disetujui_menit']*60)*array_sum(array_column($ds,'tarif_harian_disetujui'));
            $amount=dpAmount((int)$base);
            requireThat($amount>0,'DP tidak valid.');
            recordPayment($this->db,$id,$staff,'DP',$amount,$this->now());
            foreach($ds as $d) insert($this->db,'alokasi_aktif',['mobil_id'=>$d['mobil_id'],'detail_sewa_id'=>$d['id'],'dikunci_pada'=>$this->now()]);
            $this->transition($id,'SIAP_SERAH_TERIMA',$staff,'DP Rp'.$amount);
            return ['id'=>$id,'jumlah'=>$amount,'status'=>'SIAP_SERAH_TERIMA'];
        });
    }
    private function requireAllocation(array $detail): void {
        $allocation=row($this->db,'SELECT detail_sewa_id FROM alokasi_aktif WHERE mobil_id=? FOR UPDATE',[$detail['mobil_id']]);
        requireThat($allocation && (int)$allocation['detail_sewa_id']===(int)$detail['id'],'Alokasi unit tidak sesuai.',409);
    }
    public function handover(int $staff,array $input): array {
        $id=idValue($input['pengajuan_id']??null);
        $inspection=$input['inspections']??null;
        requireThat(is_array($inspection),'Isi pemeriksaan setiap mobil.');
        return atomic($this->db,function()use($id,$staff,$inspection){
            $a=$this->application($id,true);
            $this->checkStatus($a,['SIAP_SERAH_TERIMA'],true);
            $ds=$this->approved($this->details($id,true));
            $locked=lockMobil($this->db,array_map('intval',array_column($ds,'mobil_id')));
            requireThat(row($this->db,"SELECT id FROM pembayaran WHERE pengajuan_id=? AND jenis='DP'",[$id])!==null,'DP belum tercatat.',409);
            requireThat(count($inspection)===count($ds),'Pemeriksaan unit belum lengkap.');
            foreach($ds as $d) {
                $this->requireAllocation($d);
                $i=$inspection[$d['id']]??[];
                update($this->db,'detail_sewa',(int)$d['id'],['tenggat_awal_pada'=>plusSeconds($this->now(),(int)$a['durasi_disetujui_menit']*60),
                    'kategori_serah_terima_id'=>$locked[$d['mobil_id']]['kategori_id'],'kondisi_keluar'=>inputText($i['kondisi']??null,1000,'Kondisi keluar'),
                    'odometer_keluar'=>inputInt($i['odometer']??null,0,99999999,'Odometer keluar')]);
            }
            $this->transition($id,'DALAM_SEWA',$staff,null,['serah_terima_pada'=>$this->now(),'petugas_serah_terima_id'=>$staff]);
            return ['id'=>$id,'status'=>'DALAM_SEWA'];
        });
    }
    private function activeDetail(int $detailId): array {
        $ref=row($this->db,'SELECT pengajuan_id FROM detail_sewa WHERE id=?',[$detailId]);
        requireThat($ref!==null,'Detail sewa tidak ditemukan.',404);
        $a=$this->application((int)$ref['pengajuan_id'],true);
        $this->checkStatus($a,['DALAM_SEWA']);
        $d=row($this->db,'SELECT * FROM detail_sewa WHERE id=? FOR UPDATE',[$detailId]);
        requireThat($d['tenggat_awal_pada']!==null,'Mobil belum diserahkan.',409);
        lockMobil($this->db,[(int)$d['mobil_id']]);
        $this->requireAllocation($d);
        requireThat(!row($this->db,'SELECT id FROM pengembalian WHERE detail_sewa_id=? FOR UPDATE',[$detailId]),'Unit telah dikembalikan.',409);
        $due=row($this->db,'SELECT tenggat_baru_pada FROM perpanjangan WHERE detail_sewa_id=? ORDER BY tenggat_baru_pada DESC LIMIT 1 FOR UPDATE',[$detailId]);
        return [$a,$d,$due['tenggat_baru_pada']??$d['tenggat_awal_pada']];
    }
    public function extend(int $staff,array $input): array {
        $detailId=idValue($input['detail_sewa_id']??null);
        $expected=timestamp($input['tenggat_diharapkan']??null);
        $extra=inputInt($input['tambahan_menit']??null,1,43200,'Durasi tambahan');
        return atomic($this->db,function()use($detailId,$expected,$extra,$staff){
            [$a,$d,$due]=$this->activeDetail($detailId);
            requireThat($due===$expected,'Tenggat berubah. Muat ulang.',409);
            requireThat($this->now()<$due,'Perpanjangan hanya sebelum tenggat.',409);
            $new=plusSeconds($due,$extra*60);
            requireThat(strtotime($new)-strtotime($a['serah_terima_pada'])<=365*86400,'Durasi total maksimal 365 hari.');
            insert($this->db,'perpanjangan',['detail_sewa_id'=>$detailId,'petugas_id'=>$staff,'disetujui_pada'=>$this->now(),'tenggat_baru_pada'=>$new]);
            history($this->db,(int)$a['id'],'PERPANJANGAN',$this->now(),$staff,"Detail $detailId sampai $new");
            return ['id'=>(int)$a['id'],'tenggat'=>$new];
        });
    }
    public function returnVehicle(int $staff,array $input): array {
        $detailId=idValue($input['detail_sewa_id']??null);
        $returned=timestamp($input['kembali_pada']??$this->now());
        $condition=inputText($input['kondisi']??null,1000,'Kondisi kembali');
        $odometer=inputInt($input['odometer']??null,0,99999999,'Odometer kembali');
        return atomic($this->db,function()use($detailId,$returned,$condition,$odometer,$staff){
            [$a,$d,$due]=$this->activeDetail($detailId);
            requireThat($returned >= $a['serah_terima_pada'] && $returned <= $this->now(),'Waktu kembali di luar masa sewa.');
            requireThat($odometer >= (int)$d['odometer_keluar'],'Odometer kembali lebih kecil dari odometer keluar.');
            $fine=penalty($returned,$due);
            insert($this->db,'pengembalian',['detail_sewa_id'=>$detailId,'petugas_id'=>$staff,'kembali_pada'=>$returned,'diperiksa_pada'=>$this->now(),
                'kondisi_kembali'=>$condition,'odometer_kembali'=>$odometer,'denda_final'=>$fine]);
            query($this->db,'DELETE FROM alokasi_aktif WHERE detail_sewa_id=?',[$detailId]);
            $left=row($this->db,'SELECT d.id FROM detail_sewa d LEFT JOIN pengembalian r ON r.detail_sewa_id=d.id WHERE d.pengajuan_id=? AND d.kategori_serah_terima_id IS NOT NULL AND r.id IS NULL LIMIT 1 FOR UPDATE',[$a['id']]);
            history($this->db,(int)$a['id'],'PENGEMBALIAN',$this->now(),$staff,"Detail $detailId; denda Rp$fine");
            if (!$left) $this->transition((int)$a['id'],'MENUNGGU_PELUNASAN',$staff);
            return ['id'=>(int)$a['id'],'denda'=>$fine,'status'=>$left?'DALAM_SEWA':'MENUNGGU_PELUNASAN'];
        });
    }
    public function settle(int $staff,array $input): array {
        $id=idValue($input['pengajuan_id']??null);
        $amount=inputInt($input['jumlah']??null,0,999999999999,'Nominal pelunasan');
        return atomic($this->db,function()use($id,$amount,$staff){
            $a=$this->application($id,true);
            $this->checkStatus($a,['MENUNGGU_PELUNASAN']);
            $detail=$this->detail($id);
            requireThat($detail['tagihan']['semua_kembali'] && $detail['tagihan']['dp']>0,'Pengembalian/DP belum lengkap.',409);
            requireThat($amount===$detail['tagihan']['sisa'],'Nominal pelunasan tidak sesuai tagihan.',409);
            if ($amount>0) recordPayment($this->db,$id,$staff,'PELUNASAN',$amount,$this->now());
            $this->transition($id,'SELESAI',$staff,'Pelunasan Rp'.$amount);
            return ['id'=>$id,'jumlah'=>$amount,'status'=>'SELESAI'];
        });
    }
    public function cancel(int $staff,array $input,bool $noShow=false): array {
        $id=idValue($input['pengajuan_id']??null);
        return atomic($this->db,function()use($id,$staff,$noShow){
            $a=$this->application($id,true);
            requireThat(in_array($a['status'],['DIAJUKAN','MENUNGGU_KONFIRMASI','MENUNGGU_DP','SIAP_SERAH_TERIMA'],true),'Pembatalan tidak diizinkan.',409);
            $timely=$a['minta_batal_pada'] && $a['minta_batal_pada']<$a['batas_dp_pada'];
            $dp=row($this->db,"SELECT * FROM pembayaran WHERE pengajuan_id=? AND jenis='DP' FOR UPDATE",[$id]);
            if ($noShow) requireThat($dp && !$timely && $this->now()>=$a['batas_dp_pada'],'No-show hanya setelah tutup tanpa permintaan batal yang berhak refund.',409);
            else requireThat($a['minta_batal_pada'] && (!$dp || $timely),'Permintaan pembatalan yang memenuhi syarat belum ada.',409);
            $ds=$this->approved($this->details($id,true));
            if ($ds) lockMobil($this->db,array_map('intval',array_column($ds,'mobil_id')));
            $refund=0;
            if ($dp) {
                foreach($ds as $d) $this->requireAllocation($d);
                if ($timely) {
                    $refund=(int)$dp['jumlah'];
                    recordPayment($this->db,$id,$staff,'REFUND_DP',$refund,$this->now(),(int)$dp['id']);
                    history($this->db,$id,'REFUND_DP',$this->now(),$staff,'Refund Rp'.$refund);
                } else history($this->db,$id,'DP_HANGUS',$this->now(),$staff,'Tidak datang sampai tutup');
                query($this->db,'DELETE a FROM alokasi_aktif a JOIN detail_sewa d ON d.id=a.detail_sewa_id WHERE d.pengajuan_id=?',[$id]);
            }
            $this->transition($id,'DIBATALKAN',$staff);
            return ['id'=>$id,'refund'=>$refund,'status'=>'DIBATALKAN'];
        });
    }
    public function detail(int $id,bool $public=false): array {
        $a=$this->application($id);
        $ds=rows($this->db,'SELECT d.*,m.kode_unit,m.model,k.nama AS kategori_historis,m.tarif_harian AS tarif_katalog,
            COALESCE((SELECT MAX(e.tenggat_baru_pada) FROM perpanjangan e WHERE e.detail_sewa_id=d.id),d.tenggat_awal_pada) AS tenggat_efektif,
            r.kembali_pada,r.diperiksa_pada,r.kondisi_kembali,r.odometer_kembali,r.denda_final,
            a.mobil_id IS NOT NULL AS dialokasikan
            FROM detail_sewa d JOIN mobil m ON m.id=d.mobil_id LEFT JOIN kategori_mobil k ON k.id=d.kategori_serah_terima_id
            LEFT JOIN pengembalian r ON r.detail_sewa_id=d.id LEFT JOIN alokasi_aktif a ON a.detail_sewa_id=d.id WHERE d.pengajuan_id=? ORDER BY d.id',[$id]);
        $payments=rows($this->db,'SELECT jenis,jumlah,dicatat_pada FROM pembayaran WHERE pengajuan_id=? ORDER BY dicatat_pada,id',[$id]);
        $events=rows($this->db,'SELECT peristiwa,terjadi_pada,catatan FROM riwayat_pengajuan WHERE pengajuan_id=? ORDER BY terjadi_pada,id',[$id]);
        $approved=$this->approved($ds); $base=0; $final=0; $allReturned=count($approved)>0;
        foreach($approved as $d) {
            $base+=daysFor((int)$a['durasi_disetujui_menit']*60)*(int)$d['tarif_harian_disetujui'];
            if (!$d['kembali_pada']) $allReturned=false;
            if ($d['tenggat_efektif']) $final+=daysFor(strtotime($d['tenggat_efektif'])-strtotime($a['serah_terima_pada']))*(int)$d['tarif_harian_disetujui']+(int)$d['denda_final'];
        }
        $paid=array_column($payments,'jumlah','jenis');
        if ($public) unset($a['nomor_hp'],$a['fingerprint_sumber'],$a['petugas_serah_terima_id']);
        return ['pengajuan'=>$a,'details'=>$ds,'payments'=>$payments,'history'=>$events,'tagihan'=>[
            'awal'=>$base,'dp_estimasi'=>dpAmount($base),'dp'=>(int)($paid['DP']??0),'akhir'=>$final,
            'sisa'=>max(0,$final-(int)($paid['DP']??0)-(int)($paid['PELUNASAN']??0)),'semua_kembali'=>$allReturned]];
    }
    public function list(array $input=[]): array {
        $this->expire();
        $q=inputText($input['q']??'',100,'Pencarian',true);
        $status=inputText($input['status']??'',32,'Status',true);
        $page=inputInt($input['page']??1,1,100000,'Halaman');
        $where='WHERE (kode LIKE ? OR nama_pelanggan LIKE ?)'; $params=['%'.$q.'%','%'.$q.'%'];
        if ($status!=='') { $where.=' AND status=?'; $params[]=$status; }
        $total=(int)query($this->db,"SELECT COUNT(*) FROM pengajuan $where",$params)->fetchColumn();
        $offset=($page-1)*20;
        return ['items'=>rows($this->db,"SELECT id,kode,nama_pelanggan,status,diajukan_pada,minta_batal_pada,asal FROM pengajuan $where ORDER BY diajukan_pada DESC,id DESC LIMIT 20 OFFSET $offset",$params),'total'=>$total,'page'=>$page];
    }
}
