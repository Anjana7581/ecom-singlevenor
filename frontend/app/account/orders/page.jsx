
'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { api, warmSession, money } from '../../../lib/api';
import { Loading, Notice, Empty } from '../../../components/feedback';

const statusLabels = {
  pending: 'Return requested',
  approved: 'Return approved',
  rejected: 'Return rejected',
  received: 'Items received',
  completed: 'Return completed',
};

const refundStatusLabels = {
  pending: 'Refund pending',
  processing: 'Refund processing',
  completed: 'Refund completed',
  failed: 'Refund failed',
};

const refundColors = {
  pending: {
    background: '#fff7ed',
    color: '#9a3412',
    border: '1px solid #fed7aa',
  },
  processing: {
    background: '#eff6ff',
    color: '#1d4ed8',
    border: '1px solid #bfdbfe',
  },
  completed: {
    background: '#f0fdf4',
    color: '#15803d',
    border: '1px solid #bbf7d0',
  },
  failed: {
    background: '#fef2f2',
    color: '#b91c1c',
    border: '1px solid #fecaca',
  },
};

function ReturnBadges({ requests = [] }) {
  if (!requests.length) return null;

  return (
    <div style={{ display: 'grid', gap: 10, marginTop: 12 }}>
      {requests.map((r) => {
        const refundStatus = String(r.refund_status || '').toLowerCase();
        const refundStyle = refundColors[refundStatus] || refundColors.pending;

        return (
          <div
            key={r.id}
            style={{
              padding: 12,
              border: '1px solid var(--border, #eee)',
              borderRadius: 8,
              display: 'grid',
              gap: 8,
            }}
          >
            <div>
              <span
                className="pill"
                style={{
                  background: '#fff7ed',
                  color: '#9a3412',
                  border: '1px solid #fed7aa',
                }}
              >
                {statusLabels[r.status] || r.status}
              </span>
            </div>

            {r.refund_status && (
              <div>
                <span
                  className="pill"
                  style={refundStyle}
                >
                  {refundStatusLabels[refundStatus] || r.refund_status}
                </span>
              </div>
            )}

            {r.refund_amount !== null && r.refund_amount !== undefined && (
              <div style={{ fontSize: 13 }}>
                <strong>Refund amount:</strong>{' '}
                {money(r.refund_amount)}
              </div>
            )}

            {r.refund_method && (
              <div className="muted" style={{ fontSize: 13 }}>
                Refund method: {r.refund_method}
              </div>
            )}
          </div>
        );
      })}
    </div>
  );
}

export default function OrdersPage() {
  const [orders, setOrders] = useState([]);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    (async () => {
      try {
        const me = await warmSession();

        if (!me.authenticated) {
          window.location.href = '/login';
          return;
        }

        const response = await api('/orders');
        setOrders(response.data || []);
      } catch (e) {
        setError(e.message);
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  return (
    <div className="page-wrap">
      <Link href="/account" className="text-link">
        ← My account
      </Link>

      <h1 className="page-title" style={{ marginTop: 15 }}>
        My orders
      </h1>

      <Notice>{error}</Notice>

      {loading ? (
        <Loading />
      ) : orders.length ? (
        <div style={{ display: 'grid', gap: 14 }}>
          {orders.map((order) => (
            <div className="panel" key={order.id}>
              <div
                style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  flexWrap: 'wrap',
                  gap: 12,
                }}
              >
                <div>
                  <strong>
                    <Link
                      className="text-link"
                      href={`/account/orders/${order.order_number}`}
                    >
                      {order.order_number}
                    </Link>
                  </strong>

                  <p className="muted" style={{ marginTop: 4 }}>
                    Placed{' '}
                    {new Date(order.created_at).toLocaleDateString()}
                  </p>
                </div>

                <div style={{ textAlign: 'right' }}>
                  <span className="pill">
                    {order.status}
                  </span>

                  <p className="muted" style={{ marginTop: 5 }}>
                    Payment: {order.payment_status}
                  </p>

                  <p
                    style={{
                      fontWeight: 600,
                      marginTop: 3,
                    }}
                  >
                    {money(order.total)}
                  </p>
                </div>
              </div>

              <ReturnBadges
                requests={order.return_requests || []}
              />

              <div
                style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  alignItems: 'center',
                  gap: 10,
                  marginTop: 14,
                  paddingTop: 12,
                  borderTop: '1px solid var(--border, #eee)',
                }}
              >
                <span className="muted">
                  {(order.items || []).length} product line(s)
                </span>

                <Link
                  className="text-link"
                  href={`/account/orders/${order.order_number}`}
                >
                  View order →
                </Link>
              </div>
            </div>
          ))}
        </div>
      ) : (
        <Empty title="No orders found">
          When you place an order, it will show here.
          <Link className="text-link" href="/shop">
            Browse products →
          </Link>
        </Empty>
      )}
    </div>
  );
}
