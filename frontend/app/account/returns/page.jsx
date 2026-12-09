
'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { api, warmSession, money } from '../../../lib/api';
import { Loading, Notice, Empty } from '../../../components/feedback';

const labels = {
  pending: 'Awaiting review',
  approved: 'Approved',
  rejected: 'Rejected',
  received: 'Items received',
  completed: 'Completed',
  processing: 'Processing',
  failed: 'Failed',
};

function Badge({ value }) {
  const colors = {
    pending: ['#fff7ed', '#9a3412'],
    approved: ['#eff6ff', '#1d4ed8'],
    rejected: ['#fef2f2', '#b91c1c'],
    received: ['#ecfeff', '#0e7490'],
    completed: ['#f0fdf4', '#15803d'],
    processing: ['#eff6ff', '#1d4ed8'],
    failed: ['#fef2f2', '#b91c1c'],
  };

  const [background, color] = colors[value] || ['#f3f4f6', '#374151'];

  return (
    <span
      style={{
        display: 'inline-block',
        padding: '5px 10px',
        borderRadius: 30,
        background,
        color,
        fontSize: 12,
        fontWeight: 700,
      }}
    >
      {labels[value] || value || 'Pending'}
    </span>
  );
}

export default function ReturnsPage() {
  const [returns, setReturns] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;

    (async () => {
      try {
        const me = await warmSession();

        if (!me.authenticated) {
          window.location.href = '/login';
          return;
        }

        const response = await api('/returns');

        if (active) {
          setReturns(response.data || []);
        }
      } catch (e) {
        if (active) setError(e.message);
      } finally {
        if (active) setLoading(false);
      }
    })();

    return () => {
      active = false;
    };
  }, []);

  return (
    <div className="page-wrap">
      <Link href="/account" className="text-link">
        ← My account
      </Link>

      <h1 className="page-title" style={{ marginTop: 15 }}>
        My returns
      </h1>

      <p className="muted">
        Track your return requests and refund progress.
      </p>

      <Notice>{error}</Notice>

      {loading ? (
        <Loading />
      ) : returns.length ? (
        <div style={{ display: 'grid', gap: 14, marginTop: 18 }}>
          {returns.map((item) => (
            <div className="panel" key={item.id}>
              {/* RETURN HEADER */}
              <div
                style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  alignItems: 'flex-start',
                  flexWrap: 'wrap',
                  gap: 12,
                }}
              >
                <div>
                  <strong>Return request #{item.id}</strong>

                  <p className="muted" style={{ marginTop: 4 }}>
                    Order {item.order?.order_number || item.order_id}
                  </p>

                  <p className="muted">
                    Submitted{' '}
                    {new Date(item.created_at).toLocaleDateString()}
                  </p>
                </div>

                <Badge value={item.status} />
              </div>

              {/* RETURN PRODUCTS */}
              <div
                style={{
                  borderTop: '1px solid var(--border, #eee)',
                  marginTop: 14,
                  paddingTop: 12,
                }}
              >
                <strong style={{ fontSize: 13 }}>Products</strong>

                {(item.items || []).map((product) => (
                  <p
                    className="muted"
                    key={product.id}
                    style={{ marginTop: 6 }}
                  >
                    {product.product_name}
                    {product.variant_name
                      ? ` · ${product.variant_name}`
                      : ''}
                    {' · Qty '}
                    {product.quantity}
                  </p>
                ))}

                <p className="muted" style={{ marginTop: 10 }}>
                  Reason: {item.reason}
                </p>

                {item.customer_note && (
                  <p className="muted" style={{ marginTop: 8 }}>
                    Your note: {item.customer_note}
                  </p>
                )}

                {item.admin_note && (
                  <p className="muted" style={{ marginTop: 8 }}>
                    Store message: {item.admin_note}
                  </p>
                )}
              </div>

              {/* REFUND INFORMATION */}
              <div
                style={{
                  display: 'grid',
                  gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))',
                  gap: 14,
                  marginTop: 14,
                  borderTop: '1px solid var(--border, #eee)',
                  paddingTop: 14,
                }}
              >
                <div>
                  <p className="muted" style={{ marginBottom: 6 }}>
                    Refund status
                  </p>

                  <Badge value={item.refund_status || 'pending'} />
                </div>

                <div>
                  <p className="muted" style={{ marginBottom: 6 }}>
                    Refund amount
                  </p>

                  <strong>
                    {item.refund_amount !== null &&
                    item.refund_amount !== undefined
                      ? money(item.refund_amount)
                      : 'Not calculated yet'}
                  </strong>
                </div>

                <div>
                  <p className="muted" style={{ marginBottom: 6 }}>
                    Refund method
                  </p>

                  <strong>
                    {item.refund_method || 'Not decided yet'}
                  </strong>
                </div>
              </div>
            </div>
          ))}
        </div>
      ) : (
        <Empty title="No return requests yet">
          When you request a return, its progress will appear here.
          <br />
          <Link className="text-link" href="/account/orders">
            View my orders →
          </Link>
        </Empty>
      )}
    </div>
  );
}
