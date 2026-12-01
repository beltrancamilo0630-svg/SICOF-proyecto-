"use strict";
(function () {
  const fmtCOP = n => "$ " + Number(n || 0).toLocaleString("es-CO");

  function renderUI() {
    if (document.getElementById("sicof-reportes-box")) return;
    const host = document.getElementById("reportes-mount") || document.querySelector("main") || document.body;
    const sec = document.createElement("section");
    sec.id = "sicof-reportes-box";
    sec.style.cssText = "padding:16px;margin-top:16px";
    sec.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px">
        <h2 style="margin:0">Reportes</h2>
        <button id="repExportCsv" class="btn" type="button" style="background:#1b367d;color:#fff;padding:10px 16px;border-radius:8px;border:0;cursor:pointer">Exportar CSV</button>
      </div>
      <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px">
        <label style="display:flex;flex-direction:column;gap:4px">Desde
          <input id="repDesde" type="date" style="padding:8px;border:1px solid #cbd5e1;border-radius:6px">
        </label>
        <label style="display:flex;flex-direction:column;gap:4px">Hasta
          <input id="repHasta" type="date" style="padding:8px;border:1px solid #cbd5e1;border-radius:6px">
        </label>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:20px">
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:14px;border-top:3px solid #2563eb">
          <div id="repPedidosCount" style="font-size:24px;font-weight:700">0</div>
          <div style="color:#64748b;font-size:13px">Pedidos</div>
        </div>
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:14px;border-top:3px solid #2563eb">
          <div id="repVentasTotal" style="font-size:24px;font-weight:700">$ 0</div>
          <div style="color:#64748b;font-size:13px">Ventas</div>
        </div>
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:14px;border-top:3px solid #2563eb">
          <div id="repTicketProm" style="font-size:24px;font-weight:700">$ 0</div>
          <div style="color:#64748b;font-size:13px">Ticket promedio</div>
        </div>
      </div>
      <h3 style="margin:0 0 10px">Ventas por producto</h3>
      <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;margin-bottom:20px">
        <table style="width:100%;border-collapse:collapse">
          <thead>
            <tr style="background:#dbeafe;text-align:left">
              <th style="padding:10px 14px">Producto</th>
              <th style="padding:10px 14px">Unidades</th>
              <th style="padding:10px 14px">Total pagado</th>
            </tr>
          </thead>
          <tbody id="repTablaBody"></tbody>
        </table>
      </div>
      <h3 style="margin:0 0 10px">Detalle de lo comprado y pagado</h3>
      <div id="repDetalleCompras" style="display:grid;gap:10px"></div>`;
    host.appendChild(sec);
  }

  function fechaISO(val) {
    if (!val) return "";
    const d = new Date(val);
    if (!Number.isNaN(d.getTime())) {
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, "0");
      const day = String(d.getDate()).padStart(2, "0");
      return `${y}-${m}-${day}`;
    }
    return String(val).slice(0, 10);
  }

  async function obtenerDatosAdmin() {
    try {
      const res = await fetch("/api/admin", { headers: { "Accept": "application/json" } });
      if (res.ok) {
        const data = await res.json();
        if (Array.isArray(data.pedidos)) window.__sicofPedidos = data.pedidos;
        if (Array.isArray(data.productos)) window.__sicofProductos = data.productos;
        return {
          pedidos: Array.isArray(data.pedidos) ? data.pedidos : [],
          productos: Array.isArray(data.productos) ? data.productos : []
        };
      }
    } catch (_) {}

    const pedidos = (typeof panel !== "undefined" && Array.isArray(panel.pedidos))
      ? panel.pedidos
      : (window.__sicofPedidos || []);
    const productos = (typeof panel !== "undefined" && Array.isArray(panel.productos))
      ? panel.productos
      : (window.__sicofProductos || []);
    return { pedidos, productos };
  }

  function buscarPrecioProducto(nombre, catalogo) {
    const limp = String(nombre || "").trim().toLowerCase();
    const match = (catalogo || []).find(p => String(p.nombre || "").trim().toLowerCase() === limp);
    return Number(match?.precio ?? match?.price ?? match?.valor ?? 0);
  }

  let ultimoResumen = { filas: [] };

  async function cargarReportes() {
    renderUI();
    const { pedidos, productos } = await obtenerDatosAdmin();
    const desde = document.getElementById("repDesde").value;
    const hasta = document.getElementById("repHasta").value;

    const filtrados = pedidos.filter(p => {
      const f = fechaISO(p.fecha || p.created_at || "");
      if (desde && f && f < desde) return false;
      if (hasta && f && f > hasta) return false;
      return true;
    });

    const numPedidos = filtrados.length;
    const totalVentas = filtrados.reduce((acc, p) => acc + Number(p.total || 0), 0);
    const ticketProm = numPedidos > 0 ? Math.round(totalVentas / numPedidos) : 0;

    document.getElementById("repPedidosCount").textContent = String(numPedidos);
    document.getElementById("repVentasTotal").textContent = fmtCOP(totalVentas);
    document.getElementById("repTicketProm").textContent = fmtCOP(ticketProm);

    const mapa = new Map();
    const lineasCompra = [];

    for (const p of filtrados) {
      const cliente = p.cliente || p.usuario || p.email || "Cliente";
      const items = Array.isArray(p.items) ? p.items : [];

      for (const it of items) {
        const nombre = it.nombre || it.producto || "Producto";
        const uds = Number(it.cant ?? it.cantidad ?? it.unidades ?? 1);
        const precioUnit = Number(it.precio ?? it.valor ?? it.price ?? buscarPrecioProducto(nombre, productos));
        const pagadoItem = Number(it.subtotal ?? (uds * precioUnit));

        const actual = mapa.get(nombre) || { producto: nombre, unidades: 0, pagado: 0 };
        actual.unidades += uds;
        actual.pagado += pagadoItem;
        mapa.set(nombre, actual);

        lineasCompra.push({
          cliente,
          producto: nombre,
          unidades: uds,
          precioUnit,
          pagadoItem
        });
      }
    }

    const filas = Array.from(mapa.values());
    ultimoResumen = { filas, numPedidos, totalVentas, ticketProm };

    const tbody = document.getElementById("repTablaBody");
    tbody.innerHTML = filas.length
      ? filas.map(r => `
          <tr style="border-top:1px solid #e2e8f0">
            <td style="padding:10px 14px">${r.producto}</td>
            <td style="padding:10px 14px">${r.unidades} und</td>
            <td style="padding:10px 14px">${fmtCOP(r.pagado)}</td>
          </tr>`).join("")
      : `<tr><td colspan="3" style="padding:12px 14px;color:#64748b">Sin ventas en el rango seleccionado.</td></tr>`;

    const detalleBox = document.getElementById("repDetalleCompras");
    detalleBox.innerHTML = lineasCompra.length
      ? lineasCompra.map(c => `
          <div style="background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:10px 14px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px">
            <div>
              <strong>Producto:</strong> ${c.producto} — <strong>${c.unidades} und</strong>
              <div style="font-size:12px;color:#64748b">Cliente: ${c.cliente}</div>
            </div>
            <div style="text-align:right">
              <strong>Pagó: ${fmtCOP(c.pagadoItem)}</strong>
              ${c.precioUnit > 0 ? `<div style="font-size:12px;color:#64748b">Unitario: ${fmtCOP(c.precioUnit)}</div>` : ""}
            </div>
          </div>`).join("")
      : `<div style="background:#fff;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;color:#64748b">Sin compras registradas en este rango.</div>`;
  }

  function exportarCSV() {
    const lineas = ["Producto,Unidades,Total pagado"];
    for (const r of ultimoResumen.filas) {
      lineas.push(`"${String(r.producto).replace(/"/g, '""')}",${r.unidades},${r.pagado}`);
    }
    const blob = new Blob([lineas.join("\n")], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = "reporte_ventas_sicof.csv";
    a.click();
    URL.revokeObjectURL(url);
  }

  window.cargarReportes = cargarReportes;

  document.addEventListener("DOMContentLoaded", () => {
    renderUI();
    document.getElementById("repDesde").addEventListener("change", cargarReportes);
    document.getElementById("repHasta").addEventListener("change", cargarReportes);
    document.getElementById("repExportCsv").addEventListener("click", exportarCSV);
    setTimeout(cargarReportes, 200);
  });
})();