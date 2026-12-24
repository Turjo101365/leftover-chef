import assert from "node:assert/strict";
import { after, before, test } from "node:test";
import { loadPreview } from "./load.js";

let api;
before(async () => { api = await loadPreview(); });
after(() => api.close());

const search = async (term) =>
  (await api.get(`/ingredients?search=${encodeURIComponent(term)}`)).data.map((row) => row.name);

test("a Bangla name adds the known ingredient", async () => {
  await api.post("/fridge/reset");
  const { items, message } = await api.post("/fridge/items", { name: "গাজর" });

  assert.equal(message, "Carrot added.");
  assert.ok(items.find((item) => item.name === "Carrot").freshness);
});

test("the picker searches Bangla names, however the letter is typed", async () => {
  assert.ok((await search("ডিম")).includes("Egg"));
  assert.ok((await search("পেঁ\u09DF")).includes("Onion"));
  assert.ok((await search("পেঁয\u09BC")).includes("Onion"));
  assert.ok((await search("oni")).includes("Onion"));
});
