<!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>SICOF | Compra en el supermercado sin filas</title>
<meta name="description" content="SICOF: escanea tus productos, paga con tu tarjeta SICOF y sal con tu código QR, sin filas.">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('styles.css') }}"></head>
<body>
<header class="top"><div class="wrap">
  <a class="brand" href="{{ url('/') }}"><img src="{{ asset('logo.jpeg') }}" alt="SICOF"></a>
  <nav class="main" aria-label="Principal">
    <a href="#catalogo">Productos</a><a href="#resenas">Reseñas</a>
    <button class="lnk" id="walletopen">Mi tarjeta · <span id="saldo">$0</span></button>
    <span id="quien" style="padding:8px 4px;color:var(--muted)"></span>
    <form method="POST" action="{{ url('/logout') }}" style="display:inline">@csrf<button class="lnk cartbtn" type="submit">Cerrar sesión</button></form> <button class="lnk cartbtn" id="cartopen">Carrito (<span id="cn">0</span>)</button>
  </nav></div></header>
<section class="hero"><div class="wrap">
  <nav class="crumbs" aria-label="Ruta de navegación"><ol id="crumbs"><li><a href="{{ url('/') }}">Inicio</a></li></ol></nav>
  <h1>Tu mercado <span class="typed" id="typed" aria-live="polite"></span></h1>
  <p id="hola">Escanea tus productos, paga con tu tarjeta SICOF y sal con tu código QR. Precios en pesos colombianos.</p>
  <a class="btn" href="#catalogo">Empezar mi compra</a><a class="btn alt" href="#resenas">Ver reseñas</a>
</div></section>
<main class="wrap">
  <section class="block" id="catalogo">
    <h2>Productos</h2><p class="sub">Elige lo que necesitas, o escanea el código de barras del producto.</p>
    <div class="tools"><div class="chips" id="chips"></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn sec" id="scanopen">Escanear código de barras</button>
      <input id="psearch" type="search" placeholder="Buscar producto" aria-label="Buscar producto"></div></div>
    <div class="cards" id="cards"></div>
  </section>
  <section class="block" id="resenas">
    <h2>Reseñas de clientes</h2><p class="sub" id="ravg"></p><div id="rlist"></div>
    <form class="grid" id="rform" novalidate>
      <label>Tu nombre<input id="rname" maxlength="40" required></label>
      <label>Calificación<select id="rstars"><option value="5">5 estrellas</option><option value="4">4 estrellas</option><option value="3">3 estrellas</option><option value="2">2 estrellas</option><option value="1">1 estrella</option></select></label>
      <label style="grid-column:1/-1">Tu experiencia<textarea id="rtext" rows="3" maxlength="300" required></textarea></label>
      <div><button class="btn sec" type="submit">Publicar reseña</button></div>
    </form><p class="msg" id="rmsg" role="status"></p>
  </section>
</main>

<dialog id="cart"><div class="in">
  <h2>Tu carrito</h2><div id="clines"></div>
  <p class="total">Total: <span id="ctotal">$0</span></p>
  <p class="sub" style="margin:0">Saldo de tu tarjeta: <b id="csaldo">$0</b></p><p class="msg" id="cmsg" role="status"></p>
  <button class="btn sec" id="cbuy">Pagar con mi tarjeta</button> <button class="btn small" id="cgo" hidden>Recargar ahora</button> <button class="btn small" id="cclose">Seguir comprando</button>
</div></dialog>

<dialog id="wallet"><div class="in">
  <div class="tarj" id="tarj"></div>
  <h3>Recargar saldo</h3>
  <div class="chips" id="recchips" style="margin-bottom:10px"></div>
  <form class="grid" id="recform" novalidate>
    <label>Otro valor (COP)<input id="recmonto" type="number" min="5000" max="1000000" step="1000"></label>
    <div><button class="btn sec" type="submit">Recargar</button></div>
  </form><p class="msg" id="recmsg" role="status"></p>
  <p class="sub" style="font-size:.85rem">Demostración: aquí se conectaría una pasarela de pago (PSE, Nequi o tarjeta bancaria).</p>
  <h3>Movimientos</h3><div id="movs"></div>
  <h3>Mis compras</h3><div id="compras"></div>
  <p><button class="btn small" id="wclose">Cerrar</button></p>
</div></dialog>

<dialog id="qrd"><div class="in" style="text-align:center">
  <h2 id="qrt">¡Pago exitoso!</h2><p class="sub" id="qrinfo"></p>
  <div class="qrbox" id="qrbox"></div>
  <p><b id="qrcod" style="letter-spacing:.06em"></b></p>
  <p class="sub">Muestra este código QR en la salida para que lo escaneen. Solo sirve una vez.</p>
  <button class="btn sec" id="qrclose">Listo</button>
</div></dialog>
<footer>© 2026 SICOF · Compras sin filas</footer>
<script src="{{ asset('qr.js') }}"></script>
<script src="{{ asset('scanner.js') }}"></script>
<script>
"use strict";
const $ = s => document.querySelector(s);
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const cop = n => new Intl.NumberFormat("es-CO", {style: "currency", currency: "COP", maximumFractionDigits: 0}).format(n);
const fecha = t => new Date(t).toLocaleString("es-CO", {dateStyle: "short", timeStyle: "short"});
const esc = s => String(s).replace(/[&<>"']/g, c => ({"&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"}[c]));
const say = (el, t, ok) => { el.textContent = t; el.className = "msg " + (ok ? "ok" : "err"); };

let state = { usuario: null, categorias: [], productos: [], tarjeta: { numero: "", saldo: 0, movs: [] }, pedidos: [], resenas: [] };
let carro = {};
let cat = "Todos";

const frases = ["sin filas.", "desde tu celular.", "listo en minutos.", "a buen precio."], typed = $("#typed");
if (matchMedia("(prefers-reduced-motion: reduce)").matches) { typed.textContent = frases[0]; typed.style.borderRight = "0"; }
else { let f = 0, i = 0, b = false; const tick = () => { const t = frases[f]; i += b ? -1 : 1; typed.textContent = t.slice(0, i); let d = b ? 40 : 90;
  if (!b && i === t.length) { b = true; d = 1400; } else if (b && i === 0) { b = false; f = (f + 1) % frases.length; d = 400; } setTimeout(tick, d); }; tick(); }
const nombres = {"#catalogo": "Productos", "#resenas": "Reseñas"};
const crumbs = () => { const n = nombres[location.hash]; $("#crumbs").innerHTML = '<li><a href="{{ url('/') }}">Inicio</a></li>' + (n ? `<li aria-current="page">${n}</li>` : ""); };
addEventListener("hashchange", crumbs); crumbs();

async function req(url, method = "GET", body = null) {
  const opts = { method, headers: { "X-CSRF-TOKEN": csrf, "Accept": "application/json" } };
  if (body !== null) { opts.headers["Content-Type"] = "application/json"; opts.body = JSON.stringify(body); }
  const res = await fetch(url, opts);
  const data = await res.json().catch(() => ({}));
  return { status: res.status, data };
}

async function cargarEstado() {
  const { status, data } = await req("{{ url('/api/tienda') }}");
  if (status === 401) { location.href = "{{ url('/acceso') }}"; return; }
  state = data;
  pintarCuenta(); pintarChips(); pintarCat(); pintarCarro(); pintarTarjeta(); pintarReseñas();
}

function pintarCuenta() {
  if (!state.usuario) return;
  const n = state.usuario.nombre.split(" ")[0];
  $("#quien").textContent = n;
  $("#saldo").textContent = cop(state.tarjeta.saldo);
  $("#hola").textContent = `Hola, ${n}. Escanea tus productos, paga con tu tarjeta y sal con tu QR.`;
}

function pintarChips() {
  const cats = ["Todos", ...(state.categorias || [])];
  $("#chips").innerHTML = cats.map(c => `<button class="chip" data-c="${esc(c)}" aria-pressed="${c === cat}">${esc(c)}</button>`).join("");
}

function pintarCat() {
  const q = $("#psearch").value.trim().toLowerCase();
  const l = (state.productos || []).filter(p => (cat === "Todos" || p.cat === cat) && p.nombre.toLowerCase().includes(q));
  $("#cards").innerHTML = l.length ? l.map(p => `<article class="card"><span class="cat">${esc(p.cat)}</span><h3>${esc(p.nombre)}</h3>
    <span class="price">${cop(p.precio)}</span><small>${p.stock > 0 ? p.stock + " disponibles" : "Agotado"}</small>
    <button class="btn sec" data-add="${p.id}" ${p.stock < 1 ? "disabled" : ""}>Agregar al carrito</button></article>`).join("")
    : '<p class="empty">No encontramos productos con ese filtro. Prueba con otra categoría.</p>';
}

$("#chips").onclick = e => { if (e.target.dataset.c) { cat = e.target.dataset.c; pintarChips(); pintarCat(); } };
$("#psearch").oninput = pintarCat;

$("#scanopen").onclick = () => Scanner.abrir({
  titulo: "Escanear código de barras", numerico: true,
  formatos: ["ean_13", "ean_8", "upc_a", "upc_e", "code_128", "code_39"],
  alLeer: cod => {
    const p = (state.productos || []).find(x => x.codigo && x.codigo === cod);
    if (!p) return {ok: false, msg: `No encontramos un producto con el código ${cod}.`};
    return setQ(p.id, 1) ? {ok: true, msg: `Agregado al carrito: ${p.nombre}`} : {ok: false, msg: `${p.nombre}: no hay más unidades disponibles.`};
  }});

function pintarCarro() {
  const P = state.productos || [];
  let total = 0, n = 0;
  $("#clines").innerHTML = Object.entries(carro).map(([id, q]) => {
    const p = P.find(x => x.id == id); if (!p) return "";
    total += p.precio * q; n += q;
    return `<div class="line"><span>${esc(p.nombre)}<br><small>${cop(p.precio)}</small></span><span class="qty"><button data-m="${id}" aria-label="Quitar uno">−</button> ${q} <button data-p="${id}" aria-label="Agregar uno">+</button></span></div>`;
  }).join("") || '<p class="empty">Tu carrito está vacío. Agrega productos del catálogo.</p>';
  $("#ctotal").textContent = cop(total);
  $("#cn").textContent = n;
  $("#csaldo").textContent = cop(state.tarjeta.saldo);
}

function setQ(id, d) {
  const p = (state.productos || []).find(x => x.id == id); if (!p) return false;
  const antes = carro[id] || 0, q = Math.max(0, Math.min(p.stock, antes + d));
  q ? carro[id] = q : delete carro[id];
  pintarCarro();
  return q !== antes;
}

$("#cards").onclick = e => { if (e.target.dataset.add) { setQ(e.target.dataset.add, 1); abrirCarro(); } };
$("#clines").onclick = e => { if (e.target.dataset.p) setQ(e.target.dataset.p, 1); if (e.target.dataset.m) setQ(e.target.dataset.m, -1); };
function abrirCarro() { say($("#cmsg"), ""); $("#cgo").hidden = true; pintarCarro(); if (!$("#cart").open) $("#cart").showModal(); }
$("#cartopen").onclick = abrirCarro;
$("#cclose").onclick = () => $("#cart").close();
$("#cgo").onclick = () => { $("#cart").close(); abrirTarjeta(); };

$("#cbuy").onclick = async () => {
  const items = Object.entries(carro).map(([id, cant]) => ({ id: Number(id), cant: Number(cant) }));
  if (!items.length) return say($("#cmsg"), "Tu carrito está vacío.");
  const { data } = await req("{{ url('/api/pagar') }}", "POST", { items });
  if (!data.ok) { say($("#cmsg"), data.error || "No se pudo completar el pago."); $("#cgo").hidden = !data.falta; return; }
  carro = {};
  $("#cart").close();
  await cargarEstado();
  mostrarQR(data.pedido, true);
};

const MONTOS = [10000, 20000, 50000, 100000];
$("#recchips").innerHTML = MONTOS.map(m => `<button class="chip" data-m="${m}" type="button">${cop(m)}</button>`).join("");
$("#recchips").onclick = e => { if (e.target.dataset.m) $("#recmonto").value = e.target.dataset.m; };

function pintarTarjeta() {
  const c = state.tarjeta || { numero: "", saldo: 0, movs: [] };
  $("#tarj").innerHTML = `<small>Tarjeta SICOF</small><b class="num">${esc(c.numero)}</b><span>${esc(state.usuario?.nombre || "")}</span><strong>${cop(c.saldo)}</strong>`;
  $("#movs").innerHTML = (c.movs && c.movs.length) ? c.movs.slice(0, 8).map(m => {
    const suma = m.tipo === "recarga";
    return `<div class="line"><span>${suma ? "Recarga" : "Pago"} <small>${fecha(m.fecha)}</small></span><b class="${suma ? "pos" : "neg"}">${suma ? "+" : "−"}${cop(m.monto)}</b></div>`;
  }).join("") : '<p class="empty">Aún no tienes movimientos.</p>';

  const mis = state.pedidos || [];
  $("#compras").innerHTML = mis.length ? mis.slice(0, 8).map(p => `<div class="line"><span>${cop(p.total)} <small>${fecha(p.fecha)} · <span class="tag">${esc(p.estado)}</span></small></span>
    <button class="btn small" data-qr="${p.id}">Ver QR</button></div>`).join("") : '<p class="empty">Aún no tienes compras.</p>';
}

function abrirTarjeta() { say($("#recmsg"), ""); pintarTarjeta(); if (!$("#wallet").open) $("#wallet").showModal(); }
$("#walletopen").onclick = abrirTarjeta;
$("#wclose").onclick = () => $("#wallet").close();

$("#recform").onsubmit = async e => {
  e.preventDefault();
  const monto = Number($("#recmonto").value);
  if (!Number.isInteger(monto) || monto < 5000 || monto > 1000000) return say($("#recmsg"), "Recarga entre $5.000 y $1.000.000, sin decimales.");
  const { status, data } = await req("{{ url('/api/recargar') }}", "POST", { monto });
  if (status >= 400 || !data.ok) return say($("#recmsg"), data.message || data.msg || "Error en la recarga.");
  $("#recform").reset();
  await cargarEstado();
  say($("#recmsg"), data.msg, true);
};

$("#compras").onclick = e => { const p = (state.pedidos || []).find(x => x.id == e.target.dataset.qr); if (p) mostrarQR(p, false); };

function mostrarQR(p, nuevo) {
  $("#qrt").textContent = nuevo ? "¡Pago exitoso!" : "Tu código QR de salida";
  $("#qrinfo").textContent = `${cop(p.total)} · ${fecha(p.fecha)} · ${p.estado}`;
  $("#qrbox").innerHTML = QR.svg(p.codigo); $("#qrcod").textContent = p.codigo;
  if ($("#wallet").open) $("#wallet").close(); $("#qrd").showModal();
}
$("#qrclose").onclick = () => $("#qrd").close();

function pintarReseñas() {
  const reseñas = state.resenas || [];
  $("#rlist").innerHTML = reseñas.map(r => `<article class="rev"><div class="stars" aria-label="${r.estrellas} de 5">${"★".repeat(r.estrellas)}${"☆".repeat(5 - r.estrellas)}</div><p>${esc(r.texto)}</p><small>${esc(r.nombre)} · ${new Date(r.fecha).toLocaleDateString("es-CO")}</small></article>`).join("");
  const prom = reseñas.reduce((a, r) => a + r.estrellas, 0) / (reseñas.length || 1);
  $("#ravg").textContent = reseñas.length ? `${prom.toFixed(1)} de 5 · ${reseñas.length} reseña${reseñas.length === 1 ? "" : "s"}` : "Aún no hay reseñas. Cuéntanos tu experiencia y sé el primero.";
}

$("#rform").onsubmit = async e => {
  e.preventDefault();
  const nombre = $("#rname").value.trim(), texto = $("#rtext").value.trim(), estrellas = Number($("#rstars").value);
  if (!nombre || texto.length < 10) return say($("#rmsg"), "Escribe tu nombre y una reseña de al menos 10 caracteres.");
  const { status, data } = await req("{{ url('/api/resenas') }}", "POST", { nombre, texto, estrellas });
  if (status >= 400 || !data.ok) return say($("#rmsg"), data.message || "No se pudo publicar la reseña.");
  $("#rform").reset();
  await cargarEstado();
  say($("#rmsg"), data.msg, true);
};

cargarEstado();
addEventListener("pageshow", e => { if (e.persisted) location.reload(); });
</script>
</body></html>