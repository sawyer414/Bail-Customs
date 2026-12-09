const form = document.querySelector("#customizer-form");
const inputs = [...form.querySelectorAll("input[data-part]")];
const defaults = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.value]));
const defaultNames = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.dataset.name]));

const stage = document.getElementById("knife-stage");
const PARTS = ["blade-body", "blade-edge", "safe-scale", "safe-body", "safe-spacer", "bite-scale", "bite-body", "bite-spacer"];
const materials = {};
for (const p of PARTS) {
  const input = inputs.find((i) => i.dataset.part === `part-${p}`);
  materials[p] = new THREE.MeshStandardMaterial({ color: input.value, metalness: 0.35, roughness: 0.45 });
}

// The STL only has three face colours, so parts are split by face colour, blade/handle (Y) and handle side (X).
function partOf(color, x, y) {
  if (y < -7) return color === 0x77bd ? "blade-edge" : "blade-body";
  const side = x < 37 ? "safe" : "bite";
  return `${side}-${color === 0x77bd ? "spacer" : color === 0x5ef7 ? "scale" : "body"}`;
}

function buildGeometries(buffer) {
  const view = new DataView(buffer);
  const count = view.getUint32(80, true);
  const lists = Object.fromEntries(PARTS.map((p) => [p, []]));
  for (let t = 0; t < count; t++) {
    const o = 84 + t * 50;
    const v = [];
    for (let k = 0; k < 9; k++) v.push(view.getFloat32(o + 12 + k * 4, true));
    const x = (v[0] + v[3] + v[6]) / 3, y = (v[1] + v[4] + v[7]) / 3;
    lists[partOf(view.getUint16(o + 48, true), x, y)].push(...v);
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

function resize() {
  const w = stage.clientWidth, h = stage.clientHeight;
  renderer.setSize(w, h, false);
  camera.aspect = w / h;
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
    for (const p of PARTS) {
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
    const fov = (camera.fov * Math.PI) / 180;
    camera.position.set(0, 0, Math.max(size.y / 2 / (Math.tan(fov / 2) * camera.aspect), size.y / 2 / Math.tan(fov / 2) / 3) * 1.7);
    resize();
  });

let rotX = 0.25, rotY = 0.35, drag = null;
const render = () => { pivot.rotation.set(rotX, rotY, 0); draw(); };
stage.addEventListener("pointerdown", (e) => { drag = { x: e.clientX, y: e.clientY }; stage.setPointerCapture(e.pointerId); });
stage.addEventListener("pointermove", (e) => {
  if (!drag) return;
  rotY += (e.clientX - drag.x) * 0.01;
  rotX = Math.max(-Math.PI / 2, Math.min(Math.PI / 2, rotX + (e.clientY - drag.y) * 0.01));
  drag = { x: e.clientX, y: e.clientY };
  render();
});
["pointerup", "pointercancel"].forEach((t) => stage.addEventListener(t, () => { drag = null; }));
render();

function apply(input) {
  materials[input.dataset.part.slice(5)].color.set(input.value);
  draw();
  updateContact();
}

const honey = form.querySelector("#carbon-honey-type");
const honeyDefault = honey.value;

function updateContact() {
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
