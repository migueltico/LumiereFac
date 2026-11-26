/**
 * Lumi · Auto-montaje
 * ------------------------------------------------------------------
 * Cárgalo al final de una vista y los [data-lumi] se montan solos.
 *
 *   <script type="module" src="/js/lumi/auto.js"></script>
 */

import { autoMount } from './mount.js';

export function start(root = document) {
  return autoMount(root).catch((error) => {
    console.error('[lumi] error al montar', error);
    return [];
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => start(), { once: true });
} else {
  start();
}
