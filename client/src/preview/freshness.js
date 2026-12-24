export const HORIZON_DAYS = 7;

const SOON_DAYS = 3;

// ── freshness ────────────────────────────────────────────────────────────
export function tierFor(daysLeft) {
  if (daysLeft <= 0) return "today";
  if (daysLeft <= SOON_DAYS) return "soon";
  return "fresh";
}

export function urgencyFor(daysLeft) {
  if (daysLeft <= 0) return 1;
  if (daysLeft >= HORIZON_DAYS) return 0;
  return Number((1 - daysLeft / HORIZON_DAYS).toFixed(4));
}

export function labelFor(daysLeft) {
  if (daysLeft < -1) return `${Math.abs(daysLeft)} days over`;
  if (daysLeft === -1) return "1 day over";
  if (daysLeft === 0) return "Use today";
  if (daysLeft === 1) return "1 day left";
  return `${daysLeft} days left`;
}
