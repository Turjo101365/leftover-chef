import { useEffect, useState } from "react";
import { api } from "../api";

/** Manual correction — the model missed the eggs, so you type "egg". */
export function AddItem({ value, onChange, onAdd, busy }) {
  const [options, setOptions] = useState([]);

  useEffect(() => {
    let cancelled = false;

    // Everything, including clearing the list, happens on the debounce rather
    // than in the effect body — a synchronous setState here would render twice
    // on every keystroke.
    const timer = window.setTimeout(() => {
      const term = value.trim();

      if (term.length < 2) {
        if (!cancelled) setOptions([]);
        return;
      }

      api
        .ingredients(term)
        .then((response) => !cancelled && setOptions(response.data ?? []))
        .catch(() => !cancelled && setOptions([]));
    }, 180);

    return () => {
      cancelled = true;
      window.clearTimeout(timer);
    };
  }, [value]);

  return (
    <div className="relative mt-4">
      <form
        onSubmit={(event) => {
          event.preventDefault();
          if (value.trim()) onAdd(value.trim());
        }}
        className="flex gap-2"
      >
        <input
          value={value}
          onChange={(event) => onChange(event.target.value)}
          placeholder="Add by hand, e.g. egg or ডিম"
          className="min-w-0 flex-1 rounded-full border border-[var(--line)] bg-[var(--bg)] px-4 py-2.5 text-sm placeholder:text-[var(--placeholder)] focus:border-[var(--accent)] focus:outline-none"
        />
        <button
          type="submit"
          disabled={busy || !value.trim()}
          className="shrink-0 rounded-full bg-[var(--raised)] px-5 py-2.5 text-sm font-semibold text-[var(--accent)] disabled:opacity-40"
        >
          Add
        </button>
      </form>

      {options.length > 0 && (
        <ul className="absolute z-20 mt-1 grid w-full list-none gap-0.5 rounded-xl border border-[var(--line)] bg-[var(--surface)] p-1.5 shadow-xl">
          {options.slice(0, 6).map((option) => (
            <li key={option.id}>
              <button
                type="button"
                onClick={() => onAdd(option.name)}
                className="w-full rounded-lg px-3 py-1.5 text-left text-sm text-[var(--dim)] transition hover:bg-[var(--hover)] hover:text-[var(--text)]"
              >
                {option.name}
                {option.name_bn && (
                  <span className="ml-1.5 text-xs text-[var(--faint)]">{option.name_bn}</span>
                )}
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
