#!/usr/bin/env node
/**
 * Importa provincias, cantones y distritos de Costa Rica desde api-geo-cr.
 * Genera:
 *   - public/assets/data/cr-locations.json
 *   - sql/2026-12-05_cr_ubicaciones.sql
 *
 * Uso: node tools/import_geo_cr.mjs
 */
import { writeFileSync, mkdirSync } from "node:fs";
import { dirname, resolve } from "node:path";
import { fileURLToPath } from "node:url";

const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), "..");
const API = "https://api-geo-cr.vercel.app";

async function getJson(url, attempts = 4) {
    let lastError;
    for (let i = 0; i < attempts; i++) {
        try {
            const response = await fetch(url, { headers: { Accept: "application/json" } });
            if (!response.ok) throw new Error(`HTTP ${response.status} en ${url}`);
            const json = await response.json();
            if (json.status !== "success" || !Array.isArray(json.data)) {
                throw new Error(`Respuesta inválida en ${url}`);
            }
            return json.data;
        } catch (error) {
            lastError = error;
            await new Promise((resolve) => setTimeout(resolve, 600 * (i + 1)));
        }
    }
    throw lastError;
}

// La API pública omite algunos códigos del catálogo oficial. Se completan
// con el catálogo local para no romper direcciones ya existentes.
const SUPLEMENTOS = {
    cantones: [
        { id: 216, id_provincia: 2, codigo: "16", nombre: "Río Cuarto" },
    ],
    distritos: [
        { id: 21601, id_canton: 216, id_provincia: 2, codigo: "01", nombre: "Río Cuarto" },
        { id: 21308, id_canton: 213, id_provincia: 2, codigo: "08", nombre: "Canalete" },
        { id: 20404, id_canton: 204, id_provincia: 2, codigo: "04", nombre: "Labrador" },
        { id: 50405, id_canton: 504, id_provincia: 5, codigo: "05", nombre: "Pijije" },
        { id: 60206, id_canton: 602, id_provincia: 6, codigo: "06", nombre: "Caldera" },
        { id: 60310, id_canton: 603, id_provincia: 6, codigo: "10", nombre: "Cabagra" },
        { id: 60506, id_canton: 605, id_provincia: 6, codigo: "06", nombre: "Bahía Drake" },
        { id: 70207, id_canton: 702, id_provincia: 7, codigo: "07", nombre: "La Colonia" },
    ],
};

const provinciasApi = await getJson(`${API}/provincias`);
const provincias = [];
const cantones = [];
const distritos = [];
const arbol = { actualizado: new Date().toISOString(), provincias: {} };

for (const provincia of provinciasApi) {
    const idProvincia = Number(provincia.idProvincia);
    const nombreProvincia = String(provincia.descripcion || "").trim();
    provincias.push({ id: idProvincia, codigo: String(idProvincia), nombre: nombreProvincia });
    arbol.provincias[String(idProvincia)] = { nombre: nombreProvincia, cantones: {} };

    const cantonesApi = await getJson(`${API}/provincias/${idProvincia}/cantones?limit=1000`);
    for (const canton of cantonesApi) {
        const idCanton = Number(canton.idCanton);
        const codigoCanton = String(idCanton % 100).padStart(2, "0");
        const nombreCanton = String(canton.descripcion || "").trim();
        cantones.push({
            id: idCanton,
            id_provincia: idProvincia,
            codigo: codigoCanton,
            nombre: nombreCanton,
        });
        arbol.provincias[String(idProvincia)].cantones[codigoCanton] = {
            id: idCanton,
            nombre: nombreCanton,
            distritos: {},
        };

        const distritosApi = await getJson(`${API}/cantones/${idCanton}/distritos?limit=1000`);
        for (const distrito of distritosApi) {
            const idDistrito = Number(distrito.idDistrito);
            const codigoDistrito = String(idDistrito % 100).padStart(2, "0");
            const nombreDistrito = String(distrito.descripcion || "").trim();
            distritos.push({
                id: idDistrito,
                id_canton: idCanton,
                id_provincia: idProvincia,
                codigo: codigoDistrito,
                nombre: nombreDistrito,
            });
            arbol.provincias[String(idProvincia)].cantones[codigoCanton].distritos[codigoDistrito] = nombreDistrito;
        }
    }
    console.log(`${nombreProvincia}: ${cantonesApi.length} cantones`);
}

for (const canton of SUPLEMENTOS.cantones) {
    const provincia = arbol.provincias[String(canton.id_provincia)];
    if (!provincia || provincia.cantones[canton.codigo]) continue;
    cantones.push({ id: canton.id, id_provincia: canton.id_provincia, codigo: canton.codigo, nombre: canton.nombre });
    provincia.cantones[canton.codigo] = { id: canton.id, nombre: canton.nombre, distritos: {} };
}
for (const distrito of SUPLEMENTOS.distritos) {
    const provincia = arbol.provincias[String(distrito.id_provincia)];
    const canton = provincia?.cantones?.[String(distrito.id_canton % 100).padStart(2, "0")];
    if (!canton || canton.distritos[distrito.codigo]) continue;
    distritos.push({ id: distrito.id, id_canton: distrito.id_canton, id_provincia: distrito.id_provincia, codigo: distrito.codigo, nombre: distrito.nombre });
    canton.distritos[distrito.codigo] = distrito.nombre;
}

const jsonPath = resolve(ROOT, "public/assets/data/cr-locations.json");
mkdirSync(dirname(jsonPath), { recursive: true });
writeFileSync(jsonPath, JSON.stringify(arbol, null, 2), "utf8");

function esc(value) {
    return String(value).replace(/\\/g, "\\\\").replace(/'/g, "\\'");
}

const lines = [
    "-- Catálogo geográfico de Costa Rica importado desde https://api-geo-cr.vercel.app/",
    "-- Generado por tools/import_geo_cr.mjs",
    "CREATE TABLE IF NOT EXISTS cr_provincias (",
    "  id_provincia TINYINT UNSIGNED NOT NULL PRIMARY KEY,",
    "  nombre VARCHAR(80) NOT NULL",
    ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    "CREATE TABLE IF NOT EXISTS cr_cantones (",
    "  id_canton SMALLINT UNSIGNED NOT NULL PRIMARY KEY,",
    "  id_provincia TINYINT UNSIGNED NOT NULL,",
    "  codigo CHAR(2) NOT NULL,",
    "  nombre VARCHAR(100) NOT NULL,",
    "  KEY idx_cr_cantones_provincia (id_provincia),",
    "  CONSTRAINT fk_cr_cantones_provincia FOREIGN KEY (id_provincia) REFERENCES cr_provincias (id_provincia) ON DELETE CASCADE",
    ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    "CREATE TABLE IF NOT EXISTS cr_distritos (",
    "  id_distrito MEDIUMINT UNSIGNED NOT NULL PRIMARY KEY,",
    "  id_canton SMALLINT UNSIGNED NOT NULL,",
    "  id_provincia TINYINT UNSIGNED NOT NULL,",
    "  codigo CHAR(2) NOT NULL,",
    "  nombre VARCHAR(120) NOT NULL,",
    "  KEY idx_cr_distritos_canton (id_canton),",
    "  KEY idx_cr_distritos_provincia (id_provincia),",
    "  CONSTRAINT fk_cr_distritos_canton FOREIGN KEY (id_canton) REFERENCES cr_cantones (id_canton) ON DELETE CASCADE,",
    "  CONSTRAINT fk_cr_distritos_provincia FOREIGN KEY (id_provincia) REFERENCES cr_provincias (id_provincia) ON DELETE CASCADE",
    ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;",
    "",
    "INSERT INTO cr_provincias (id_provincia, nombre) VALUES",
    provincias.map((p) => `  (${p.id}, '${esc(p.nombre)}')`).join(",\n") + "\n  ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);",
    "",
    "INSERT INTO cr_cantones (id_canton, id_provincia, codigo, nombre) VALUES",
    cantones.map((c) => `  (${c.id}, ${c.id_provincia}, '${esc(c.codigo)}', '${esc(c.nombre)}')`).join(",\n") + "\n  ON DUPLICATE KEY UPDATE id_provincia = VALUES(id_provincia), codigo = VALUES(codigo), nombre = VALUES(nombre);",
    "",
    "INSERT INTO cr_distritos (id_distrito, id_canton, id_provincia, codigo, nombre) VALUES",
    distritos.map((d) => `  (${d.id}, ${d.id_canton}, ${d.id_provincia}, '${esc(d.codigo)}', '${esc(d.nombre)}')`).join(",\n") + "\n  ON DUPLICATE KEY UPDATE id_canton = VALUES(id_canton), id_provincia = VALUES(id_provincia), codigo = VALUES(codigo), nombre = VALUES(nombre);",
    "",
];
const sqlPath = resolve(ROOT, "sql/2026-12-05_cr_ubicaciones.sql");
mkdirSync(dirname(sqlPath), { recursive: true });
writeFileSync(sqlPath, lines.join("\n"), "utf8");

console.log(`Provincias: ${provincias.length}`);
console.log(`Cantones: ${cantones.length}`);
console.log(`Distritos: ${distritos.length}`);
console.log(`JSON: ${jsonPath}`);
console.log(`SQL: ${sqlPath}`);
