
'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { api, money, warmSession, assetUrl } from '../../lib/api';
import { Loading, Notice, Empty } from '../../components/feedback';

export default function WishlistPage() {
  const [items, setItems] = useState([]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);
  const [removing, setRemoving] = useState(null);

  function updateWishlistState(updatedItems) {
    setItems(updatedItems);

    window.dispatchEvent(
      new CustomEvent('wishlist-updated', {
        detail: updatedItems.length,
      })
    );
  }

  useEffect(() => {
    let active = true;

    async function loadWishlist() {
      try {
        const me = await warmSession();

        if (!me.authenticated) {
          window.location.href = '/login?next=/wishlist';
          return;
        }

        const result = await api('/wishlist');

        if (active) {
          updateWishlistState(result.data || []);
        }
      } catch (e) {
        if (active) setError(e.message);
      } finally {
        if (active) setLoading(false);
      }
    }

    loadWishlist();

    return () => {
      active = false;
    };
  }, []);

  async function remove(id) {
    try {
      setRemoving(id);
      setError('');

      await api(`/wishlist/${id}`, {
        method: 'POST',
      });

      const updatedItems = items.filter(
        (item) => item.product_id !== id
      );

      updateWishlistState(updatedItems);
    } catch (e) {
      setError(e.message);
    } finally {
      setRemoving(null);
    }
  }

  return (
    <div className="page-wrap">
      <span className="eyebrow">Saved for later</span>

      <h1 className="page-title">My wishlist</h1>

      <p className="page-intro">
        Keep the things you love close by.
        {!loading && ` ${items.length} saved product${items.length !== 1 ? 's' : ''}.`}
      </p>

      <Notice>{error}</Notice>

      {loading ? (
        <Loading label="Loading your wishlist…" />
      ) : items.length > 0 ? (
        <div className="product-grid wishlist-grid">
          {items.map((item) => (
            <article className="product-card" key={item.id}>
              <Link
                href={`/product/${item.slug}`}
                className="product-card-image"
              >
                {item.image ? (
                  <img
                    src={assetUrl(item.image)}
                    alt={item.name}
                  />
                ) : (
                  <div className="image-placeholder">
                    <span>{item.name?.charAt(0)}</span>
                  </div>
                )}
              </Link>

              <div className="product-card-copy">
                <Link href={`/product/${item.slug}`}>
                  <h3>{item.name}</h3>
                </Link>

                <div className="product-price">
                  <strong>
                    {money(item.final_price ?? item.sale_price ?? item.price)}
                  </strong>

                  {item.sale_price &&
                    Number(item.sale_price) < Number(item.price) && (
                      <del>{money(item.price)}</del>
                    )}
                </div>

                <div className="wishlist-card-actions">
                  <Link
                    className="button small"
                    href={`/product/${item.slug}`}
                  >
                    View product
                  </Link>

                  <button
                    type="button"
                    className="button small outline"
                    disabled={removing === item.product_id}
                    onClick={() => remove(item.product_id)}
                  >
                    {removing === item.product_id
                      ? 'Removing…'
                      : '♡ Remove'}
                  </button>
                </div>
              </div>
            </article>
          ))}
        </div>
      ) : (
        <Empty title="Your wishlist is empty">
          Save products to find them here later.{' '}
          <Link className="text-link" href="/shop">
            Browse products →
          </Link>
        </Empty>
      )}
    </div>
  );
}
