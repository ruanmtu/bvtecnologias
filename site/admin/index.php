<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
$u = exigir_login();
$pdo = db();

$periodos = ['hoje' => 'Hoje', '7' => '7 dias', '30' => '30 dias', '90' => '90 dias', '365' => '12 meses'];
$per = (string)($_GET['p'] ?? '30');
if (!isset($periodos[$per])) $per = '30';
$dias = $per === 'hoje' ? 1 : (int)$per;

$hoje = new DateTimeImmutable('today');
$ini = $hoje->modify('-' . ($dias - 1) . ' days')->format('Y-m-d');
$fim = $hoje->format('Y-m-d');
$iniAnt = $hoje->modify('-' . (2 * $dias - 1) . ' days')->format('Y-m-d');
$fimAnt = $hoje->modify('-' . $dias . ' days')->format('Y-m-d');

function um(PDO $pdo, string $sql, array $p = []) { $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchColumn(); }
function todos(PDO $pdo, string $sql, array $p = []): array { $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchAll(); }

function resumo(PDO $pdo, string $a, string $b): array {
    $vis = (int)um($pdo, "SELECT COUNT(DISTINCT dia || visitante) FROM visitas WHERE dia BETWEEN ? AND ?", [$a, $b]);
    $pv = (int)um($pdo, "SELECT COUNT(*) FROM visitas WHERE dia BETWEEN ? AND ?", [$a, $b]);
    $cont = (int)um($pdo, "SELECT COUNT(DISTINCT dia || visitante) FROM eventos WHERE dia BETWEEN ? AND ? AND tipo IN ('whatsapp','formulario','email')", [$a, $b]);
    return ['vis' => $vis, 'pv' => $pv, 'cont' => $cont, 'taxa' => $vis ? $cont / $vis * 100 : 0, 'ppv' => $vis ? $pv / $vis : 0];
}
$r = resumo($pdo, $ini, $fim);
$ra = resumo($pdo, $iniAnt, $fimAnt);
$online = (int)um($pdo, 'SELECT COUNT(*) FROM presenca WHERE visto_em > ?', [time() - 90]);

function variacao(float $atual, float $antes): string {
    if ($antes <= 0) return $atual > 0 ? '<span class="var var--neutra">novo</span>' : '<span class="var var--neutra">—</span>';
    $d = ($atual - $antes) / $antes * 100;
    $cls = $d > 0.5 ? 'sobe' : ($d < -0.5 ? 'desce' : 'neutra');
    $seta = $d > 0.5 ? '▲' : ($d < -0.5 ? '▼' : '•');
    return '<span class="var var--' . $cls . '">' . $seta . ' ' . number_format(abs($d), 0, ',', '.') . '%</span>';
}
function n($v, int $c = 0): string { return number_format((float)$v, $c, ',', '.'); }

// Série temporal
$serie = [];
if ($per === 'hoje') {
    for ($h = 0; $h < 24; $h++) $serie[$h] = ['x' => sprintf('%02dh', $h), 'vis' => 0, 'pv' => 0];
    foreach (todos($pdo, "SELECT hora, COUNT(DISTINCT visitante) v, COUNT(*) p FROM visitas WHERE dia = ? GROUP BY hora", [$fim]) as $l) {
        $serie[(int)$l['hora']]['vis'] = (int)$l['v'];
        $serie[(int)$l['hora']]['pv'] = (int)$l['p'];
    }
    $serie = array_values($serie);
} else {
    $mapa = [];
    foreach (todos($pdo, "SELECT dia, COUNT(DISTINCT visitante) v, COUNT(*) p FROM visitas WHERE dia BETWEEN ? AND ? GROUP BY dia", [$ini, $fim]) as $l) $mapa[$l['dia']] = $l;
    $meses = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    for ($d = new DateTime($ini); $d->format('Y-m-d') <= $fim; $d->modify('+1 day')) {
        $k = $d->format('Y-m-d');
        $serie[] = ['x' => $d->format('j') . ' ' . $meses[(int)$d->format('n') - 1], 'vis' => (int)($mapa[$k]['v'] ?? 0), 'pv' => (int)($mapa[$k]['p'] ?? 0)];
    }
}

// Rankings (visitantes únicos por dia)
function ranking(PDO $pdo, string $col, string $a, string $b, string $extra = '', int $lim = 8): array {
    return todos($pdo, "SELECT COALESCE($col, 'Não identificado') nome, COUNT(DISTINCT dia || visitante) qtd FROM visitas
        WHERE dia BETWEEN ? AND ? $extra GROUP BY nome ORDER BY qtd DESC LIMIT $lim", [$a, $b]);
}
$origens = ranking($pdo, 'origem', $ini, $fim, 'AND origem IS NOT NULL', 10);
$canais = ranking($pdo, 'canal', $ini, $fim, 'AND canal IS NOT NULL');
$dispositivos = ranking($pdo, 'dispositivo', $ini, $fim);
$navegadores = ranking($pdo, 'navegador', $ini, $fim);
$sistemas = ranking($pdo, 'sistema', $ini, $fim);
$campanhas = ranking($pdo, 'campanha', $ini, $fim, 'AND campanha IS NOT NULL');
$sitesRef = ranking($pdo, 'ref_host', $ini, $fim, "AND canal = 'Sites'");

$horas = array_fill(0, 24, 0);
foreach (todos($pdo, "SELECT hora, COUNT(*) q FROM visitas WHERE dia BETWEEN ? AND ? GROUP BY hora", [$ini, $fim]) as $l) $horas[(int)$l['hora']] = (int)$l['q'];

$contatos = todos($pdo, "SELECT tipo, rotulo, COUNT(*) qtd FROM eventos WHERE dia BETWEEN ? AND ? AND tipo IN ('whatsapp','formulario','email','social') GROUP BY tipo, rotulo ORDER BY qtd DESC", [$ini, $fim]);
$nomesContato = ['whatsapp' => ['botao' => 'Botão do WhatsApp', 'flutuante' => 'Botão flutuante', 'contato' => 'Número na seção de contato'], 'formulario' => 'Formulário', 'email' => 'E-mail', 'social' => 'Rede social'];
$contatosLista = [];
foreach ($contatos as $c) {
    if ($c['tipo'] === 'whatsapp') $nome = 'WhatsApp · ' . ($nomesContato['whatsapp'][$c['rotulo']] ?? ($c['rotulo'] ?: 'link'));
    elseif ($c['tipo'] === 'formulario') $nome = 'Formulário' . ($c['rotulo'] ? ' · ' . $c['rotulo'] : '');
    elseif ($c['tipo'] === 'social') $nome = 'Rede social · ' . ucfirst($c['rotulo']);
    else $nome = 'E-mail';
    $contatosLista[] = ['nome' => $nome, 'qtd' => (int)$c['qtd']];
}
$projVistos = todos($pdo, "SELECT rotulo nome, COUNT(*) qtd FROM eventos WHERE dia BETWEEN ? AND ? AND tipo = 'projeto' GROUP BY rotulo ORDER BY qtd DESC LIMIT 8", [$ini, $fim]);

$ultimos = todos($pdo, "SELECT ts, origem, canal, dispositivo, navegador, sistema, campanha FROM visitas WHERE origem IS NOT NULL ORDER BY id DESC LIMIT 12");

function barras(array $lin, string $vazio = 'Sem dados no período.', string $unid = 'visitantes'): void {
    if (!$lin) { echo '<p class="vazio">' . e($vazio) . '</p>'; return; }
    $total = array_sum(array_map(fn($l) => (int)$l['qtd'], $lin));
    $max = max(array_map(fn($l) => (int)$l['qtd'], $lin));
    echo '<ul class="barras">';
    foreach ($lin as $l) {
        $q = (int)$l['qtd'];
        $pct = $total ? $q / $total * 100 : 0;
        $w = $max ? max(2, $q / $max * 100) : 0;
        echo '<li title="' . e($l['nome']) . ': ' . n($q) . ' ' . $unid . ' (' . n($pct, 1) . '%)">'
            . '<span class="barras__fundo" style="width:' . n($w, 2) . '%"></span>'
            . '<span class="barras__nome">' . e($l['nome']) . '</span>'
            . '<span class="barras__val">' . n($q) . ' <small>' . n($pct, 0) . '%</small></span></li>';
    }
    echo '</ul>';
}

function tempo_relativo(int $ts): string {
    $d = time() - $ts;
    if ($d < 60) return 'agora';
    if ($d < 3600) return 'há ' . floor($d / 60) . ' min';
    if ($d < 86400) return 'há ' . floor($d / 3600) . ' h';
    return date('d/m H:i', $ts);
}

admin_topo('Estatísticas', 'estatisticas', $u);
?>
    <header class="pag-cab">
      <div>
        <p class="rotulo mono">// estatísticas</p>
        <h1>Acessos ao site</h1>
        <p class="suave">Contagem própria e anônima: sem cookies e sem guardar IP. Suas visitas enquanto estiver logado não são contadas.</p>
      </div>
      <nav class="segmentos" aria-label="Período">
<?php foreach ($periodos as $k => $nome): ?>
        <a href="?p=<?= e($k) ?>" class="<?= $k === $per ? 'ativo' : '' ?>"><?= e($nome) ?></a>
<?php endforeach; ?>
      </nav>
    </header>

    <section class="kpis">
      <article class="kpi kpi--online">
        <p class="kpi__rot"><span class="pulso"></span>Online agora</p>
        <p class="kpi__val" id="online"><?= n($online) ?></p>
        <p class="kpi__sub">pessoas no site neste momento</p>
      </article>
      <article class="kpi">
        <p class="kpi__rot">Visitantes</p>
        <p class="kpi__val"><?= n($r['vis']) ?></p>
        <p class="kpi__sub"><?= variacao($r['vis'], $ra['vis']) ?> vs. período anterior</p>
      </article>
      <article class="kpi">
        <p class="kpi__rot">Visualizações</p>
        <p class="kpi__val"><?= n($r['pv']) ?></p>
        <p class="kpi__sub"><?= variacao($r['pv'], $ra['pv']) ?> · <?= n($r['ppv'], 1) ?> por visitante</p>
      </article>
      <article class="kpi">
        <p class="kpi__rot">Contatos</p>
        <p class="kpi__val"><?= n($r['cont']) ?></p>
        <p class="kpi__sub"><?= variacao($r['cont'], $ra['cont']) ?> · <?= n($r['taxa'], 1) ?>% dos visitantes</p>
      </article>
    </section>

    <section class="painel">
      <div class="painel__cab">
        <h2><?= $per === 'hoje' ? 'Acessos por hora (hoje)' : 'Acessos por dia' ?></h2>
        <div class="legenda">
          <span><i style="background:#0ea5c4"></i>Visitantes</span>
          <span><i style="background:#8b5cf6"></i>Visualizações</span>
        </div>
      </div>
      <div class="grafico" id="grafico" role="img" aria-label="Gráfico de visitantes e visualizações no período"></div>
      <details class="tabela-dados">
        <summary>ver dados em tabela</summary>
        <table><thead><tr><th><?= $per === 'hoje' ? 'Hora' : 'Dia' ?></th><th>Visitantes</th><th>Visualizações</th></tr></thead><tbody>
<?php foreach ($serie as $s): ?>
          <tr><td><?= e($s['x']) ?></td><td><?= n($s['vis']) ?></td><td><?= n($s['pv']) ?></td></tr>
<?php endforeach; ?>
        </tbody></table>
      </details>
    </section>

    <div class="grade-2">
      <section class="painel">
        <div class="painel__cab"><h2>De onde vieram</h2><span class="mono suave">origem</span></div>
        <?php barras($origens, 'Nenhuma entrada registrada ainda.'); ?>
      </section>
      <section class="painel">
        <div class="painel__cab"><h2>Como chegaram</h2><span class="mono suave">canal</span></div>
        <?php barras($canais, 'Nenhuma entrada registrada ainda.'); ?>
        <p class="nota"><b>Direto:</b> digitou o endereço, usou favorito ou clicou em link no WhatsApp. <b>Busca:</b> Google e afins. <b>Campanhas:</b> links com <span class="mono">utm_source</span>.</p>
      </section>
    </div>

    <div class="grade-3">
      <section class="painel">
        <div class="painel__cab"><h2>Dispositivos</h2></div>
        <?php barras($dispositivos); ?>
      </section>
      <section class="painel">
        <div class="painel__cab"><h2>Navegadores</h2></div>
        <?php barras($navegadores); ?>
      </section>
      <section class="painel">
        <div class="painel__cab"><h2>Sistemas</h2></div>
        <?php barras($sistemas); ?>
      </section>
    </div>

    <section class="painel">
      <div class="painel__cab"><h2>Horários de acesso</h2><span class="mono suave">visualizações por hora do dia</span></div>
      <div class="grafico grafico--horas" id="horas" role="img" aria-label="Visualizações por hora do dia"></div>
    </section>

    <div class="grade-2">
      <section class="painel">
        <div class="painel__cab"><h2>Cliques de contato</h2></div>
        <?php barras($contatosLista, 'Nenhum clique de contato no período.', 'cliques'); ?>
      </section>
      <section class="painel">
        <div class="painel__cab"><h2>Projetos mais vistos</h2></div>
        <?php barras($projVistos, 'Nenhum projeto aberto no período.', 'aberturas'); ?>
      </section>
    </div>

<?php if ($campanhas || $sitesRef): ?>
    <div class="grade-2">
      <section class="painel">
        <div class="painel__cab"><h2>Campanhas</h2><span class="mono suave">utm_campaign</span></div>
        <?php barras($campanhas, 'Nenhuma campanha no período.'); ?>
      </section>
      <section class="painel">
        <div class="painel__cab"><h2>Sites que indicaram</h2></div>
        <?php barras($sitesRef, 'Nenhum site indicou o seu no período.'); ?>
      </section>
    </div>
<?php endif; ?>

    <section class="painel">
      <div class="painel__cab"><h2>Últimas entradas</h2><span class="mono suave">tempo real</span></div>
<?php if (!$ultimos): ?>
      <p class="vazio">Ainda não há acessos registrados. Assim que alguém visitar o site, aparece aqui.</p>
<?php else: ?>
      <div class="tabela-rolagem">
      <table class="tabela">
        <thead><tr><th>Quando</th><th>Origem</th><th>Canal</th><th>Dispositivo</th><th>Navegador</th><th>Sistema</th></tr></thead>
        <tbody>
<?php foreach ($ultimos as $l): ?>
          <tr>
            <td class="mono"><?= e(tempo_relativo((int)$l['ts'])) ?></td>
            <td><?= e($l['origem']) ?><?= $l['campanha'] ? ' <span class="chip">' . e($l['campanha']) . '</span>' : '' ?></td>
            <td><?= e($l['canal']) ?></td>
            <td><?= e($l['dispositivo']) ?></td>
            <td><?= e($l['navegador']) ?></td>
            <td><?= e($l['sistema']) ?></td>
          </tr>
<?php endforeach; ?>
        </tbody>
      </table>
      </div>
<?php endif; ?>
    </section>

    <section class="painel painel--dica">
      <h2>Dica: descubra quais divulgações trazem mais gente</h2>
      <p class="suave">Ao divulgar o site, acrescente <span class="mono">?utm_source=</span> no link. Assim a origem aparece certinha aqui, mesmo quando o app não informa de onde a pessoa veio (WhatsApp, por exemplo).</p>
      <div class="exemplos mono">
        <code>https://bvtech.site/?utm_source=instagram&amp;utm_campaign=bio</code>
        <code>https://bvtech.site/?utm_source=whatsapp&amp;utm_campaign=status</code>
      </div>
    </section>

    <script>window.BV_STATS = <?= json_encode(['serie' => $serie, 'horas' => $horas], JSON_HEX_TAG) ?>;</script>
<?php admin_rodape(['admin/assets/stats.js']);
