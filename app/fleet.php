<?php
declare(strict_types=1);
require_once __DIR__.'/domain.php';

function categories(PDO $db): array {
    return rows($db,'SELECT k.id,k.nama,COUNT(m.id) AS jumlah_unit FROM kategori_mobil k LEFT JOIN mobil m ON m.kategori_id=k.id GROUP BY k.id,k.nama ORDER BY k.nama');
}
function fleet(PDO $db,bool $public=false): array {
    $sql="SELECT m.*,k.nama AS kategori,a.detail_sewa_id,d.pengajuan_id,p.kode AS kode_pengajuan,
        CASE WHEN m.aktif=0 THEN 'Nonaktif' WHEN a.mobil_id IS NULL THEN 'Tersedia' WHEN p.status='SIAP_SERAH_TERIMA' THEN 'Terkunci DP' ELSE 'Dalam sewa' END AS ketersediaan
        FROM mobil m JOIN kategori_mobil k ON k.id=m.kategori_id LEFT JOIN alokasi_aktif a ON a.mobil_id=m.id
        LEFT JOIN detail_sewa d ON d.id=a.detail_sewa_id LEFT JOIN pengajuan p ON p.id=d.pengajuan_id";
    if ($public) $sql.=' WHERE m.aktif=1 AND a.mobil_id IS NULL';
    return rows($db,$sql.' ORDER BY m.kode_unit');
}
function categoryMutation(PDO $db,string $method,array $input): array {
    return atomic($db,function()use($db,$method,$input){
        if ($method==='POST') return ['id'=>insert($db,'kategori_mobil',['nama'=>inputText($input['nama']??null,60,'Nama kategori')])];
        $id=idValue($input['id']??null);
        requireThat(row($db,'SELECT id FROM kategori_mobil WHERE id=? FOR UPDATE',[$id])!==null,'Kategori tidak ditemukan.',404);
        if ($method==='DELETE') query($db,'DELETE FROM kategori_mobil WHERE id=?',[$id]);
        else update($db,'kategori_mobil',$id,['nama'=>inputText($input['nama']??null,60,'Nama kategori')]);
        return ['id'=>$id];
    });
}
function lockMobil(PDO $db,array $ids): array {
    $ids=array_values(array_unique($ids)); sort($ids,SORT_NUMERIC);
    requireThat(count($ids)>0,'Pilih minimal satu mobil.');
    $marks=implode(',',array_fill(0,count($ids),'?'));
    $list=rows($db,"SELECT * FROM mobil WHERE id IN ($marks) ORDER BY id FOR UPDATE",$ids);
    requireThat(count($list)===count($ids),'Mobil tidak ditemukan.',404);
    return array_column($list,null,'id');
}
function available(PDO $db,array $locked): void {
    foreach ($locked as $m) {
        $allocation=row($db,'SELECT mobil_id FROM alokasi_aktif WHERE mobil_id=? FOR UPDATE',[$m['id']]);
        requireThat((int)$m['aktif']===1 && !$allocation,'Unit '.$m['kode_unit'].' tidak tersedia.',409);
    }
}
function fleetMutation(PDO $db,string $method,array $input): array {
    return atomic($db,function()use($db,$method,$input){
        $id=$method==='POST'?null:idValue($input['id']??null);
        if ($id) lockMobil($db,[$id]);
        if ($method==='DELETE') {
            requireThat(!row($db,'SELECT mobil_id FROM alokasi_aktif WHERE mobil_id=? FOR UPDATE',[$id]),'Unit sedang dialokasikan.',409);
            requireThat(!row($db,'SELECT id FROM detail_sewa WHERE mobil_id=? LIMIT 1',[$id]),'Mobil memiliki histori. Gunakan nonaktif.',409);
            query($db,'DELETE FROM mobil WHERE id=?',[$id]);
            return ['id'=>$id];
        }
        $values=['kategori_id'=>idValue($input['kategori_id']??null),'kode_unit'=>strtoupper(inputText($input['kode_unit']??null,32,'Kode unit')),
            'nomor_polisi'=>strtoupper(inputText($input['nomor_polisi']??null,16,'Nomor polisi')),'merek'=>inputText($input['merek']??null,60,'Merek'),
            'model'=>inputText($input['model']??null,60,'Model'),'tarif_harian'=>inputInt($input['tarif_harian']??null,1,100000000,'Tarif harian'),
            'aktif'=>inputInt($input['aktif']??1,0,1,'Status aktif')];
        requireThat(row($db,'SELECT id FROM kategori_mobil WHERE id=?',[$values['kategori_id']])!==null,'Kategori tidak ditemukan.',422);
        if ($id && !$values['aktif']) requireThat(!row($db,'SELECT mobil_id FROM alokasi_aktif WHERE mobil_id=? FOR UPDATE',[$id]),'Unit sedang dialokasikan.',409);
        if ($id) update($db,'mobil',$id,$values); else $id=insert($db,'mobil',$values);
        return ['id'=>$id];
    });
}
function settings(PDO $db): array { return row($db,'SELECT jam_tutup FROM pengaturan_rental WHERE id=1'); }
function changeSettings(PDO $db,array $input): array {
    $time=inputText($input['jam_tutup']??null,8,'Jam tutup');
    requireThat(preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::00)?$/D',$time)===1 && substr($time,0,5)!=='00:00','Jam tutup tidak valid.');
    query($db,'UPDATE pengaturan_rental SET jam_tutup=? WHERE id=1',[substr($time,0,5).':00']);
    return settings($db);
}
