<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';

if (!empty($_SESSION['uid'])) redirecionar('index.php');

$primeiroAcesso = !existe_usuario();
$erro = '';
$ip = bv_ip();

function bloqueado(string $ip): bool {
    $st = db()->prepare('SELECT COUNT(*) FROM tentativas_login WHERE ip = ? AND ts > ?');
    $st->execute([$ip, time() - 900]);
    return (int)$st->fetchColumn() >= 5;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verificar();
    $usuario = trim((string)($_POST['usuario'] ?? ''));
    $senha = (string)($_POST['senha'] ?? '');

    if ($primeiroAcesso) {
        $confirma = (string)($_POST['confirma'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $usuario)) $erro = 'Usuário deve ter de 3 a 40 letras, números, ponto, traço ou sublinhado.';
        elseif (mb_strlen($senha) < 8) $erro = 'A senha precisa ter pelo menos 8 caracteres.';
        elseif ($senha !== $confirma) $erro = 'As senhas não conferem.';
        elseif (existe_usuario()) $erro = 'A conta de administrador já foi criada.';
        else {
            db()->prepare('INSERT INTO usuarios (usuario, senha, criado_em) VALUES (?, ?, ?)')
                ->execute([$usuario, password_hash($senha, PASSWORD_DEFAULT), time()]);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)db()->lastInsertId();
            $_SESSION['ultimo'] = time();
            flash('Conta criada. Bem-vindo ao painel!');
            redirecionar('index.php');
        }
    } else {
        if (bloqueado($ip)) {
            $erro = 'Muitas tentativas. Aguarde 15 minutos e tente de novo.';
        } else {
            $st = db()->prepare('SELECT id, senha FROM usuarios WHERE usuario = ?');
            $st->execute([$usuario]);
            $u = $st->fetch();
            if ($u && password_verify($senha, $u['senha'])) {
                if (password_needs_rehash($u['senha'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE usuarios SET senha = ? WHERE id = ?')->execute([password_hash($senha, PASSWORD_DEFAULT), $u['id']]);
                }
                db()->prepare('DELETE FROM tentativas_login WHERE ip = ?')->execute([$ip]);
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)$u['id'];
                $_SESSION['ultimo'] = time();
                redirecionar('index.php');
            }
            db()->prepare('INSERT INTO tentativas_login (ip, ts) VALUES (?, ?)')->execute([$ip, time()]);
            usleep(400000);
            $erro = 'Usuário ou senha incorretos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $primeiroAcesso ? 'Criar conta' : 'Entrar' ?> · Painel BV Tecnologias</title>
  <link rel="icon" href="../img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../<?= e(asset('admin/assets/admin.css')) ?>">
</head>
<body class="adm adm--login">
  <main class="login">
    <a class="login__marca" href="../"><span class="tag">&lt;<b>bv</b>/&gt;</span> tecnologias</a>
    <form class="janela login__form" method="post" autocomplete="on">
      <div class="janela__barra"><i></i><i></i><i></i><span class="mono"><?= $primeiroAcesso ? 'setup.sh' : 'auth.sh' ?></span></div>
      <div class="janela__corpo">
        <p class="mono login__prompt"><span class="verde">➜</span> <?= $primeiroAcesso ? 'bv admin --criar-conta' : 'bv admin --login' ?></p>
<?php if ($primeiroAcesso): ?>
        <h1>Criar conta de administrador</h1>
        <p class="suave">Primeiro acesso ao painel. Defina o usuário e a senha que você vai usar para entrar.</p>
<?php else: ?>
        <h1>Entrar no painel</h1>
<?php endif; ?>
<?php if (isset($_GET['expirou'])): ?><div class="aviso aviso--info">Sua sessão expirou. Entre novamente.</div><?php endif; ?>
<?php if ($erro): ?><div class="aviso aviso--erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
        <?= csrf_campo() ?>
        <label class="campo"><span>usuário</span>
          <input name="usuario" required autocomplete="username" value="<?= e($_POST['usuario'] ?? '') ?>" autofocus></label>
        <label class="campo"><span>senha</span>
          <input name="senha" type="password" required autocomplete="<?= $primeiroAcesso ? 'new-password' : 'current-password' ?>" <?= $primeiroAcesso ? 'minlength="8"' : '' ?>></label>
<?php if ($primeiroAcesso): ?>
        <label class="campo"><span>confirmar senha</span>
          <input name="confirma" type="password" required autocomplete="new-password" minlength="8"></label>
<?php endif; ?>
        <button class="btn btn--largo" type="submit"><?= $primeiroAcesso ? 'Criar conta e entrar' : 'Entrar' ?> →</button>
      </div>
    </form>
    <a class="login__voltar" href="../">← voltar ao site</a>
  </main>
</body>
</html>
