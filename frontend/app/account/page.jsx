
'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { api, warmSession, money } from '../../lib/api';
import { Loading, Notice, Empty } from '../../components/feedback';

const returnLabels = {
  pending: 'Return requested',
  approved: 'Return approved',
  rejected: 'Return rejected',
  received: 'Items received',
  completed: 'Product returned',
};

function ReturnStatus({ requests = [] }) {
  if (!requests.length) {
    return <span className="muted">—</span>;
  }

  return (
    <div style={{ display: 'grid', gap: 5 }}>
      {requests.map((request) => {
        const rejected = request.status === 'rejected';
        const completed = request.status === 'completed';

        return (
          <span
            key={request.id}
            className="pill"
            style={{
              width: 'fit-content',
              background: completed
                ? '#f0fdf4'
                : rejected
                  ? '#fef2f2'
                  : '#fff7ed',
              color: completed
                ? '#15803d'
                : rejected
                  ? '#b91c1c'
                  : '#9a3412',
              border: `1px solid ${
                completed
                  ? '#bbf7d0'
                  : rejected
                    ? '#fecaca'
                    : '#fed7aa'
              }`,
            }}
          >
            {returnLabels[request.status] || request.status}
          </span>
        );
      })}
    </div>
  );
}

export default function AccountPage() {
  const [user, setUser] = useState(null);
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

        setUser(me.user);

        const response = await api('/orders');
        setOrders(response.data || []);
      } catch (e) {
        setError(e.message);
      } finally {
        setLoading(false);
      }
    })();
  }, []);

  async function logout() {
    try {
      await api('/customer/logout', { method: 'POST' });
      window.location.href = '/';
    } catch (e) {
      setError(e.message);
    }
  }

  if (loading) {
    return (
      <div className="page-wrap">
        <Loading label="Loading your account…" />
      </div>
    );
  }

  return (
    <div className="page-wrap">
      <span className="eyebrow">Your space</span>

      <div
        style={{
          display: 'flex',
          justifyContent: 'space-between',
          gap: 16,
          alignItems: 'center',
        }}
      >
        <div>
          <h1 className="page-title">
            Hello, {user?.name || 'there'}
          </h1>

          <p className="muted">{user?.email}</p>
        </div>

        <button className="button outline" onClick={logout}>
          Sign out
        </button>
      </div>

      <Notice>{error}</Notice>

      {/* ACCOUNT LINKS */}
      <div className="account-links">
        <Link className="account-link" href="/account/returns">
          My returns
          <span>Track return and refund requests</span>
        </Link>

        <Link className="account-link" href="/account/orders">
          My orders
          <span>Track your purchases</span>
        </Link>

        <Link className="account-link" href="/account/addresses">
          Addresses
          <span>Manage delivery details</span>
        </Link>

        <Link className="account-link" href="/wishlist">
          Wishlist
          <span>Your saved products</span>
        </Link>
      </div>

      {/* RECENT ORDERS */}
      <div className="panel">
        <h2 style={{ fontFamily: 'Manrope', marginBottom: 16 }}>
          Recent orders
        </h2>

        {orders.length ? (
          <div style={{ overflowX: 'auto' }}>
            <table className="table">
              <thead>
                <tr>
                  <th>Order</th>
                  <th>Date</th>
                  <th>Order status</th>
                  <th>Return status</th>
                  <th>Total</th>
                </tr>
              </thead>

              <tbody>
                {orders.map((order) => (
                  <tr key={order.id}>
                    <td>
                      <Link
                        className="text-link"
                        href={`/account/orders/${order.order_number}`}
                      >
                        {order.order_number}
                      </Link>
                    </td>

                    <td>
                      {new Date(order.created_at).toLocaleDateString()}
                    </td>

                    <td>
                      <span className="pill">
                        {order.status}
                      </span>
                    </td>

                    <td>
                      <ReturnStatus
                        requests={order.return_requests || []}
                      />
                    </td>

                    <td>{money(order.total)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <Empty title="No orders yet">
            Your orders will appear here after your first purchase.
            <Link className="text-link" href="/shop">
              Start shopping →
            </Link>
          </Empty>
        )}
      </div>
    </div>
  );
}
