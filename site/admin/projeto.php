<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
$u = exigir_login();
$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$p = ['id' => 0, 'titulo' => '', 'cliente' => '', 'categoria' => '', 'descricao' => '', 'tecnologias' => '', 'link' => '', 'imagem' => '', 'destaque' => 0, 'publicado' => 1];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM projetos WHERE id = ?');
    $st->execute([$id]);
    $p = $st->fetch() ?: redirecionar('projetos.php');
}
$erros = [];

/** Salva a imagem enviada (JPG, PNG ou WebP), reduzindo para no máximo 1600px de largura. */
function salvar_imagem(array $arq, array &$erros): ?string {
    if (($arq['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($arq['error'] !== UPLOAD_ERR_OK) { $erros[] = 'Falha no envio da imagem (código ' . (int)$arq['error'] . '). Tente uma imagem menor.'; return null; }
    if ($arq['size'] > 8 * 1024 * 1024) { $erros[] = 'A imagem deve ter no máximo 8 MB.'; return null; }
    $info = @getimagesize($arq['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($tipos[$info[2]])) { $erros[] = 'Envie uma imagem JPG, PNG ou WebP.'; return null; }

    $pasta = BV_ROOT . '/uploads/' . date('Y');
    if (!is_dir($pasta) && !@mkdir($pasta, 0755, true)) { $erros[] = 'Não foi possível criar a pasta de imagens.'; return null; }
    $nome = bin2hex(random_bytes(8));

    // Reprocessa a imagem (remove metadados e reduz o tamanho) quando o servidor permite
    if (function_exists('imagecreatefromstring') && function_exists('imagewebp')) {
        $img = @imagecreatefromstring((string)file_get_contents($arq['tmp_name']));
        if ($img) {
            $w = imagesx($img); $h = imagesy($img);
            if ($w > 1600) {
                $nh = (int)round($h * 1600 / $w);
                $nova = imagecreatetruecolor(1600, $nh);
                imagealphablending($nova, false); imagesavealpha($nova, true);
                imagecopyresampled($nova, $img, 0, 0, 0, 0, 1600, $nh, $w, $h);
                imagedestroy($img);
                $img = $nova;
            }
            $destino = "$pasta/$nome.webp";
            if (imagewebp($img, $destino, 82)) {
                imagedestroy($img);
                return 'uploads/' . date('Y') . "/$nome.webp";
            }
            imagedestroy($img);
        }
    }
    $destino = "$pasta/$nome." . $tipos[$info[2]];
    if (!move_uploaded_file($arq['tmp_name'], $destino)) { $erros[] = 'Não foi possível salvar a imagem.'; return null; }
    return 'uploads/' . date('Y') . "/$nome." . $tipos[$info[2]];
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verificar();
    $dados = [
        'titulo' => trim((string)($_POST['titulo'] ?? '')),
        'cliente' => trim((string)($_POST['cliente'] ?? '')),
        'categoria' => trim((string)($_POST['categoria'] ?? '')),
        'descricao' => trim(str_replace("\r\n", "\n", (string)($_POST['descricao'] ?? ''))),
        'tecnologias' => implode(', ', lista_tecnologias((string)($_POST['tecnologias'] ?? ''))),
        'link' => trim((string)($_POST['link'] ?? '')),
        'destaque' => isset($_POST['destaque']) ? 1 : 0,
        'publicado' => isset($_POST['publicado']) ? 1 : 0,
    ];
    if ($dados['titulo'] === '') $erros[] = 'Informe o título do projeto.';
    if (mb_strlen($dados['titulo']) > 120) $erros[] = 'O título pode ter no máximo 120 caracteres.';
    if ($dados['link'] !== '') {
        if (!preg_match('~^https?://~i', $dados['link'])) $dados['link'] = 'https://' . $dados['link'];
        if (!filter_var($dados['link'], FILTER_VALIDATE_URL)) $erros[] = 'O link do projeto não parece válido.';
    }

    $imagemAntiga = $p['imagem'];
    $dados['imagem'] = $imagemAntiga;
    if (!$erros) {
        $nova = salvar_imagem($_FILES['imagem'] ?? [], $erros);
        if ($nova) $dados['imagem'] = $nova;
        elseif (isset($_POST['remover_imagem'])) $dados['imagem'] = '';
    }

    if (!$erros) {
        $agora = time();
        if ($id) {
            $pdo->prepare('UPDATE projetos SET titulo=?, cliente=?, categoria=?, descricao=?, tecnologias=?, link=?, imagem=?, destaque=?, publicado=?, atualizado_em=? WHERE id=?')
                ->execute([$dados['titulo'], $dados['cliente'], $dados['categoria'], $dados['descricao'], $dados['tecnologias'], $dados['link'], $dados['imagem'], $dados['destaque'], $dados['publicado'], $agora, $id]);
        } else {
            $ordem = (int)$pdo->query('SELECT COALESCE(MIN(ordem), 0) - 1 FROM projetos')->fetchColumn();
            $pdo->prepare('INSERT INTO projetos (titulo, cliente, categoria, descricao, tecnologias, link, imagem, destaque, publicado, ordem, criado_em, atualizado_em) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$dados['titulo'], $dados['cliente'], $dados['categoria'], $dados['descricao'], $dados['tecnologias'], $dados['link'], $dados['imagem'], $dados['destaque'], $dados['publicado'], $ordem, $agora, $agora]);
        }
        if ($imagemAntiga && $imagemAntiga !== $dados['imagem'] && strpos($imagemAntiga, 'uploads/') === 0) @unlink(BV_ROOT . '/' . $imagemAntiga);
        flash($id ? 'Projeto atualizado.' : 'Projeto cadastrado.');
        redirecionar('projetos.php');
    }
    $p = array_merge($p, $dados);
}

$categorias = $pdo->query("SELECT DISTINCT categoria FROM projetos WHERE categoria <> '' ORDER BY categoria")->fetchAll(PDO::FETCH_COLUMN);
$sugestoes = array_values(array_unique(array_merge($categorias, ['Site institucional', 'Landing page', 'Loja virtual', 'Sistema web', 'Automação'])));

admin_topo($id ? 'Editar projeto' : 'Novo projeto', 'projetos', $u);
?>
    <header class="pag-cab">
      <div>
        <p class="rotulo mono"><a href="projetos.php">// portfólio</a> / <?= $id ? 'editar' : 'novo' ?></p>
        <h1><?= $id ? 'Editar projeto' : 'Novo projeto' ?></h1>
      </div>
    </header>

<?php if ($erros): ?>
    <div class="aviso aviso--erro" role="alert"><?php foreach ($erros as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div>
<?php endif; ?>

    <form class="form-proj" method="post" enctype="multipart/form-data">
      <?= csrf_campo() ?>
      <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <section class="painel">
        <label class="campo"><span>Título do projeto *</span>
          <input name="titulo" required maxlength="120" value="<?= e($p['titulo']) ?>" placeholder="Ex.: Site da Clínica Sorriso"></label>
        <div class="campo-duplo">
          <label class="campo"><span>Cliente</span>
            <input name="cliente" maxlength="120" value="<?= e($p['cliente']) ?>" placeholder="Nome do cliente ou empresa"></label>
          <label class="campo"><span>Categoria</span>
            <input name="categoria" maxlength="60" list="cats" value="<?= e($p['categoria']) ?>" placeholder="Ex.: Site institucional">
            <datalist id="cats"><?php foreach ($sugestoes as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></label>
        </div>
        <label class="campo"><span>Descrição</span>
          <textarea name="descricao" rows="6" placeholder="O que foi feito, o problema que resolveu, resultados…"><?= e($p['descricao']) ?></textarea></label>
        <div class="campo-duplo">
          <label class="campo"><span>Tecnologias <small>(separe por vírgula)</small></span>
            <input name="tecnologias" value="<?= e($p['tecnologias']) ?>" placeholder="Ex.: HTML, CSS, PHP, MySQL"></label>
          <label class="campo"><span>Link do projeto</span>
            <input name="link" value="<?= e($p['link']) ?>" placeholder="https://www.site-do-cliente.com.br"></label>
        </div>
      </section>

      <section class="painel">
        <h2>Imagem de capa</h2>
        <p class="suave">Um print da página inicial funciona bem. Proporção ideal 16:10 (ex.: 1600×1000). JPG, PNG ou WebP até 8 MB.</p>
        <div class="upload">
          <div class="upload__previa" id="previa">
<?php if ($p['imagem']): ?>
            <img src="../<?= e($p['imagem']) ?>" alt="Imagem atual">
<?php else: ?>
            <span class="mono suave">sem imagem</span>
<?php endif; ?>
          </div>
          <div>
            <input type="file" name="imagem" id="imagem" accept="image/jpeg,image/png,image/webp">
<?php if ($p['imagem']): ?>
            <label class="check"><input type="checkbox" name="remover_imagem"> remover imagem atual</label>
<?php endif; ?>
          </div>
        </div>
      </section>

      <section class="painel">
        <label class="check"><input type="checkbox" name="publicado" <?= $p['publicado'] ? 'checked' : '' ?>> Publicado no site</label>
        <label class="check"><input type="checkbox" name="destaque" <?= $p['destaque'] ? 'checked' : '' ?>> Destaque <small class="suave">(aparece primeiro e em tamanho maior)</small></label>
      </section>

      <div class="acoes-form">
        <a class="btn btn--fantasma" href="projetos.php">Cancelar</a>
        <button class="btn" type="submit"><?= $id ? 'Salvar alterações' : 'Cadastrar projeto' ?></button>
      </div>
    </form>
    <script>
      document.getElementById('imagem').addEventListener('change', function () {
        var f = this.files && this.files[0], box = document.getElementById('previa');
        if (!f) return;
        var img = document.createElement('img');
        img.src = URL.createObjectURL(f);
        box.textContent = '';
        box.appendChild(img);
      });
    </script>
<?php admin_rodape();
