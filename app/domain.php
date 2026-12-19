<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';

class DomainError extends RuntimeException {
    public function __construct(public readonly int $httpStatus, string $message, public readonly string $errorCode = 'VALIDATION') {
        parent::__construct($message);
    }
}
function requireThat(bool $condition, string $message, int $status = 422): void {
    if (!$condition) throw new DomainError($status, $message, match($status) {
        401=>'AUTH', 403=>'FORBIDDEN', 404=>'NOT_FOUND', 409=>'CONFLICT', 429=>'RATE_LIMIT', default=>'VALIDATION'
    });
}
function inputText(mixed $value, int $max, string $label, bool $optional = false): string {
    requireThat(is_string($value), "$label harus berupa teks.");
    $value = trim($value);
    requireThat(($optional || $value !== '') && preg_match('//u', $value) === 1 && preg_match_all('/./us', $value) <= $max, "$label tidak valid (maksimal $max karakter).");
    return $value;
}
function inputInt(mixed $value, int $min, int $max, string $label): int {
    requireThat(is_int($value) || (is_string($value) && preg_match('/^\d+$/D', $value) === 1), "$label harus bilangan bulat.");
    requireThat((float)$value >= $min && (float)$value <= $max, "$label di luar rentang yang diizinkan.");
    return (int)$value;
}
function idValue(mixed $value): int { return inputInt($value, 1, PHP_INT_MAX, 'ID'); }
function phone(mixed $value): string {
    $value = preg_replace('/[\s()-]/', '', inputText($value, 24, 'Nomor HP'));
    if (str_starts_with($value, '+62')) $value = '0' . substr($value, 3);
    elseif (str_starts_with($value, '62')) $value = '0' . substr($value, 2);
    requireThat(preg_match('/^08[0-9]{8,12}$/D', $value) === 1, 'Nomor HP Indonesia tidak valid.');
    return $value;
}
function timestamp(mixed $value): string {
    requireThat(is_string($value), 'Waktu tidak valid.');
    $value = str_replace('T',' ', $value);
    if (strlen($value) === 16) $value .= ':00';
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
    requireThat($parsed !== false && $parsed->format('Y-m-d H:i:s') === $value, 'Tanggal atau waktu tidak valid.');
    return $value;
}
function dateValue(mixed $value): string {
    requireThat(is_string($value) && strlen($value) === 10, 'Tanggal tidak valid.');
    timestamp($value . ' 00:00:00');
    return $value;
}
function plusSeconds(string $time, int $seconds): string {
    return date('Y-m-d H:i:s', strtotime($time) + $seconds);
}
function dpAmount(int $base): int { return intdiv($base * 30 + 50, 100); }
function daysFor(int $seconds): int { return intdiv($seconds + 86399, 86400); }
function penalty(string $returned, string $due): int {
    $seconds = max(0, strtotime($returned) - strtotime($due) - 900);
    return intdiv($seconds + 3599, 3600) * 25000;
}
function history(PDO $db, int $id, string $event, string $at, ?int $staff = null, ?string $note = null): void {
    insert($db, 'riwayat_pengajuan', ['pengajuan_id'=>$id,'petugas_id'=>$staff,'peristiwa'=>$event,'terjadi_pada'=>$at,'catatan'=>$note]);
}
function recordPayment(PDO $db, int $id, int $staff, string $type, int $amount, string $at, ?int $source = null): int {
    return insert($db,'pembayaran',['pengajuan_id'=>$id,'petugas_id'=>$staff,'jenis'=>$type,'jumlah'=>$amount,'dicatat_pada'=>$at,'pembayaran_asal_id'=>$source,'jenis_asal'=>$source ? 'DP' : null]);
}
