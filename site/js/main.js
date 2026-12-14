(function () {
  "use strict";
  document.documentElement.classList.add("js");

  var semAnimacao = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var cfg = window.BV_CONFIG || {};
  var numero = String(cfg.whatsapp || "").replace(/\D/g, "");

  function linkWhats(texto) {
    return "https://wa.me/" + numero + "?text=" + encodeURIComponent(texto);
  }

  // Esconde links de WhatsApp se não houver número configurado
  ["link-whats", "whats-flutuante", "whats-texto"].forEach(function (id) {
    var el = document.getElementById(id);
    if (el && !numero) el.hidden = true;
  });

  /* ---------- Estatísticas (anônimas, sem cookies) ---------- */
  var API = "api/track.php";
  function enviar(dados) {
    var corpo = JSON.stringify(dados);
    try {
      if (navigator.sendBeacon && navigator.sendBeacon(API, new Blob([corpo], { type: "text/plain" }))) return;
    } catch (e) {}
    try { fetch(API, { method: "POST", body: corpo, keepalive: true, headers: { "Content-Type": "text/plain" } }); } catch (e) {}
  }
  function evento(nome, valor) { enviar({ t: "ev", n: nome, v: valor || "", p: location.pathname }); }
  window.bvEvento = evento;
  (function () {
    var q = new URLSearchParams(location.search);
    enviar({
      t: "pv", p: location.pathname, r: document.referrer,
      us: q.get("utm_source") || "", um: q.get("utm_medium") || "", uc: q.get("utm_campaign") || "",
      w: window.innerWidth, l: navigator.language || ""
    });
    setInterval(function () {
      if (document.visibilityState === "visible") enviar({ t: "hb", p: location.pathname });
    }, 30000);
  })();
  document.addEventListener("click", function (e) {
    var a = e.target.closest("[data-ev]");
    if (a) evento(a.getAttribute("data-ev"), a.getAttribute("data-ev-v"));
  });

  /* ---------- Portfólio: filtros e detalhes ---------- */
  var dadosEl = document.getElementById("projetos-dados");
  var projetos = {};
  if (dadosEl) {
    try { JSON.parse(dadosEl.textContent).forEach(function (p) { projetos[p.id] = p; }); } catch (e) {}
  }
  document.querySelectorAll(".filtro").forEach(function (b) {
    b.addEventListener("click", function () {
      var f = b.getAttribute("data-filtro");
      document.querySelectorAll(".filtro").forEach(function (x) { x.classList.toggle("ativo", x === b); });
      document.querySelectorAll(".proj").forEach(function (c) {
        c.hidden = !(f === "*" || c.getAttribute("data-categoria") === f);
      });
    });
  });
  var modal = document.getElementById("modal-projeto");
  function abrirProjeto(id) {
    var p = projetos[id];
    if (!p || !modal) return;
    var $ = function (i) { return document.getElementById(i); };
    $("modal-arquivo").textContent = (p.titulo || "projeto").toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "") + ".md";
    $("modal-titulo").textContent = p.titulo;
    $("modal-cat").textContent = p.categoria || "";
    $("modal-cat").hidden = !p.categoria;
    $("modal-cliente").textContent = p.cliente ? "Cliente: " + p.cliente : "";
    $("modal-cliente").hidden = !p.cliente;
    var desc = $("modal-desc"); desc.textContent = "";
    String(p.descricao || "").split(/\n\s*\n|\n/).forEach(function (par) {
      if (!par.trim()) return;
      var el = document.createElement("p"); el.textContent = par.trim(); desc.appendChild(el);
    });
    var techs = $("modal-techs"); techs.textContent = "";
    (p.tecnologias || []).forEach(function (t) { var s = document.createElement("span"); s.textContent = t; techs.appendChild(s); });
    var img = $("modal-img"); img.textContent = "";
    if (p.imagem) {
      var im = document.createElement("img"); im.src = p.imagem; im.alt = "Imagem do projeto " + p.titulo; img.appendChild(im);
      img.hidden = false;
    } else img.hidden = true;
    var link = $("modal-link");
    if (p.link) { link.href = p.link; link.hidden = false; link.onclick = function () { evento("projeto_link", p.titulo); }; }
    else link.hidden = true;
    if (typeof modal.showModal === "function") modal.showModal(); else modal.setAttribute("open", "");
    evento("projeto", p.titulo);
  }
  document.querySelectorAll(".proj").forEach(function (c) {
    c.addEventListener("click", function () { abrirProjeto(c.getAttribute("data-id")); });
  });
  if (modal) {
    modal.querySelector(".modal__fechar").addEventListener("click", function () { modal.close(); });
    modal.addEventListener("click", function (e) { if (e.target === modal) modal.close(); });
  }

  var ano = document.getElementById("ano");
  if (ano) ano.textContent = new Date().getFullYear();

  // Menu mobile
  var topo = document.getElementById("topo");
  var btn = document.querySelector(".menu-btn");
  var menu = document.getElementById("menu");
  function fecharMenu() {
    menu.classList.remove("aberto");
    topo.classList.remove("menu-aberto");
    btn.setAttribute("aria-expanded", "false");
    btn.setAttribute("aria-label", "Abrir menu");
  }
  if (btn && menu) {
    btn.addEventListener("click", function () {
      var aberto = menu.classList.toggle("aberto");
      topo.classList.toggle("menu-aberto", aberto);
      btn.setAttribute("aria-expanded", aberto);
      btn.setAttribute("aria-label", aberto ? "Fechar menu" : "Abrir menu");
    });
    menu.addEventListener("click", function (e) { if (e.target.closest("a")) fecharMenu(); });
  }

  // Topo ao rolar
  function aoRolar() { topo.classList.toggle("rolado", window.scrollY > 10); }
  window.addEventListener("scroll", aoRolar, { passive: true });
  aoRolar();

  // Link ativo no menu
  var links = Array.prototype.slice.call(document.querySelectorAll(".menu a:not(.btn)"));
  if ("IntersectionObserver" in window) {
    var obsSecao = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (en) {
        if (!en.isIntersecting) return;
        links.forEach(function (a) { a.classList.toggle("ativo", a.getAttribute("href") === "#" + en.target.id); });
      });
    }, { rootMargin: "-45% 0px -50% 0px" });
    document.querySelectorAll("main section[id]").forEach(function (s) { obsSecao.observe(s); });
  }

  // Animação de entrada
  var itens = document.querySelectorAll(".revelar");
  if ("IntersectionObserver" in window && !semAnimacao) {
    var obs = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add("visivel"); obs.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    itens.forEach(function (el, i) {
      el.style.transitionDelay = (i % 3) * 70 + "ms";
      obs.observe(el);
    });
  } else {
    itens.forEach(function (el) { el.classList.add("visivel"); });
  }

  // Palavra digitando no título
  var alvo = document.getElementById("digitando");
  var palavras = ["sites", "sistemas", "lojas virtuais", "automações", "landing pages"];
  if (alvo && !semAnimacao) {
    var pi = 0, ci = palavras[0].length, apagando = true;
    (function passo() {
      var p = palavras[pi];
      if (apagando) {
        ci--;
        alvo.textContent = p.slice(0, ci);
        if (ci === 0) { apagando = false; pi = (pi + 1) % palavras.length; }
        setTimeout(passo, 45);
      } else {
        p = palavras[pi];
        ci++;
        alvo.textContent = p.slice(0, ci);
        if (ci === p.length) { apagando = true; setTimeout(passo, 2200); }
        else setTimeout(passo, 85);
      }
    })();
  }

  // Terminal animado
  var term = document.getElementById("terminal");
  var linhas = [
    '<span class="info">› analisando o negócio…</span>',
    '<span class="ok">✔</span> briefing concluído',
    '<span class="ok">✔</span> layout aprovado <span class="info">(desktop + mobile)</span>',
    '<span class="ok">✔</span> SEO configurado',
    '<span class="ok">✔</span> integração com WhatsApp',
    '<span class="ok">✔</span> HTTPS ativo',
    '',
    '<span class="p">➜</span> <span class="cmd">bv deploy</span> <span class="b">--prod</span>',
    '<span class="ok">✔ online:</span> <span class="dest">sua-empresa.com.br</span> 🚀'
  ];
  if (term) {
    if (semAnimacao) {
      linhas.forEach(function (h) { var p = document.createElement("p"); p.className = "ln"; p.innerHTML = h || "&nbsp;"; term.appendChild(p); });
    } else {
      var li = 0;
      var inicial = term.innerHTML;
      (function proxima() {
        if (li < linhas.length) {
          var p = document.createElement("p");
          p.className = "ln";
          p.innerHTML = linhas[li] || "&nbsp;";
          term.appendChild(p);
          li++;
          setTimeout(proxima, li === 7 ? 900 : 520);
        } else {
          setTimeout(function () { term.innerHTML = inicial; li = 0; setTimeout(proxima, 700); }, 5200);
        }
      })();
    }
  }

  // Spotlight nos cards
  document.querySelectorAll(".card, .bento__item").forEach(function (el) {
    el.addEventListener("pointermove", function (e) {
      var r = el.getBoundingClientRect();
      el.style.setProperty("--mx", e.clientX - r.left + "px");
      el.style.setProperty("--my", e.clientY - r.top + "px");
    });
  });

  // Formulário -> WhatsApp
  var form = document.getElementById("form-contato");
  var erro = document.getElementById("form-erro");
  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var faltando = [];
      ["nome", "servico", "mensagem"].forEach(function (n) {
        var campo = form.elements[n];
        var vazio = !campo.value.trim();
        campo.classList.toggle("invalido", vazio);
        if (vazio) faltando.push(campo);
      });
      if (faltando.length) {
        erro.textContent = "// preencha os campos obrigatórios";
        faltando[0].focus();
        return;
      }
      if (!numero) { erro.textContent = "// WhatsApp ainda não configurado"; return; }
      erro.textContent = "";
      var f = form.elements;
      var texto =
        "Olá! Vim pelo site da BV Tecnologias.\n\n" +
        "*Nome:* " + f.nome.value.trim() + "\n" +
        (f.empresa.value.trim() ? "*Empresa:* " + f.empresa.value.trim() + "\n" : "") +
        "*Serviço:* " + f.servico.value + "\n\n" +
        f.mensagem.value.trim();
      evento("formulario", f.servico.value);
      window.open(linkWhats(texto), "_blank", "noopener");
    });
  }
})();
