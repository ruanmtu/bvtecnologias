(function () {
  "use strict";
  var D = window.BV_STATS || { serie: [], horas: [] };
  var NS = "http://www.w3.org/2000/svg";
  var COR = { vis: "#0ea5c4", pv: "#8b5cf6" };
  var fmt = new Intl.NumberFormat("pt-BR");

  function el(tag, attrs, pai) {
    var n = document.createElementNS(NS, tag);
    for (var k in attrs) n.setAttribute(k, attrs[k]);
    if (pai) pai.appendChild(n);
    return n;
  }
  function escalaMax(v) {
    if (v <= 4) return 4;
    var p = Math.pow(10, Math.floor(Math.log10(v)));
    var passos = [1, 2, 2.5, 5, 10];
    for (var i = 0; i < passos.length; i++) if (passos[i] * p * 4 >= v) return passos[i] * p * 4;
    return Math.ceil(v / p) * p;
  }
  function tooltip(box) {
    var t = document.createElement("div");
    t.className = "tip";
    t.hidden = true;
    box.appendChild(t);
    return t;
  }
  function posTip(t, box, x, y) {
    t.hidden = false;
    var bw = box.clientWidth, tw = t.offsetWidth;
    var left = Math.min(Math.max(x + 14, 0), bw - tw - 4);
    if (x + 14 + tw > bw) left = Math.max(x - tw - 14, 0);
    t.style.left = left + "px";
    t.style.top = Math.max(y - 10, 0) + "px";
  }

  /* ---------- Linha: visitantes e visualizações ---------- */
  function linha() {
    var box = document.getElementById("grafico");
    if (!box) return;
    box.textContent = "";
    var dados = D.serie;
    var W = box.clientWidth || 800, H = 280, m = { t: 16, r: 16, b: 30, l: 40 };
    var iw = W - m.l - m.r, ih = H - m.t - m.b;
    var max = escalaMax(Math.max(1, Math.max.apply(null, dados.map(function (d) { return Math.max(d.vis, d.pv); }))));
    var n = dados.length;
    var x = function (i) { return m.l + (n === 1 ? iw / 2 : (i / (n - 1)) * iw); };
    var y = function (v) { return m.t + ih - (v / max) * ih; };
    var svg = el("svg", { viewBox: "0 0 " + W + " " + H, width: W, height: H }, box);

    for (var g = 0; g <= 4; g++) {
      var gv = (max / 4) * g, gy = y(gv);
      el("line", { x1: m.l, x2: W - m.r, y1: gy, y2: gy, class: g === 0 ? "eixo" : "grade" }, svg);
      var tx = el("text", { x: m.l - 8, y: gy + 4, "text-anchor": "end", class: "rot" }, svg);
      tx.textContent = fmt.format(gv);
    }
    var passo = Math.max(1, Math.ceil(n / Math.max(2, Math.floor(iw / 70))));
    dados.forEach(function (d, i) {
      if (i % passo !== 0 && i !== n - 1) return;
      if (i !== n - 1 && n - 1 - i < passo * 0.6) return;
      var t = el("text", { x: x(i), y: H - 8, "text-anchor": i === 0 ? "start" : (i === n - 1 ? "end" : "middle"), class: "rot" }, svg);
      t.textContent = d.x;
    });

    var defs = el("defs", {}, svg);
    ["vis", "pv"].forEach(function (k) {
      var lg = el("linearGradient", { id: "g-" + k, x1: 0, x2: 0, y1: 0, y2: 1 }, defs);
      el("stop", { offset: "0", "stop-color": COR[k], "stop-opacity": k === "vis" ? .28 : .14 }, lg);
      el("stop", { offset: "1", "stop-color": COR[k], "stop-opacity": 0 }, lg);
    });
    ["pv", "vis"].forEach(function (k) {
      var pts = dados.map(function (d, i) { return x(i) + "," + y(d[k]); });
      el("path", { d: "M" + x(0) + "," + y(0) + " L" + pts.join(" L") + " L" + x(n - 1) + "," + y(0) + " Z", fill: "url(#g-" + k + ")" }, svg);
      el("polyline", { points: pts.join(" "), fill: "none", stroke: COR[k], "stroke-width": 2, "stroke-linejoin": "round", "stroke-linecap": "round" }, svg);
    });

    var cruz = el("line", { y1: m.t, y2: m.t + ih, class: "cruz", visibility: "hidden" }, svg);
    var pontos = { vis: el("circle", { r: 5, fill: COR.vis, stroke: "#10141f", "stroke-width": 2, visibility: "hidden" }, svg),
                   pv: el("circle", { r: 5, fill: COR.pv, stroke: "#10141f", "stroke-width": 2, visibility: "hidden" }, svg) };
    var tip = tooltip(box);
    var alvo = el("rect", { x: m.l, y: m.t, width: iw, height: ih, fill: "transparent" }, svg);
    function mover(ev) {
      var r = svg.getBoundingClientRect();
      var px = (ev.clientX - r.left) * (W / r.width);
      var i = n === 1 ? 0 : Math.round(((px - m.l) / iw) * (n - 1));
      i = Math.max(0, Math.min(n - 1, i));
      var d = dados[i], cx = x(i);
      cruz.setAttribute("x1", cx); cruz.setAttribute("x2", cx); cruz.setAttribute("visibility", "visible");
      ["vis", "pv"].forEach(function (k) {
        pontos[k].setAttribute("cx", cx); pontos[k].setAttribute("cy", y(d[k])); pontos[k].setAttribute("visibility", "visible");
      });
      tip.innerHTML = "";
      var h = document.createElement("strong"); h.textContent = d.x; tip.appendChild(h);
      [["vis", "Visitantes"], ["pv", "Visualizações"]].forEach(function (s) {
        var l = document.createElement("div");
        var i2 = document.createElement("i"); i2.style.background = COR[s[0]]; l.appendChild(i2);
        l.appendChild(document.createTextNode(s[1] + ": "));
        var b = document.createElement("b"); b.textContent = fmt.format(d[s[0]]); l.appendChild(b);
        tip.appendChild(l);
      });
      posTip(tip, box, cx * (r.width / W), y(Math.max(d.vis, d.pv)) * (r.height / H));
    }
    function sair() {
      tip.hidden = true; cruz.setAttribute("visibility", "hidden");
      pontos.vis.setAttribute("visibility", "hidden"); pontos.pv.setAttribute("visibility", "hidden");
    }
    alvo.addEventListener("pointermove", mover);
    alvo.addEventListener("pointerdown", mover);
    alvo.addEventListener("pointerleave", sair);
  }

  /* ---------- Barras: horários ---------- */
  function horas() {
    var box = document.getElementById("horas");
    if (!box) return;
    box.textContent = "";
    var dados = D.horas;
    var W = box.clientWidth || 800, H = 200, m = { t: 12, r: 8, b: 26, l: 36 };
    var iw = W - m.l - m.r, ih = H - m.t - m.b;
    var max = escalaMax(Math.max(1, Math.max.apply(null, dados)));
    var svg = el("svg", { viewBox: "0 0 " + W + " " + H, width: W, height: H }, box);
    var bw = iw / 24, larg = Math.max(4, Math.min(bw - 2, 22));
    var y = function (v) { return m.t + ih - (v / max) * ih; };
    for (var g = 0; g <= 2; g++) {
      var gv = (max / 2) * g, gy = y(gv);
      el("line", { x1: m.l, x2: W - m.r, y1: gy, y2: gy, class: g === 0 ? "eixo" : "grade" }, svg);
      var t = el("text", { x: m.l - 8, y: gy + 4, "text-anchor": "end", class: "rot" }, svg);
      t.textContent = fmt.format(gv);
    }
    var tip = tooltip(box);
    var pico = dados.indexOf(Math.max.apply(null, dados));
    dados.forEach(function (v, h) {
      var cx = m.l + bw * h + bw / 2;
      if (v > 0) {
        var alt = Math.max(2, (v / max) * ih), topo = m.t + ih - alt, r = Math.min(4, larg / 2, alt);
        var x0 = cx - larg / 2, x1 = cx + larg / 2, base = m.t + ih;
        el("path", { d: "M" + x0 + "," + base + " V" + (topo + r) + " Q" + x0 + "," + topo + " " + (x0 + r) + "," + topo +
          " H" + (x1 - r) + " Q" + x1 + "," + topo + " " + x1 + "," + (topo + r) + " V" + base + " Z",
          fill: COR.vis, "fill-opacity": h === pico ? 1 : .55 }, svg);
      }
      if (h % 3 === 0) {
        var tx = el("text", { x: cx, y: H - 8, "text-anchor": "middle", class: "rot" }, svg);
        tx.textContent = h + "h";
      }
      var hit = el("rect", { x: m.l + bw * h, y: m.t, width: bw, height: ih, fill: "transparent" }, svg);
      hit.addEventListener("pointerenter", function (ev) {
        var r = svg.getBoundingClientRect();
        tip.innerHTML = "";
        var s = document.createElement("strong"); s.textContent = (h < 10 ? "0" : "") + h + "h – " + (h < 9 ? "0" : "") + (h + 1) + "h"; tip.appendChild(s);
        var l = document.createElement("div"); l.textContent = fmt.format(v) + " visualizações"; tip.appendChild(l);
        posTip(tip, box, cx * (r.width / W), y(v) * (r.height / H));
      });
      hit.addEventListener("pointerleave", function () { tip.hidden = true; });
    });
  }

  function desenhar() { linha(); horas(); }
  desenhar();
  var to;
  window.addEventListener("resize", function () { clearTimeout(to); to = setTimeout(desenhar, 150); });

  /* ---------- Online agora ---------- */
  var on = document.getElementById("online");
  if (on) {
    setInterval(function () {
      if (document.visibilityState !== "visible") return;
      fetch("online.php", { credentials: "same-origin", cache: "no-store" })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { if (j && typeof j.online === "number") on.textContent = fmt.format(j.online); })
        .catch(function () {});
    }, 20000);
  }
})();
