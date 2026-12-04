<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0b2237">
  <link rel="icon" type="image/png" href="/img/favicon.ico" />
  <title>Lumiere · Iniciar sesión</title>
  <link rel="stylesheet" type="text/css" href="/css/ui-system.css?v=<?= @filemtime(__DIR__ . '/../../public/assets/css/ui-system.css') ?: 1 ?>">
  <style>
    :root {
      --login-navy: #071a2b;
      --login-navy-2: #0b2b47;
      --login-blue: #1f93c9;
      --login-blue-dark: #126b9d;
      --login-ink: #12324a;
      --login-muted: #6a8092;
      --login-line: #dce7ef;
    }

    * {
      box-sizing: border-box;
    }

    html,
    body {
      min-height: 100%;
      margin: 0;
      font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif;
      background: var(--login-navy);
      color: #f2f9ff;
    }

    body {
      min-height: 100vh;
      overflow-x: hidden;
    }

    .login-page {
      position: relative;
      min-height: 100vh;
      display: grid;
      place-items: center;
      padding: 32px 20px;
      background:
        radial-gradient(circle at 12% 18%, rgba(43, 159, 227, .30), transparent 34%),
        radial-gradient(circle at 88% 82%, rgba(15, 157, 138, .20), transparent 32%),
        linear-gradient(135deg, #061727 0%, #0b2b47 52%, #0d3452 100%);
    }

    .login-page::before,
    .login-page::after {
      content: "";
      position: fixed;
      z-index: 0;
      border-radius: 50%;
      pointer-events: none;
    }

    .login-page::before {
      width: 420px;
      height: 420px;
      left: -190px;
      top: -160px;
      border: 1px solid rgba(126, 204, 244, .16);
      box-shadow: 0 0 0 48px rgba(126, 204, 244, .04), 0 0 0 96px rgba(126, 204, 244, .02);
    }

    .login-page::after {
      width: 320px;
      height: 320px;
      right: -150px;
      bottom: -170px;
      background: rgba(31, 147, 201, .10);
      border: 1px solid rgba(126, 204, 244, .14);
    }

    .login-card {
      position: relative;
      z-index: 1;
      width: min(940px, 100%);
      display: grid;
      grid-template-columns: minmax(0, .92fr) minmax(0, 1.08fr);
      overflow: hidden;
      border: 1px solid rgba(164, 216, 247, .20);
      border-radius: 24px;
      background: rgba(7, 26, 43, .78);
      box-shadow: 0 30px 80px rgba(0, 0, 0, .38);
      -webkit-backdrop-filter: blur(18px);
      backdrop-filter: blur(18px);
    }

    .login-brand {
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 540px;
      padding: 42px 38px;
      overflow: hidden;
      background:
        radial-gradient(circle at 20% 10%, rgba(63, 175, 235, .30), transparent 45%),
        linear-gradient(160deg, #0e3452 0%, #0a243b 100%);
    }

    .login-brand::after {
      content: "";
      position: absolute;
      right: -90px;
      bottom: -110px;
      width: 280px;
      height: 280px;
      border-radius: 50%;
      border: 1px solid rgba(126, 204, 244, .18);
      box-shadow: 0 0 0 36px rgba(126, 204, 244, .04);
    }

    .brand-top {
      position: relative;
      z-index: 1;
    }

    .brand-mark {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 58px;
      height: 58px;
      margin-bottom: 22px;
      border-radius: 18px;
      background: linear-gradient(145deg, #37b1e4, #1479aa);
      box-shadow: 0 12px 26px rgba(5, 112, 163, .36);
      color: #fff;
      font-size: 1.7rem;
      font-weight: 800;
      letter-spacing: -.06em;
    }

    .brand-name {
      margin: 0;
      color: #fff;
      font-size: clamp(2rem, 4vw, 2.7rem);
      font-weight: 750;
      letter-spacing: -.045em;
      line-height: 1.05;
    }

    .brand-tagline {
      margin: 10px 0 0;
      max-width: 280px;
      color: rgba(225, 242, 255, .78);
      font-size: .97rem;
      line-height: 1.55;
    }

    .brand-branch {
      display: inline-flex;
      align-items: center;
      gap: .45rem;
      margin-top: 22px;
      padding: .35rem .72rem;
      border: 1px solid rgba(153, 215, 248, .25);
      border-radius: 999px;
      background: rgba(255, 255, 255, .07);
      color: #dff4ff;
      font-size: .75rem;
      font-weight: 600;
      letter-spacing: .04em;
      text-transform: uppercase;
    }

    .brand-dot {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: #62d5b8;
      box-shadow: 0 0 0 4px rgba(98, 213, 184, .14);
    }

    .brand-features {
      position: relative;
      z-index: 1;
      display: grid;
      gap: .55rem;
      margin: 34px 0 0;
      padding: 0;
      list-style: none;
    }

    .brand-features li {
      display: flex;
      align-items: center;
      gap: .6rem;
      color: rgba(229, 244, 255, .82);
      font-size: .82rem;
    }

    .brand-features span {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 25px;
      height: 25px;
      border-radius: 8px;
      background: rgba(255, 255, 255, .09);
      color: #8cd8ff;
      font-size: .8rem;
      font-weight: 700;
    }

    .brand-footer {
      position: relative;
      z-index: 1;
      margin: 28px 0 0;
      color: rgba(202, 227, 242, .48);
      font-size: .72rem;
    }

    .login-form-panel {
      display: flex;
      flex-direction: column;
      justify-content: center;
      padding: 48px 46px;
      background: #ffffff;
      color: var(--login-ink);
    }

    .form-eyebrow {
      margin: 0 0 .4rem;
      color: var(--login-blue-dark);
      font-size: .7rem;
      font-weight: 800;
      letter-spacing: .12em;
      text-transform: uppercase;
    }

    .form-title {
      margin: 0;
      color: var(--login-ink);
      font-size: clamp(1.55rem, 3vw, 2rem);
      font-weight: 750;
      letter-spacing: -.035em;
    }

    .form-subtitle {
      margin: .45rem 0 1.7rem;
      color: var(--login-muted);
      font-size: .87rem;
      line-height: 1.5;
    }

    .login-form {
      display: grid;
      gap: 1rem;
    }

    .field {
      display: grid;
      gap: .38rem;
    }

    .field label {
      color: #365268;
      font-size: .72rem;
      font-weight: 700;
      letter-spacing: .035em;
      text-transform: uppercase;
    }

    .field-control {
      position: relative;
    }

    .field-control input,
    .field-control select {
      width: 100%;
      height: 46px;
      border: 1px solid var(--login-line);
      border-radius: 11px;
      background: #f8fbfd;
      color: var(--login-ink);
      font-family: inherit;
      font-size: .92rem;
      outline: none;
      transition: border-color .16s ease, box-shadow .16s ease, background .16s ease;
    }

    .field-control input {
      padding: 0 14px;
    }

    .field-control select {
      padding: 0 38px 0 14px;
      appearance: none;
      -webkit-appearance: none;
      background-image: linear-gradient(45deg, transparent 50%, #6a8092 50%), linear-gradient(135deg, #6a8092 50%, transparent 50%);
      background-position: calc(100% - 19px) 20px, calc(100% - 14px) 20px;
      background-size: 5px 5px, 5px 5px;
      background-repeat: no-repeat;
      cursor: pointer;
    }

    .field-control input::placeholder {
      color: #9aabb8;
    }

    .field-control input:focus,
    .field-control select:focus {
      border-color: #56b6e2;
      background: #fff;
      box-shadow: 0 0 0 4px rgba(31, 147, 201, .12);
    }

    .login-button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: .5rem;
      width: 100%;
      height: 48px;
      margin-top: .35rem;
      border: 0;
      border-radius: 11px;
      background: linear-gradient(135deg, #1f93c9, #1479aa);
      box-shadow: 0 10px 22px rgba(15, 116, 161, .25);
      color: #fff;
      cursor: pointer;
      font-family: inherit;
      font-size: .92rem;
      font-weight: 750;
      letter-spacing: .01em;
      transition: transform .15s ease, box-shadow .15s ease, filter .15s ease;
    }

    .login-button:hover {
      filter: brightness(1.04);
      transform: translateY(-1px);
      box-shadow: 0 14px 28px rgba(15, 116, 161, .32);
    }

    .login-button:active {
      transform: translateY(0);
    }

    .login-button:disabled {
      cursor: wait;
      opacity: .7;
    }

    .login-message {
      display: none;
      margin: 0 0 1rem;
      padding: .7rem .85rem;
      border: 1px solid #f0d9a8;
      border-radius: 10px;
      background: #fff9ec;
      color: #715018;
      font-size: .8rem;
      font-weight: 600;
      line-height: 1.4;
    }

    .login-message.is-visible {
      display: block;
      animation: message-in .2s ease-out;
    }

    .login-message.is-success {
      border-color: #bfe4d7;
      background: #effbf6;
      color: #176b52;
    }

    .login-message.is-error {
      animation: message-in .2s ease-out, error-shake .45s ease-in-out;
    }

    .login-form-footer {
      margin-top: 1.25rem;
      color: #8295a4;
      font-size: .7rem;
      line-height: 1.5;
      text-align: center;
    }

    @keyframes message-in {
      from { opacity: 0; transform: translateY(-4px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes error-shake {
      0%, 100% { transform: translateX(0); }
      25% { transform: translateX(-3px); }
      75% { transform: translateX(3px); }
    }

    @media (max-width: 760px) {
      .login-card {
        grid-template-columns: 1fr;
        max-width: 480px;
      }

      .login-brand {
        min-height: 0;
        padding: 30px 28px 26px;
      }

      .brand-features,
      .brand-footer {
        display: none;
      }

      .login-form-panel {
        padding: 32px 28px 34px;
      }
    }

    @media (max-width: 420px) {
      .login-page { padding: 16px 12px; }
      .login-brand { padding: 24px 22px 20px; }
      .login-form-panel { padding: 26px 22px 28px; }
      .brand-mark { width: 48px; height: 48px; border-radius: 14px; font-size: 1.4rem; }
    }
  </style>
</head>

<body>
  <main class="login-page">
    <section class="login-card" aria-label="Iniciar sesión en Lumiere">
      <div class="login-brand">
        <div class="brand-top">
          <div class="brand-mark" aria-hidden="true">L</div>
          <h1 class="brand-name">Lumiere</h1>
          <p class="brand-tagline">Facturación, inventario y cajas en un solo lugar.</p>
          <span class="brand-branch"><span class="brand-dot"></span>Sucursal Alajuela</span>
        </div>
        <ul class="brand-features">
          <li><span aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h6"/></svg></span> Facturación rápida y control de pagos</li>
          <li><span aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span> Inventario y traslados actualizados</li>
          <li><span aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg></span> Cajas y reportes del día</li>
        </ul>
        <p class="brand-footer">Lumiere · Sistema de facturación</p>
      </div>

      <div class="login-form-panel">
        <p class="form-eyebrow">Acceso al sistema</p>
        <h2 class="form-title">Bienvenido</h2>
        <p class="form-subtitle">Ingresá tus datos para comenzar.</p>

        <div id="msg" class="login-message" role="status" aria-live="polite">
          <span id="msgText"></span>
        </div>

        <form class="login-form" id="formLogin">
          <div class="field">
            <label for="selected">Sucursal</label>
            <div class="field-control">
              <select id="selected" name="db">
                <?php if ($_SERVER['SERVER_NAME'] == "soporte-lumiere.com") : ?>
                  <option value="TestDB" selected>TestDB</option>
                  <option value="Alajuela">Alajuela</option>
                <?php else : ?>
                  <?php foreach ($GLOBALS['DB_NAME'] as $key => $db) : ?>
                    <option value="<?= htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') ?>" <?= $key === 'Alajuela' ? 'selected' : '' ?>><?= htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                <?php endif; ?>
              </select>
            </div>
          </div>

          <div class="field">
            <label for="usuario">Usuario</label>
            <div class="field-control">
              <input id="usuario" type="text" name="usuario" placeholder="Usuario" autocomplete="username" autocapitalize="none" spellcheck="false" required>
            </div>
          </div>

          <div class="field">
            <label for="pass">Contraseña</label>
            <div class="field-control">
              <input id="pass" type="password" name="pass" placeholder="Contraseña" autocomplete="current-password" required>
            </div>
          </div>

          <button type="submit" id="login-button" class="login-button">
            Iniciar sesión
            <span aria-hidden="true">→</span>
          </button>
        </form>

        <p class="login-form-footer">Usá tu usuario asignado. Si no podés ingresar, contactá al administrador.</p>
      </div>
    </section>
  </main>

  <script>
    (function () {
      const form = document.getElementById('formLogin');
      const button = document.getElementById('login-button');
      const msgDiv = document.getElementById('msg');
      const msgText = document.getElementById('msgText');

      function showMessage(text, type) {
        msgDiv.className = 'login-message is-visible ' + (type === 'success' ? 'is-success' : 'is-error');
        msgText.textContent = text;
      }

      async function login() {
        button.disabled = true;
        msgDiv.className = 'login-message';

        try {
          const response = await fetch('/validateauth', {
            method: 'POST',
            body: new FormData(form)
          });
          const data = await response.json();

          if (!data.estado) {
            showMessage(data.error || 'No se pudo iniciar sesión.', 'error');
            button.disabled = false;
            return;
          }

          showMessage(data.msg || 'Ingreso correcto.', 'success');
          try { sessionStorage.removeItem('lumiere:ultima-pagina'); } catch (error) { }
          window.setTimeout(function () {
            window.location.replace('/dashboard#/dashboard/general');
          }, 700);
        } catch (error) {
          showMessage('No se pudo conectar con el servidor.', 'error');
          button.disabled = false;
        }
      }

      form.addEventListener('submit', function (event) {
        event.preventDefault();
        login();
      });
    })();
  </script>
</body>

</html>
