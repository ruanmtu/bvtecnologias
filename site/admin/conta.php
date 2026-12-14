<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
$u = exigir_login();
$erros = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verificar();
    $atual = (string)($_POST['atual'] ?? '');
    $nova = (string)($_POST['nova'] ?? '');
    $conf = (string)($_POST['confirma'] ?? '');
    $st = db()->prepare('SELECT senha FROM usuarios WHERE id = ?');
    $st->execute([$u['id']]);
    if (!password_verify($atual, (string)$st->fetchColumn())) $erros[] = 'A senha atual está incorreta.';
    elseif (mb_strlen($nova) < 8) $erros[] = 'A nova senha precisa ter pelo menos 8 caracteres.';
    elseif ($nova !== $conf) $erros[] = 'As senhas novas não conferem.';
    if (!$erros) {
        db()->prepare('UPDATE usuarios SET senha = ? WHERE id = ?')->execute([password_hash($nova, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        flash('Senha alterada.');
        redirecionar('conta.php');
    }
}

admin_topo('Minha conta', 'conta', $u);
?>
    <header class="pag-cab">
      <div>
        <p class="rotulo mono">// conta</p>
        <h1>Minha conta</h1>
        <p class="suave">Usuário: <span class="mono"><?= e($u['usuario']) ?></span></p>
      </div>
    </header>
<?php if ($erros): ?>
    <div class="aviso aviso--erro" role="alert"><?= e($erros[0]) ?></div>
<?php endif; ?>
    <form method="post" class="form-proj form-estreito">
      <?= csrf_campo() ?>
      <section class="painel">
        <h2>Alterar senha</h2>
        <label class="campo"><span>Senha atual</span><input type="password" name="atual" required autocomplete="current-password"></label>
        <label class="campo"><span>Nova senha</span><input type="password" name="nova" required minlength="8" autocomplete="new-password"></label>
        <label class="campo"><span>Confirmar nova senha</span><input type="password" name="confirma" required minlength="8" autocomplete="new-password"></label>
      </section>
      <div class="acoes-form"><button class="btn" type="submit">Alterar senha</button></div>
    </form>
<?php admin_rodape();
