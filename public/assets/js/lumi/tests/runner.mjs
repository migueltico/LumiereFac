/**
 * Runner de pruebas de Lumi.
 * Abre Edge en modo headless, ejecuta la página de pruebas y lee el
 * resultado vía DevTools Protocol (sin dependencias).
 *
 *   node runner.mjs [url]
 */

import { spawn } from 'node:child_process';
import { rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const EDGE =
  process.env.EDGE_BIN ||
  'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';

const url = process.argv[2] || 'http://localhost:82/js/lumi/tests/index.html';
const port = Number(process.env.CDP_PORT || 9400 + Math.floor(Math.random() * 400));
const runToken = String(Date.now());
const targetUrl = `${url}${url.includes('?') ? '&' : '?'}run=${runToken}`;
const profile = join(tmpdir(), `lumi-cdp-${runToken}`);

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

async function waitForDevTools() {
  for (let attempt = 0; attempt < 60; attempt += 1) {
    try {
      const response = await fetch(`http://127.0.0.1:${port}/json/version`);
      if (response.ok) return true;
    } catch (error) {
      // todavía arrancando
    }
    await sleep(200);
  }
  return false;
}

function evaluate(socket, id, expression) {
  return new Promise((resolve, reject) => {
    const onMessage = (event) => {
      const message = JSON.parse(event.data);
      if (message.id !== id) return;
      socket.removeEventListener('message', onMessage);
      if (message.error) reject(new Error(message.error.message));
      else resolve(message.result);
    };
    socket.addEventListener('message', onMessage);
    socket.send(
      JSON.stringify({
        id,
        method: 'Runtime.evaluate',
        params: { expression, returnByValue: true, awaitPromise: true },
      })
    );
  });
}

async function main() {
  const browser = spawn(
    EDGE,
    [
      '--headless=new',
      '--disable-gpu',
      '--no-first-run',
      '--no-default-browser-check',
      `--remote-debugging-port=${port}`,
      `--user-data-dir=${profile}`,
      targetUrl,
    ],
    { stdio: 'ignore' }
  );

  try {
    if (!(await waitForDevTools())) throw new Error('DevTools no respondió');

    let target = null;
    for (let attempt = 0; attempt < 30 && !target; attempt += 1) {
      const list = await fetch(`http://127.0.0.1:${port}/json/list`).then((r) => r.json());
      target = list.find((item) => item.type === 'page' && item.url.includes(`run=${runToken}`));
      if (!target) await sleep(200);
    }
    if (!target) throw new Error('No se encontró la página de pruebas');

    const socket = new WebSocket(target.webSocketDebuggerUrl);
    await new Promise((resolve, reject) => {
      socket.addEventListener('open', resolve);
      socket.addEventListener('error', reject);
    });

    let report = null;
    for (let attempt = 0; attempt < 50; attempt += 1) {
      const result = await evaluate(
        socket,
        1,
        `JSON.stringify({
           status: document.body.dataset.status,
           summary: document.body.dataset.summary,
           error: document.body.dataset.error || null,
           title: document.title,
           text: document.getElementById('out') ? document.getElementById('out').textContent : ''
         })`
      );
      report = JSON.parse(result.result.value || '{}');
      if (report.status && report.status !== 'running') break;
      await sleep(200);
    }

    socket.close();

    if (!report) throw new Error('Sin resultados');

    console.log(report.text || '(sin salida)');
    if (report.error) console.log(`ERROR: ${report.error}`);
    console.log('');
    console.log(`ESTADO: ${report.status} · ${report.summary || ''}`);

    process.exitCode = report.status === 'ok' ? 0 : 1;
  } finally {
    // Cierra el árbol completo del navegador y espera; si algo queda
    // reparentado, mata también cualquier proceso de ESTE perfil.
    if (process.platform === 'win32') {
      await new Promise((resolve) => {
        const killer = spawn('taskkill', ['/PID', String(browser.pid), '/T', '/F'], { stdio: 'ignore' });
        killer.on('exit', resolve);
        killer.on('error', resolve);
        setTimeout(resolve, 5000);
      });
      await sleep(600);
      const token = `lumi-cdp-${runToken}`;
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
    await sleep(500);
    try {
      rmSync(profile, { recursive: true, force: true, maxRetries: 3, retryDelay: 200 });
    } catch (error) {
      // perfil en uso: se limpia luego
    }
  }
}

main().catch((error) => {
  console.error('ERROR:', error.message);
  process.exitCode = 2;
});

