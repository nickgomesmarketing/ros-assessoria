<?php
// Recebe os leads do site (Diagnóstico NR e Contato) e guarda para o painel.
require __DIR__ . '/../painel/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function out(bool $ok, int $code = 200, string $msg = ''): void {
  http_response_code($code);
  echo json_encode(['ok' => $ok, 'msg' => $msg], JSON_UNESCAPED_UNICODE);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 405, 'Método não permitido.');
if (!same_origin()) out(false, 403, 'Envio não permitido.');
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) out(false, 415, 'Formato não suportado.');
$in = json_decode(file_get_contents('php://input', false, null, 0, 200000) ?: '', true);
if (!is_array($in)) out(false, 400, 'Dados inválidos.');
if (!empty($in['site'])) out(true); // campo-armadilha para robôs

$tipo = in_array($in['tipo'] ?? '', ['diagnostico', 'contato'], true) ? $in['tipo'] : '';
$r = [
  'tipo'     => $tipo,
  'nome'     => clean($in['nome'] ?? '', 120),
  'empresa'  => clean($in['empresa'] ?? '', 160),
  'email'    => clean($in['email'] ?? '', 160),
  'whatsapp' => clean($in['whatsapp'] ?? '', 40),
  'servico'  => clean($in['servico'] ?? '', 160),
  'mensagem' => clean($in['mensagem'] ?? '', 3000),
];
if (!$tipo) out(false, 400, 'Formulário desconhecido.');
if ($r['nome'] === '') out(false, 400, 'Informe seu nome.');
if ($r['email'] !== '' && !filter_var($r['email'], FILTER_VALIDATE_EMAIL)) out(false, 400, 'E-mail inválido.');
if ($tipo === 'diagnostico' && ($r['email'] === '' || strlen(preg_replace('/\D/', '', $r['whatsapp'])) < 10))
  out(false, 400, 'Informe e-mail e WhatsApp com DDD.');
if ($r['email'] === '' && $r['whatsapp'] === '') out(false, 400, 'Informe um e-mail ou WhatsApp.');
if (empty($in['consent'])) out(false, 400, 'É preciso autorizar o uso dos dados.');

if ($tipo === 'diagnostico' && is_array($in['diag'] ?? null)) {
  $d = $in['diag'];
  $r['diag'] = [
    'setor'  => clean($d['setor'] ?? '', 120),
    'func'   => (int)($d['func'] ?? 0),
    'grau'   => (int)($d['grau'] ?? 0),
    'pct'    => max(0, min(100, (int)($d['pct'] ?? 0))),
    'nivel'  => clean($d['nivel'] ?? '', 60),
    'cipa'   => clean($d['cipa'] ?? '', 80),
    'sesmt'  => clean($d['sesmt'] ?? '', 40),
    'pend'   => array_slice(array_map(fn($x) => clean($x, 160), (array)($d['pend'] ?? [])), 0, 30),
    'ativ'   => array_slice(array_map(fn($x) => clean($x, 120), (array)($d['ativ'] ?? [])), 0, 30),
  ];
}
$r['consentimento'] = date('c');

if (!rate_ok('lead', 10, 600)) out(false, 429, 'Muitos envios seguidos. Tente de novo em alguns minutos.');
if (!lead_add($r)) out(false, 500, 'Não conseguimos salvar agora.');
out(true);
