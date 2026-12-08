import './globals.css';
import { Header, Footer } from '../components/site-shell';
import { getServerData } from '../lib/api';

export const metadata = {
  title: { default: process.env.NEXT_PUBLIC_APP_NAME || 'Your Store', template: '%s | Your Store' },
  description: 'Discover products selected for everyday living.',
};

export default async function RootLayout({ children }) {
  const home = await getServerData('/home');
  const settings = home?.data?.settings || null;
  return <html lang="en"><body><Header siteName={settings?.site_name} /><main className="main-content">{children}</main><Footer settings={settings} /></body></html>;
}
