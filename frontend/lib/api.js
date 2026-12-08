const API = process.env.NEXT_PUBLIC_API_BASE_URL || '/backend/api/v1';

export async function api(path, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  const headers = { Accept: 'application/json', ...(options.headers || {}) };
  if (options.body && !(options.body instanceof FormData)) headers['Content-Type'] = 'application/json';
  if (!['GET', 'HEAD', 'OPTIONS'].includes(method) && typeof document !== 'undefined') {
    const token = document.cookie.split('; ').find((item) => item.startsWith('XSRF-TOKEN='));
    if (token) headers['X-XSRF-TOKEN'] = decodeURIComponent(token.split('=').slice(1).join('='));
  }
  const response = await fetch(`${API}${path}`, {
    ...options, method, headers, credentials: 'include',
    body: options.body && typeof options.body !== 'string' && !(options.body instanceof FormData)
      ? JSON.stringify(options.body) : options.body,
    cache: 'no-store',
  });
  const payload = response.status === 204 ? null : await response.json().catch(() => ({}));
  if (!response.ok) {
    const firstError = Object.values(payload?.errors || {}).flat()[0];
    throw new Error(payload?.message || firstError || `Request failed (${response.status}).`);
  }
  return payload;
}

export async function warmSession() {
  return api('/customer');
}

export async function getServerData(path) {
  const origin = (process.env.LARAVEL_API_ORIGIN || 'http://127.0.0.1:8000').replace(/\/$/, '');
  try {
    const response = await fetch(`${origin}/api/v1${path}`, {
      cache: 'no-store', headers: { Accept: 'application/json' },
    });
    return response.ok ? await response.json() : null;
  } catch { return null; }
}

export const money = (value) => new Intl.NumberFormat('en-IN', {
  style: 'currency', currency: 'INR', maximumFractionDigits: 0,
}).format(Number(value || 0));

export function assetUrl(path) {
  if (!path) return '';
  if (/^https?:\/\//i.test(path) || path.startsWith('data:')) return path;
  const origin = process.env.NEXT_PUBLIC_LARAVEL_ASSET_ORIGIN || 'http://127.0.0.1:8000';
  return `${origin.replace(/\/$/, '')}/${String(path).replace(/^\//, '')}`;
}
