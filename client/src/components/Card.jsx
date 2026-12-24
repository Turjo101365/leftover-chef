/** A panel. Either a titled section, or a quieter labelled one for the rail. */
export function Card({ title, label, meta, children }) {
  return (
    <section className="panel">
      {title && (
        <div className="flex flex-wrap items-baseline justify-between gap-2">
          <h2 className="m-0 text-lg font-bold text-[var(--text)]">{title}</h2>
          {meta && <span className="text-xs text-[var(--faint)]">{meta}</span>}
        </div>
      )}
      {label && (
        <h2 className="m-0 mb-4 text-[11px] font-bold uppercase tracking-[0.14em] text-[var(--faint)]">
          {label}
        </h2>
      )}
      {children}
    </section>
  );
}
