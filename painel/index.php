<?php
/*
 * Painel de leads da ROS Assessoria: rosassessoria.com.br/painel
 * - Primeiro acesso: cria usuário e senha com o código de uso único.
 * - Depois: login (com verificação em duas etapas opcional), lista de leads, busca,
 *   exportar planilha (CSV), apagar lead, trocar senha e ver a atividade recente.
 * Esqueceu a senha? Apague o arquivo ros-dados/acesso.json pelo Gerenciador de Arquivos
 * da Hostinger (pasta domains/rosassessoria.com.br) e peça um novo código de primeiro acesso.
 */
require __DIR__ . '/lib.php';

// Os cabeçalhos de segurança gerais (CSP, HSTS, X-Frame-Options etc.) vêm do .htaccess da raiz.
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
@ini_set('session.use_strict_mode', '1');
@ini_set('session.use_only_cookies', '1');
session_name($https ? '__Secure-ros_painel' : 'ros_painel');
session_set_cookie_params(['lifetime' => 0, 'path' => '/painel/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

const IDLE = 2 * 3600;     // sai sozinho após 2 horas sem uso
const ABSOLUTE = 12 * 3600; // e no máximo 12 horas depois do login
if (!empty($_SESSION['u']) && ((time() - ($_SESSION['t'] ?? 0)) > IDLE || (time() - ($_SESSION['t0'] ?? 0)) > ABSOLUTE)) { $_SESSION = []; session_regenerate_id(true); }
if (!empty($_SESSION['u'])) $_SESSION['t'] = time();
if (!empty($_SESSION['pre']) && time() - ($_SESSION['pre_t'] ?? 0) > 300) unset($_SESSION['pre'], $_SESSION['pre_t']);
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$auth = is_file(auth_file()) ? json_decode((string)file_get_contents(auth_file()), true) : null;
$msg = ''; $err = '';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$act = $_POST['acao'] ?? '';
$csrfOk = $post && same_origin() && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));

function go(string $q = ''): void { header('Location: ./' . $q, true, 303); exit; }
function login_as(string $u): void {
  session_regenerate_id(true);
  unset($_SESSION['pre'], $_SESSION['pre_t']);
  $_SESSION['u'] = $u; $_SESSION['t'] = $_SESSION['t0'] = time();
  $_SESSION['csrf'] = bin2hex(random_bytes(16));
  sec_log('login_ok', $u);
}

// ---------- primeiro acesso ----------
if (!$auth) {
  if ($post && $act === 'setup' && $csrfOk) {
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['codigo'] ?? '')));
    $code = implode('-', str_split($code, 4));
    $u = clean($_POST['usuario'] ?? '', 60);
    $p = (string)($_POST['senha'] ?? ''); $p2 = (string)($_POST['senha2'] ?? '');
    if (!rate_ok('setup', 8, 900)) $err = 'Muitas tentativas. Espere 15 minutos.';
    elseif (!password_verify($code, SETUP_HASH)) $err = 'Código de primeiro acesso incorreto.';
    elseif ($u === '') $err = 'Escolha um nome de usuário.';
    elseif ($pe = pw_problem($p, $u)) $err = $pe;
    elseif ($p !== $p2) $err = 'As duas senhas não são iguais.';
    else {
      if (!save_auth(['usuario' => $u, 'hash' => pw_hash($p), 'criado' => date('c')])) $err = 'Não consegui salvar o acesso no servidor.';
      else { sec_log('primeiro_acesso', $u); login_as($u); go('?ok=bemvindo'); }
    }
    if ($err) sec_log('primeiro_acesso_falha');
  }
  page_auth('setup', $err);
  exit;
}

// ---------- login / logout ----------
$lockMsg = 'Muitas tentativas. Espere alguns minutos e tente de novo.';
if ($post && $act === 'login' && $csrfOk) {
  $u = clean($_POST['usuario'] ?? '', 60); $p = (string)(substr((string)($_POST['senha'] ?? ''), 0, 512));
  // por IP: 8 tentativas a cada 15 min; somando todos os IPs: 30 por hora
  if (!rate_ok('login', 8, 900) || !rate_ok('login_todos', 30, 3600, false)) { $err = $lockMsg; sec_log('login_bloqueado'); }
  elseif (hash_equals(mb_strtolower($auth['usuario']), mb_strtolower($u)) && password_verify($p, $auth['hash'])) {
    if (pw_needs_rehash($auth['hash'])) { $auth['hash'] = pw_hash($p); save_auth($auth); }
    if (!empty($auth['totp'])) { session_regenerate_id(true); $_SESSION['pre'] = $auth['usuario']; $_SESSION['pre_t'] = time(); page_auth('totp', ''); exit; }
    login_as($auth['usuario']); go();
  }
  else { $err = 'Usuário ou senha incorretos.'; sec_log('login_falha', $u); }
}
if ($post && $act === 'codigo' && $csrfOk && !empty($_SESSION['pre']) && !empty($auth['totp'])) {
  if (!rate_ok('codigo', 8, 900) || !rate_ok('codigo_todos', 30, 3600, false)) { $err = $lockMsg; sec_log('codigo_bloqueado'); }
  elseif ($st = totp_check($auth['totp'], (string)($_POST['codigo'] ?? ''), (int)($auth['totp_last'] ?? 0))) {
    $auth['totp_last'] = $st; save_auth($auth); login_as($auth['usuario']); go();
  } else { $err = 'Código incorreto. Confira o código mais recente no aplicativo.'; sec_log('codigo_falha'); }
  if (!empty($_SESSION['pre'])) { page_auth('totp', $err); exit; }
}
if ($post && $act === 'sair' && $csrfOk) {
  sec_log('saiu', $_SESSION['u'] ?? '');
  $_SESSION = []; setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => '/painel/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
  session_destroy(); go();
}
if (empty($_SESSION['u'])) { page_auth('login', $err); exit; }

// ---------- ações logado ----------
if ($post && !$csrfOk) { $err = 'Sessão expirada. Tente de novo.'; }
elseif ($post && $act === 'apagar') { $id = (string)($_POST['id'] ?? ''); lead_delete($id); sec_log('lead_apagado', $id); go('?ok=apagado'); }
elseif ($post && $act === 'senha') {
  $p0 = (string)($_POST['atual'] ?? ''); $p = (string)($_POST['senha'] ?? ''); $p2 = (string)($_POST['senha2'] ?? '');
  if (!rate_ok('senha', 8, 900)) $err = $lockMsg;
  elseif (!password_verify($p0, $auth['hash'])) { $err = 'Senha atual incorreta.'; sec_log('troca_senha_falha'); }
  elseif ($pe = pw_problem($p, $auth['usuario'])) $err = $pe;
  elseif ($p !== $p2) $err = 'As duas senhas não são iguais.';
  else { $auth['hash'] = pw_hash($p); save_auth($auth); sec_log('senha_trocada'); go('?ok=senha'); }
}
elseif ($post && $act === 'mfa_ativar') {
  $sec = (string)($_SESSION['mfa_novo'] ?? '');
  if (!rate_ok('mfa', 8, 900)) $err = $lockMsg;
  elseif ($sec === '') $err = 'Comece de novo: abra “Verificação em duas etapas”.';
  elseif (!password_verify((string)($_POST['atual'] ?? ''), $auth['hash'])) $err = 'Senha atual incorreta.';
  elseif (!($st = totp_check($sec, (string)($_POST['codigo'] ?? '')))) $err = 'Código incorreto. Confira se o aplicativo leu o QR Code e digite o código que aparece agora.';
  else { $auth['totp'] = $sec; $auth['totp_last'] = $st; save_auth($auth); unset($_SESSION['mfa_novo']); sec_log('2fa_ativada'); go('?ok=mfa_on'); }
}
elseif ($post && $act === 'mfa_desativar') {
  if (!rate_ok('mfa', 8, 900)) $err = $lockMsg;
  elseif (!password_verify((string)($_POST['atual'] ?? ''), $auth['hash'])) $err = 'Senha atual incorreta.';
  elseif (empty($auth['totp']) || !totp_check($auth['totp'], (string)($_POST['codigo'] ?? ''), (int)($auth['totp_last'] ?? 0))) $err = 'Código do aplicativo incorreto.';
  else { unset($auth['totp'], $auth['totp_last']); save_auth($auth); sec_log('2fa_desativada'); go('?ok=mfa_off'); }
}
elseif ($post && $act === 'csv') {
  sec_log('planilha_exportada');
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="leads-ros-' . date('Y-m-d') . '.csv"');
  $o = fopen('php://output', 'w');
  fwrite($o, "\xEF\xBB\xBF");
  $safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : $v; // evita fórmulas no Excel
  fputcsv($o, ['Data', 'Origem', 'Nome', 'Empresa', 'E-mail', 'WhatsApp', 'Conformidade %', 'Nível', 'Setor', 'Funcionários', 'Grau de risco', 'Pendências', 'Serviço', 'Mensagem'], ';');
  foreach (leads_all() as $r) {
    $d = $r['diag'] ?? [];
    fputcsv($o, array_map($safe, [date('d/m/Y H:i', strtotime($r['quando'])), $r['tipo'] === 'diagnostico' ? 'Diagnóstico NR' : 'Contato',
      $r['nome'] ?? '', $r['empresa'] ?? '', $r['email'] ?? '', $r['whatsapp'] ?? '', $d['pct'] ?? '', $d['nivel'] ?? '', $d['setor'] ?? '',
      $d['func'] ?? '', $d['grau'] ?? '', implode(', ', $d['pend'] ?? []), $r['servico'] ?? '', $r['mensagem'] ?? '']), ';');
  }
  exit;
}

$okMsg = $post ? '' : ['bemvindo' => 'Acesso criado! Guarde seu usuário e senha. Recomendamos ativar a verificação em duas etapas, no fim desta página.', 'apagado' => 'Lead apagado.', 'senha' => 'Senha alterada.',
  'mfa_on' => 'Verificação em duas etapas ativada. A partir de agora o painel pede o código do aplicativo depois da senha.', 'mfa_off' => 'Verificação em duas etapas desativada.'][$_GET['ok'] ?? ''] ?? '';
if (empty($auth['totp']) && empty($_SESSION['mfa_novo'])) $_SESSION['mfa_novo'] = b32_encode(random_bytes(20));
$mfaUri = empty($auth['totp']) ? 'otpauth://totp/' . rawurlencode('ROS Painel:' . $auth['usuario']) . '?secret=' . $_SESSION['mfa_novo'] . '&issuer=' . rawurlencode('ROS Painel') : '';
$events = sec_log_recent(15);
$evName = ['login_ok' => 'Entrou no painel', 'login_falha' => 'Senha errada', 'login_bloqueado' => 'Login bloqueado por excesso de tentativas', 'codigo_falha' => 'Código de duas etapas errado',
  'codigo_bloqueado' => 'Código bloqueado por excesso de tentativas', 'saiu' => 'Saiu do painel', 'primeiro_acesso' => 'Primeiro acesso criado', 'primeiro_acesso_falha' => 'Primeiro acesso recusado',
  'senha_trocada' => 'Senha trocada', 'troca_senha_falha' => 'Tentativa de troca de senha recusada', 'lead_apagado' => 'Lead apagado', 'planilha_exportada' => 'Planilha exportada',
  '2fa_ativada' => 'Verificação em duas etapas ativada', '2fa_desativada' => 'Verificação em duas etapas desativada'];
$all = leads_all();
$q = clean($_GET['q'] ?? '', 80);
$tipo = in_array($_GET['tipo'] ?? '', ['diagnostico', 'contato'], true) ? $_GET['tipo'] : '';
$list = array_values(array_filter($all, function ($r) use ($q, $tipo) {
  if ($tipo && $r['tipo'] !== $tipo) return false;
  if ($q === '') return true;
  $hay = mb_strtolower(implode(' ', [$r['nome'] ?? '', $r['empresa'] ?? '', $r['email'] ?? '', $r['whatsapp'] ?? '', $r['diag']['setor'] ?? '']));
  return str_contains($hay, mb_strtolower($q));
}));
$sem = count(array_filter($all, fn($r) => strtotime($r['quando']) > time() - 7 * 86400));
$nDiag = count(array_filter($all, fn($r) => $r['tipo'] === 'diagnostico'));

function wa_link(string $w, string $nome): string {
  $n = preg_replace('/\D/', '', $w);
  if ($n === '') return '';
  if (strlen($n) <= 11) $n = '55' . $n;
  $t = 'Olá, ' . explode(' ', trim($nome))[0] . '! Aqui é o Roberto, da ROS Assessoria. Vi o seu diagnóstico de conformidade NR no nosso site e queria conversar sobre as pendências.';
  return 'https://wa.me/' . $n . '?text=' . rawurlencode($t);
}

head('Leads');
?>
<header class="top"><div class="wrap top-in">
  <div class="brand"><span class="mark">ROS</span><span>Painel de leads</span></div>
  <form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button class="btn ghost sm" name="acao" value="sair">Sair</button></form>
</div></header>
<main class="wrap">
  <?php if ($okMsg): ?><p class="note ok"><?= h($okMsg) ?></p><?php endif; ?>
  <?php if ($err): ?><p class="note bad"><?= h($err) ?></p><?php endif; ?>
  <section class="stats">
    <div><small>Total de leads</small><b><?= count($all) ?></b></div>
    <div><small>Últimos 7 dias</small><b><?= $sem ?></b></div>
    <div><small>Pelo diagnóstico</small><b><?= $nDiag ?></b></div>
    <div><small>Pelo contato</small><b><?= count($all) - $nDiag ?></b></div>
  </section>
  <section class="tools">
    <form method="get" class="search">
      <input name="q" value="<?= h($q) ?>" placeholder="Buscar por nome, empresa, e-mail…" aria-label="Buscar">
      <select name="tipo" aria-label="Origem"><option value="">Todas as origens</option><option value="diagnostico" <?= $tipo === 'diagnostico' ? 'selected' : '' ?>>Diagnóstico NR</option><option value="contato" <?= $tipo === 'contato' ? 'selected' : '' ?>>Contato</option></select>
      <button class="btn sm">Filtrar</button>
    </form>
    <form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button class="btn ghost sm" name="acao" value="csv">Exportar planilha</button></form>
  </section>

  <?php if (!$list): ?>
    <div class="empty"><b><?= $all ? 'Nenhum lead encontrado nessa busca.' : 'Ainda não chegou nenhum lead.' ?></b><span>Os leads aparecem aqui quando alguém baixa o relatório do Diagnóstico NR ou envia o formulário de contato do site.</span></div>
  <?php endif; ?>

  <div class="leads">
  <?php foreach ($list as $r): $d = $r['diag'] ?? null; $pct = $d['pct'] ?? null;
    $cls = $pct === null ? '' : ($pct >= 80 ? 'ok' : ($pct >= 50 ? 'warn' : 'bad')); $wa = wa_link($r['whatsapp'] ?? '', $r['nome'] ?? ''); ?>
    <article class="lead">
      <div class="lead-h">
        <div>
          <span class="tag <?= $r['tipo'] === 'diagnostico' ? 'diag' : '' ?>"><?= $r['tipo'] === 'diagnostico' ? 'Diagnóstico NR' : 'Contato' ?></span>
          <h2><?= h($r['nome']) ?></h2>
          <?php if (!empty($r['empresa'])): ?><p class="emp"><?= h($r['empresa']) ?></p><?php endif; ?>
        </div>
        <?php if ($pct !== null): ?><div class="score <?= $cls ?>"><b><?= (int)$pct ?>%</b><small><?= h($d['nivel'] ?? '') ?></small></div><?php endif; ?>
      </div>
      <p class="when"><?= date('d/m/Y', strtotime($r['quando'])) ?> às <?= date('H:i', strtotime($r['quando'])) ?></p>
      <div class="contact">
        <?php if ($wa): ?><a class="btn sm wa" href="<?= h($wa) ?>" target="_blank" rel="noopener">WhatsApp <?= h($r['whatsapp']) ?></a><?php endif; ?>
        <?php if (!empty($r['email'])): ?><a class="btn ghost sm" href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a><?php endif; ?>
      </div>
      <?php if ($d): ?>
        <dl class="facts">
          <div><dt>Setor</dt><dd><?= h($d['setor']) ?></dd></div>
          <div><dt>Funcionários</dt><dd><?= (int)$d['func'] ?></dd></div>
          <div><dt>Grau de risco</dt><dd><?= (int)$d['grau'] ?> de 4</dd></div>
          <div><dt>CIPA</dt><dd><?= h($d['cipa']) ?></dd></div>
          <div><dt>SESMT</dt><dd><?= h($d['sesmt']) ?></dd></div>
        </dl>
        <?php if (!empty($d['pend'])): ?><p class="pend"><b>Pendências:</b> <?= h(implode(' · ', $d['pend'])) ?></p><?php endif; ?>
        <?php if (!empty($d['ativ'])): ?><p class="muted">Atividades: <?= h(implode(', ', $d['ativ'])) ?></p><?php endif; ?>
      <?php endif; ?>
      <?php if (!empty($r['servico'])): ?><p class="pend"><b>Serviço:</b> <?= h($r['servico']) ?></p><?php endif; ?>
      <?php if (!empty($r['mensagem'])): ?><p class="msg"><?= nl2br(h($r['mensagem'])) ?></p><?php endif; ?>
      <form method="post" class="del" data-confirm="Apagar este lead? Não dá para desfazer.">
        <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= h($r['id']) ?>">
        <button class="linkbtn" name="acao" value="apagar">Apagar lead</button>
      </form>
    </article>
  <?php endforeach; ?>
  </div>

  <details class="pw">
    <summary>Trocar senha</summary>
    <form method="post" class="stack">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <label>Senha atual<input type="password" name="atual" autocomplete="current-password" required></label>
      <label>Nova senha (mínimo <?= PW_MIN ?> caracteres; uma frase é mais fácil de lembrar)<input type="password" name="senha" autocomplete="new-password" minlength="<?= PW_MIN ?>" maxlength="<?= PW_MAX ?>" required></label>
      <label>Repita a nova senha<input type="password" name="senha2" autocomplete="new-password" minlength="<?= PW_MIN ?>" maxlength="<?= PW_MAX ?>" required></label>
      <button class="btn sm" name="acao" value="senha">Salvar nova senha</button>
    </form>
  </details>

  <details class="pw" id="mfa" <?= ($act === 'mfa_ativar' || $act === 'mfa_desativar') && $err ? 'open' : '' ?>>
    <summary>Verificação em duas etapas: <?= empty($auth['totp']) ? '<b class="off">desligada</b>' : '<b class="on">ligada</b>' ?></summary>
    <?php if (empty($auth['totp'])): ?>
    <form method="post" class="stack">
      <p class="muted">Protege o painel mesmo se alguém descobrir a senha. 1) Instale no celular o Google Authenticator ou o Microsoft Authenticator. 2) No aplicativo, toque em “+” e leia este QR Code. 3) Digite abaixo o código de 6 números que aparecer.</p>
      <div class="qr" data-qr="<?= h($mfaUri) ?>" aria-label="QR Code para o aplicativo autenticador"></div>
      <p class="muted">Sem câmera? Digite esta chave no aplicativo: <code><?= h(trim(chunk_split($_SESSION['mfa_novo'], 4, ' '))) ?></code></p>
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <label>Código de 6 números do aplicativo<input name="codigo" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" required></label>
      <label>Senha atual<input type="password" name="atual" autocomplete="current-password" required></label>
      <button class="btn sm" name="acao" value="mfa_ativar">Ativar</button>
    </form>
    <?php else: ?>
    <form method="post" class="stack">
      <p class="muted">Para desligar, confirme a senha e um código do aplicativo. Perdeu o celular? Siga o mesmo caminho de “esqueci a senha”: apague o arquivo de acesso no servidor e crie um novo primeiro acesso.</p>
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <label>Código de 6 números do aplicativo<input name="codigo" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" required></label>
      <label>Senha atual<input type="password" name="atual" autocomplete="current-password" required></label>
      <button class="btn ghost sm" name="acao" value="mfa_desativar">Desativar</button>
    </form>
    <?php endif; ?>
  </details>

  <details class="pw">
    <summary>Atividade recente do painel</summary>
    <?php if (!$events): ?><p class="muted">Nada registrado ainda.</p><?php else: ?>
    <p class="muted">Se aparecer um acesso que não foi você, troque a senha e ative a verificação em duas etapas.</p>
    <table class="log"><thead><tr><th>Quando</th><th>O quê</th><th>IP</th></tr></thead><tbody>
    <?php foreach ($events as $e): ?><tr><td><?= h(date('d/m/Y H:i', strtotime($e['quando']))) ?></td><td><?= h($evName[$e['evento']] ?? $e['evento']) ?></td><td><?= h($e['ip']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
  </details>
</main>
<?php
foot();

// ---------- telas de acesso ----------
function page_auth(string $mode, string $err): void {
  head($mode === 'setup' ? 'Primeiro acesso' : 'Entrar'); ?>
  <main class="auth">
    <form method="post" class="card stack">
      <div class="brand"><span class="mark">ROS</span><span>Painel de leads</span></div>
      <h1><?= ['setup' => 'Primeiro acesso', 'totp' => 'Verificação em duas etapas'][$mode] ?? 'Entrar' ?></h1>
      <?php if ($mode === 'setup'): ?><p class="muted">Digite o código de primeiro acesso e crie o seu usuário e senha. O código só funciona uma vez.</p><?php endif; ?>
      <?php if ($mode === 'totp'): ?><p class="muted">Abra o aplicativo autenticador no celular e digite o código de 6 números da ROS Painel.</p><?php endif; ?>
      <?php if ($err): ?><p class="note bad"><?= h($err) ?></p><?php endif; ?>
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <?php if ($mode === 'setup'): ?>
        <label>Código de primeiro acesso<input name="codigo" autocomplete="off" required placeholder="XXXX-XXXX-XXXX-XXXX"></label>
        <label>Usuário<input name="usuario" autocomplete="username" required value="roberto"></label>
        <label>Senha (mínimo <?= PW_MIN ?> caracteres; uma frase com 3 ou 4 palavras é fácil de lembrar)<input type="password" name="senha" autocomplete="new-password" minlength="<?= PW_MIN ?>" maxlength="<?= PW_MAX ?>" required></label>
        <label>Repita a senha<input type="password" name="senha2" autocomplete="new-password" minlength="<?= PW_MIN ?>" maxlength="<?= PW_MAX ?>" required></label>
        <button class="btn" name="acao" value="setup">Criar acesso</button>
      <?php elseif ($mode === 'totp'): ?>
        <label>Código do aplicativo<input name="codigo" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" required autofocus></label>
        <button class="btn" name="acao" value="codigo">Confirmar</button>
      <?php else: ?>
        <label>Usuário<input name="usuario" autocomplete="username" required autofocus></label>
        <label>Senha<input type="password" name="senha" autocomplete="current-password" required></label>
        <button class="btn" name="acao" value="login">Entrar</button>
      <?php endif; ?>
    </form>
  </main>
  <?php foot();
}

function head(string $title): void { ?><!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title><?= h($title) ?> · ROS Assessoria</title>
<link rel="icon" href="../img/favicon.png">
<style>
:root{--brand:#063D22;--leaf:#77BB33;--bg:#F4F7F3;--surface:#fff;--fg:#14251A;--muted:#5D6E63;--line:#DCE5DD;--ok:#2E8C46;--warn:#B7791F;--bad:#C0392B}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.wrap{max-width:1100px;margin:0 auto;padding:0 16px}
.top{background:var(--brand);color:#fff}.top-in{display:flex;justify-content:space-between;align-items:center;height:60px}
.brand{display:flex;gap:10px;align-items:center;font-weight:700}.mark{background:var(--leaf);color:var(--brand);padding:4px 8px;border-radius:6px;font-weight:800;letter-spacing:.06em}
main.wrap{padding-top:22px;padding-bottom:40px;display:grid;gap:18px}
.btn{display:inline-flex;align-items:center;gap:6px;border:0;border-radius:999px;padding:11px 18px;background:var(--brand);color:#fff;font:700 14px/1 inherit;cursor:pointer;text-decoration:none}
.btn.sm{padding:9px 14px;font-size:13.5px}.btn.ghost{background:transparent;color:inherit;border:1.5px solid currentColor}.top .btn.ghost{color:#fff}
.btn.wa{background:var(--leaf);color:#0B2414}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.stats div{background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:14px}
.stats small{color:var(--muted);font-size:12.5px}.stats b{display:block;font-size:26px}
@media(max-width:640px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
.tools{display:flex;gap:10px;flex-wrap:wrap;justify-content:space-between}
.search{display:flex;gap:8px;flex-wrap:wrap;flex:1}
input,select{font:inherit;padding:10px 12px;border:1.5px solid var(--line);border-radius:10px;background:#fff;color:inherit;min-width:0}
.search input{flex:1 1 220px}
.leads{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px}
@media(max-width:400px){.leads{grid-template-columns:minmax(0,1fr)}}
.lead{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:18px;display:grid;gap:10px;align-content:start;min-width:0}
.lead-h{display:flex;justify-content:space-between;gap:12px}.lead h2{margin:6px 0 0;font-size:18px;line-height:1.25}
.emp{margin:2px 0 0;color:var(--muted)}.when{margin:0;color:var(--muted);font-size:13px}
.tag{font:700 11px/1 inherit;text-transform:uppercase;letter-spacing:.06em;padding:5px 8px;border-radius:999px;background:#EEF1EE;color:var(--muted)}
.tag.diag{background:#E7F3DA;color:#3D6B12}
.score{text-align:right;flex-shrink:0}.score b{font-size:24px;display:block}.score small{color:var(--muted);font-size:12px}
.score.ok b{color:var(--ok)}.score.warn b{color:var(--warn)}.score.bad b{color:var(--bad)}
.contact{display:flex;gap:8px;flex-wrap:wrap}.contact .btn{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.facts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:4px 0 0}
.facts div{background:var(--bg);border-radius:10px;padding:8px 10px}.facts dt{font-size:12px;color:var(--muted)}.facts dd{margin:0;font-weight:600;font-size:14px}
.pend,.msg,.muted{margin:0;font-size:14px}.muted{color:var(--muted)}.msg{background:var(--bg);border-radius:10px;padding:10px;white-space:normal}
.del{justify-self:end}.linkbtn{background:none;border:0;color:var(--bad);cursor:pointer;font:600 13px inherit;padding:4px}
.empty{background:var(--surface);border:1px dashed var(--line);border-radius:16px;padding:28px;display:grid;gap:6px;text-align:center;color:var(--muted)}.empty b{color:var(--fg)}
.note{margin:0;padding:12px 14px;border-radius:12px;font-weight:600}.note.ok{background:#E7F3DA;color:#2F5A0C}.note.bad{background:#FBE7E4;color:#9A2A1F}
.pw summary{cursor:pointer;color:var(--muted)}.pw form{max-width:380px;margin-top:12px}
.stack{display:grid;gap:14px}.stack label{display:grid;gap:6px;font-weight:600;font-size:14px}
.auth{min-height:100vh;display:grid;place-items:center;padding:24px 16px}
.card{background:var(--surface);border:1px solid var(--line);border-radius:18px;padding:28px;width:100%;max-width:400px;box-shadow:0 24px 50px -30px rgba(6,61,34,.4)}
.card h1{margin:4px 0 0;font-size:22px}.card .brand{color:var(--brand)}
.off{color:var(--bad)}.on{color:var(--ok)}.qr svg{width:180px;height:180px;background:#fff;padding:8px;border-radius:10px;border:1px solid var(--line)}
code{font:600 14px/1.4 ui-monospace,Menlo,monospace;background:#fff;padding:2px 6px;border-radius:6px;word-break:break-all}
.log{width:100%;border-collapse:collapse;font-size:13.5px;margin-top:10px;background:var(--surface);border-radius:10px;overflow:hidden}
.log th,.log td{text-align:left;padding:8px 10px;border-top:1px solid var(--line)}.log th{color:var(--muted);font-weight:600;border-top:0}
@media(max-width:560px){.log td:last-child,.log th:last-child{display:none}}
</style></head><body>
<?php }
function foot(): void { echo '<script src="qrcode.js"></script><script src="painel.js"></script></body></html>'; }
