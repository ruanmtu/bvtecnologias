(function () {
  "use strict";
  document.documentElement.classList.add("js");

  var cfg = window.BV_CONFIG || {};
  var numero = String(cfg.whatsapp || "").replace(/\D/g, "");

  function linkWhats(texto) {
    var base = numero ? "https://wa.me/" + numero : "https://wa.me/";
    return base + "?text=" + encodeURIComponent(texto);
  }

  // Links de WhatsApp (escondidos enquanto não houver número configurado)
  ["link-whats", "whats-flutuante"].forEach(function (id) {
    var el = document.getElementById(id);
    if (!el) return;
    if (numero) el.href = linkWhats(cfg.mensagemPadrao || "");
    else el.hidden = true;
  });

  // Ano no rodapé
  var ano = document.getElementById("ano");
  if (ano) ano.textContent = new Date().getFullYear();

  // Menu mobile
  var btn = document.querySelector(".menu-btn");
  var menu = document.getElementById("menu");
  if (btn && menu) {
    btn.addEventListener("click", function () {
      var aberto = menu.classList.toggle("aberto");
      btn.setAttribute("aria-expanded", aberto);
      btn.setAttribute("aria-label", aberto ? "Fechar menu" : "Abrir menu");
    });
    menu.addEventListener("click", function (e) {
      if (e.target.tagName === "A") {
        menu.classList.remove("aberto");
        btn.setAttribute("aria-expanded", "false");
      }
    });
  }

  // Borda do topo ao rolar
  var topo = document.getElementById("topo");
  function aoRolar() { topo.classList.toggle("rolado", window.scrollY > 10); }
  window.addEventListener("scroll", aoRolar, { passive: true });
  aoRolar();

  // Animação de entrada
  var itens = document.querySelectorAll(".revelar");
  if ("IntersectionObserver" in window) {
    var obs = new IntersectionObserver(function (entradas) {
      entradas.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add("visivel"); obs.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    itens.forEach(function (el) { obs.observe(el); });
  } else {
    itens.forEach(function (el) { el.classList.add("visivel"); });
  }

  // Formulário -> WhatsApp
  var form = document.getElementById("form-contato");
  var erro = document.getElementById("form-erro");
  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var obrig = ["nome", "servico", "mensagem"];
      var faltando = [];
      obrig.forEach(function (n) {
        var campo = form.elements[n];
        var vazio = !campo.value.trim();
        campo.classList.toggle("invalido", vazio);
        if (vazio) faltando.push(campo);
      });
      if (faltando.length) {
        erro.textContent = "Preencha os campos obrigatórios.";
        faltando[0].focus();
        return;
      }
      if (!numero) {
        erro.textContent = "Contato pelo WhatsApp ainda não configurado.";
        return;
      }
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
