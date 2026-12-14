<?php
// Funções do painel administrativo.
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

sessao_iniciar();

function existe_usuario(): bool {
    return (int)db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() > 0;
}

function exigir_login(): array {
    if (empty($_SESSION['uid'])) {
        header('Location: login.php');
        exit;
    }
    // expira após 8 horas sem uso
    if (time() - (int)($_SESSION['ultimo'] ?? 0) > 8 * 3600) {
        session_unset();
        session_destroy();
        header('Location: login.php?expirou=1');
        exit;
    }
    $_SESSION['ultimo'] = time();
    $st = db()->prepare('SELECT id, usuario FROM usuarios WHERE id = ?');
    $st->execute([$_SESSION['uid']]);
    $u = $st->fetch();
    if (!$u) {
        session_unset();
        header('Location: login.php');
        exit;
    }
    return $u;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_campo(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verificar(): void {
    $t = (string)($_POST['csrf'] ?? '');
    if ($t === '' || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Sessão expirada. Volte e tente novamente.');
    }
}

function flash(?string $msg = null, string $tipo = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $tipo]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirecionar(string $url): void {
    header('Location: ' . $url);
    exit;
}

function admin_topo(string $titulo, string $ativo, array $u): void {
    $itens = [
        'estatisticas' => ['index.php', 'Estatísticas', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
        'projetos' => ['projetos.php', 'Portfólio', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
        'config' => ['configuracoes.php', 'Configurações', '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z"/>'],
        'conta' => ['conta.php', 'Minha conta', '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/>'],
    ];
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($titulo) ?> · Painel BV Tecnologias</title>
  <link rel="icon" href="../img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../<?= e(asset('admin/assets/admin.css')) ?>">
</head>
<body class="adm">
  <aside class="lateral" id="lateral">
    <a class="lateral__marca" href="index.php"><span class="tag">&lt;<b>bv</b>/&gt;</span> <span>painel</span></a>
    <nav>
<?php foreach ($itens as $k => [$href, $nome, $icone]): ?>
      <a href="<?= $href ?>" class="<?= $k === $ativo ? 'ativo' : '' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $icone ?></svg><?= e($nome) ?></a>
<?php endforeach; ?>
    </nav>
    <div class="lateral__rodape">
      <a href="../" target="_blank" rel="noopener" class="lateral__site">ver site ↗</a>
      <form method="post" action="logout.php"><?= csrf_campo() ?><button type="submit">sair <span class="mono">(<?= e($u['usuario']) ?>)</span></button></form>
    </div>
  </aside>
  <button class="lateral__abrir" aria-label="Abrir menu" onclick="document.getElementById('lateral').classList.toggle('aberta')"><span></span><span></span><span></span></button>
  <main class="adm__main">
<?php if ($f = flash()): ?>
    <div class="aviso aviso--<?= e($f[1]) ?>" role="status"><?= e($f[0]) ?></div>
<?php endif; ?>
<?php
}

function admin_rodape(array $scripts = []): void {
    ?>
  </main>
<?php foreach ($scripts as $s): ?>
  <script src="../<?= e(asset($s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
