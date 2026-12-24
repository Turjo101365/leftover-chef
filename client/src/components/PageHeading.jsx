export function PageHeading({ eyebrow, title, lede }) {
  return (
    <div className="page-heading">
      <p className="eyebrow">
        <span /> {eyebrow}
      </p>
      <h1>{title}</h1>
      <p>{lede}</p>
    </div>
  );
}
