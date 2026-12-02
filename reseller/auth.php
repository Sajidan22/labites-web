<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) { session_name('LABITES_RESELLER'); session_start(); }
require_once __DIR__ . '/../config/database.php';
if (!isset($_SESSION['reseller_csrf'])) $_SESSION['reseller_csrf']=bin2hex(random_bytes(32));
function reseller_e(?string $value): string { return htmlspecialchars($value??'',ENT_QUOTES,'UTF-8'); }
function reseller_money(float|int|string $value): string { return 'Rp '.number_format((float)$value,0,',','.'); }
function reseller_csrf(): string { return reseller_e((string)$_SESSION['reseller_csrf']); }
function require_reseller(): void { if(empty($_SESSION['reseller_id'])){header('Location: login.php');exit;} }
function verify_reseller_csrf(): void { if(!hash_equals((string)$_SESSION['reseller_csrf'],(string)($_POST['csrf_token']??''))){http_response_code(419);exit('Sesi formulir kedaluwarsa.');} }
