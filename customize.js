const form = document.querySelector("#customizer-form");
const inputs = [...form.querySelectorAll("input[data-part]")];
const defaults = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.value]));
const defaultNames = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.dataset.name]));

const template = document.getElementById("knife-preview");
const stage = document.getElementById("knife-stage");
const rig = document.createElement("div");
rig.className = "knife-rig";
const SLICES = 9, SPACING = 3;
for (let n = 0; n < SLICES; n++) {
  const slice = template.cloneNode(true);
  slice.removeAttribute("id");
  slice.removeAttribute("hidden");
  slice.setAttribute("aria-hidden", "true");
  slice.classList.add("knife-slice");
  const z = (n - (SLICES - 1) / 2) * SPACING;
  slice.style.transform = `translateZ(${z}px)`;
  const edge = n === 0 || n === SLICES - 1;
  slice.style.filter = edge ? "none" : "brightness(.6)";
  rig.append(slice);
}
stage.append(rig);

let rotX = -15, rotY = -30, drag = null;
const render = () => { rig.style.transform = `rotateX(${rotX}deg) rotateY(${rotY}deg)`; };
stage.addEventListener("pointerdown", (e) => { drag = { x: e.clientX, y: e.clientY }; stage.setPointerCapture(e.pointerId); });
stage.addEventListener("pointermove", (e) => {
  if (!drag) return;
  rotY += (e.clientX - drag.x) * 0.5;
  rotX = Math.max(-90, Math.min(90, rotX - (e.clientY - drag.y) * 0.5));
  drag = { x: e.clientX, y: e.clientY };
  render();
});
["pointerup", "pointercancel"].forEach((t) => stage.addEventListener(t, () => { drag = null; }));
render();

function apply(input) {
  rig.querySelectorAll(`[data-g="${input.dataset.part}"] [fill]`).forEach((s) => s.setAttribute("fill", input.value));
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
