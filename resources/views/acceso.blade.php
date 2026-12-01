<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Ingresar | SICOF</title>
  <meta name="robots" content="noindex">
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@400;500;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('styles.css') }}">
</head>
<body class="auth-page">
  <header class="top">
    <div class="wrap">
      <a class="brand" href="{{ url('/acceso') }}">
        <img src="{{ asset('logo.jpeg') }}" alt="SICOF">
      </a>
    </div>
  </header>

  <main class="wrap">
    <section class="gate" style="margin:5vh auto;max-width:460px">
      <h1 style="font-size:1.6rem;color:var(--navy);margin:0 0 4px">Bienvenido a SICOF</h1>
      <p class="sub">Regístrate una vez y luego inicia sesión. Entrarás a la tienda o al panel según tu tipo de cuenta.</p>

      <div class="chips" style="justify-content:center;margin-bottom:16px" role="tablist">
        <button class="chip" id="tlogin" data-v="login" aria-pressed="true" role="tab">Iniciar sesión</button>
        <button class="chip" id="treg" data-v="reg" aria-pressed="false" role="tab">Registrarme</button>
      </div>

      <form id="floginf" novalidate>
        <label>Correo
          <input id="lmail" type="email" autocomplete="username">
        </label>
        <label>Contraseña
          <input id="lpass" type="password" autocomplete="current-password">
        </label>
        <button class="btn sec" type="submit">Entrar</button>
      </form>

      <form id="fregf" novalidate hidden>
        <label>Nombre completo
          <input id="rn" autocomplete="name">
        </label>
        <label>Correo
          <input id="rm" type="email" autocomplete="email">
        </label>
        <label>Tipo de cuenta
          <select id="rrol">
            <option value="cliente">Cliente</option>
            <option value="admin">Administrador</option>
          </select>
        </label>
        <label id="rcw" hidden>Código de administrador
          <input id="rcode" type="password" autocomplete="off">
        </label>
        <label>Contraseña (mín. 8)
          <input id="rp1" type="password" autocomplete="new-password">
        </label>
        <label>Repite la contraseña
          <input id="rp2" type="password" autocomplete="new-password">
        </label>
        <button class="btn sec" type="submit">Crear cuenta</button>
      </form>

      <p class="msg" id="amsg" role="status"></p>
    </section>
  </main>

  <footer>© 2026 SICOF · Compras sin filas</footer>

  <script>
    "use strict";
    const $ = s => document.querySelector(s);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const okMail = m => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(m);
    const msg = $("#amsg");
    const say = (el, t, ok) => { el.textContent = t; el.className = "msg " + (ok ? "ok" : "err"); };

    function ver(v) {
      $("#floginf").hidden = v !== "login";
      $("#fregf").hidden = v !== "reg";
      $("#tlogin").setAttribute("aria-pressed", v === "login");
      $("#treg").setAttribute("aria-pressed", v === "reg");
      say(msg, "");
    }

    $("#tlogin").onclick = () => ver("login");
    $("#treg").onclick = () => ver("reg");
    $("#rrol").onchange = () => { $("#rcw").hidden = $("#rrol").value !== "admin"; };
    if (location.hash === "#registro") ver("reg");

    async function postJson(url, data) {
      const res = await fetch(url, {
        method: "POST",
        headers: { "Content-Type": "application/json", "X-CSRF-TOKEN": csrf, "Accept": "application/json" },
        body: JSON.stringify(data)
      });
      const json = await res.json().catch(() => ({}));
      return { status: res.status, data: json };
    }

    $("#fregf").onsubmit = async e => {
      e.preventDefault();
      const nombre = $("#rn").value.trim();
      const email = $("#rm").value.trim().toLowerCase();
      const rol = $("#rrol").value;
      const codigo_admin = $("#rcode").value;
      const password = $("#rp1").value;
      const password_confirmation = $("#rp2").value;

      if (nombre.length < 3) return say(msg, "Escribe tu nombre completo.");
      if (!okMail(email)) return say(msg, "Escribe un correo válido, por ejemplo nombre@correo.com.");
      if (rol === "admin" && !codigo_admin) return say(msg, "El código de administrador no es correcto.");
      if (password.length < 8) return say(msg, "La contraseña debe tener mínimo 8 caracteres.");
      if (password !== password_confirmation) return say(msg, "Las contraseñas no coinciden.");

      const { status, data } = await postJson("{{ url('/api/register') }}", {
        nombre, email, rol, codigo_admin, password, password_confirmation
      });
      if (status >= 400 || !data.ok) return say(msg, data.msg || data.message || "No se pudo crear la cuenta.");
      location.href = data.redirect;
    };

    $("#floginf").onsubmit = async e => {
      e.preventDefault();
      const email = $("#lmail").value.trim().toLowerCase();
      const password = $("#lpass").value;

      if (!okMail(email) || !password) return say(msg, "Escribe tu correo y tu contraseña.");

      const { status, data } = await postJson("{{ url('/api/login') }}", { email, password });
      if (status >= 400 || !data.ok) return say(msg, data.msg || data.message || "Credenciales inválidas.");
      location.href = data.redirect;
    };
  </script>
</body>
</html>