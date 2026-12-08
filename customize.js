const form = document.querySelector("#customizer-form");
const inputs = [...form.querySelectorAll("input[data-part]")];
const defaults = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.value]));
const defaultNames = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.dataset.name]));

function apply(input) {
  document.getElementById(input.dataset.part).querySelectorAll("[fill]").forEach((s) => s.setAttribute("fill", input.value));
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
