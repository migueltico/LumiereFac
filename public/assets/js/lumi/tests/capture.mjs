/**
 * Captura una página con Edge headless vía DevTools Protocol.
 * Guarda una imagen PNG y reporta el estado del DOM.
 *
 *   node capture.mjs <url> <salida.png> [esperaMs]
 */

import { spawn } from 'node:child_process';
import { writeFileSync, mkdirSync, rmSync, readFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';

const EDGE =
  process.env.EDGE_BIN ||
  'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';

const url = process.argv[2];
const output = process.argv[3];
const waitMs = Number(process.argv[4] || 1200);
const width = Number(process.env.SHOT_WIDTH || 1280);
const height = Number(process.env.SHOT_HEIGHT || 900);

if (!url || !output) {
  console.error('uso: node capture.mjs <url> <salida.png> [esperaMs]');
  process.exit(1);
}

const port = 9500 + Math.floor(Math.random() * 400);
const runToken = String(Date.now());
const profile = join(tmpdir(), `lumi-shot-${runToken}`);
const hashIndex = url.indexOf('#');
const baseUrl = hashIndex === -1 ? url : url.slice(0, hashIndex);
const hash = hashIndex === -1 ? '' : url.slice(hashIndex);
const targetUrl = `${baseUrl}${baseUrl.includes('?') ? '&' : '?'}shot=${runToken}${hash}`;
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

async function waitForDevTools() {
  for (let attempt = 0; attempt < 60; attempt += 1) {
    try {
      const response = await fetch(`http://127.0.0.1:${port}/json/version`);
      if (response.ok) return true;
    } catch (error) {
      // arrancando
    }
    await sleep(200);
  }
  return false;
}

function send(socket, id, method, params = {}) {
  return new Promise((resolve, reject) => {
    const onMessage = (event) => {
      const message = JSON.parse(event.data);
      if (message.id !== id) return;
      socket.removeEventListener('message', onMessage);
      if (message.error) reject(new Error(message.error.message));
      else resolve(message.result);
    };
    socket.addEventListener('message', onMessage);
    socket.send(JSON.stringify({ id, method, params }));
  });
}

async function main() {
  const browser = spawn(
    EDGE,
    [
      '--headless=new',
      '--disable-gpu',
      '--no-first-run',
      '--hide-scrollbars',
      `--window-size=${width},${height}`,
      `--remote-debugging-port=${port}`,
      `--user-data-dir=${profile}`,
      targetUrl,
    ],
    { stdio: 'ignore' }
  );

  try {
    if (!(await waitForDevTools())) throw new Error('DevTools no respondió');

    let target = null;
    for (let attempt = 0; attempt < 40 && !target; attempt += 1) {
      const list = await fetch(`http://127.0.0.1:${port}/json/list`).then((r) => r.json());
      target = list.find((item) => item.type === 'page' && item.url.includes(`shot=${runToken}`));
      if (!target) await sleep(200);
    }
    if (!target) throw new Error('No se encontró la página');

    const socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => {
      socket.addEventListener('open', resolve);
      socket.addEventListener('error', reject);
    });

    // Necesario para Page.addScriptToEvaluateOnNewDocument (errores de consola).
    await send(socket, 1, 'Page.enable');

    // Edge headless reporta screen.width=800, lo que activa media queries de
    // tablet y descoloca el layout de la app. Con LUMI_EMULATE=1 se fuerza una
    // pantalla del tamaño de la ventana para capturar fielmente.
    if (process.env.LUMI_EMULATE) {
      await send(socket, 6, 'Emulation.setDeviceMetricsOverride', {
        width,
        height,
        deviceScaleFactor: 1,
        mobile: false,
        screenWidth: width,
        screenHeight: height,
      });
      await send(socket, 7, 'Page.navigate', { url: targetUrl });
      await sleep(900);
    }

    // Opcional: recoge errores de consola/promesas de la página para que las
    // pruebas detecten fallos que no se ven en la captura.
    if (process.env.LUMI_COLLECT_ERRORS) {
      await send(socket, 8, 'Page.addScriptToEvaluateOnNewDocument', {
        source: `window.__lumiErrors = [];
          window.addEventListener('error', function (event) {
            window.__lumiErrors.push(String(event.message || event.error));
          });
          window.addEventListener('unhandledrejection', function (event) {
            window.__lumiErrors.push('promesa: ' + String((event.reason && event.reason.message) || event.reason));
          });`,
      });
      await send(socket, 9, 'Page.navigate', { url: targetUrl });
      await sleep(700);
    }

    // Sesión opcional para capturas de secciones que requieren login.
    if (process.env.LUMI_LOGIN) {
      const [user, pass] = process.env.LUMI_LOGIN.split(':');
      await send(socket, 20, 'Page.navigate', { url: 'http://localhost:82/' });
      await sleep(700);
      await send(socket, 21, 'Runtime.evaluate', {
        expression: `fetch('/validateauth', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: 'db=Alajuela&usuario=${user}&pass=${pass}',
          credentials: 'same-origin'
        }).then(r => r.text())`,
        awaitPromise: true,
        returnByValue: true,
      });
      await sleep(300);
      await send(socket, 22, 'Page.navigate', { url: targetUrl });
    }

    // Inyección opcional de un script en la página (para probar componentes
    // dentro de una vista real sin modificar archivos de la app).
    if (process.env.LUMI_INJECT_FILE) {
      const code = readFileSync(process.env.LUMI_INJECT_FILE, 'utf8');
      await sleep(600);
      const injected = await send(socket, 30, 'Runtime.evaluate', {
        expression: code,
        awaitPromise: true,
        returnByValue: true,
      });
      if (injected.exceptionDetails) {
        throw new Error(`inyección falló: ${JSON.stringify(injected.exceptionDetails)}`);
      }
      console.log('INJECT:', JSON.stringify(injected.result.value));
      await sleep(1200);
    }

    await sleep(waitMs);

    const info = await send(socket, 3, 'Runtime.evaluate', {
      expression: `JSON.stringify({
        title: document.title,
        error: document.body.dataset.error || null,
        status: document.body.dataset.status || null,
        summary: document.body.dataset.summary || null,
        errors: window.__lumiErrors || null,
        text: (document.body.innerText || '').replace(/\\s+/g, ' ').slice(0, 400),
        nodes: document.querySelectorAll('*').length,
        rows: document.querySelectorAll('tbody tr').length
      })`,
      returnByValue: true,
    });

    const shot = await send(socket, 4, 'Page.captureScreenshot', { format: 'png' });
    mkdirSync(dirname(output), { recursive: true });
    writeFileSync(output, Buffer.from(shot.data, 'base64'));

    if (process.env.INSPECT_EXPR) {
      const extra = await send(socket, 5, 'Runtime.evaluate', {
        expression: process.env.INSPECT_EXPR,
        returnByValue: true,
      });
      console.log('INSPECT:', extra.result.value);
    }

    socket.close();
    console.log(info.result.value);
    console.log(`imagen: ${output}`);
  } finally {
    if (process.platform === 'win32') {
      // Esperar a que taskkill termine para no dejar Edge headless huérfanos.
      await new Promise((resolve) => {
        const killer = spawn('taskkill', ['/PID', String(browser.pid), '/T', '/F'], { stdio: 'ignore' });
        killer.on('exit', resolve);
        killer.on('error', resolve);
        setTimeout(resolve, 5000);
      });
      await sleep(600);

      // Segunda pasada: matar cualquier proceso de ESTE perfil (incluidos hijos
      // que hayan quedado reparentados) y esperar a que Windows lo libere.
      const token = `lumi-shot-${runToken}`;
      const ps = `Get-CimInstance Win32_Process -Filter "Name='msedge.exe'" | Where-Object { $_.CommandLine -like '*${token}*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }`;
      for (let intento = 0; intento < 2; intento += 1) {
        await new Promise((resolve) => {
          const limpiador = spawn('powershell.exe', ['-NoProfile', '-NonInteractive', '-Command', ps], { stdio: 'ignore' });
          limpiador.on('exit', resolve);
          limpiador.on('error', resolve);
          setTimeout(resolve, 8000);
        });
        await sleep(400);
      }
    } else {
      browser.kill('SIGKILL');
    }
    await sleep(600);
    try {
      rmSync(profile, { recursive: true, force: true, maxRetries: 3, retryDelay: 200 });
    } catch (error) {
      // pendiente
    }
  }
}

main().catch((error) => {
  console.error('ERROR:', error.message);
  process.exitCode = 1;
});
