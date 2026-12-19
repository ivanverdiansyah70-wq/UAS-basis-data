<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/auth.php';
require_once dirname(__DIR__).'/app/analytics.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function respond(mixed $data,int $status=200): never {
    http_response_code($status);
    echo json_encode(['success'=>true,'data'=>$data],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
    exit;
}
function failure(int $status,string $code,string $message): never {
    http_response_code($status);
    echo json_encode(['success'=>false,'error'=>['code'=>$code,'message'=>$message]],JSON_UNESCAPED_UNICODE);
    exit;
}
try {
    $resource=$_GET['resource']??'';
    requireThat(is_string($resource),'Resource tidak valid.',400);
    $method=$_SERVER['REQUEST_METHOD'];
    if ($resource==='health' && $method==='GET') {
        query(db(),'SELECT 1 FROM pengaturan_rental WHERE id=1');
        respond(['status'=>'ready']);
    }
    if ($resource==='csrf' && $method==='GET') respond(['csrf'=>csrfToken()]);
    $db=db(); $rental=new Rental($db);
    $input=$_GET;
    if ($method!=='GET') {
        requireThat(in_array($method,['POST','PATCH','DELETE'],true),'Metode tidak valid.',400);
        $body=file_get_contents('php://input',false,null,0,1048577);
        requireThat(strlen($body)<=1048576,'Permintaan terlalu besar.',400);
        try { $input=json_decode($body,true,512,JSON_THROW_ON_ERROR); }
        catch(JsonException) { throw new DomainError(400,'JSON tidak valid.','BAD_REQUEST'); }
        requireThat(is_array($input),'JSON harus berupa objek.',400);
        checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN']??($input['csrf']??null));
    }
    if ($method==='POST' && $resource==='login') respond(login($db,$input));
    $staff=requireStaff($db);
    if ($method==='GET' && $resource==='katalog') respond(['items'=>fleet($db,true),'categories'=>categories($db),'settings'=>settings($db)]);
    if ($method==='POST') {
        if ($resource==='pengajuan') { rateLimit($db,'pengajuan',60); respond($rental->submit($input),201); }
        if (in_array($resource,['lacak','konfirmasi','minta-batal'],true)) {
            rateLimit($db,'lacak',40);
            respond(match($resource){'lacak'=>$rental->track($input),'konfirmasi'=>$rental->confirm($input),'minta-batal'=>$rental->requestCancel($input)});
        }
    }
    if ($resource==='logout' && $method==='POST') { logout(); respond(['loggedOut'=>true]); }
    if ($resource==='kategori') respond($method==='GET'?categories($db):categoryMutation($db,$method,$input),$method==='POST'?201:200);
    if ($resource==='mobil') respond($method==='GET'?fleet($db):fleetMutation($db,$method,$input),$method==='POST'?201:200);
    if ($resource==='pengaturan' && in_array($method,['GET','PATCH'],true)) respond($method==='GET'?settings($db):changeSettings($db,$input));
    if ($method==='GET') {
        respond(match($resource) {
            'pengajuan-admin'=>$rental->list($input),
            'detail-pengajuan'=>(function()use($rental,$input){$rental->expire();return $rental->detail(idValue($input['id']??null));})(),
            'dashboard'=>dashboard($db,$input), 'data-pengajuan'=>rawData($db,$input,false), 'data-pembayaran'=>rawData($db,$input,true),
            'export'=>exportData($db),'ketersediaan'=>fleet($db),'keterlambatan'=>lateVehicles($db),
            default=>throw new DomainError(404,'Endpoint tidak ditemukan.','NOT_FOUND')
        });
    }
    if ($method==='POST') respond(match($resource) {
        'putuskan'=>$rental->decide($staff,$input),'tawar-ulang'=>$rental->decide($staff,$input,true),
        'dp'=>$rental->payDp($staff,$input),'serah-terima'=>$rental->handover($staff,$input),
        'perpanjangan'=>$rental->extend($staff,$input),'pengembalian'=>$rental->returnVehicle($staff,$input),
        'pelunasan'=>$rental->settle($staff,$input),'proses-batal'=>$rental->cancel($staff,$input),'no-show'=>$rental->cancel($staff,$input,true),
        'simulasi-selesai'=>simulate($db,$staff,$input),default=>throw new DomainError(404,'Endpoint tidak ditemukan.','NOT_FOUND')
    });
    failure(404,'NOT_FOUND','Endpoint tidak ditemukan.');
} catch(DomainError $e) { failure($e->httpStatus,$e->errorCode,$e->getMessage()); }
catch(PDOException $e) {
    if (in_array((int)($e->errorInfo[1]??0),[1062,1451,1452,1213,1205],true)) failure(409,'CONFLICT','Data berkonflik, masih memiliki histori, atau sedang diproses. Muat ulang dan coba kembali.');
    error_log((string)$e); failure(500,'INTERNAL','Layanan basis data belum siap atau mengalami kesalahan.');
} catch(Throwable $e) { error_log((string)$e); failure(500,'INTERNAL','Terjadi kesalahan internal.'); }
