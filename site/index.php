<?php
require __DIR__ . '/inc/bootstrap.php';
$projetos = projetos_publicados();
$temPortfolio = count($projetos) > 0;
$categorias = array_values(array_unique(array_filter(array_column($projetos, 'categoria'), 'strlen')));
$secao = 0;
$num = function () use (&$secao) { return sprintf('%02d', ++$secao); };
$wa = whatsapp_link((string)cfg('mensagem_whatsapp'));
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>BV Tecnologias · Criação de sites e soluções personalizadas</title>
  <meta name="description" content="A BV Tecnologias desenvolve sites profissionais, lojas virtuais, sistemas web e automações sob medida para o seu negócio.">
  <meta name="theme-color" content="#07090f">
  <meta property="og:title" content="BV Tecnologias · Criação de sites e soluções personalizadas">
  <meta property="og:description" content="Sites, sistemas web e automações sob medida. Código limpo, entrega no prazo.">
  <meta property="og:type" content="website">
  <meta property="og:url" content="https://bvtech.site/">
  <link rel="canonical" href="https://bvtech.site/">
  <link rel="icon" href="img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
  <a class="skip" href="#conteudo">Pular para o conteúdo</a>
  <div class="fundo" aria-hidden="true"><div class="fundo__grade"></div><div class="fundo__glow g1"></div><div class="fundo__glow g2"></div></div>

  <header class="topo" id="topo">
    <div class="wrap topo__inner">
      <a class="marca" href="#inicio" aria-label="BV Tecnologias, início">
        <span class="marca__tag">&lt;<b>bv</b>/&gt;</span>
        <span class="marca__nome">tecnologias<span class="cursor">_</span></span>
      </a>
      <button class="menu-btn" aria-expanded="false" aria-controls="menu" aria-label="Abrir menu">
        <span></span><span></span><span></span>
      </button>
      <nav class="menu" id="menu" aria-label="Principal">
<?php $m = 0; $mn = function () use (&$m) { return sprintf('%02d.', ++$m); }; ?>
        <a href="#servicos"><i><?= $mn() ?></i>serviços</a>
<?php if ($temPortfolio): ?>
        <a href="#portfolio"><i><?= $mn() ?></i>portfólio</a>
<?php endif; ?>
        <a href="#processo"><i><?= $mn() ?></i>processo</a>
        <a href="#diferenciais"><i><?= $mn() ?></i>diferenciais</a>
        <a href="#faq"><i><?= $mn() ?></i>dúvidas</a>
        <a class="btn btn--pequeno" href="#contato">Iniciar projeto <span aria-hidden="true">→</span></a>
      </nav>
    </div>
  </header>

  <main id="conteudo">
    <!-- HERO -->
    <section class="hero" id="inicio">
      <div class="wrap hero__grid">
        <div class="hero__texto">
          <?php if (cfg('disponivel') === '1' && cfg('status_texto') !== ''): ?>
          <p class="status revelar"><span class="status__ponto"></span><?= e(cfg('status_texto')) ?></p>
<?php endif; ?>
          <h1 class="revelar">
            Desenvolvemos
            <span class="linha-dig" aria-hidden="true"><span class="digitando" id="digitando">sites</span><span class="caret"></span></span>
            <span class="sr">sites, sistemas e automações</span>
            sob medida para o seu negócio.
          </h1>
          <p class="lead revelar">Código limpo, design moderno e foco em resultado. A <strong>BV Tecnologias</strong> transforma ideias em produtos digitais rápidos, seguros e prontos para crescer.</p>
          <div class="hero__acoes revelar">
            <a class="btn" href="#contato">Solicitar orçamento <span aria-hidden="true">→</span></a>
            <a class="btn btn--fantasma" href="#servicos"><span class="mono">$</span> ver serviços</a>
          </div>
          <ul class="hero__tags revelar">
            <li>responsivo</li><li>SEO</li><li>performance</li><li>suporte</li>
          </ul>
        </div>

        <div class="hero__visual revelar" aria-hidden="true">
          <div class="term">
            <div class="term__barra">
              <i></i><i></i><i></i>
              <span>~/projetos/sua-empresa — zsh</span>
            </div>
            <div class="term__corpo" id="terminal">
              <p class="ln"><span class="p">➜</span> <span class="d">~</span> <span class="cmd">bv create</span> <span class="s">"sua-empresa"</span></p>
            </div>
          </div>
          <div class="editor">
            <div class="editor__aba"><span class="dot"></span>projeto.ts</div>
<pre><code><span class="n">1</span><span class="k">const</span> <span class="v">projeto</span> = {
<span class="n">2</span>  cliente: <span class="s">"sua empresa"</span>,
<span class="n">3</span>  stack: [<span class="s">"web"</span>, <span class="s">"mobile"</span>],
<span class="n">4</span>  objetivo: <span class="s">"vender mais"</span>,
<span class="n">5</span>  status: <span class="b">"online"</span>,
<span class="n">6</span>};</code></pre>
          </div>
        </div>
      </div>

      <div class="stack" aria-label="Tecnologias com que trabalhamos">
        <div class="stack__trilha">
          <ul>
            <li>HTML5</li><li>CSS3</li><li>JavaScript</li><li>TypeScript</li><li>React</li><li>Next.js</li><li>Node.js</li><li>PHP</li><li>MySQL</li><li>WordPress</li><li>Git</li><li>APIs REST</li>
          </ul>
          <ul aria-hidden="true">
            <li>HTML5</li><li>CSS3</li><li>JavaScript</li><li>TypeScript</li><li>React</li><li>Next.js</li><li>Node.js</li><li>PHP</li><li>MySQL</li><li>WordPress</li><li>Git</li><li>APIs REST</li>
          </ul>
        </div>
      </div>
    </section>

    <!-- SERVIÇOS -->
    <section class="secao" id="servicos">
      <div class="wrap">
        <header class="cab revelar">
          <p class="cab__rotulo"><span><?= $num() ?></span>// serviços</p>
          <h2>O que a gente <span class="grad">constrói</span></h2>
          <p>Da presença online à automação do dia a dia: cada projeto é desenhado para o momento do seu negócio.</p>
        </header>

        <div class="cards">
          <article class="card revelar">
            <div class="card__topo"><span class="card__icone"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="14" rx="2"/><path d="M3 8h18M8 21h8M12 18v3"/></svg></span><span class="card__idx">01</span></div>
            <h3>Sites institucionais</h3>
            <p>Sites profissionais que apresentam sua empresa, transmitem confiança e transformam visitas em clientes.</p>
            <code class="card__code">&lt;Site institucional /&gt;</code>
          </article>
          <article class="card revelar">
            <div class="card__topo"><span class="card__icone"><svg viewBox="0 0 24 24"><path d="M4 4h16v6H4zM4 14h7v6H4zM15 14h5v6h-5z"/></svg></span><span class="card__idx">02</span></div>
            <h3>Landing pages</h3>
            <p>Páginas de alta conversão para campanhas, lançamentos e captação de contatos.</p>
            <code class="card__code">conversao.otimizar()</code>
          </article>
          <article class="card revelar">
            <div class="card__topo"><span class="card__icone"><svg viewBox="0 0 24 24"><path d="M6 6h15l-2 9H8L6 3H3"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/></svg></span><span class="card__idx">03</span></div>
            <h3>Lojas virtuais</h3>
            <p>E-commerce com catálogo, carrinho e pagamentos online para vender 24 horas por dia.</p>
            <code class="card__code">carrinho.checkout()</code>
          </article>
          <article class="card revelar">
            <div class="card__topo"><span class="card__icone"><svg viewBox="0 0 24 24"><path d="M8 9l-4 3 4 3M16 9l4 3-4 3M14 5l-4 14"/></svg></span><span class="card__idx">04</span></div>
            <h3>Sistemas web sob medida</h3>
            <p>Painéis, cadastros, agendamentos e áreas de cliente feitos exatamente para o seu processo.</p>
            <code class="card__code">new Sistema(seuProcesso)</code>
          </article>
          <article class="card revelar">
            <div class="card__topo"><span class="card__icone"><svg viewBox="0 0 24 24"><path d="M13 2L4 14h7l-1 8 9-12h-7z"/></svg></span><span class="card__idx">05</span></div>
            <h3>Automações e integrações</h3>
            <p>WhatsApp, planilhas, formulários e APIs conectados para eliminar tarefas repetitivas.</p>
            <code class="card__code">await automatizar(tarefas)</code>
          </article>
          <article class="card revelar">
            <div class="card__topo"><span class="card__icone"><svg viewBox="0 0 24 24"><path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/><path d="M9 12l2 2 4-4"/></svg></span><span class="card__idx">06</span></div>
            <h3>Hospedagem e manutenção</h3>
            <p>Domínio, hospedagem, e-mails, segurança, backups e atualizações contínuas.</p>
            <code class="card__code">uptime.monitorar()</code>
          </article>
        </div>
      </div>
    </section>


<?php if ($temPortfolio): ?>
    <!-- PORTFÓLIO -->
    <section class="secao" id="portfolio">
      <div class="wrap">
        <header class="cab revelar">
          <p class="cab__rotulo"><span><?= $num() ?></span>// portfólio</p>
          <h2>Trabalhos que já <span class="grad">entregamos</span></h2>
          <p>Alguns projetos desenvolvidos pela BV Tecnologias. Clique para ver os detalhes.</p>
        </header>

<?php if (count($categorias) > 1): ?>
        <div class="filtros revelar" role="group" aria-label="Filtrar por categoria">
          <button type="button" class="filtro ativo" data-filtro="*">todos</button>
<?php foreach ($categorias as $c): ?>
          <button type="button" class="filtro" data-filtro="<?= e($c) ?>"><?= e(mb_strtolower($c)) ?></button>
<?php endforeach; ?>
        </div>
<?php endif; ?>

        <div class="portfolio">
<?php foreach ($projetos as $i => $p): $techs = lista_tecnologias($p['tecnologias']); ?>
          <button type="button" class="proj revelar<?= $p['destaque'] ? ' proj--destaque' : '' ?>" data-id="<?= (int)$p['id'] ?>" data-categoria="<?= e($p['categoria']) ?>">
            <span class="proj__img">
<?php if ($p['imagem']): ?>
              <img src="<?= e($p['imagem']) ?>" alt="" loading="lazy" decoding="async">
<?php else: ?>
              <span class="proj__ph" aria-hidden="true"><span class="mono">&lt;<?= e(mb_strtolower($p['titulo'])) ?> /&gt;</span></span>
<?php endif; ?>
              <span class="proj__ver" aria-hidden="true">ver projeto →</span>
            </span>
            <span class="proj__info">
              <span class="proj__meta">
<?php if ($p['categoria']): ?><span class="proj__cat"><?= e($p['categoria']) ?></span><?php endif; ?>
<?php if ($p['destaque']): ?><span class="proj__badge">★ destaque</span><?php endif; ?>
              </span>
              <span class="proj__titulo"><?= e($p['titulo']) ?></span>
<?php if ($p['cliente']): ?><span class="proj__cliente"><?= e($p['cliente']) ?></span><?php endif; ?>
<?php if ($techs): ?>
              <span class="proj__techs"><?php foreach (array_slice($techs, 0, 4) as $t): ?><span><?= e($t) ?></span><?php endforeach; ?></span>
<?php endif; ?>
            </span>
          </button>
<?php endforeach; ?>
        </div>
      </div>
    </section>

    <dialog class="modal" id="modal-projeto" aria-labelledby="modal-titulo">
      <div class="modal__barra"><i></i><i></i><i></i><span class="mono" id="modal-arquivo">projeto</span>
        <button type="button" class="modal__fechar" aria-label="Fechar">✕</button></div>
      <div class="modal__corpo">
        <div class="modal__img" id="modal-img"></div>
        <div class="modal__texto">
          <p class="proj__cat" id="modal-cat"></p>
          <h3 id="modal-titulo"></h3>
          <p class="modal__cliente" id="modal-cliente"></p>
          <div class="modal__desc" id="modal-desc"></div>
          <div class="proj__techs" id="modal-techs"></div>
          <a class="btn" id="modal-link" href="#" target="_blank" rel="noopener">Visitar projeto <span aria-hidden="true">↗</span></a>
        </div>
      </div>
    </dialog>
    <script type="application/json" id="projetos-dados"><?= json_encode(array_map(function ($p) {
        return ['id' => (int)$p['id'], 'titulo' => $p['titulo'], 'cliente' => $p['cliente'], 'categoria' => $p['categoria'],
            'descricao' => $p['descricao'], 'tecnologias' => lista_tecnologias($p['tecnologias']), 'link' => $p['link'], 'imagem' => $p['imagem']];
    }, $projetos), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>

    <!-- PROCESSO -->
    <section class="secao" id="processo">
      <div class="wrap processo">
        <header class="cab cab--esq revelar">
          <p class="cab__rotulo"><span><?= $num() ?></span>// processo</p>
          <h2>Do briefing ao <span class="grad">deploy</span></h2>
          <p>Um fluxo simples e transparente. Você acompanha cada etapa, como um histórico de commits.</p>
          <a class="btn btn--fantasma" href="#contato">Começar agora <span aria-hidden="true">→</span></a>
        </header>

        <div class="gitlog revelar">
          <div class="gitlog__barra"><span class="mono">$ git log --oneline projeto</span></div>
          <ol>
            <li>
              <span class="hash">a1f3e9c</span>
              <div><h3><span class="tipo">feat:</span> conversa e diagnóstico</h3><p>Entendemos seu negócio, seus objetivos e o que o projeto precisa resolver.</p></div>
            </li>
            <li>
              <span class="hash">7b2d04e</span>
              <div><h3><span class="tipo">docs:</span> proposta e planejamento</h3><p>Escopo, prazo e investimento definidos por escrito antes de começarmos.</p></div>
            </li>
            <li>
              <span class="hash">c94e81a</span>
              <div><h3><span class="tipo">build:</span> design e desenvolvimento</h3><p>Layout, código e versões de validação apresentadas para sua aprovação.</p></div>
            </li>
            <li>
              <span class="hash">e5f0b37</span>
              <div><h3><span class="tipo ok">deploy:</span> publicação e suporte</h3><p>Tudo no ar, com orientação de uso e acompanhamento depois da entrega.</p></div>
            </li>
          </ol>
        </div>
      </div>
    </section>

    <!-- DIFERENCIAIS -->
    <section class="secao" id="diferenciais">
      <div class="wrap">
        <header class="cab revelar">
          <p class="cab__rotulo"><span><?= $num() ?></span>// diferenciais</p>
          <h2>Feito para funcionar, <span class="grad">pensado para crescer</span></h2>
          <p>Não entregamos só um visual bonito: entregamos engenharia por trás de cada pixel.</p>
        </header>

        <div class="bento">
          <article class="bento__item bento__item--largo revelar">
            <div class="mini-devices" aria-hidden="true">
              <div class="dev dev--desk"><span></span><span></span><span></span></div>
              <div class="dev dev--tab"><span></span><span></span></div>
              <div class="dev dev--cel"><span></span><span></span></div>
            </div>
            <h3>100% responsivo</h3>
            <p>Layout que se adapta ao celular, tablet e computador, sem perder qualidade.</p>
          </article>
          <article class="bento__item revelar">
            <div class="barra-perf" aria-hidden="true"><span></span></div>
            <h3>Performance</h3>
            <p>Páginas leves, imagens otimizadas e carregamento rápido.</p>
          </article>
          <article class="bento__item revelar">
            <div class="busca" aria-hidden="true"><span class="mono">sua empresa</span><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></div>
            <h3>SEO desde o início</h3>
            <p>Estrutura semântica pronta para aparecer no Google.</p>
          </article>
          <article class="bento__item revelar">
            <div class="cadeado" aria-hidden="true"><span class="mono">https://</span><svg viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 018 0v3"/></svg></div>
            <h3>Segurança</h3>
            <p>HTTPS, boas práticas e backups configurados.</p>
          </article>
          <article class="bento__item revelar">
            <div class="suporte" aria-hidden="true"><span class="status__ponto"></span><span class="mono">suporte ativo</span></div>
            <h3>Suporte contínuo</h3>
            <p>Ajustes, atualizações e acompanhamento depois da entrega.</p>
          </article>
          <article class="bento__item bento__item--cheio revelar">
<pre class="snippet" aria-hidden="true"><code><span class="c">// você fala direto com quem desenvolve</span>
<span class="k">function</span> <span class="f">atendimento</span>(cliente) {
  <span class="k">return</span> { canal: <span class="s">"direto"</span>, resposta: <span class="s">"rápida"</span> };
}</code></pre>
            <h3>Código sob medida e atendimento direto</h3>
            <p>Sem templates engessados e sem intermediários: soluções feitas para o seu processo.</p>
          </article>
        </div>
      </div>
    </section>

    <!-- FAQ -->
    <section class="secao" id="faq">
      <div class="wrap wrap--estreito">
        <header class="cab revelar">
          <p class="cab__rotulo"><span><?= $num() ?></span>// dúvidas</p>
          <h2>Perguntas <span class="grad">frequentes</span></h2>
        </header>
        <div class="faq">
          <details class="revelar">
            <summary><span class="mono q">?</span>Quanto tempo leva para o site ficar pronto?</summary>
            <p>Depende do tamanho do projeto. Uma landing page costuma ser mais rápida que um site completo ou um sistema. O prazo exato vem definido na proposta, antes de começarmos.</p>
          </details>
          <details class="revelar">
            <summary><span class="mono q">?</span>Vocês cuidam do domínio e da hospedagem?</summary>
            <p>Sim. Podemos registrar o domínio, configurar a hospedagem e os e-mails profissionais, ou trabalhar com a estrutura que você já tem.</p>
          </details>
          <details class="revelar">
            <summary><span class="mono q">?</span>Vou conseguir atualizar o conteúdo sozinho?</summary>
            <p>Se for importante para você, o projeto pode incluir um painel para editar textos, imagens e produtos sem precisar de programação.</p>
          </details>
          <details class="revelar">
            <summary><span class="mono q">?</span>Vocês fazem sistemas além de sites?</summary>
            <p>Sim. Desenvolvemos sistemas web, painéis administrativos, automações e integrações sob medida para o seu processo.</p>
          </details>
          <details class="revelar">
            <summary><span class="mono q">?</span>Como funciona o suporte depois da entrega?</summary>
            <p>Após a publicação, oferecemos suporte para dúvidas e ajustes, além de planos de manutenção contínua para manter tudo atualizado e seguro.</p>
          </details>
        </div>
      </div>
    </section>

    <!-- CONTATO -->
    <section class="secao" id="contato">
      <div class="wrap">
        <div class="cta">
          <div class="cta__texto revelar">
            <p class="cab__rotulo"><span><?= $num() ?></span>// contato</p>
            <h2>Vamos colocar seu projeto <span class="grad">em produção</span>?</h2>
            <p>Conte o que você precisa. Respondemos com uma proposta clara, sem compromisso.</p>
            <ul class="contato-lista">
              <li>
                <span class="contato-lista__ic"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg></span>
                <div><small>WhatsApp</small><a id="whats-texto" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-ev="whatsapp" data-ev-v="contato"><?= e(whatsapp_formatado()) ?></a></div>
              </li>
<?php if (cfg('email')): ?>
              <li>
                <span class="contato-lista__ic"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></span>
                <div><small>E-mail</small><a href="mailto:<?= e(cfg('email')) ?>" data-ev="email"><?= e(cfg('email')) ?></a></div>
              </li>
<?php endif; ?>
<?php foreach (['instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'github' => 'GitHub'] as $rk => $rn): if (!cfg($rk)) continue;
    $url = cfg($rk); if (!preg_match('~^https?://~i', $url)) $url = 'https://' . ($rk === 'instagram' ? 'instagram.com/' : ($rk === 'github' ? 'github.com/' : 'linkedin.com/in/')) . ltrim($url, '@/'); ?>
              <li>
                <span class="contato-lista__ic"><svg viewBox="0 0 24 24"><path d="M10 14a5 5 0 007 0l3-3a5 5 0 00-7-7l-1 1"/><path d="M14 10a5 5 0 00-7 0l-3 3a5 5 0 007 7l1-1"/></svg></span>
                <div><small><?= e($rn) ?></small><a href="<?= e($url) ?>" target="_blank" rel="noopener" data-ev="social" data-ev-v="<?= e($rk) ?>"><?= e(preg_replace('~^https?://(www\.)?~i', '', $url)) ?></a></div>
              </li>
<?php endforeach; ?>
              <li>
                <span class="contato-lista__ic"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 010 18M12 3a14 14 0 000 18"/></svg></span>
                <div><small>Site</small><span>bvtech.site</span></div>
              </li>
            </ul>
            <a class="btn btn--whats" id="link-whats" href="<?= e($wa) ?>" target="_blank" rel="noopener" data-ev="whatsapp" data-ev-v="botao">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18.2a8.2 8.2 0 01-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1112 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.3-.4.7-1.3a.5.5 0 000-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 00-.7.3 3 3 0 00-.9 2.2 5.2 5.2 0 001.1 2.7 11.8 11.8 0 004.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 001.8-1.2 2.2 2.2 0 00.1-1.2c0-.1-.2-.2-.5-.3z"/></svg>
              Chamar no WhatsApp
            </a>
          </div>

          <form class="form revelar" id="form-contato" novalidate>
            <div class="form__barra"><i></i><i></i><i></i><span>novo-projeto.json</span></div>
            <div class="form__corpo">
              <div class="campo">
                <label for="nome"><span class="chave">"nome"</span>:</label>
                <input id="nome" name="nome" type="text" autocomplete="name" placeholder="Seu nome" required>
              </div>
              <div class="campo">
                <label for="empresa"><span class="chave">"empresa"</span>: <span class="opc">// opcional</span></label>
                <input id="empresa" name="empresa" type="text" autocomplete="organization" placeholder="Nome da empresa">
              </div>
              <div class="campo">
                <label for="servico"><span class="chave">"servico"</span>:</label>
                <select id="servico" name="servico" required>
                  <option value="">Selecione…</option>
                  <option>Site institucional</option>
                  <option>Landing page</option>
                  <option>Loja virtual</option>
                  <option>Sistema web sob medida</option>
                  <option>Automação / integração</option>
                  <option>Hospedagem e manutenção</option>
                  <option>Outro</option>
                </select>
              </div>
              <div class="campo">
                <label for="mensagem"><span class="chave">"mensagem"</span>:</label>
                <textarea id="mensagem" name="mensagem" rows="4" placeholder="Conte um pouco sobre o projeto" required></textarea>
              </div>
              <p class="form__erro" id="form-erro" role="alert"></p>
              <button class="btn btn--largo" type="submit"><span class="mono">▶</span> Enviar pelo WhatsApp</button>
              <p class="form__nota">Abrimos uma conversa no WhatsApp com sua mensagem já preenchida.</p>
            </div>
          </form>
        </div>
      </div>
    </section>
  </main>

  <footer class="rodape">
    <div class="wrap rodape__inner">
      <a class="marca" href="#inicio">
        <span class="marca__tag">&lt;<b>bv</b>/&gt;</span>
        <span class="marca__nome">tecnologias</span>
      </a>
      <p class="mono rodape__meio">feito com <span class="grad">&lt;/&gt;</span> e café</p>
      <p class="rodape__copy">© <?= date('Y') ?> BV Tecnologias. Todos os direitos reservados. <a class="rodape__admin" href="admin/" rel="nofollow">área restrita</a></p>
    </div>
  </footer>

  <a class="whats-flutuante" id="whats-flutuante" href="<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="Falar no WhatsApp" data-ev="whatsapp" data-ev-v="flutuante">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2zm0 18.2a8.2 8.2 0 01-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1112 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 01-3.3-2.9c-.3-.4.3-.4.7-1.3a.5.5 0 000-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 00-.7.3 3 3 0 00-.9 2.2 5.2 5.2 0 001.1 2.7 11.8 11.8 0 004.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 001.8-1.2 2.2 2.2 0 00.1-1.2c0-.1-.2-.2-.5-.3z"/></svg>
  </a>

  <script>window.BV_CONFIG = <?= json_encode(['whatsapp' => preg_replace('/\D/', '', (string)cfg('whatsapp'))], JSON_HEX_TAG) ?>;</script>
  <script src="<?= e(asset('js/main.js')) ?>"></script>
</body>
</html>
