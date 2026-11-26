# Extensión de VS Code para Lumi

Resaltado de sintaxis para los archivos `.lumi` (markup + `<script>` + `<style>`).

## Instalar (local, sin publicar)

Desde la raíz del proyecto:

```powershell
code --install-extension .vscode/extensions/lumi-language
```

Luego abre cualquier archivo `.lumi`: el editor mostrará HTML, JavaScript y CSS
con sus colores, más las palabras clave de Lumi (`{#if}`, `on:click`, `class:activa`,
`export let`, `onCleanup`).

## Alternativa sin instalar nada

`.vscode/settings.json` ya asocia `*.lumi` con el lenguaje HTML, así que el
resaltado básico funciona igual al abrir el proyecto. La extensión solo agrega
los colores de las directivas de Lumi.
