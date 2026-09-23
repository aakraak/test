// Bouwt de kaartdata voor de wereldbol en kopieert de vendor-scripts naar de plugin.
//   assets/data/land.json  - landmassa als GeoJSON (voor de stijl "gevuld")
//   assets/data/dots.json  - [lng, lat, lng, lat, ...] punten op land (voor de stijl "stippen")
import { readFileSync, writeFileSync, copyFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { geoContains } from 'd3-geo';
import { feature } from 'topojson-client';

const require = createRequire(import.meta.url);
const plugin = new URL('../projecten-wereldbol/assets/', import.meta.url);
const topo = (name) => JSON.parse(readFileSync(require.resolve(`world-atlas/${name}`)));

// Gevulde landmassa, coördinaten afgerond op 2 decimalen om de bestandsgrootte te beperken.
const round = (v) => (Array.isArray(v) ? v.map(round) : Math.round(v * 100) / 100);
const land110 = feature(topo('land-110m.json'), 'land');
land110.features.forEach((f) => { f.geometry.coordinates = round(f.geometry.coordinates); });
writeFileSync(new URL('data/land.json', plugin), JSON.stringify(land110));

// Stippenraster met (ongeveer) gelijke onderlinge afstand over de bol (duurt een paar minuten).
const STEP = 1.4;
const land50 = feature(topo('land-50m.json'), 'land');
const dots = [];
for (let lat = -84; lat <= 84; lat += STEP) {
  const lngStep = STEP / Math.cos((lat * Math.PI) / 180);
  for (let lng = -180; lng < 180; lng += lngStep) {
    if (geoContains(land50, [lng, lat])) dots.push(Math.round(lng * 10) / 10, Math.round(lat * 10) / 10);
  }
}
writeFileSync(new URL('data/dots.json', plugin), JSON.stringify(dots));

const modules = new URL('./node_modules/', import.meta.url);
copyFileSync(new URL('d3-array/dist/d3-array.min.js', modules), new URL('vendor/d3-array.min.js', plugin));
copyFileSync(new URL('d3-geo/dist/d3-geo.min.js', modules), new URL('vendor/d3-geo.min.js', plugin));

console.log(`land.json en ${dots.length / 2} stippen geschreven.`);
