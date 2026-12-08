
'use client';

import Link from 'next/link';
import { useState } from 'react';
import { api, warmSession } from '../../lib/api';
import { Notice } from '../../components/feedback';

export default function RegisterPage() {
  const [form, setForm] = useState({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
  });

  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  function change(e) {
    const { name, value } = e.target;

    setForm((prev) => ({
      ...prev,
      [name]: name === 'phone' ? value.replace(/\D/g, '').slice(0, 10) : value,
    }));

    setError('');
  }

  async function submit(e) {
    e.preventDefault();
    setError('');

    if (!form.name.trim()) {
      setError('Please enter your full name.');
      return;
    }

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
      setError('Please enter a valid email address.');
      return;
    }

    if (form.phone && !/^\d{10}$/.test(form.phone)) {
      setError('Phone number must contain exactly 10 digits.');
      return;
    }

    if (form.password.length < 8) {
      setError('Password must contain at least 8 characters.');
      return;
    }

    if (form.password !== form.password_confirmation) {
      setError('Passwords do not match.');
      return;
    }

    setBusy(true);

    try {
      await warmSession();

      await api('/customer/register', {
        method: 'POST',
        body: {
          ...form,
          name: form.name.trim(),
          email: form.email.trim(),
          phone: form.phone || null,
        },
      });

      window.location.href = '/account';
    } catch (err) {
      setError(err.message || 'Registration failed. Please try again.');
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="page-wrap" style={{ maxWidth: 540 }}>
      <div className="panel">
        <span className="eyebrow">Join our store</span>

        <h1 className="page-title">Create account</h1>

        <p className="muted">
          Create an account to manage orders and save favourites.
        </p>

        <form onSubmit={submit} className="form-grid">
          <label className="form-field">
            Full name
            <input
              className="field"
              name="name"
              type="text"
              autoComplete="name"
              required
              value={form.name}
              onChange={change}
            />
          </label>

          <label className="form-field">
            Email address
            <input
              className="field"
              name="email"
              type="email"
              autoComplete="email"
              required
              value={form.email}
              onChange={change}
            />
          </label>

          <label className="form-field">
            Phone number (optional)
            <input
              className="field"
              name="phone"
              type="tel"
              inputMode="numeric"
              autoComplete="tel-national"
              placeholder="10-digit mobile number"
              maxLength={10}
              pattern="[0-9]{10}"
              value={form.phone}
              onChange={change}
            />
            <small className="muted">
              Enter 10 digits if you want to provide your phone number.
            </small>
          </label>

          <label className="form-field">
            Password
            <div className="password-input-wrap">
              <input
                className="field"
                name="password"
                type={showPassword ? 'text' : 'password'}
                autoComplete="new-password"
                minLength={8}
                required
                value={form.password}
                onChange={change}
              />

              <button
                type="button"
                className="password-toggle"
                onClick={() => setShowPassword((prev) => !prev)}
                aria-label={showPassword ? 'Hide password' : 'Show password'}
                aria-pressed={showPassword}
              >
                {showPassword ? '◉' : '◎'}
              </button>
            </div>
          </label>

          <label className="form-field">
            Confirm password
            <div className="password-input-wrap">
              <input
                className="field"
                name="password_confirmation"
                type={showConfirmPassword ? 'text' : 'password'}
                autoComplete="new-password"
                required
                value={form.password_confirmation}
                onChange={change}
              />

              <button
                type="button"
                className="password-toggle"
                onClick={() => setShowConfirmPassword((prev) => !prev)}
                aria-label={
                  showConfirmPassword
                    ? 'Hide confirm password'
                    : 'Show confirm password'
                }
                aria-pressed={showConfirmPassword}
              >
                {showConfirmPassword ? '◉' : '◎'}
              </button>
            </div>
          </label>

          <div className="form-field full">
            <Notice>{error}</Notice>

            <button className="button" disabled={busy}>
              {busy ? 'Creating account…' : 'Create account →'}
            </button>
          </div>
        </form>

        <p className="muted" style={{ fontSize: 12, marginTop: 20 }}>
          Already registered?{' '}
          <Link className="text-link" href="/login">
            Sign in
          </Link>
        </p>
      </div>
    </div>
  );
}
