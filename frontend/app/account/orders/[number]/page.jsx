
'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { useParams } from 'next/navigation';
import { api, warmSession, money } from '../../../../lib/api';
import { Loading, Notice } from '../../../../components/feedback';

const labels = {
  pending: 'Return requested',
  approved: 'Return approved',
  rejected: 'Return rejected',
  received: 'Items received',
  completed: 'Return completed',
};

function ReturnHistory({ requests = [] }) {
  if (!requests.length) return null;

  return (
    <section className="panel" style={{ marginTop: 18 }}>
      <h2 style={{ fontFamily: 'Manrope', marginBottom: 14 }}>
        Return history
      </h2>

      {requests.map((r) => (
        <div
          key={r.id}
          style={{
            padding: '13px 0',
            borderTop: '1px solid var(--border, #eee)',
          }}
        >
          <div style={{
            display: 'flex', justifyContent: 'space-between',
            flexWrap: 'wrap', gap: 8,
          }}>
            <strong>Return request #{r.id}</strong>
            <span className="pill">{labels[r.status] || r.status}</span>
          </div>

          <p className="muted" style={{ marginTop: 5 }}>
            Reason: {r.reason}
          </p>

          {(r.items || []).map((item) => (
            <p className="muted" key={item.id}>
              {item.product_name} · Qty {item.quantity}
            </p>
          ))}

          <p className="muted" style={{ marginTop: 7 }}>
            Refund status: {r.refund_status}
            {r.refund_amount ? ` · ${money(r.refund_amount)}` : ''}
          </p>

          {r.admin_note && (
            <p className="muted" style={{ marginTop: 5 }}>
              Store message: {r.admin_note}
            </p>
          )}
        </div>
      ))}
    </section>
  );
}

export default function OrderDetailPage() {
  const { number } = useParams();
  const [order, setOrder] = useState(null);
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

        const response = await api(`/orders/${encodeURIComponent(number)}`);
        if (active) setOrder(response.data);
      } catch (e) {
        if (active) setError(e.message);
      }
    })();

    return () => { active = false; };
  }, [number]);

  return (
    <div className="page-wrap">
      <Link className="text-link" href="/account/orders">
        ← Back to orders
      </Link>

      <h1 className="page-title" style={{ marginTop: 15 }}>
        Order details
      </h1>

      <Notice>{error}</Notice>

      {!order ? (
        <Loading />
      ) : (
        <>
          <div className="panel" style={{ marginBottom: 16 }}>
            <strong>{order.order_number}</strong>
            <p className="muted" style={{ marginTop: 5 }}>
              Order status: <span className="pill">{order.status}</span>
              {' · '}Payment: {order.payment_status}
            </p>
          </div>

          <div className="two-col">
            <div className="panel">
              <h2 style={{ fontFamily: 'Manrope' }}>Items</h2>

              {(order.items || []).map((item) => (
                <div className="cart-line" key={item.id}>
                  {item.display_image && (
                    <img
                      src={item.display_image}
                      alt={item.display_name || item.name}
                      style={{
                        width: 58, height: 65, objectFit: 'cover',
                        borderRadius: 8,
                      }}
                    />
                  )}

                  <div style={{ flex: 1 }}>
                    <strong>{item.display_name || item.name}</strong>
                    <p className="muted">
                      {item.variant_label || item.variant_name || item.color || 'Standard'}
                      {' · '}Qty {item.qty}
                    </p>
                  </div>

                  <strong>{money(item.line_total)}</strong>
                </div>
              ))}

              <div className="summary-row summary-total">
                <span>Total</span>
                <strong>{money(order.total)}</strong>
              </div>
            </div>

            <div className="panel">
              <h2 style={{ fontFamily: 'Manrope' }}>Delivery details</h2>
              <p className="muted">
                {order.name}<br />
                {order.phone}<br />
                {order.address}
                {order.post_name ? `, ${order.post_name}` : ''}
                <br />
                {order.city}, {order.state} - {order.pincode}
              </p>
            </div>
          </div>

          {order.status === 'delivered' && (
            <div className="panel" style={{ marginTop: 18 }}>
              <h2 style={{ fontFamily: 'Manrope' }}>Need to return an item?</h2>
              <p className="muted">
                Request a return for eligible products in this order.
              </p>

              <Link
                className="button"
                href={`/account/orders/${encodeURIComponent(order.order_number)}/return`}
              >
                Request a return
              </Link>
            </div>
          )}

          <ReturnHistory requests={order.return_requests || []} />
        </>
      )}
    </div>
  );
}
