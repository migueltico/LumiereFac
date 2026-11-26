(async function () {
  const pasos = [];
  const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
  await sleep(1500);
  pasos.push('cargado');
  const editar = document.querySelector('usuarios-tabla .btnEditUserId');
  pasos.push('botonEditar=' + Boolean(editar));
  if (editar) editar.click();
  pasos.push('clickEdit');
  await sleep(1200);
  pasos.push('trasEsperaModal=' + Boolean(document.querySelector('#usuarios_editUsuario.show')));
  if (window.jQuery) window.jQuery('#usuarios_editUsuario').modal('hide');
  await sleep(500);
  pasos.push('fin');
  return JSON.stringify({ pasos, errores: window.__lumiErrors || null });
})();
