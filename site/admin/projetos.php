<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
$u = exigir_login();
$pdo = db();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verificar();
    $id = (int)($_POST['id'] ?? 0);
    $acao = (string)($_POST['acao'] ?? '');
    $st = $pdo->prepare('SELECT * FROM projetos WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch();
    if ($p) {
        if ($acao === 'excluir') {
            $pdo->prepare('DELETE FROM projetos WHERE id = ?')->execute([$id]);
            if ($p['imagem'] && strpos($p['imagem'], 'uploads/') === 0) @unlink(BV_ROOT . '/' . $p['imagem']);
            flash('Projeto "' . $p['titulo'] . '" excluído.');
        } elseif ($acao === 'publicar') {
            $pdo->prepare('UPDATE projetos SET publicado = 1 - publicado, atualizado_em = ? WHERE id = ?')->execute([time(), $id]);
            flash($p['publicado'] ? 'Projeto ocultado do site.' : 'Projeto publicado no site.');
        } elseif ($acao === 'subir' || $acao === 'descer') {
            $lista = $pdo->query('SELECT id FROM projetos ORDER BY destaque DESC, ordem ASC, id DESC')->fetchAll(PDO::FETCH_COLUMN);
            $i = array_search($id, array_map('intval', $lista), true);
            $j = $acao === 'subir' ? $i - 1 : $i + 1;
            if ($i !== false && isset($lista[$j])) {
                [$lista[$i], $lista[$j]] = [$lista[$j], $lista[$i]];
                $up = $pdo->prepare('UPDATE projetos SET ordem = ? WHERE id = ?');
                foreach ($lista as $pos => $pid) $up->execute([$pos, $pid]);
            }
        }
    }
    redirecionar('projetos.php');
}

$projetos = $pdo->query('SELECT * FROM projetos ORDER BY destaque DESC, ordem ASC, id DESC')->fetchAll();
$visualizacoes = [];
foreach ($pdo->query("SELECT rotulo, COUNT(*) q FROM eventos WHERE tipo = 'projeto' GROUP BY rotulo") as $l) $visualizacoes[$l['rotulo']] = (int)$l['q'];

admin_topo('Portfólio', 'projetos', $u);
?>
    <header class="pag-cab">
      <div>
        <p class="rotulo mono">// portfólio</p>
        <h1>Trabalhos realizados</h1>
        <p class="suave">Os projetos publicados aparecem na seção "portfólio" do site. Os marcados como destaque ficam maiores e primeiro.</p>
      </div>
      <a class="btn" href="projeto.php">+ Novo projeto</a>
    </header>

<?php if (!$projetos): ?>
    <section class="painel vazio-grande">
      <p class="mono suave">$ ls portfolio/</p>
      <h2>Nenhum projeto cadastrado ainda</h2>
      <p class="suave">Cadastre o primeiro trabalho: a seção de portfólio aparece no site assim que houver um projeto publicado.</p>
      <a class="btn" href="projeto.php">+ Cadastrar primeiro projeto</a>
    </section>
<?php else: ?>
    <section class="lista-proj">
<?php foreach ($projetos as $i => $p): ?>
      <article class="item-proj<?= $p['publicado'] ? '' : ' item-proj--oculto' ?>">
        <div class="item-proj__img">
<?php if ($p['imagem']): ?>
          <img src="../<?= e($p['imagem']) ?>" alt="" loading="lazy">
<?php else: ?>
          <span class="mono">sem imagem</span>
<?php endif; ?>
        </div>
        <div class="item-proj__info">
          <h2><?= e($p['titulo']) ?></h2>
          <p class="suave"><?= e(implode(' · ', array_filter([$p['cliente'], $p['categoria']]))) ?: '—' ?></p>
          <div class="chips">
            <?php if ($p['publicado']): ?><span class="chip chip--ok">publicado</span><?php else: ?><span class="chip">oculto</span><?php endif; ?>
            <?php if ($p['destaque']): ?><span class="chip chip--destaque">★ destaque</span><?php endif; ?>
            <span class="chip"><?= n0($visualizacoes[$p['titulo']] ?? 0) ?> aberturas</span>
          </div>
        </div>
        <div class="item-proj__acoes">
          <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button name="acao" value="subir" class="icone" title="Mover para cima" <?= $i === 0 ? 'disabled' : '' ?>>↑</button>
            <button name="acao" value="descer" class="icone" title="Mover para baixo" <?= $i === count($projetos) - 1 ? 'disabled' : '' ?>>↓</button>
            <button name="acao" value="publicar" class="btn btn--fantasma btn--peq"><?= $p['publicado'] ? 'Ocultar' : 'Publicar' ?></button>
          </form>
          <a class="btn btn--fantasma btn--peq" href="projeto.php?id=<?= (int)$p['id'] ?>">Editar</a>
          <form method="post" onsubmit="return confirm('Excluir o projeto &quot;<?= e(addslashes($p['titulo'])) ?>&quot;? Essa ação não pode ser desfeita.')"><?= csrf_campo() ?>
            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
            <button name="acao" value="excluir" class="btn btn--perigo btn--peq">Excluir</button>
          </form>
        </div>
      </article>
<?php endforeach; ?>
    </section>
<?php endif; ?>
<?php
function n0(int $v): string { return number_format($v, 0, ',', '.'); }
admin_rodape();
