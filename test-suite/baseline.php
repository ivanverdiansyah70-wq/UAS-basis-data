<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/analytics.php';
$db=db();
$baseline=json_decode(file_get_contents(dirname(__DIR__).'/docs/baseline.json'),true,512,JSON_THROW_ON_ERROR);
function same(mixed $actual,mixed $expected,string $message): void {
    if ($actual!==$expected) throw new RuntimeException($message.' expected '.json_encode($expected).' actual '.json_encode($actual));
}
function compareDashboard(PDO $db,array $period,array $expected,?int $category=null): void {
    $actual=dashboard($db,$category===null?$period:[...$period,'category_id'=>$category]);
    foreach(['revenue','paymentCount','rentalCount','months','ranked'] as $key) same($actual[$key],$expected[$key],$key);
}
compareDashboard($db,$baseline['all'],$baseline['full']);
compareDashboard($db,$baseline['recent'],$baseline['recentResult']);
foreach($baseline['categories'] as $category=>$expected){
    $id=(int)query($db,'SELECT id FROM kategori_mobil WHERE nama=?',[$category])->fetchColumn();
    compareDashboard($db,$baseline['all'],$expected['full'],$id);
    compareDashboard($db,$baseline['recent'],$expected['recent'],$id);
}
echo "PASS T18: full and recent, all three categories, 36/6 monthly series and rankings.\n";
foreach(['pengajuan','detail_sewa','pembayaran','pengembalian','perpanjangan','alokasi_aktif'] as $table) echo $table.' '.query($db,"SELECT COUNT(*) FROM $table")->fetchColumn().PHP_EOL;
