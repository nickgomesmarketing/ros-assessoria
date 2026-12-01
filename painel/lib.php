<?php
/*
 * Funções comuns do painel de leads e da API.
 * Os dados ficam FORA da pasta pública (domains/rosassessoria.com.br/ros-dados/).
 * Se o servidor não deixar gravar lá, usa painel/dados/ protegida por .htaccess.
 */
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'lib.php') { http_response_code(404); exit; }

// Código de uso único para criar o primeiro acesso (guardado só como hash).
const SETUP_HASH = '$2y$10$kXqMXWLUPx4lB77EEXn/X.IVCGlcE6GMQOnbY.RGD092ple.A5Df2';

date_default_timezone_set('America/Sao_Paulo');

// Produção: nunca mostrar erros técnicos ao visitante (vão só para o log do servidor).
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');
if (function_exists('header_remove')) header_remove('X-Powered-By');

function data_dir(): string {
  static $dir = null;
  if ($dir !== null) return $dir;
  $out = dirname(__DIR__, 2) . '/ros-dados';
  if ((is_dir($out) || @mkdir($out, 0700, true)) && is_writable($out)) return $dir = $out;
  $in = __DIR__ . '/dados';
  if (!is_dir($in)) @mkdir($in, 0700, true);
  if (!is_file("$in/.htaccess")) @file_put_contents("$in/.htaccess", "Require all denied\nDeny from all\n");
  return $dir = $in;
}

function leads_file(): string { return data_dir() . '/leads.jsonl'; }
function auth_file(): string { return data_dir() . '/acesso.json'; }

function leads_all(): array {
  $f = leads_file();
  if (!is_file($f)) return [];
  $out = [];
  foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
    $r = json_decode($l, true);
    if (is_array($r) && !empty($r['id'])) $out[] = $r;
  }
  return array_reverse($out); // mais novos primeiro
}

function lead_add(array $r): bool {
  $r['id'] = bin2hex(random_bytes(8));
  $r['quando'] = date('c');
  $ok = file_put_contents(leads_file(), json_encode($r, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX) !== false;
  @chmod(leads_file(), 0600);
  return $ok;
}

function lead_delete(string $id): void {
  $f = leads_file();
  $h = @fopen($f, 'c+');
  if (!$h) return;
  flock($h, LOCK_EX);
  $keep = '';
  while (($l = fgets($h)) !== false) {
    $r = json_decode($l, true);
    if (!is_array($r) || ($r['id'] ?? '') !== $id) $keep .= $l;
  }
  ftruncate($h, 0); rewind($h); fwrite($h, $keep); fflush($h);
  flock($h, LOCK_UN); fclose($h);
}

function client_ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? ''); }

// Limite de tentativas: no máximo $max eventos de $key a cada $win segundos,
// por IP ($perIp = true) ou somando todos os IPs ($perIp = false).
function rate_ok(string $key, int $max, int $win, bool $perIp = true): bool {
  $dir = data_dir() . '/limites';
  if (!is_dir($dir)) @mkdir($dir, 0700, true);
  $f = $dir . '/' . $key . '_' . ($perIp ? hash('sha256', client_ip()) : 'todos');
  $now = time();
  $h = @fopen($f, 'c+');
  if (!$h) return true;
  flock($h, LOCK_EX);
  $hits = array_filter(array_map('intval', explode("\n", (string)stream_get_contents($h))), fn($t) => $t > $now - $win);
  $ok = count($hits) < $max;
  if ($ok) $hits[] = $now;
  ftruncate($h, 0); rewind($h); fwrite($h, implode("\n", $hits)); flock($h, LOCK_UN); fclose($h);
  return $ok;
}

// Só aceita POST vindo do próprio site (bloqueia envios forjados a partir de outros domínios).
function same_origin(): bool {
  $o = $_SERVER['HTTP_ORIGIN'] ?? '';
  if ($o === '' || $o === 'null') return $o === '';
  return strcasecmp((string)parse_url($o, PHP_URL_HOST), (string)preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')) === 0;
}

// ---------- registro de segurança (sem senhas, códigos ou dados dos leads) ----------
function sec_log(string $evento, string $detalhe = ''): void {
  $f = data_dir() . '/seguranca.log';
  $l = json_encode(['quando' => date('c'), 'evento' => $evento, 'detalhe' => clean($detalhe, 120), 'ip' => client_ip(),
    'navegador' => clean($_SERVER['HTTP_USER_AGENT'] ?? '', 160)], JSON_UNESCAPED_UNICODE) . "\n";
  @file_put_contents($f, $l, FILE_APPEND | LOCK_EX);
  @chmod($f, 0600);
  if (random_int(1, 50) === 1) sec_log_prune();
}
// Guarda 12 meses (o Marco Civil pede no mínimo 6 meses de registros de acesso).
function sec_log_prune(): void {
  $f = data_dir() . '/seguranca.log';
  $h = @fopen($f, 'c+'); if (!$h) return;
  flock($h, LOCK_EX); $keep = ''; $lim = time() - 365 * 86400;
  while (($l = fgets($h)) !== false) { $r = json_decode($l, true); if (is_array($r) && strtotime($r['quando'] ?? '') > $lim) $keep .= $l; }
  ftruncate($h, 0); rewind($h); fwrite($h, $keep); flock($h, LOCK_UN); fclose($h);
}
function sec_log_recent(int $n = 15): array {
  $f = data_dir() . '/seguranca.log';
  if (!is_file($f)) return [];
  $ls = array_slice(file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -$n);
  return array_reverse(array_values(array_filter(array_map(fn($l) => json_decode($l, true), $ls), 'is_array')));
}

// ---------- senhas ----------
const PW_MIN = 15; // NIST SP 800-63B rev. 4: 15 caracteres quando a senha é o único fator
const PW_MAX = 64;
function pw_problem(string $p, string $usuario = ''): string {
  $n = mb_strlen($p);
  if ($n < PW_MIN) return 'A senha precisa ter pelo menos ' . PW_MIN . ' caracteres. Dica: use uma frase com 3 ou 4 palavras.';
  if ($n > PW_MAX) return 'A senha pode ter no máximo ' . PW_MAX . ' caracteres.';
  $low = mb_strtolower($p);
  $plain = preg_replace('/[^a-z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $low) ?: $low);
  if (count(array_unique(mb_str_split($low))) < 5) return 'Essa senha é repetitiva demais. Escolha outra.';
  foreach (['rosassessoria', 'assessoria', 'roberto', 'senha', 'password', 'qwerty', 'abcdef', '123456', '654321', 'segurancadotrabalho', 'admin', 'painel'] as $w)
    if (str_contains($plain, $w) && mb_strlen($plain) - strlen($w) < 8) return 'Essa senha é fácil de adivinhar. Escolha outra, de preferência uma frase.';
  if ($usuario !== '' && str_contains($low, mb_strtolower($usuario)) && $n - mb_strlen($usuario) < 8) return 'A senha não pode ser parecida com o usuário.';
  return '';
}
function pw_hash(string $p): string {
  return defined('PASSWORD_ARGON2ID') ? password_hash($p, PASSWORD_ARGON2ID) : password_hash($p, PASSWORD_BCRYPT, ['cost' => 12]);
}
function pw_needs_rehash(string $h): bool {
  return defined('PASSWORD_ARGON2ID') ? password_needs_rehash($h, PASSWORD_ARGON2ID) : password_needs_rehash($h, PASSWORD_BCRYPT, ['cost' => 12]);
}
function save_auth(array $a): bool {
  $ok = file_put_contents(auth_file(), json_encode($a), LOCK_EX) !== false;
  @chmod(auth_file(), 0600);
  return $ok;
}

// ---------- verificação em duas etapas (TOTP, RFC 6238: Google Authenticator, Microsoft Authenticator etc.) ----------
function b32_encode(string $bin): string {
  $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $out = '';
  foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
  foreach (str_split($bits, 5) as $ch) $out .= $a[bindec(str_pad($ch, 5, '0'))];
  return $out;
}
function b32_decode(string $s): string {
  $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; $out = '';
  foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s))) as $c) $bits .= str_pad(decbin(strpos($a, $c)), 5, '0', STR_PAD_LEFT);
  foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $out .= chr(bindec($b));
  return $out;
}
function totp_at(string $secret, int $step): string {
  $h = hash_hmac('sha1', pack('J', $step), b32_decode($secret), true);
  $o = ord($h[19]) & 0xf;
  $v = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
  return str_pad((string)($v % 1000000), 6, '0', STR_PAD_LEFT);
}
// Aceita o código atual e o vizinho (relógio do celular adiantado ou atrasado). Não aceita o mesmo código duas vezes.
function totp_check(string $secret, string $code, int $lastStep = 0): int {
  $code = preg_replace('/\D/', '', $code);
  if (strlen($code) !== 6) return 0;
  $now = intdiv(time(), 30);
  foreach ([0, -1, 1] as $d) { $s = $now + $d; if ($s > $lastStep && hash_equals(totp_at($secret, $s), $code)) return $s; }
  return 0;
}

function clean($v, int $max = 300): string {
  $v = is_scalar($v) ? (string)$v : '';
  $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
  return trim(mb_substr($v, 0, $max, 'UTF-8'));
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
