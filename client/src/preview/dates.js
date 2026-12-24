/**
 * Calendar days, in the visitor's own time zone.
 *
 * Not toISOString(): that is the date in UTC, so in Bangladesh midnight is
 * still yesterday and every use-by date would come out one day short.
 */
export function iso(date) {
  const pad = (n) => String(n).padStart(2, "0");
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/** Whole days from a local midnight to a YYYY-MM-DD date; negative once it has passed. */
export function daysBetween(from, to) {
  const [year, month, day] = String(to).slice(0, 10).split("-").map(Number);
  return Math.round((new Date(year, month - 1, day).getTime() - from.getTime()) / 86400000);
}

export function addDays(date, days) {
  const next = new Date(date);
  next.setDate(next.getDate() + days);
  return next;
}
