(async function () {
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(1000);
  const demo = document.querySelector('demo-svelte');
  const out = {};
  out.montado = Boolean(demo);
  if (!demo) return JSON.stringify(out);

  out.inicial = demo.innerText.replace(/\s+/g, ' ').trim().slice(0, 80);

  // pulsar 4 veces -> debe aparecer "Vas bien"
  const boton = demo.querySelector('.btn-demo');
  for (let i = 0; i < 4; i += 1) { boton.click(); await sleep(60); }
  await sleep(200);
  out.trasCuatroClics = demo.innerText.includes('Vas bien');
  out.contador = (() => { const m = demo.innerText.match(/Pulsado (\d+)/); return m ? m[1] : null; })();

  // agregar y quitar
  const botones = [...demo.querySelectorAll('button')];
  const agregar = botones.find((b) => b.textContent.trim() === 'Agregar');
  agregar.click();
  await sleep(150);
  out.itemsTrasAgregar = demo.querySelectorAll('li').length;
  const quitar = demo.querySelector('li button');
  quitar.click();
  await sleep(150);
  out.itemsTrasQuitar = demo.querySelectorAll('li').length;
  out.destacado = Boolean(demo.querySelector('li.destacado'));
  out.errores = window.__lumiErrors || null;

  return JSON.stringify(out);
})();
