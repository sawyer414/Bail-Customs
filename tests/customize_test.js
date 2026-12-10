const assert = require("node:assert/strict");
const fs = require("node:fs");
const path = require("node:path");
const vm = require("node:vm");

const root = path.join(__dirname, "..");
const source = fs.readFileSync(path.join(root, "customize.js"), "utf8");
const geometryCode = source.slice(source.indexOf("function isRimFace"), source.indexOf("const renderer ="));
const context = vm.createContext({});
vm.runInContext(`const PIN_GOLD = "pin-gold", PIN_BLACK = "pin-black";
const ALL_PARTS = ["blade-body", "blade-edge", "safe-body", "safe-scale", "safe-spacer", "bite-body", "bite-scale", "bite-spacer", PIN_GOLD, PIN_BLACK];\n${geometryCode}`, context);

const isLogoRing = vm.runInContext("isLogoRing", context);
function logoFaceAt(x, y) {
  return { v: [x - 0.1, y - 0.1, 4.65, x + 0.1, y - 0.1, 4.65, x, y + 0.2, 4.65], color: 0x4e73 };
}
const isLogoLetter = vm.runInContext("isLogoLetter", context);
assert.ok(isLogoLetter({ v: [15, -11, 5, 16, -11, 5, 15, -10, 5], color: 0x77bd }), "logo letters should remain blade-body faces");
for (const [x, y] of [[9.13, -11.83], [16.4, -4.03], [17.1, -17.51], [22.82, -6.3]]) {
  assert.ok(isLogoRing(logoFaceAt(x, y)), `logo ring should include outer face at ${x}, ${y}`);
}
assert.equal(isLogoRing(logoFaceAt(24, -10)), false, "logo ring should not extend beyond the blade mark");

function area(vertices) {
  let total = 0;
  for (let i = 0; i < vertices.length; i += 9) {
    const [ax, ay, az, bx, by, bz, cx, cy, cz] = vertices.slice(i, i + 9);
    const ux = bx - ax, uy = by - ay, uz = bz - az;
    const vx = cx - ax, vy = cy - ay, vz = cz - az;
    total += Math.hypot(uy * vz - uz * vy, uz * vx - ux * vz, ux * vy - uy * vx) / 2;
  }
  return total;
}

const split = vm.runInContext(`(v) => {
  const lists = {"safe-body": [], "safe-scale": [], "safe-spacer": []};
  appendHandleFace(lists, "safe", v);
  return lists;
}`, context);

const crossingFace = [0, 0, 3.65, 0, 10, 9.85, 0, 0, 9.85];
const pieces = split(crossingFace);
assert.ok(pieces["safe-body"].length && pieces["safe-spacer"].length);
assert.ok(Math.abs(area(crossingFace) - area(pieces["safe-body"]) - area(pieces["safe-spacer"])) < 1e-8);
const spacerZ = pieces["safe-spacer"].filter((_, i) => i % 3 === 2);
assert.equal(Math.min(...spacerZ), 4.25);
assert.equal(Math.max(...spacerZ), 9.25);

for (const z of [3.65, 9.85]) {
  const face = split([0, 0, z, 10, 0, z, 0, 10, z]);
  assert.equal(face["safe-spacer"].length, 0);
  assert.equal(face["safe-body"].length, 9);
}

const stl = fs.readFileSync(path.join(root, "Sankaku Pro.stl"));
context.buffer = stl.buffer.slice(stl.byteOffset, stl.byteOffset + stl.byteLength);
const model = vm.runInContext("buildGeometries(buffer)", context);
for (const handle of ["safe", "bite"]) {
  const spacer = model[`${handle}-spacer`];
  assert.ok(spacer.length > 0);
  const zs = spacer.filter((_, i) => i % 3 === 2);
  assert.ok(zs.every(z => z >= 4.25 && z <= 9.25));
  assert.equal(Math.min(...zs), 4.25);
  assert.equal(Math.max(...zs), 9.25);
  const ys = spacer.filter((_, i) => i % 3 === 1);
  assert.ok(Math.min(...ys) < 15 && Math.max(...ys) > 125);
  assert.ok(model[`${handle}-body`].length > 0 && model[`${handle}-scale`].length > 0);
}
for (const part of ["pin-gold", "pin-black"]) {
  const hardware = model[part];
  assert.ok(hardware.length > 0);
  const ys = hardware.filter((_, i) => i % 3 === 1);
  assert.ok(ys.some(y => y > -5 && y < 15));
}
const goldPinYs = model["pin-gold"].filter((_, i) => i % 3 === 1);
const blackPinYs = model["pin-black"].filter((_, i) => i % 3 === 1);
assert.ok(goldPinYs.some(y => y > 125), "handle-end rivets should be fixed gold");
assert.ok(blackPinYs.some(y => y < 15), "blade-end screws should remain black");
console.log("Customizer geometry checks passed.");
