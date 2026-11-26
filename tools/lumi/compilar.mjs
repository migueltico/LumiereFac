/**
 * Lumi · compilador de componentes .lumi (estilo Svelte)
 * ------------------------------------------------------------------
 * Formato del archivo (frontend/componentes/mi-componente.lumi):
 *
 *   <script>
 *   import { signal } from '/js/lumi/index.js';
 *
 *   const [total, setTotal] = signal(0);
 *   const sumar = () => setTotal(total() + 1);
 *   onCleanup(() => {});
 *   </script>
 *
 *   <button on:click={sumar}>Pulsado {total()} veces</button>
 *
 *   {#if total() > 5}
 *     <p>Vas bien</p>
 *   {:else}
 *     <p>Sigue</p>
 *   {/if}
 *
 *   {#each items as item, i (item.id)}
 *     <span>{i + 1} · {item.nombre}</span>
 *   {/each}
 *
 *   <style>
 *   & button { font-weight: 600 }
 *   </style>
 *
 * Sintaxis soportada:
 *   {expresión}            interpolación (texto y atributos)
 *   on:evento={fn}         eventos
 *   class:nombre={cond}    clases condicionales
 *   atributo={expr}        atributos; en value/checked/selected va como propiedad
 *   disabled={expr}…       booleanos (se convierten a ?atributo)
 *   {#if}{:else if}{:else}{/if}
 *   {#each lista as item, indice (clave)}{/each}
 *   {@html expr}           HTML crudo
 *
 *   node tools/lumi/compilar.mjs [--watch] [--src dir] [--out dir]
 */

import {
  readFileSync,
  writeFileSync,
  mkdirSync,
  readdirSync,
  statSync,
  watch,
  existsSync,
} from 'node:fs';
import { dirname, join, relative, basename } from 'node:path';
import { fileURLToPath } from 'node:url';

const RAIZ = fileURLToPath(new URL('../../', import.meta.url));
const argumentos = process.argv.slice(2);

function opcion(nombre, porDefecto) {
  const indice = argumentos.indexOf(nombre);
  return indice >= 0 && argumentos[indice + 1] ? argumentos[indice + 1] : porDefecto;
}

const SRC = join(RAIZ, opcion('--src', 'frontend/componentes'));
const OUT = join(RAIZ, opcion('--out', 'public/assets/js/app/componentes'));
const MIRAR = argumentos.includes('--watch');

const ATRIBUTOS_BOOLEANOS = new Set([
  'disabled', 'checked', 'selected', 'hidden', 'readonly', 'required', 'open',
  'autofocus', 'multiple', 'novalidate', 'async', 'defer',
]);

const ATRIBUTOS_PROPIEDAD = new Set(['value', 'checked', 'selected', 'files']);

/* ------------------------------------------------------------------ */
/* Utilidades de texto                                                 */
/* ------------------------------------------------------------------ */

function escaparTexto(texto) {
  return texto.replace(/\\/g, '\\\\').replace(/`/g, '\\`').replace(/\$\{/g, '\\${');
}

function escaparComillas(texto) {
  return texto.replace(/"/g, '&quot;');
}

/* ------------------------------------------------------------------ */
/* Lectura de secciones del archivo                                    */
/* ------------------------------------------------------------------ */

function extraerSeccion(fuente, nombre) {
  const coincidencia = fuente.match(new RegExp(`<${nombre}[^>]*>([\\s\\S]*?)<\\/${nombre}>`, 'i'));
  return coincidencia ? { contenido: coincidencia[1], completo: coincidencia[0] } : null;
}

function separarImports(script) {
  const imports = [];
  const resto = [];
  let acumulando = null;

  for (const linea of script.split('\n')) {
    const limpia = linea.trim();

    if (acumulando !== null) {
      acumulando.push(linea);
      if (limpia.endsWith(';')) {
        imports.push(acumulando.join('\n'));
        acumulando = null;
      }
      continue;
    }

    if (/^import\b/.test(limpia)) {
      if (limpia.endsWith(';')) imports.push(linea);
      else acumulando = [linea];
      continue;
    }

    resto.push(linea);
  }

  if (acumulando) imports.push(acumulando.join('\n'));
  return { imports: imports.join('\n'), cuerpo: resto.join('\n').trim() };
}

/** `export let nombre = valor;` -> prop del componente (estilo Svelte). */
function extraerProps(script) {
  const props = [];

  const cuerpo = script.replace(
    /^([ \t]*)export\s+let\s+([A-Za-z_$][\w$]*)\s*(?:=\s*([^;\n]+))?;[ \t]*$/gm,
    (coincidencia, espacio, nombre, defecto) => {
      const valor = (defecto || 'undefined').trim();
      props.push({ nombre, defecto: valor });
      return `${espacio}let ${nombre} = this.props.${nombre};`;
    }
  );

  return { cuerpo, props };
}

function configurarProps(props) {
  if (props.length === 0) return '{}';

  const piezas = props.map((prop) => {
    let tipo = null;
    if (/^(true|false)$/.test(prop.defecto)) tipo = 'Boolean';
    else if (/^-?\d+(\.\d+)?$/.test(prop.defecto)) tipo = 'Number';
    else if (/^['"`]/.test(prop.defecto)) tipo = 'String';

    return prop.nombre + ': { ' + (tipo ? 'type: ' + tipo + ', ' : '') + 'default: ' + prop.defecto + ' }';
  });

  return '{ ' + piezas.join(', ') + ' }';
}

/* ------------------------------------------------------------------ */
/* Escáner del markup                                                  */
/* ------------------------------------------------------------------ */

/** Lee un bloque { ... } contando llaves y respetando cadenas. */
function leerLlave(texto, inicio) {
  let profundidad = 0;
  let i = inicio;

  while (i < texto.length) {
    const caracter = texto[i];

    if (caracter === '"' || caracter === "'" || caracter === '`') {
      const comilla = caracter;
      i += 1;
      while (i < texto.length) {
        if (texto[i] === '\\') { i += 2; continue; }
        if (texto[i] === comilla) break;
        i += 1;
      }
      i += 1;
      continue;
    }

    if (caracter === '{') profundidad += 1;
    if (caracter === '}') {
      profundidad -= 1;
      if (profundidad === 0) {
        return { contenido: texto.slice(inicio + 1, i), fin: i + 1 };
      }
    }

    i += 1;
  }

  throw new Error('llave sin cerrar en la plantilla');
}

/** Lee una etiqueta HTML completa respetando comillas y llaves. */
function leerEtiqueta(texto, inicio) {
  let i = inicio + 1;
  let dentroLlaves = 0;
  let comilla = null;

  while (i < texto.length) {
    const caracter = texto[i];

    if (comilla) {
      if (caracter === comilla) comilla = null;
      i += 1;
      continue;
    }

    if (caracter === '"' || caracter === "'") {
      comilla = caracter;
      i += 1;
      continue;
    }

    if (caracter === '{') dentroLlaves += 1;
    else if (caracter === '}') dentroLlaves -= 1;
    else if (caracter === '>' && dentroLlaves === 0) {
      return { completa: texto.slice(inicio, i + 1), fin: i + 1 };
    }

    i += 1;
  }

  throw new Error('etiqueta sin cerrar en la plantilla');
}

/* ------------------------------------------------------------------ */
/* Atributos                                                           */
/* ------------------------------------------------------------------ */

function leerAtributos(etiqueta) {
  // etiqueta: "<tag attr=... >" o "<tag ... />"
  const nombre = etiqueta.match(/^<\s*([A-Za-z][\w-]*)/);
  if (!nombre) return null;
  const tag = nombre[1];
  let i = nombre[0].length;
  const atributos = [];

  while (i < etiqueta.length) {
    while (i < etiqueta.length && /\s/.test(etiqueta[i])) i += 1;
    if (i >= etiqueta.length) break;
    if (etiqueta[i] === '>' || (etiqueta[i] === '/' && etiqueta[i + 1] === '>')) break;

    let nombreAtributo = '';
    while (i < etiqueta.length && !/[\s=>]/.test(etiqueta[i])) {
      nombreAtributo += etiqueta[i];
      i += 1;
    }

    while (i < etiqueta.length && /\s/.test(etiqueta[i])) i += 1;
    let valor = null;

    if (etiqueta[i] === '=') {
      i += 1;
      while (i < etiqueta.length && /\s/.test(etiqueta[i])) i += 1;

      if (etiqueta[i] === '"' || etiqueta[i] === "'") {
        const comilla = etiqueta[i];
        i += 1;
        const desde = i;
        while (i < etiqueta.length && etiqueta[i] !== comilla) i += 1;
        valor = { tipo: 'texto', contenido: etiqueta.slice(desde, i) };
        i += 1;
      } else if (etiqueta[i] === '{') {
        const llave = leerLlave(etiqueta, i);
        valor = { tipo: 'expresion', contenido: llave.contenido.trim() };
        i = llave.fin;
      } else {
        const desde = i;
        while (i < etiqueta.length && !/[\s>]/.test(etiqueta[i])) i += 1;
        valor = { tipo: 'texto', contenido: etiqueta.slice(desde, i) };
      }
    }

    atributos.push({ nombre: nombreAtributo, valor });
  }

  return { tag, atributos };
}

function compilarTextoConExpresiones(texto) {
  let salida = '';
  let i = 0;

  while (i < texto.length) {
    if (texto[i] === '{') {
      const llave = leerLlave(texto, i);
      salida += '${' + llave.contenido.trim() + '}';
      i = llave.fin;
      continue;
    }
    salida += escaparTexto(texto[i]);
    i += 1;
  }

  return salida;
}

function compilarEtiqueta(etiqueta) {
  if (/^<\s*[!?/]/.test(etiqueta)) return escaparTexto(etiqueta);

  const datos = leerAtributos(etiqueta);
  if (!datos) return escaparTexto(etiqueta);

  const piezas = [etiqueta.startsWith('</') ? '</' + datos.tag : '<' + datos.tag];
  const directivasClase = [];
  let claseCompilada = null;

  for (const atributo of datos.atributos) {
    const nombre = atributo.nombre;
    const valor = atributo.valor;

    if (nombre.startsWith('class:') && valor && valor.tipo === 'expresion') {
      directivasClase.push({ clase: nombre.slice(6), expresion: valor.contenido });
      continue;
    }

    if (nombre.startsWith('on:') && valor && valor.tipo === 'expresion') {
      piezas.push('@' + nombre.slice(3) + '=${' + valor.contenido + '}');
      continue;
    }

    if (!valor) {
      piezas.push(escaparTexto(nombre));
      continue;
    }

    if (valor.tipo === 'expresion') {
      if (nombre === 'class') {
        claseCompilada = '`${' + valor.contenido + '}`';
        continue;
      }
      if (ATRIBUTOS_BOOLEANOS.has(nombre)) {
        piezas.push('?' + nombre + '=${' + valor.contenido + '}');
        continue;
      }
      if (ATRIBUTOS_PROPIEDAD.has(nombre)) {
        piezas.push('.' + nombre + '=${' + valor.contenido + '}');
        continue;
      }
      piezas.push(nombre + '=${' + valor.contenido + '}');
      continue;
    }

    const contenido = compilarTextoConExpresiones(valor.contenido);

    if (nombre === 'class') {
      claseCompilada = '`' + contenido + '`';
      continue;
    }

    piezas.push(nombre + '="' + contenido + '"');
  }

  if (claseCompilada || directivasClase.length > 0) {
    const esEstatica = claseCompilada && !claseCompilada.includes('${') && directivasClase.length === 0;

    if (esEstatica) {
      piezas.push('class="' + escaparComillas(claseCompilada.slice(1, -1)) + '"');
    } else {
      const clases = [];
      if (claseCompilada) clases.push(claseCompilada);
      for (const directiva of directivasClase) {
        clases.push("(" + directiva.expresion + ") ? '" + directiva.clase + "' : ''");
      }
      piezas.push('class=${[' + clases.join(', ') + '].filter(Boolean).join(" ")}');
    }
  }

  const cierre = etiqueta.endsWith('/>') ? ' />' : '>';
  return piezas.join(' ') + cierre;
}

/* ------------------------------------------------------------------ */
/* Bloques {#if} y {#each}                                             */
/* ------------------------------------------------------------------ */

function compilarSegmento(texto, inicio, fin, paradas) {
  let salida = '';
  let i = inicio;

  while (i < fin) {
    const caracter = texto[i];

    if (caracter === '<') {
      if (texto.startsWith('<!--', i)) {
        const cierre = texto.indexOf('-->', i + 4);
        const final = cierre === -1 ? fin : cierre + 3;
        salida += escaparTexto(texto.slice(i, final));
        i = final;
        continue;
      }
      const etiqueta = leerEtiqueta(texto, i);
      salida += compilarEtiqueta(etiqueta.completa);
      i = etiqueta.fin;
      continue;
    }

    if (caracter === '{') {
      const llave = leerLlave(texto, i);
      const contenido = llave.contenido.trim();

      if (contenido.startsWith('#if')) {
        const bloque = compilarIf(texto, i, fin);
        salida += bloque.codigo;
        i = bloque.fin;
        continue;
      }

      if (contenido.startsWith('#each')) {
        const bloque = compilarEach(texto, i, fin);
        salida += bloque.codigo;
        i = bloque.fin;
        continue;
      }

      if (contenido.startsWith('@html')) {
        salida += '${__unsafeHTML(' + contenido.slice(5).trim() + ')}';
        i = llave.fin;
        continue;
      }

      if (contenido.startsWith('/') || contenido.startsWith(':else')) {
        if (paradas && paradas.some((parada) => contenido.startsWith(parada))) {
          return { codigo: salida, fin: i, contenido, detalle: llave.fin };
        }
        throw new Error(`bloque sin abrir: ${contenido}`);
      }

      salida += '${' + contenido + '}';
      i = llave.fin;
      continue;
    }

    salida += escaparTexto(caracter);
    i += 1;
  }

  return { codigo: salida, fin };
}

/** Busca el cierre correspondiente a un bloque abierto, respetando anidados. */
function buscarCierre(texto, inicio, fin, tipo) {
  const pila = [tipo];
  let i = inicio;

  while (i < fin) {
    if (texto[i] === '{') {
      const llave = leerLlave(texto, i);
      const contenido = llave.contenido.trim();

      if (contenido.startsWith('#if')) pila.push('if');
      else if (contenido.startsWith('#each')) pila.push('each');
      else if (contenido === '/if' || contenido === '/each') {
        const esperado = contenido.slice(1);
        if (pila[pila.length - 1] === esperado) pila.pop();
        if (pila.length === 0) return { contenido, inicio: i, fin: llave.fin };
      }

      i = llave.fin;
      continue;
    }
    i += 1;
  }

  throw new Error(`falta el cierre {/${tipo}}`);
}

/** Divide las ramas de un if en {condición, código}. */
function compilarIf(texto, inicioToken, fin) {
  const cabecera = leerLlave(texto, inicioToken);
  const condicionInicial = cabecera.contenido.trim().replace(/^#if\s+/, '');
  const ramas = [];
  let condicionActual = condicionInicial;
  let desde = cabecera.fin;
  let i = cabecera.fin;

  while (i < fin) {
    if (texto[i] !== '{') { i += 1; continue; }
    const llave = leerLlave(texto, i);
    const contenido = llave.contenido.trim();

    if (contenido.startsWith(':else if')) {
      const segmento = compilarSegmento(texto, desde, i, null);
      ramas.push({ condicion: condicionActual, codigo: segmento.codigo });
      condicionActual = contenido.slice(8).trim();
      desde = llave.fin;
      i = llave.fin;
      continue;
    }

    if (contenido === ':else') {
      const segmento = compilarSegmento(texto, desde, i, null);
      ramas.push({ condicion: condicionActual, codigo: segmento.codigo });
      condicionActual = null;
      desde = llave.fin;
      i = llave.fin;
      continue;
    }

    if (contenido === '/if') {
      break;
    }

    if (contenido.startsWith('#if') || contenido.startsWith('#each')) {
      const cierre = buscarCierre(texto, llave.fin, fin, contenido.startsWith('#if') ? 'if' : 'each');
      i = cierre.fin;
      continue;
    }

    i = llave.fin;
  }

  const segmentoFinal = compilarSegmento(texto, desde, i, null);
  if (condicionActual === null) {
    ramas.push({ condicion: null, codigo: segmentoFinal.codigo });
  } else {
    ramas.push({ condicion: condicionActual, codigo: segmentoFinal.codigo });
  }

  const cierre = leerLlave(texto, i);
  let codigo = null;

  for (let r = ramas.length - 1; r >= 0; r -= 1) {
    const rama = ramas[r];
    if (rama.condicion === null) {
      codigo = (codigo === null)
        ? '() => __html`' + rama.codigo + '`'
        : '() => __html`' + rama.codigo + '`';
      continue;
    }
    const sino = codigo === null ? '' : ', ' + codigo;
    codigo = '__when(' + rama.condicion + ', () => __html`' + rama.codigo + '`' + sino + ')';
  }

  return { codigo: '${' + codigo + '}', fin: cierre.fin };
}

function compilarEach(texto, inicioToken, fin) {
  const llave = leerLlave(texto, inicioToken);
  const cabecera = llave.contenido.trim();
  const resto = cabecera.slice(5).trim();
  const cierre = buscarCierre(texto, llave.fin, fin, 'each');
  const segmento = compilarSegmento(texto, llave.fin, cierre.inicio, null);

  const partes = resto.match(/^([\s\S]+?)\s+as\s+([\s\S]+)$/);
  if (!partes) throw new Error(`{#each} inválido: ${cabecera}`);

  const lista = partes[1].trim();
  let declaracion = partes[2].trim();
  let clave = null;
  const claveCoincidencia = declaracion.match(/^([\s\S]+?)\s*\(([^()]*)\)\s*$/);
  if (claveCoincidencia) {
    declaracion = claveCoincidencia[1].trim();
    clave = claveCoincidencia[2].trim();
  }

  const nombres = declaracion.split(',').map((nombre) => nombre.trim());
  const item = nombres[0];
  const indice = nombres[1] || '__indice';

  const render = `(${item}, ${indice}) => __html\`${segmento.codigo}\``;
  const keyFn = clave ? `(${item}, ${indice}) => ${clave}` : 'null';

  return { codigo: '${__repeat(' + lista + ', ' + keyFn + ', ' + render + ')}', fin: cierre.fin };
}

/* ------------------------------------------------------------------ */
/* Compilación del archivo                                             */
/* ------------------------------------------------------------------ */

function compilarMarkup(markup) {
  const resultado = compilarSegmento(markup, 0, markup.length, null);
  return resultado.codigo;
}

function compilarArchivo(ruta) {
  const fuente = readFileSync(ruta, 'utf8');
  const script = extraerSeccion(fuente, 'script');
  const style = extraerSeccion(fuente, 'style');

  if (!script) throw new Error(`${ruta}: falta el bloque <script>`);

  let markup = fuente;
  markup = markup.replace(script.completo, '');
  if (style) markup = markup.replace(style.completo, '');
  markup = markup.trim();

  if (!markup) throw new Error(`${ruta}: no hay markup (HTML) en el componente`);

  const { imports, cuerpo } = separarImports(script.contenido);
  const props = extraerProps(cuerpo);
  const tag = basename(ruta, '.lumi');
  const relativo = relative(RAIZ, ruta).replace(/\\/g, '/');
  const plantilla = compilarMarkup(markup);

  const salida = `/* Generado por tools/lumi/compilar.mjs desde ${relativo}. No editar a mano. */
import { defineComponent as __defineComponent, html as __html, when as __when, repeat as __repeat, unsafeHTML as __unsafeHTML } from '/js/lumi/index.js';
${imports}

__defineComponent(${JSON.stringify(tag)}, {
  props: ${configurarProps(props.props)},
  script(__contexto) {
    const { onCleanup } = __contexto || {};

${props.cuerpo}

    const __plantilla = () => __html\`${plantilla}\`;
    return { __plantilla };
  },
  html(__bindings) {
    return __bindings.__plantilla();
  },
  css: ${JSON.stringify(style ? style.contenido.trim() : '')},
});
`;

  const destino = join(OUT, relative(SRC, ruta).replace(/\.lumi$/, '.js'));
  mkdirSync(dirname(destino), { recursive: true });
  writeFileSync(destino, salida, 'utf8');

  return { origen: relativo, destino: relative(RAIZ, destino).replace(/\\/g, '/') };
}

function archivosLumi(directorio) {
  if (!existsSync(directorio)) return [];
  const encontrados = [];

  for (const entrada of readdirSync(directorio)) {
    const ruta = join(directorio, entrada);
    if (statSync(ruta).isDirectory()) encontrados.push(...archivosLumi(ruta));
    else if (entrada.endsWith('.lumi')) encontrados.push(ruta);
  }

  return encontrados;
}

function compilarTodo() {
  const archivos = archivosLumi(SRC);
  let errores = 0;

  for (const archivo of archivos) {
    try {
      const resultado = compilarArchivo(archivo);
      console.log(`ok  ${resultado.origen} -> ${resultado.destino}`);
    } catch (error) {
      errores += 1;
      console.error(`ERROR  ${error.message}`);
    }
  }

  if (archivos.length === 0) console.log(`(sin componentes en ${relative(RAIZ, SRC)})`);
  return errores;
}

if (MIRAR) {
  console.log(`Observando ${relative(RAIZ, SRC)} … (Ctrl+C para salir)`);
  compilarTodo();

  let pendiente = null;
  watch(SRC, { recursive: true }, () => {
    clearTimeout(pendiente);
    pendiente = setTimeout(() => {
      console.log('— cambio detectado —');
      compilarTodo();
    }, 120);
  });
} else {
  const errores = compilarTodo();
  process.exit(errores > 0 ? 1 : 0);
}
