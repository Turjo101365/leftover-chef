import { BOX_COLOURS } from "./boxColours";

/**
 * The photo with the detections over it.
 *
 * Percentage-positioned boxes rather than a canvas, so they stay put when the
 * layout reflows and the labels stay crisp at any size. A label on a box hard
 * against the top edge flips inside it — fridge shelves put things there
 * constantly, and a clipped label is a detection nobody can read.
 */
export function BoxedPhoto({ src, image, items, scanning }) {
  const width = image?.width || 1;
  const height = image?.height || 1;

  return (
    <div className="relative overflow-hidden rounded-xl border border-[var(--line)] bg-black/40">
      <img src={src} alt="Your fridge" className="w-full" />

      {items.map((item, index) =>
        (item.boxes ?? []).map((box, boxIndex) => {
          const [x1, y1, x2, y2] = box;
          const colour = BOX_COLOURS[index % BOX_COLOURS.length];
          const topPercent = (y1 / height) * 100;
          const flipInside = topPercent < 8;

          return (
            <div
              key={`${item.slug}-${boxIndex}`}
              style={{
                left: `${(x1 / width) * 100}%`,
                top: `${topPercent}%`,
                width: `${((x2 - x1) / width) * 100}%`,
                height: `${((y2 - y1) / height) * 100}%`,
                borderColor: colour,
              }}
              className="absolute rounded border-2"
            >
              <span
                style={{ backgroundColor: colour }}
                className={`absolute left-[-2px] whitespace-nowrap px-1.5 py-0.5 text-[10px] font-bold leading-tight text-[var(--on-accent)] ${
                  flipInside ? "top-[-1px] rounded-b" : "-top-[1px] -translate-y-full rounded-t"
                }`}
              >
                {item.name} {Math.round(item.confidence * 100)}%
              </span>
            </div>
          );
        })
      )}

      {scanning && (
        <div className="lc-sweep absolute inset-0 grid place-items-center overflow-hidden bg-white/55">
          <span className="relative z-10 rounded-full bg-[var(--surface)] px-4 py-2 text-sm font-semibold text-[var(--accent)] shadow-[var(--shadow-md)]">
            Looking…
          </span>
        </div>
      )}
    </div>
  );
}
