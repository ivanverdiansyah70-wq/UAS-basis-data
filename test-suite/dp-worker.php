<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/rental.php';
if (PHP_SAPI!=='cli'||!str_ends_with(config('DB_NAME'),'_test')) exit(2);
try {
    $rental=new Rental(db(),$argv[4]);
    $rental->payDp((int)$argv[1],['pengajuan_id'=>(int)$argv[2],'versi_tawaran'=>(int)$argv[3]]);
    echo 'SUCCESS';
} catch(DomainError $e) { echo 'CONFLICT '.$e->httpStatus; }
catch(PDOException $e) { echo 'CONFLICT PDO '.($e->errorInfo[1]??0); }
