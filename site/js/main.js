(function () {
  "use strict";
  document.documentElement.classList.add("js");

  var semAnimacao = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var cfg = window.BV_CONFIG || {};
  var numero = String(cfg.whatsapp || "").replace(/\D/g, "");

  function linkWhats(texto) {
    return "https://wa.me/" + numero + "?text=" + encodeURIComponent(texto);
  }

  // Links de WhatsApp
  ["link-whats", "whats-flutuante", "whats-texto"].forEach(function (id) {
    var el = document.getElementById(id);
    if (!el) return;
    if (numero) el.href = linkWhats(cfg.mensagemPadrao || "");
    else el.hidden = true;
  });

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
      window.open(linkWhats(texto), "_blank", "noopener");
    });
  }
})();
