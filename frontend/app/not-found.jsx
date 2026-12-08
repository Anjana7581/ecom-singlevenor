import Link from 'next/link';
export default function NotFound(){return <div className="page-wrap"><div className="empty-state"><div className="empty-icon">404</div><h1 className="page-title">We can’t find that page</h1><p>The page may have moved or the link may be incorrect.</p><Link className="button" href="/">Back to home</Link></div></div>}
