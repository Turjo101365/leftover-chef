import assert from "node:assert/strict";
import { readFile } from "node:fs/promises";
import { after, before, test } from "node:test";
import { loadPreview } from "./load.js";

let api;
let state;
let recipes;
before(async () => {
  api = await loadPreview();
  state = await api.post("/fridge/reset");
  recipes = JSON.parse(await readFile(new URL("../src/preview/fixture.json", import.meta.url), "utf8")).recipes;
});
after(() => api.close());

test("every ingredient is shown with its amount", async () => {
  for (const { id } of recipes) {
    const { data } = await api.get(`/recipes/${id}`);
    for (const item of data.ingredients) assert.match(item.raw_text, /^[\d.]+ /, `${data.title}: ${item.name}`);
  }

  const { data } = await api.get(`/recipes/${recipes.find((r) => r.title === "Aloo Bhorta").id}`);
  assert.deepEqual(
    data.ingredients.map((item) => [item.name, item.raw_text]),
    [
      ["Potato", "500 g potato"],
      ["Onion", "1 onion, finely chopped"],
      ["Green Chilli", "3 green chillies, chopped"],
      ["Mustard Oil", "2 tbsp mustard oil"],
      ["Coriander", "2 tbsp coriander, chopped"],
    ]
  );
});

test("a dish written for the shelf has a picture and its ingredients in words", async () => {
  const mine = state.suggestions.filter((row) => row.recipe.generated);
  assert.ok(mine.length > 0);

  for (const { recipe } of mine) {
    const { data } = await api.get(`/recipes/${recipe.id}`);
    assert.match(data.image_path, /^data:image\/svg\+xml,/);
    for (const item of data.ingredients) assert.ok(item.raw_text, item.name);
  }
});
