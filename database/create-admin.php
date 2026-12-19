<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/domain.php';
if (PHP_SAPI!=='cli') exit(1);
$name=inputText($argv[1]??null,100,'Username');
$password=getenv('RODA_ADMIN_PASSWORD');
requireThat($name!=='seed-history','Username dicadangkan.');
$demo=in_array('--demo',$argv,true);
if ($demo) {
    requireThat(config('APP_DEMO')==='1' && $name==='demo' && $password==='demo',
        'Mode akun demo memerlukan APP_DEMO=1, username demo, dan RODA_ADMIN_PASSWORD=demo.');
    $db=db();
    $id=atomic($db,function()use($db,$password){
        $account=row($db,"SELECT id FROM petugas WHERE username='demo' FOR UPDATE");
        $legacy=row($db,"SELECT id FROM petugas WHERE username='petugas-demo' FOR UPDATE");
        $values=['nama'=>'demo','username'=>'demo','password_hash'=>password_hash($password,PASSWORD_DEFAULT),'aktif'=>1];
        if ($account || $legacy) {
            $id=(int)($account??$legacy)['id'];
            update($db,'petugas',$id,$values);
            if ($account && $legacy) update($db,'petugas',(int)$legacy['id'],['aktif'=>0]);
            return $id;
        }
        return insert($db,'petugas',$values);
    });
    echo "Akun demo siap, ID $id\n";
    exit;
}
requireThat(is_string($password) && strlen($password)>=12,'Set RODA_ADMIN_PASSWORD (minimal 12 karakter).');
$id=insert(db(),'petugas',['nama'=>$name,'username'=>$name,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'aktif'=>1]);
echo "Petugas dibuat, ID $id\n";
