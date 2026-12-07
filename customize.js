const form = document.querySelector("#customizer-form");
const inputs = [...form.querySelectorAll("input[type=color]")];
const defaults = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.value]));

function apply(input) {
  const group = document.getElementById(input.dataset.part);
  const shapes = group.matches("g[fill]") ? [group] : group.querySelectorAll(input.dataset.target + "[fill]");
  shapes.forEach((s) => s.setAttribute("fill", input.value));
  updateContact();
}

function updateContact() {
  const summary = inputs.map((i) => `${i.closest("label").firstChild.textContent.trim()}: ${i.value}`).join(", ");
  const body = encodeURIComponent(`I'd like a custom butterfly knife.\n${summary.split(", ").join("\n")}`);
  document.querySelector("#customizer-contact").href = `mailto:hello@bailcustoms.example?subject=${encodeURIComponent("Custom build request")}&body=${body}`;
}

inputs.forEach((i) => i.addEventListener("input", () => apply(i)));
document.querySelector("#customizer-reset").addEventListener("click", () => {
  inputs.forEach((i) => { i.value = defaults[i.dataset.part]; apply(i); });
});
updateContact();
