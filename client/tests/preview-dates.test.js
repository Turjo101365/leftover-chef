// The visitors of the live site are in Bangladesh, six hours ahead of UTC.
process.env.TZ = "Asia/Dhaka";

import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { loadPreview } from "./load.js";

let api;
before(async () => { api = await loadPreview(); });
after(() => api.close());

const find = (state, name) => state.items.find((i) => i.name === name);

function localDate(offset = 0) {
  const d = new Date();
  d.setDate(d.getDate() + offset);
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
}

test("the demo fridge opens with the days left it was written with", async () => {
  const state = await api.post("/fridge/reset");

  assert.equal(state.session.today, localDate());
  assert.equal(find(state, "Milk").freshness.label, "Use today");
  assert.equal(find(state, "Spinach").freshness.label, "1 day over");
  assert.equal(find(state, "Yoghurt").freshness.days_left, 2);
});

test("something added by hand gets its whole shelf life", async () => {
  const milk = find(await api.post("/fridge/reset"), "Milk");
  await api.remove(`/fridge/items/${milk.id}`);
  const spinach = find(await api.post("/fridge/items", { name: "Spinach" }), "Spinach");

  assert.equal(spinach.freshness.days_left, 3);
  assert.equal(spinach.expires_on, localDate(3));
});

test("a date that is picked is the date that is counted to", async () => {
  const milk = find(await api.post("/fridge/reset"), "Milk");
  const updated = find(await api.patch(`/fridge/items/${milk.id}`, { expires_on: localDate(4) }), "Milk");

  assert.equal(updated.freshness.days_left, 4);
});
