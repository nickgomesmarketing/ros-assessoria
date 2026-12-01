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
  return file_put_contents(leads_file(), json_encode($r, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX) !== false;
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

// Limite simples por IP: no máximo $max eventos de $key a cada $win segundos.
function rate_ok(string $key, int $max, int $win): bool {
  $f = sys_get_temp_dir() . '/ros_' . $key . '_' . md5($_SERVER['REMOTE_ADDR'] ?? '0');
  $now = time();
  $hits = array_filter(array_map('intval', @file($f, FILE_IGNORE_NEW_LINES) ?: []), fn($t) => $t > $now - $win);
  if (count($hits) >= $max) return false;
  $hits[] = $now;
  @file_put_contents($f, implode("\n", $hits));
  return true;
}

function clean($v, int $max = 300): string {
  $v = is_scalar($v) ? (string)$v : '';
  $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
  return trim(mb_substr($v, 0, $max, 'UTF-8'));
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
