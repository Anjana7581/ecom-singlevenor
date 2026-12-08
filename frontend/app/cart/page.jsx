
'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { api, money, warmSession } from '../../lib/api';
import { Loading, Notice, Empty } from '../../components/feedback';

export default function CartPage() {
  const [cart, setCart] = useState({
    data: [],
    totals: {
      subtotal: 0,
      shipping: 0,
      total: 0,
    },
  });

  const [error, setError] = useState('');
  const [busy, setBusy] = useState(true);

  // Update cart and notify the header.
  function updateCartState(result) {
    setCart(result);

    window.dispatchEvent(
      new CustomEvent('cart-updated', {
        detail: result,
      })
    );
  }

  // Load cart from Laravel.
  async function load() {
    try {
      await warmSession();

      const result = await api('/cart');

      updateCartState(result);
      setError('');
    } catch (e) {
      setError(e.message);
    } finally {
      setBusy(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  // Update quantity or remove an item.
  async function update(key, quantity) {
    try {
      setError('');

      const result = await api('/cart/items', {
        method: 'PATCH',
        body: {
          key,
          quantity,
        },
      });

      updateCartState(result);
    } catch (e) {
      setError(e.message);
    }
  }

  if (busy) {
    return (
      <div className="page-wrap">
        <Loading label="Loading your cart…" />
      </div>
    );
  }

  return (
    <div className="page-wrap">
      <span className="eyebrow">Your selection</span>

      <h1 className="page-title">cart</h1>

      <p className="page-intro">
        Review your items before continuing to checkout.
      </p>

      <Notice>{error}</Notice>

      {cart.data?.length ? (
        <div className="two-col">
          <div className="panel">
            {cart.data.map((i) => (
              <div className="cart-line" key={i.key}>
                <div>
                  <Link href={`/product/${i.slug}`}>
                    <strong>{i.name}</strong>
                  </Link>

                  <p
                    className="muted"
                    style={{ fontSize: 12, margin: '5px 0' }}
                  >
                    {i.variant_name || 'Standard'} · {money(i.unit_price)} each
                  </p>

                  <button
                    type="button"
                    className="text-link"
                    style={{
                      color: '#b33',
                      border: 0,
                      background: 'none',
                      padding: 0,
                    }}
                    onClick={() => update(i.key, 0)}
                  >
                    Remove
                  </button>
                </div>

                <div className="quantity">
                  <button
                    type="button"
                    onClick={() => update(i.key, i.qty - 1)}
                    disabled={i.qty <= 1}
                  >
                    −
                  </button>

                  <span>{i.qty}</span>

                  <button
                    type="button"
                    onClick={() => update(i.key, i.qty + 1)}
                  >
                    +
                  </button>
                </div>

                <strong>{money(i.line_total)}</strong>
              </div>
            ))}
          </div>

          <aside className="panel">
            <h2 style={{ fontFamily: 'Manrope' }}>
              Order summary
            </h2>

            <div className="summary-row">
              <span>Subtotal</span>
              <strong>{money(cart.totals?.subtotal)}</strong>
            </div>

            <div className="summary-row">
              <span>Shipping</span>
              <strong>{money(cart.totals?.shipping)}</strong>
            </div>

            <div className="summary-row summary-total">
              <span>Total</span>
              <strong>{money(cart.totals?.total)}</strong>
            </div>

            <Link
              className="button"
              style={{ width: '100%', marginTop: 18 }}
              href="/checkout"
            >
              Continue to checkout →
            </Link>

            <Link
              className="text-link"
              style={{ display: 'inline-block', marginTop: 18 }}
              href="/shop"
            >
              Continue shopping
            </Link>
          </aside>
        </div>
      ) : (
        <Empty title="Your cart is waiting">
          You haven’t added anything yet.{' '}
          <Link className="text-link" href="/shop">
            Explore the collection →
          </Link>
        </Empty>
      )}
    </div>
  );
}
