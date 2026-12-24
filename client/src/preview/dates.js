export function iso(date) {
  return date.toISOString().slice(0, 10);
}

export function daysBetween(from, to) {
  return Math.round((new Date(to).setHours(0, 0, 0, 0) - from.getTime()) / 86400000);
}
