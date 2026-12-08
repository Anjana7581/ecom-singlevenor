/** @type {import('next').NextConfig} */
const imageHosts = ['127.0.0.1', 'localhost', process.env.LARAVEL_IMAGE_HOST].filter(Boolean);
const nextConfig = {
  reactStrictMode: true,
  images: { remotePatterns: imageHosts.map((hostname) => ({ protocol: hostname === '127.0.0.1' || hostname === 'localhost' ? 'http' : 'https', hostname })) },
  async rewrites() {
    const origin = (process.env.LARAVEL_API_ORIGIN || 'http://127.0.0.1:8000').replace(/\/$/, '');
    return [{ source: '/backend/:path*', destination: `${origin}/:path*` }];
  },
};
module.exports = nextConfig;
