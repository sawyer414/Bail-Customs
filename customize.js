const form = document.querySelector("#customizer-form");
const inputs = [...form.querySelectorAll("input[data-part]")];
const defaults = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.value]));
const defaultNames = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.dataset.name]));

const stage = document.getElementById("knife-stage");
const PARTS = ["blade-body", "blade-edge", "safe-body", "safe-scale", "safe-spacer", "bite-body", "bite-scale", "bite-spacer"];
const materials = {};
for (const p of PARTS) {
  const input = inputs.find((i) => i.dataset.part === `part-${p}`);
  materials[p] = new THREE.MeshStandardMaterial({ color: input.value, metalness: 0.35, roughness: 0.45 });
}

const PIN_GOLD = "pin-gold", PIN_BLACK = "pin-black";
const goldPin = () => new THREE.MeshStandardMaterial({ color: "#D4AF37", metalness: 0.8, roughness: 0.3 });
materials[PIN_GOLD] = goldPin();
materials[PIN_BLACK] = new THREE.MeshStandardMaterial({ color: "#111111", metalness: 0.8, roughness: 0.3 });
const ALL_PARTS = [...PARTS, PIN_GOLD, PIN_BLACK];

// Pin-marked components are screws; smaller unmarked pieces near the pivot are gold washers.
// Blade edge = the rim plus the bevel, out to where the surface goes flat; flat faces use the body colour.
function isRimFace(v) {
  const ux = v[3] - v[0], uy = v[4] - v[1], uz = v[5] - v[2];
  const wx = v[6] - v[0], wy = v[7] - v[1], wz = v[8] - v[2];
  const nx = uy * wz - uz * wy, ny = uz * wx - ux * wz, nz = ux * wy - uy * wx;
  const len = Math.hypot(nx, ny, nz) || 1;
  return Math.abs(nz) / len < 0.95;
}

// Logo letters are the small recessed flat faces (colour 0x77bd, Z < 6.5) inside the logo area and take the body colour; the large fans around them take the edge colour.
function isLogoLetter({ v, color }) {
  const cx = (v[0] + v[3] + v[6]) / 3, cy = (v[1] + v[4] + v[7]) / 3, cz = (v[2] + v[5] + v[8]) / 3;
  const edge = Math.max(Math.hypot(v[3] - v[0], v[4] - v[1]), Math.hypot(v[6] - v[3], v[7] - v[4]), Math.hypot(v[0] - v[6], v[1] - v[7]));
  return color === 0x77bd && cz < 6.5 && cx > 10.8 && cx < 20.6 && cy > -16 && cy < -7 && edge < 3 && !isRimFace(v);
}

// Flat recessed faces of the logo area that are not letters (the large fans around them).
function isLogoFan({ v, color }) {
  const cx = (v[0] + v[3] + v[6]) / 3, cy = (v[1] + v[4] + v[7]) / 3, cz = (v[2] + v[5] + v[8]) / 3;
  return color === 0x77bd && cz < 6.5 && cx > 10.8 && cx < 20.6 && cy > -16 && cy < -7 && !isRimFace(v);
}

// The flat disc around the letters (colour 0x4e73, Z 4.65) is the full logo ring and takes the edge colour.
function isLogoRing({ v, color }) {
  const cx = (v[0] + v[3] + v[6]) / 3, cy = (v[1] + v[4] + v[7]) / 3;
  return color === 0x4e73 && Math.abs((v[2] + v[5] + v[8]) / 3 - 4.65) < 0.01 && Math.max(v[2], v[5], v[8]) - Math.min(v[2], v[5], v[8]) < 0.001 && cx > 8.5 && cx < 23.5 && cy > -18 && cy < -3;
}

// The STL merges the spacer with the handle. Split faces at the central band
// so the exposed inner faces at Z 3.65 and 9.85 remain body-coloured.
const SPACER_MIN_Z = 4.25, SPACER_MAX_Z = 9.25;

function handleLayer(v) {
  if (isRimFace(v)) return "body";
  const z = (v[2] + v[5] + v[8]) / 3;
  return z <= 0.3 || z >= 13.3 ? "scale" : "body";
}

function clipAtZ(vertices, z, keepAbove) {
  const result = [];
  for (let i = 0; i < vertices.length; i++) {
    const a = vertices[i], b = vertices[(i + 1) % vertices.length];
    const aInside = keepAbove ? a[2] >= z : a[2] <= z;
    const bInside = keepAbove ? b[2] >= z : b[2] <= z;
    if (aInside) result.push(a);
    if (aInside !== bInside) {
      const t = (z - a[2]) / (b[2] - a[2]);
      result.push([a[0] + t * (b[0] - a[0]), a[1] + t * (b[1] - a[1]), z]);
    }
  }
  return result;
}

function appendPolygon(list, vertices) {
  for (let i = 1; i + 1 < vertices.length; i++) {
    const [a, b, c] = [vertices[0], vertices[i], vertices[i + 1]];
    const ux = b[0] - a[0], uy = b[1] - a[1], uz = b[2] - a[2];
    const vx = c[0] - a[0], vy = c[1] - a[1], vz = c[2] - a[2];
    if (Math.hypot(uy * vz - uz * vy, uz * vx - ux * vz, ux * vy - uy * vx) > 1e-10) {
      list.push(...a, ...b, ...c);
    }
  }
}

function appendHandleFace(lists, handle, v) {
  const zMin = Math.min(v[2], v[5], v[8]), zMax = Math.max(v[2], v[5], v[8]);
  const body = lists[`${handle}-${handleLayer(v)}`];
  if (zMax <= SPACER_MIN_Z || zMin >= SPACER_MAX_Z) {
    body.push(...v);
    return;
  }
  const vertices = [v.slice(0, 3), v.slice(3, 6), v.slice(6, 9)];
  appendPolygon(body, clipAtZ(vertices, SPACER_MIN_Z, false));
  appendPolygon(body, clipAtZ(vertices, SPACER_MAX_Z, true));
  const middle = clipAtZ(clipAtZ(vertices, SPACER_MIN_Z, true), SPACER_MAX_Z, false);
  appendPolygon(lists[`${handle}-spacer`], middle);
}

function buildGeometries(buffer) {
  const view = new DataView(buffer);
  const count = view.getUint32(80, true);
  const tris = [], parent = [], ids = new Map();
  const find = (a) => { while (parent[a] !== a) a = parent[a] = parent[parent[a]]; return a; };
  for (let t = 0; t < count; t++) {
    const o = 84 + t * 50;
    const v = [], vid = [];
    for (let k = 0; k < 9; k++) v.push(view.getFloat32(o + 12 + k * 4, true));
    for (let k = 0; k < 9; k += 3) {
      const key = `${v[k].toFixed(3)},${v[k + 1].toFixed(3)},${v[k + 2].toFixed(3)}`;
      if (!ids.has(key)) { ids.set(key, parent.length); parent.push(parent.length); }
      vid.push(ids.get(key));
    }
    parent[find(vid[0])] = find(vid[1]);
    parent[find(vid[1])] = find(vid[2]);
    tris.push({ v, id: vid[0], color: view.getUint16(o + 48, true) });
  }
  const comps = new Map();
  for (const t of tris) {
    const c = comps.get(find(t.id)) || { n: 0, minX: Infinity, minY: Infinity, maxY: -Infinity, pin: false };
    c.n++;
    c.minX = Math.min(c.minX, t.v[0], t.v[3], t.v[6]);
    c.minY = Math.min(c.minY, t.v[1], t.v[4], t.v[7]);
    c.maxY = Math.max(c.maxY, t.v[1], t.v[4], t.v[7]);
    c.pin ||= t.color === 0x5ef7;
    comps.set(find(t.id), c);
  }
  const lists = Object.fromEntries(ALL_PARTS.map((p) => [p, []]));
  for (const t of tris) {
    const c = comps.get(find(t.id));
    const cy = (c.minY + c.maxY) / 2;
    const small = c.n < 300 && cy > 0 && t.color !== 0x77bd;
    if (c.pin || small) {
      const pinMaterial = c.pin ? (cy > 60 ? PIN_GOLD : PIN_BLACK) : (cy < 60 ? PIN_GOLD : PIN_BLACK);
      lists[pinMaterial].push(...t.v);
    }
    else if (c.n > 10000 && cy > 0) appendHandleFace(lists, c.minX < 12 ? "bite" : "safe", t.v);
    else lists[isRimFace(t.v) || ((t.v[1] + t.v[4] + t.v[7]) / 3 < -7 && ((isLogoFan(t) && !isLogoLetter(t)) || isLogoRing(t))) ? "blade-edge" : "blade-body"].push(...t.v);
  }
  return lists;
}

const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
stage.append(renderer.domElement);
const scene = new THREE.Scene();
const camera = new THREE.PerspectiveCamera(30, 3, 1, 2000);
scene.add(new THREE.HemisphereLight(0xffffff, 0x444455, 1.6));
const sun = new THREE.DirectionalLight(0xffffff, 2.2);
sun.position.set(100, 200, 300);
scene.add(sun);
const pivot = new THREE.Group();
scene.add(pivot);

let modelHeight = 0;
function resize() {
  const w = stage.clientWidth, h = stage.clientHeight;
  renderer.setSize(w, h, false);
  camera.aspect = w / h;
  if (modelHeight) {
    const t = Math.tan((camera.fov * Math.PI) / 360);
    camera.position.set(0, 0, Math.max(modelHeight / 2 / (t * camera.aspect), modelHeight / 2 / t / 3) * 1.7);
  }
  camera.updateProjectionMatrix();
  draw();
}

const draw = () => renderer.render(scene, camera);
new ResizeObserver(resize).observe(stage);

fetch("Sankaku%20Pro.stl")
  .then((r) => r.arrayBuffer())
  .then((buffer) => {
    const model = new THREE.Group();
    const lists = buildGeometries(buffer);
    for (const p of ALL_PARTS) {
      if (!lists[p].length) continue;
      const g = new THREE.BufferGeometry();
      g.setAttribute("position", new THREE.Float32BufferAttribute(lists[p], 3));
      g.computeVertexNormals();
      model.add(new THREE.Mesh(g, materials[p]));
    }
    const box = new THREE.Box3().setFromObject(model);
    const c = box.getCenter(new THREE.Vector3());
    model.position.sub(c);
    model.rotation.z = Math.PI / 2;
    const holder = new THREE.Group();
    holder.add(model);
    pivot.add(holder);
    const size = box.getSize(new THREE.Vector3());
    modelHeight = size.y;
    resize();
  });

let rotX = 0.25, rotY = 0.35, drag = null;
const render = () => { pivot.rotation.set(rotX, rotY, 0); draw(); };
let moved = 0;
const setFull = (on) => { stage.classList.toggle("fullscreen", on); document.body.classList.toggle("knife-full", on); };
document.addEventListener("keydown", (e) => { if (e.key === "Escape") setFull(false); });
stage.addEventListener("pointerdown", (e) => { drag = { x: e.clientX, y: e.clientY }; moved = 0; stage.setPointerCapture(e.pointerId); });
stage.addEventListener("pointermove", (e) => {
  if (!drag) return;
  moved += Math.abs(e.clientX - drag.x) + Math.abs(e.clientY - drag.y);
  rotY += (e.clientX - drag.x) * 0.01;
  rotX = Math.max(-Math.PI / 2, Math.min(Math.PI / 2, rotX + (e.clientY - drag.y) * 0.01));
  drag = { x: e.clientX, y: e.clientY };
  render();
});
stage.addEventListener("pointerup", () => { if (drag && moved < 5) setFull(!stage.classList.contains("fullscreen")); drag = null; });
stage.addEventListener("pointercancel", () => { drag = null; });
render();

function apply(input) {
  materials[input.dataset.part.slice(5)].color.set(input.value);
  draw();
  updateContact();
}

const honey = form.querySelector("#carbon-honey-type");
const honeyDefault = honey.value;

function updateContact() {
  const buy = document.querySelector("#customizer-buy");
  if (buy) {
    const q = new URLSearchParams(new URL(buy.href).search);
    q.set("id", q.get("id"));
    inputs.forEach((i) => q.set(i.dataset.part, i.value));
    q.set("carbon-honey", honey.value);
    buy.href = `checkout.php?${q}`;
  }
  const lines = inputs.map((i) => `${i.closest(".field").firstElementChild.textContent.trim()}: ${i.dataset.name}`);
  lines.push(`Carbon Honey: ${honey.value}`);
  const body = encodeURIComponent(`I'd like a custom butterfly knife.\n${lines.join("\n")}`);
  document.querySelector("#customizer-contact").href = `mailto:hello@nybalicustoms.example?subject=${encodeURIComponent("Custom build request")}&body=${body}`;
}

function choose(group, value, input) {
  input.value = value;
  group.querySelectorAll("[data-value]").forEach((b) => {
    const on = b.dataset.value === value;
    b.classList.toggle("selected", on);
    b.setAttribute("aria-checked", on);
  });
}

function pick(input, value, name) {
  input.value = value;
  input.dataset.name = name;
  choose(input.nextElementSibling, value, input);
  apply(input);
}

inputs.forEach((i) => i.nextElementSibling.addEventListener("click", (e) => {
  const b = e.target.closest("[data-value]");
  if (b) pick(i, b.dataset.value, b.dataset.name);
}));
honey.parentElement.addEventListener("click", (e) => {
  const b = e.target.closest("[data-value]");
  if (b) { choose(honey.parentElement, b.dataset.value, honey); updateContact(); }
});
document.querySelector("#customizer-reset").addEventListener("click", () => {
  inputs.forEach((i) => pick(i, defaults[i.dataset.part], defaultNames[i.dataset.part]));
  choose(honey.parentElement, honeyDefault, honey);
  updateContact();
});
updateContact();
