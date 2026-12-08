
'use client';

import Link from 'next/link';
import { useState } from 'react';
import { api, warmSession } from '../../lib/api';
import { Notice } from '../../components/feedback';

export default function LoginPage() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  async function submit(e) {
    e.preventDefault();
    setBusy(true);
    setError('');

    try {
      await warmSession();

      await api('/customer/login', {
        method: 'POST',
        body: { email, password },
      });

      const next = new URLSearchParams(window.location.search).get('next');
      window.location.href = next || '/account';
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="page-wrap" style={{ maxWidth: 480 }}>
      <div className="panel">
        <span className="eyebrow">Welcome back</span>
        <h1 className="page-title">Sign in</h1>
        <p className="muted">
          Access your account, orders and saved items.
        </p>

        <form onSubmit={submit}>
          <label className="form-field">
            Email address
            <input
              className="field"
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              autoComplete="email"
            />
          </label>

          <label className="form-field" style={{ marginTop: 14 }}>
            Password

            <div className="password-input-wrap">
              <input
                className="field"
                type={showPassword ? 'text' : 'password'}
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                autoComplete="current-password"
              />

              <button
                type="button"
                className="password-toggle"
                onClick={() => setShowPassword((prev) => !prev)}
                aria-label={showPassword ? 'Hide password' : 'Show password'}
                aria-pressed={showPassword}
              >
                {showPassword ? '◎' : '◉'}
              </button>
            </div>
          </label>

          <Notice>{error}</Notice>

          <button
            className="button"
            style={{ width: '100%', marginTop: 18 }}
            disabled={busy}
          >
            {busy ? 'Signing in…' : 'Sign in →'}
          </button>
        </form>

        <p className="muted" style={{ fontSize: 12, marginTop: 20 }}>
          New here?{' '}
          <Link className="text-link" href="/register">
            Create an account
          </Link>
        </p>
      </div>
    </div>
  );
}
