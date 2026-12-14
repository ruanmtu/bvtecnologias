<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
$u = exigir_login();
$erros = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verificar();
    $v = [
        'whatsapp' => preg_replace('/\D/', '', (string)($_POST['whatsapp'] ?? '')),
        'mensagem_whatsapp' => trim((string)($_POST['mensagem_whatsapp'] ?? '')),
        'email' => trim((string)($_POST['email'] ?? '')),
        'instagram' => trim((string)($_POST['instagram'] ?? '')),
        'linkedin' => trim((string)($_POST['linkedin'] ?? '')),
        'github' => trim((string)($_POST['github'] ?? '')),
        'disponivel' => isset($_POST['disponivel']) ? '1' : '0',
        'status_texto' => trim((string)($_POST['status_texto'] ?? '')),
    ];
    if ($v['whatsapp'] !== '' && strlen($v['whatsapp']) <= 11) $v['whatsapp'] = '55' . $v['whatsapp'];
    if ($v['whatsapp'] !== '' && (strlen($v['whatsapp']) < 12 || strlen($v['whatsapp']) > 13)) $erros[] = 'WhatsApp inválido. Use DDD + número, ex.: (85) 9 8997-7229.';
    if ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $erros[] = 'E-mail inválido.';
    if (mb_strlen($v['mensagem_whatsapp']) > 300) $erros[] = 'A mensagem do WhatsApp pode ter até 300 caracteres.';
    if (mb_strlen($v['status_texto']) > 60) $erros[] = 'O texto do selo pode ter até 60 caracteres.';
    if (!$erros) {
        cfg_salvar($v);
        flash('Configurações salvas. O site já foi atualizado.');
        redirecionar('configuracoes.php');
    }
}
$c = array_merge(cfg(), $_SERVER['REQUEST_METHOD'] === 'POST' ? $v : []);

admin_topo('Configurações', 'config', $u);
?>
    <header class="pag-cab">
      <div>
        <p class="rotulo mono">// configurações</p>
        <h1>Informações do site</h1>
        <p class="suave">Contatos e redes que aparecem na seção de contato. Campos vazios ficam escondidos no site.</p>
      </div>
    </header>

<?php if ($erros): ?>
    <div class="aviso aviso--erro" role="alert"><?php foreach ($erros as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
<?php endif; ?>

    <form method="post" class="form-proj">
      <?= csrf_campo() ?>
      <section class="painel">
        <h2>WhatsApp</h2>
        <div class="campo-duplo">
          <label class="campo"><span>Número (com DDD)</span>
            <input name="whatsapp" inputmode="tel" value="<?= e($c['whatsapp']) ?>" placeholder="85989977229"></label>
          <label class="campo"><span>Mensagem inicial</span>
            <input name="mensagem_whatsapp" maxlength="300" value="<?= e($c['mensagem_whatsapp']) ?>"></label>
        </div>
      </section>
      <section class="painel">
        <h2>Outros contatos</h2>
        <div class="campo-duplo">
          <label class="campo"><span>E-mail</span><input name="email" type="email" value="<?= e($c['email']) ?>" placeholder="contato@bvtech.site"></label>
          <label class="campo"><span>Instagram</span><input name="instagram" value="<?= e($c['instagram']) ?>" placeholder="@bvtecnologias"></label>
        </div>
        <div class="campo-duplo">
          <label class="campo"><span>LinkedIn</span><input name="linkedin" value="<?= e($c['linkedin']) ?>" placeholder="link do perfil ou da página"></label>
          <label class="campo"><span>GitHub</span><input name="github" value="<?= e($c['github']) ?>" placeholder="usuário do GitHub"></label>
        </div>
      </section>
      <section class="painel">
        <h2>Selo do topo</h2>
        <label class="check"><input type="checkbox" name="disponivel" <?= $c['disponivel'] === '1' ? 'checked' : '' ?>> Mostrar selo com bolinha verde no topo do site</label>
        <label class="campo"><span>Texto do selo</span><input name="status_texto" maxlength="60" value="<?= e($c['status_texto']) ?>"></label>
      </section>
      <div class="acoes-form"><button class="btn" type="submit">Salvar configurações</button></div>
    </form>
<?php admin_rodape();
