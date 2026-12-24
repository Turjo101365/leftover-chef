export function DetectorBadge({ status, ready }) {
  if (!status) {
    return <span className="font-mono text-[10px] text-[var(--faint)]">checking detector…</span>;
  }

  return (
    <span
      className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-mono text-[10px] ${
        ready ? "bg-[var(--fresh-soft)] text-[var(--fresh)]" : "bg-[var(--today-soft)] text-[var(--today)]"
      }`}
    >
      <span
        className={`h-1.5 w-1.5 rounded-full ${ready ? "bg-[var(--fresh)]" : "bg-[var(--today)]"}`}
      />
      {ready ? `on-device · ${status.detector.class_count} classes` : "detector offline"}
    </span>
  );
}
