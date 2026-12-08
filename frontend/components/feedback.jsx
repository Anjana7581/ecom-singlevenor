export function Notice({ children, type='error' }) {
  if (!children) return null;
  return <p className={`notice ${type}`} role="status">{children}</p>;
}
export function Loading({ label='Loading…' }) { return <div className="loading">{label}</div>; }
export function Empty({ title, children }) { return <div className="empty-state"><div className="empty-icon">◇</div><h2>{title}</h2><p>{children}</p></div>; }
