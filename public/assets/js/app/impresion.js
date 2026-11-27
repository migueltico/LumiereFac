/**
 * Impresión fiel al legacy: el HTML (factura, recibo, reporte o etiquetas) se
 * inyecta en un div .printContainer, el CSS de impresión oculta el resto de la
 * página y se llama window.print(). No abre pestañas nuevas.
 */
export const imprimirHtml = (html) => {
  if (!html) return false;

  const contenedor = document.createElement('div');
  contenedor.className = 'printContainer';
  contenedor.innerHTML = html;
  document.body.appendChild(contenedor);

  try {
    window.print();
  } finally {
    // Igual que el legacy: el contenedor es temporal.
    contenedor.remove();
  }

  return true;
};
