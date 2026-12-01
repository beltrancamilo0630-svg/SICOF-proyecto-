<!DOCTYPE html>
<html lang="es"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Panel de administración | SICOF</title><meta name="robots" content="noindex">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('styles.css') }}"></head>
<body class="admin">
<div class="shell">
  <aside class="side">
    <div class="lg"><img src="{{ asset('logo.jpeg') }}" alt="SICOF"></div><small>Panel de administración<br><b id="aquien"></b></small>
    <button data-t="resumen" aria-current="true">Resumen</button><button data-t="productos">Productos</button>
    <button data-t="pedidos">Pedidos</button><button data-t="reportes">Reportes</button>
    <button data-t="notifs">Notificaciones<span class="badge" id="nbadge" hidden></span></button>
    <button data-t="usuarios">Clientes</button>
    <form method="POST" action="{{ url('/logout') }}" style="margin-top:auto">@csrf<button class="out" type="submit" style="width:100%">Cerrar sesión</button></form>
  </aside>
  <main class="main-a">
    <section data-s="resumen"><h1>Resumen</h1><div class="stats" id="stats"></div>
      <div class="panel"><h2>Stock bajo (menos de 30)</h2><div class="tablewrap"><table><thead><tr><th>Producto</th><th>Stock</th></tr></thead><tbody id="low"></tbody></table></div></div></section>
    <section data-s="productos" hidden><h1>Productos</h1>
      <form class="grid" id="pform" novalidate><input type="hidden" id="pid">
        <label>Nombre<input id="pname" maxlength="60"></label>
        <label>Categoría<select id="pcat"></select></label>
        <label>Precio (COP)<input id="pprice" type="number" min="1" step="50"></label>
        <label>Stock<input id="pstock" type="number" min="0" step="1"></label>
        <label>Código de barras<input id="pcode" inputmode="numeric" maxlength="14" placeholder="Ej: 7701234567890"></label>
        <div><button class="btn sec" id="psave" type="submit">Agregar producto</button> <button class="btn small" id="pcancel" type="button" hidden>Cancelar</button></div>
      </form><p class="msg" id="pmsg" role="status"></p>
      <div class="tools"><input id="psearch" type="search" placeholder="Buscar producto, categoría o código" aria-label="Buscar"><strong id="pcount"></strong></div>
      <div class="tablewrap"><table><thead><tr><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Código</th><th>Acciones</th></tr></thead><tbody id="ptable"></tbody></table></div></section>
    <section data-s="pedidos" hidden><h1>Pedidos</h1>
      <div class="panel"><h2>Validar QR de salida</h2>
        <form class="grid" id="vform" novalidate><label>Código del QR<input id="vcode" autocomplete="off" placeholder="SICOF-XXXXXXXXXX"></label>
          <div><button class="btn sec" type="submit">Validar</button> <button class="btn small" type="button" id="vscan">Escanear con cámara</button></div></form>
        <p class="msg" id="vmsg" role="status"></p></div>
      <div class="tablewrap"><table><thead><tr><th>Fecha</th><th>Cliente</th><th>Productos</th><th>Total</th><th>Código</th><th>Estado</th></tr></thead><tbody id="otable"></tbody></table></div></section>
    <section data-s="reportes" hidden><div id="reportes-mount"></div></section>
    <section data-s="notifs" hidden><h1>Notificaciones</h1>
      <p><button class="btn sec" id="nread">Marcar todas como leídas</button></p><div id="nlist"></div></section>
    <section data-s="usuarios" hidden><h1>Clientes registrados</h1><div class="tablewrap"><table><thead><tr><th>Nombre</th><th>Correo</th><th>Tipo</th><th>Saldo tarjeta</th><th>Registro</th><th>Acciones</th></tr></thead><tbody id="utable"></tbody></table></div></section>
  </main>
</div>
<div class="toast" id="toast" role="status" aria-live="polite" hidden></div>
<script src="{{ asset('scanner.js') }}"></script>
<script>
"use strict";
const $ = s => document.querySelector(s);
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const cop = n => new Intl.NumberFormat("es-CO", {style: "currency", currency: "COP", maximumFractionDigits: 0}).format(n);
const fecha = t => new Date(t).toLocaleString("es-CO", {dateStyle: "short", timeStyle: "short"});
const esc = s => String(s).replace(/[&<>"']/g, c => ({"&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"}[c]));
const say = (el, t, ok) => { el.textContent = t; el.className = "msg " + (ok ? "ok" : "err"); };
const vacio = (cols, txt) => `<tr><td colspan="${cols}" class="empty">${txt}</td></tr>`;

let panel = { admin: null, categorias: [], resumen: {}, productos: [], pedidos: [], notificaciones: [], sin_leer: 0, usuarios: [] };

document.querySelector(".side").onclick = e => {
  const b = e.target.closest("button[data-t]"); if (!b) return;
  document.querySelectorAll(".side button[data-t]").forEach(x => x.setAttribute("aria-current", x === b));
  document.querySelectorAll("[data-s]").forEach(s => s.hidden = s.dataset.s !== b.dataset.t);
  todo();
  if (b.dataset.t === "reportes" && typeof window.cargarReportes === "function") {
    window.cargarReportes();
  }
};

async function req(url, method = "GET", body = null) {
  const opts = { method, headers: { "X-CSRF-TOKEN": csrf, "Accept": "application/json" } };
  if (body !== null) { opts.headers["Content-Type"] = "application/json"; opts.body = JSON.stringify(body); }
  const res = await fetch(url, opts);
  const data = await res.json().catch(() => ({}));
  return { status: res.status, data };
}

async function cargarPanel() {
  const { status, data } = await req("{{ url('/api/admin') }}");
  if (status === 401 || status === 403) { location.href = "{{ url('/acceso') }}"; return; }
  panel = data;
  if (panel.admin) $("#aquien").textContent = panel.admin.nombre;
  $("#pcat").innerHTML = (panel.categorias || []).map(c => `<option>${esc(c)}</option>`).join("");
  todo();
}

function resumen() {
  const r = panel.resumen || {};
  const P = panel.productos || [];
  const bajo = P.filter(p => p.stock < 30);
  $("#stats").innerHTML = [
    ["Productos", r.productos ?? P.length],
    ["Pedidos", r.pedidos ?? 0],
    ["Ventas", cop(r.ventas ?? 0)],
    ["Clientes", r.clientes ?? 0],
    ["Saldo en tarjetas", cop(r.saldo_tarjetas ?? 0)]
  ].map(([k, v]) => `<div class="stat"><b>${v}</b><span>${k}</span></div>`).join("")
    + `<div class="stat warn"><b>${bajo.length}</b><span>Con stock bajo</span></div>`;
  $("#low").innerHTML = bajo.length
    ? bajo.map(p => `<tr><td>${esc(p.nombre)}</td><td><span class="tag low">${p.stock}</span></td></tr>`).join("")
    : vacio(2, "Todo el inventario está por encima de 30 unidades.");
}

function pintar() {
  const q = $("#psearch").value.trim().toLowerCase();
  const l = (panel.productos || []).filter(p => (p.nombre + " " + p.cat + " " + p.codigo).toLowerCase().includes(q));
  $("#ptable").innerHTML = l.length ? l.map(p => `<tr><td>${esc(p.nombre)}</td><td>${esc(p.cat)}</td><td class="num">${cop(p.precio)}</td>
    <td class="num"><span class="${p.stock < 30 ? "tag low" : "tag"}">${p.stock}</span></td><td class="num">${esc(p.codigo || "—")}</td>
    <td class="acts"><button class="btn small" data-edit="${p.id}">Editar</button> <button class="btn danger" data-del="${p.id}">Eliminar</button></td></tr>`).join("")
    : vacio(6, "No hay productos. Agrega el primero con el formulario.");
  $("#pcount").textContent = l.length + " producto" + (l.length === 1 ? "" : "s");
}

function limpiar() { $("#pform").reset(); $("#pid").value = ""; $("#psave").textContent = "Agregar producto"; $("#pcancel").hidden = true; }

$("#pform").onsubmit = async e => {
  e.preventDefault();
  const id = $("#pid").value ? Number($("#pid").value) : null;
  const nombre = $("#pname").value.trim();
  const cat = $("#pcat").value;
  const precio = Number($("#pprice").value);
  const stock = Number($("#pstock").value);
  const codigo = $("#pcode").value.trim();
  const m = $("#pmsg");

  if (nombre.length < 2) return say(m, "Escribe un nombre de al menos 2 letras.");
  if (!Number.isInteger(precio) || precio <= 0) return say(m, "El precio debe ser un número entero mayor a 0.");
  if (!Number.isInteger(stock) || stock < 0) return say(m, "El stock debe ser un número entero, 0 o más.");
  if (codigo && !/^\d{8,14}$/.test(codigo)) return say(m, "El código de barras debe tener entre 8 y 14 números.");

  const { status, data } = await req("{{ url('/api/admin/productos') }}", "POST", { id, nombre, cat, precio, stock, codigo });
  if (status >= 400 || !data.ok) return say(m, data.msg || data.message || "No se pudo guardar el producto.");
  limpiar();
  await cargarPanel();
  say($("#pmsg"), data.msg, true);
};

$("#ptable").onclick = async e => {
  const ed = e.target.dataset.edit, del = e.target.dataset.del;
  if (ed) {
    const p = (panel.productos || []).find(x => x.id == ed); if (!p) return;
    $("#pid").value = p.id; $("#pname").value = p.nombre; $("#pcat").value = p.cat;
    $("#pprice").value = p.precio; $("#pstock").value = p.stock; $("#pcode").value = p.codigo || "";
    $("#psave").textContent = "Guardar cambios"; $("#pcancel").hidden = false; $("#pname").focus();
  }
  if (del) {
    const p = (panel.productos || []).find(x => x.id == del);
    if (p && confirm(`¿Eliminar "${p.nombre}"?`)) {
      const { status, data } = await req(`{{ url('/api/admin/productos') }}/${p.id}`, "DELETE");
      if (status >= 400 || !data.ok) return say($("#pmsg"), data.msg || "No se pudo eliminar.");
      if ($("#pid").value == p.id) limpiar();
      await cargarPanel();
      say($("#pmsg"), data.msg, true);
    }
  }
};

$("#pcancel").onclick = () => { limpiar(); say($("#pmsg"), ""); };
$("#psearch").oninput = pintar;

function pedidos() {
  const O = panel.pedidos || [];
  $("#otable").innerHTML = O.length ? O.map(o => `<tr><td>${fecha(o.fecha)}</td><td>${esc(o.cliente)}<br><small>${esc(o.email)}</small></td>
    <td>${(o.items || []).map(i => `${i.cant} × ${esc(i.nombre)}`).join("<br>")}</td><td class="num">${cop(o.total)}</td>
    <td class="num">${esc(o.codigo || "—")}</td><td><span class="tag ${o.estado === "Pagado" ? "low" : ""}">${esc(o.estado)}</span></td></tr>`).join("")
    : vacio(6, "Aún no hay pedidos. Aparecerán cuando un cliente pague su compra.");
}

async function validar(cod) {
  const { data } = await req("{{ url('/api/admin/validar-qr') }}", "POST", { codigo: cod.trim().toUpperCase() });
  if (data.ok) await cargarPanel();
  return data;
}

$("#vform").onsubmit = async e => {
  e.preventDefault();
  const c = $("#vcode").value;
  if (!c.trim()) return say($("#vmsg"), "Escribe o escanea el código del QR.");
  const r = await validar(c);
  say($("#vmsg"), r.msg, r.ok);
  if (r.ok) $("#vcode").value = "";
};

$("#vscan").onclick = () => Scanner.abrir({
  titulo: "Escanear el QR del cliente",
  formatos: ["qr_code"],
  alLeer: async codigo => await validar(codigo)
});

function notifs() {
  const N = panel.notificaciones || [];
  const sin = panel.sin_leer || 0;
  $("#nbadge").hidden = !sin; $("#nbadge").textContent = sin;
  $("#nlist").innerHTML = N.length ? N.map(n => `<article class="rev ${n.leida ? "" : "nuevo"}"><b>${n.tipo === "pago" ? "Pago recibido" : "Recarga de tarjeta"}</b><p>${esc(n.texto)}</p><small>${fecha(n.fecha)}</small></article>`).join("")
    : '<p class="empty">Aún no hay notificaciones. Llegarán cuando un cliente pague o recargue su tarjeta.</p>';
}

$("#nread").onclick = async () => {
  await req("{{ url('/api/admin/notificaciones/leer') }}", "POST");
  await cargarPanel();
};

function usuarios() {
  const U = panel.usuarios || [];
  $("#utable").innerHTML = U.length ? U.map(u => `<tr><td>${esc(u.nombre)}</td><td>${esc(u.email)}</td><td><span class="tag">${u.rol === "admin" ? "Administrador" : "Cliente"}</span></td>
    <td class="num">${u.rol === "admin" ? "—" : cop(u.saldo ?? 0)}</td><td>${fecha(u.creado)}</td>
    <td>${panel.admin && u.id === panel.admin.id ? "Tu cuenta" : `<button class="btn danger" data-u="${u.id}">Eliminar</button>`}</td></tr>`).join("")
    : vacio(6, "Aún no hay clientes registrados.");
}

$("#utable").onclick = async e => {
  const id = e.target.dataset.u;
  const u = (panel.usuarios || []).find(x => x.id == id);
  if (u && confirm(`¿Eliminar la cuenta ${u.email}?`)) {
    await req(`{{ url('/api/admin/usuarios') }}/${u.id}`, "DELETE");
    await cargarPanel();
  }
};

function todo() {
  resumen(); pintar(); pedidos(); notifs(); usuarios();
  if (typeof window.cargarReportes === "function") window.cargarReportes();
}
cargarPanel();
</script>
<script src="/reportes.js"></script>
</body></html>