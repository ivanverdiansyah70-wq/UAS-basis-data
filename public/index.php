<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/auth.php';
startSession();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
function h(mixed $value): string { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function asset(string $file): string {
    $path=__DIR__.'/assets/'.$file;
    return 'assets/'.h($file).'?v='.(is_file($path)?substr(hash_file('sha256',$path),0,12):'dev');
}
$page=$_GET['page']??'catalog';
$public=['catalog','track','login'];
$admin=['dashboard','fleet','applications','detail','settings'];
if (!is_string($page)||!in_array($page,[...$public,...$admin],true)) { http_response_code(404); $page='catalog'; }
$staff=null;
try { if (!empty($_SESSION['staff_id'])) $staff=currentStaff(db()); } catch(Throwable $e) { error_log((string)$e); }
if (in_array($page,$admin,true)&&!$staff) { header('Location: index.php?page=login'); exit; }
if ($page==='login'&&$staff) { header('Location: index.php?page=dashboard'); exit; }
if ($page==='dashboard') { require dirname(__DIR__).'/app/views/dashboard.php'; exit; }
$headings=['catalog'=>'Pilih mobil untuk hari ini','track'=>'Lacak pengajuan','login'=>'Login petugas','fleet'=>'Armada dan kategori','applications'=>'Pengajuan dan penyewaan','detail'=>'Detail pengajuan','settings'=>'Pengaturan operasional'];
$title=$headings[$page];
require dirname(__DIR__).'/app/views/page.php';
