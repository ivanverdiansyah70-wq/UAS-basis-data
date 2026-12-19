<?php
declare(strict_types=1);
require_once __DIR__.'/domain.php';

function startSession(): void {
    if (session_status()===PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_name('roda_session');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax',
        'secure'=>config('APP_HTTPS')==='1' || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off')]);
    session_start();
}
function csrfToken(): string {
    startSession();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function checkCsrf(mixed $token): void {
    requireThat(is_string($token) && hash_equals(csrfToken(),$token),'Token keamanan tidak valid. Muat ulang halaman.',403);
}
function currentStaff(PDO $db): ?array {
    startSession();
    if (empty($_SESSION['staff_id'])) return null;
    $staff=row($db,'SELECT id,nama,username FROM petugas WHERE id=? AND aktif=1',[$_SESSION['staff_id']]);
    if (!$staff) unset($_SESSION['staff_id']);
    return $staff;
}
function requireStaff(PDO $db): int {
    $staff=currentStaff($db);
    requireThat($staff!==null,'Silakan login sebagai petugas.',401);
    return (int)$staff['id'];
}
function rateLimit(PDO $db,string $action,int $limit=20): void {
    $key=hash('sha256',$action.'|'.($_SERVER['REMOTE_ADDR']??'cli'));
    $now=date('Y-m-d H:i:s');
    $allowed=atomic($db,function()use($db,$key,$now,$limit){
        query($db,'INSERT INTO pembatas_akses(kunci,jumlah,mulai_pada) VALUES (?,0,?) ON DUPLICATE KEY UPDATE kunci=kunci',[$key,$now]);
        $r=row($db,'SELECT jumlah,mulai_pada FROM pembatas_akses WHERE kunci=? FOR UPDATE',[$key]);
        $count=strtotime($r['mulai_pada']) < strtotime($now)-600 ? 0 : (int)$r['jumlah'];
        if ($count >= $limit) return false;
        query($db,'UPDATE pembatas_akses SET jumlah=?,mulai_pada=? WHERE kunci=?',[$count+1,$count===0?$now:$r['mulai_pada'],$key]);
        return true;
    });
    requireThat($allowed,'Terlalu banyak percobaan. Coba kembali dalam beberapa menit.',429);
}
function login(PDO $db,array $input): array {
    rateLimit($db,'login');
    $username=inputText($input['username']??null,100,'Username');
    $password=$input['password']??null; requireThat(is_string($password) && strlen($password)>0 && strlen($password)<=255,'Kata sandi tidak valid.');
    $account=row($db,'SELECT * FROM petugas WHERE username=? AND aktif=1',[$username]);
    $valid=password_verify($password,$account['password_hash']??'$2y$10$1DMgVMQ0K95SRKBus7NM1e8gk8OWt3UhGvAE1ctGKoA4jCLMQ8INe');
    requireThat($account!==null && $valid,'Username atau kata sandi salah.',401);
    startSession();
    session_regenerate_id(true);
    $_SESSION=['staff_id'=>(int)$account['id'],'csrf'=>bin2hex(random_bytes(32))];
    return ['id'=>(int)$account['id'],'nama'=>$account['nama'],'csrf'=>$_SESSION['csrf']];
}
function logout(): void {
    startSession(); $_SESSION=[];
    setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>session_get_cookie_params()['secure']]);
    session_destroy();
}
