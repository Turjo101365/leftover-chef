import { Sparkles } from "lucide-react";
import { recipeImage } from "../api";
import { FreshnessBadge } from "./Freshness";

/** One recipe on the "cook this" shelf, with the reason it is there. */
export function SuggestionCard({ suggestion, onOpen }) {
  const { recipe, rescues } = suggestion;

  return (
    <button type="button" onClick={onOpen} className="lc-card lc-lift recipe-card group">
      <div className="relative">
        <img
          src={recipeImage(recipe.image_path)}
          alt=""
          className="h-28 w-full object-cover transition group-hover:scale-[1.03]"
        />
        <span className="absolute right-2 top-2 rounded-full bg-black/70 px-2 py-0.5 font-mono text-[10px] font-bold text-white">
          {suggestion.match_percent}%
        </span>
        <span className="absolute left-2 top-2 flex gap-1">
          {recipe.generated && (
            <span
              title="Written by FridgeMama for what is on your shelf"
              className="flex items-center gap-1 rounded-full bg-[var(--text)] px-2 py-0.5 font-mono text-[10px] font-bold text-white"
            >
              <Sparkles size={9} /> for you
            </span>
          )}
          {suggestion.local_bonus > 0 && (
            <span className="rounded-full bg-[var(--accent)] px-2 py-0.5 font-mono text-[10px] font-bold text-[var(--on-accent)]">
              local
            </span>
          )}
        </span>
      </div>

      <div className="p-3.5">
        <p className="m-0 truncate text-sm font-bold text-[var(--text)]">{recipe.title}</p>
        <p className="m-0 mt-0.5 truncate text-[11px] text-[var(--faint)]">
          {recipe.generated ? "Written for your shelf · " : ""}
          {recipe.cuisine_country}
          {recipe.total_minutes ? ` · ${recipe.total_minutes} min` : ""}
          {suggestion.missing.length > 0 ? ` · need ${suggestion.missing.length}` : " · ready now"}
        </p>

        {rescues.length > 0 && (
          <div className="mt-2.5 flex flex-wrap gap-1.5">
            {rescues.slice(0, 2).map((rescue) => (
              <FreshnessBadge key={rescue.ingredient_id} freshness={rescue} />
            ))}
          </div>
        )}
      </div>
    </button>
  );
}
