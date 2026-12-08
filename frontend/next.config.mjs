/** @type {import('next').NextConfig} */
const nextConfig = {
  async rewrites() {
    const backend = (process.env.LARAVEL_API_ORIGIN || 'http://127.0.0.1:8000').replace(/\/$/, '');
    return [{ source: '/backend/:path*', destination: `${backend}/:path*` }];
  },
};
export default nextConfig;
