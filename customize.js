const form = document.querySelector("#customizer-form");
const inputs = [...form.querySelectorAll("input[data-part]")];
const defaults = Object.fromEntries(inputs.map((i) => [i.dataset.part, i.value]));

function apply(input) {
  document.getElementById(input.dataset.part).querySelectorAll("[fill]").forEach((s) => s.setAttribute("fill", input.value));
  updateContact();
}

const honey = form.querySelector("#carbon-honey-type");

function updateContact() {
  const lines = inputs.map((i) => `${i.closest(".field").firstElementChild.textContent.trim()}: ${i.value}`);
  lines.push(`Carbon Honey: ${honey.value}`);
  const body = encodeURIComponent(`I'd like a custom butterfly knife.\n${lines.join("\n")}`);
  document.querySelector("#customizer-contact").href = `mailto:hello@balicustoms.example?subject=${encodeURIComponent("Custom build request")}&body=${body}`;
}

function choose(group, value, input) {
  input.value = value;
  group.querySelectorAll("[data-value]").forEach((b) => {
    const on = b.dataset.value === value;
    b.classList.toggle("selected", on);
    b.setAttribute("aria-checked", on);
  });
}

inputs.forEach((i) => {
  const group = i.parentElement;
  group.addEventListener("click", (e) => {
    const b = e.target.closest("[data-value]");
    if (b) { choose(group, b.dataset.value, i); apply(i); }
  });
});
honey.parentElement.addEventListener("click", (e) => {
  const b = e.target.closest("[data-value]");
  if (b) { choose(honey.parentElement, b.dataset.value, honey); updateContact(); }
});
document.querySelector("#customizer-reset").addEventListener("click", () => {
  inputs.forEach((i) => { choose(i.parentElement, defaults[i.dataset.part], i); apply(i); });
  choose(honey.parentElement, "None", honey);
  updateContact();
});
updateContact();
