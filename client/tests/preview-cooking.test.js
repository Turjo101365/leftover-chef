import assert from "node:assert/strict";
import { after, before, beforeEach, test } from "node:test";
import { loadPreview } from "./load.js";

let api;
let state;
before(async () => { api = await loadPreview(); });
beforeEach(async () => { state = await api.post("/fridge/reset"); });
after(() => api.close());

const names = (rows) => rows.map((row) => row.name).sort();

/** The best suggestion that has at least one perishable to use up. */
async function openRecipe() {
  for (const { recipe } of state.suggestions) {
    const { data } = await api.get(`/recipes/${recipe.id}`);
    if (data.consumes.filter((row) => row.consume_by_default).length > 1) return data;
  }
  throw new Error("the demo fridge suggests nothing with two perishables");
}

test("a recipe says which ingredients are already in the fridge", async () => {
  const recipe = await openRecipe();
  const held = new Set(state.items.map((item) => item.ingredient_id));

  assert.ok(recipe.ingredients.some((item) => item.in_fridge));
  for (const item of recipe.ingredients) assert.equal(item.in_fridge, held.has(item.id), item.name);
});

test("perishables start ticked and the cupboard does not", async () => {
  const { consumes } = await openRecipe();

  for (const row of consumes) {
    const { freshness } = state.items.find((item) => item.id === row.pantry_item_id);
    assert.equal(row.is_cupboard, freshness === null, row.name);
    assert.equal(row.consume_by_default, !row.is_cupboard, row.name);
  }
});

test("only what is ticked leaves the fridge", async () => {
  const recipe = await openRecipe();
  const [used, kept] = recipe.consumes;
  const after = await api.post(`/recipes/${recipe.id}/cooked`, { pantry_item_ids: [used.pantry_item_id] });

  assert.deepEqual(names(after.removed), [used.name]);
  assert.ok(!after.items.some((item) => item.id === used.pantry_item_id));
  assert.ok(after.items.some((item) => item.id === kept.pantry_item_id));

  const none = await api.post(`/recipes/${recipe.id}/cooked`, { pantry_item_ids: [] });
  assert.equal(none.items.length, after.items.length);
});

test("the receipt names what was saved", async () => {
  const recipe = await openRecipe();
  const cooked = await api.post(`/recipes/${recipe.id}/cooked`);

  assert.ok(cooked.rescued.length > 0);
  assert.equal(cooked.waste.rescued, cooked.rescued.length);
  for (const row of cooked.rescued) assert.ok(cooked.message.includes(row.name));
});

test("undo takes back only the rescues of that dish", async () => {
  // Something binned and something saved earlier, which undo must leave alone.
  const first = state.items.find((item) => item.name === "Lemon");
  await api.remove(`/fridge/items/${first.id}?binned=1`);

  const recipe = await openRecipe();
  const cooked = await api.post(`/recipes/${recipe.id}/cooked`);
  const undone = await api.post("/fridge/restore", { items: cooked.removed });

  assert.equal(undone.waste.rescued, 0);
  assert.equal(undone.waste.lost, 1);
  assert.deepEqual(
    undone.items.map((item) => [item.name, item.expires_on]).sort(),
    state.items.filter((item) => item !== first).map((item) => [item.name, item.expires_on]).sort()
  );
});

test("food past its date is not counted as saved", async () => {
  const overdue = state.items.filter((item) => item.freshness?.days_left < 0);
  assert.deepEqual(names(overdue), ["Spinach"]);

  const { recipe } = state.suggestions.find((row) => row.rescues.some((r) => r.name === "Spinach"));
  const cooked = await api.post(`/recipes/${recipe.id}/cooked`);

  assert.ok(names(cooked.removed).includes("Spinach"));
  assert.ok(!names(cooked.rescued).includes("Spinach"));
  assert.ok(!cooked.message.includes("Spinach"));
});

test("a scan does not change the date of something already on the shelf", async () => {
  const milk = state.items.find((item) => item.name === "Milk");
  const scanned = await api.post("/fridge/scan/confirm", { items: [{ name: "Milk", confidence: 0.8 }, { name: "Carrot" }] });
  const { items } = await api.get("/fridge");

  assert.equal(items.find((item) => item.id === milk.id).expires_on, milk.expires_on);
  assert.equal(scanned.added, 1);
  assert.equal(scanned.dated, 1);
});

test("the leaderboard numbers its rows", () => {
  assert.deepEqual(state.leaderboard.map((row) => row.position), [1, 2, 3, 4, 5, 6]);
});
