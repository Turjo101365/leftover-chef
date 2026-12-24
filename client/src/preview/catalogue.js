import fixture from "./fixture.json";

const bySlug = new Map(fixture.ingredients.map((i) => [i.slug, i]));

export const byId = new Map(fixture.ingredients.map((i) => [i.id, i]));

const byName = new Map(fixture.ingredients.map((i) => [i.name.toLowerCase(), i]));

/** The alias table's job, in the small: find an ingredient however it is spelt. */
export function lookup(name) {
  const cleaned = String(name || "").trim().toLowerCase();
  if (!cleaned) return null;

  return (
    byName.get(cleaned) ||
    bySlug.get(cleaned.replace(/[\s_]+/g, "-")) ||
    fixture.ingredients.find((i) => i.name.toLowerCase() === cleaned.replace(/s$/, "")) ||
    null
  );
}
