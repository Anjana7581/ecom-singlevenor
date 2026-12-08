
'use client';

import { useState } from 'react';
import { api } from '../../../lib/api';

export default function WishlistButton({ productId }) {
  const [msg, setMsg] = useState('');
  const [busy, setBusy] = useState(false);

  async function toggle() {
    setBusy(true);
    setMsg('');

    try {
      const r = await api(`/wishlist/${productId}`, {
        method: 'POST',
      });

      // Update wishlist count in the Header immediately
      window.dispatchEvent(new Event('wishlist-updated'));

      setMsg(
        r.wishlisted
          ? 'Saved to wishlist.'
          : 'Removed from wishlist.'
      );
    } catch (e) {
      setMsg(e.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div style={{ marginTop: 10 }}>
      <button
        className="button outline"
        style={{ width: '100%' }}
        disabled={busy}
        onClick={toggle}
      >
        {busy ? 'Please wait…' : '♡ Save to wishlist'}
      </button>

      {msg && (
        <p
          className="muted"
          style={{ fontSize: 12, marginTop: 8 }}
        >
          {msg}
        </p>
      )}
    </div>
  );
}
