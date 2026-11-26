# Componentes Lumi (`.lumi`)

Componentes de archivo con formato estilo Svelte:

```html
<script>
import { signal } from '/js/lumi/index.js';
export let titulo = 'Hola';          // prop
const [total, setTotal] = signal(0);
onCleanup(() => {});
</script>

<button on:click={() => setTotal(total() + 1)}>{titulo}: {total()}</button>

<style>
  & button { font-weight: 600; }
</style>
```

## Compilar

```powershell
npm run lumi:build    # una vez
npm run lumi:watch    # al guardar
```

Salida: `public/assets/js/app/componentes/*.js` (versionada; no editar a mano).

## Reglas

- El markup va fuera de `<script>`/`<style>` (arriba o al final; da igual).
- Las variables del `<script>` se ven en el markup sin `return`.
- `export let` declara props; los valores iniciales llegan desde
  `data-props` del contenedor PHP.
- Para listas grandes usa `lumi-table`; para acciones destructivas pide
  confirmación (Swal) como en clientes/usuarios/productos.
- Siempre importa `/js/lumi/ui/index.js` si usas `<lumi-table>`,
  `<lumi-pagination>`, `<lumi-modal>`, etc.
