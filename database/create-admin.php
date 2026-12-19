<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/domain.php';
if (PHP_SAPI!=='cli') exit(1);
$name=inputText($argv[1]??null,100,'Username');
$password=getenv('RODA_ADMIN_PASSWORD');
requireThat(is_string($password) && strlen($password)>=12,'Set RODA_ADMIN_PASSWORD (minimal 12 karakter).');
requireThat($name!=='seed-history','Username dicadangkan.');
$id=insert(db(),'petugas',['nama'=>$name,'username'=>$name,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'aktif'=>1]);
echo "Petugas dibuat, ID $id\n";
