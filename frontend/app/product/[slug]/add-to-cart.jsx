
'use client';

import { useState } from 'react';
import { api } from '../../../lib/api';
import { Notice } from '../../../components/feedback';

export default function AddToCart({ product }) {
  const [variant, setVariant] = useState(
    product.variants?.find((v) => v.stock > 0)?.id || ''
  );

  const [qty, setQty] = useState(1);
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  async function add() {
    setBusy(true);
    setMessage('');

    try {
      await api('/cart/items', {
        method: 'POST',
        body: {
          product_id: product.id,
          variant_id: variant || null,
          quantity: qty,
        },
      });

      // Notify the header to refresh the cart count immediately.
      window.dispatchEvent(new Event('cart-updated'));

      setMessage('Added to your shopping bag.');
    } catch (e) {
      setMessage(e.message || 'Unable to add product to cart.');
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="detail-block">
      <div className="form-grid">
        <label className="form-field">
          Quantity

          <input
            className="field"
            type="number"
            min="1"
            max="99"
            value={qty}
            onChange={(e) => {
              const value = Number(e.target.value);
              setQty(Math.min(99, Math.max(1, value || 1)));
            }}
          />
        </label>

        {product.variants?.length > 0 && (
          <label className="form-field">
            Choose option

            <select
              className="select"
              value={variant}
              onChange={(e) => setVariant(e.target.value)}
            >
              {product.variants.map((v) => (
                <option
                  key={v.id}
                  value={v.id}
                  disabled={v.stock < 1}
                >
                  {v.name} ({v.stock} left)
                </option>
              ))}
            </select>
          </label>
        )}
      </div>

      <button
        type="button"
        className="button"
        style={{ width: '100%', marginTop: 14 }}
        disabled={
          busy ||
          product.stock < 1 ||
          (product.variants?.length > 0 && !variant)
        }
        onClick={add}
      >
        {busy ? 'Adding…' : 'Add to bag →'}
      </button>

      <Notice type="success">{message}</Notice>
    </div>
  );
}
