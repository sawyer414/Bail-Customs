const form = document.querySelector("#customizer-form");
const inputs = [...form.querySelectorAll("input[type=color]")];
const defaults = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.value]));

function apply(input) {
  document.getElementById(input.dataset.part).querySelectorAll("[fill]").forEach((s) => s.setAttribute("fill", input.value));
  updateContact();
}

const honey = form.querySelector("#carbon-honey-type");

function updateContact() {
  const lines = inputs.map((i) => `${i.closest("label").firstChild.textContent.trim()}: ${i.value}`);
  lines.push(`Carbon Honey: ${honey.value}`);
  const body = encodeURIComponent(`I'd like a custom butterfly knife.\n${lines.join("\n")}`);
  document.querySelector("#customizer-contact").href = `mailto:hello@balicustoms.example?subject=${encodeURIComponent("Custom build request")}&body=${body}`;
}

inputs.forEach((i) => i.addEventListener("input", () => apply(i)));
honey.addEventListener("change", updateContact);
document.querySelector("#customizer-reset").addEventListener("click", () => {
  inputs.forEach((i) => { i.value = defaults[i.dataset.part]; apply(i); });
  honey.value = "None";
  updateContact();
});
updateContact();
