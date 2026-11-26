/**
 * Lumi · Componentes de interfaz
 * ------------------------------------------------------------------
 * Importa este archivo una vez para registrar los componentes:
 *
 *   import '/js/lumi/ui/index.js';
 *
 *   <lumi-pagination>  paginación con filas por página
 *   <lumi-table>       tabla con columnas, cargando y vacío
 *   <lumi-modal>       modal en portal, con Escape y foco
 *   <lumi-tabs>        pestañas
 *   <lumi-field>       campo de formulario con label, error y ayuda
 *   <lumi-toasts>      contenedor de avisos (lo crea notify())
 */

import './pagination.js';
import './table.js';
import './modal.js';
import './tabs.js';
import './field.js';
import './toast.js';

export { notify, dismiss, clearToasts } from './toast.js';
export { portal } from '../portal.js';
