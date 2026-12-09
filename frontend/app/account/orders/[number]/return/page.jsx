
'use client';

import Link from 'next/link';
import { useEffect, useMemo, useState } from 'react';
import { useParams } from 'next/navigation';
import { api, warmSession, money, assetUrl } from '../../../../../lib/api';
import { Loading, Notice } from '../../../../../components/feedback';

const reasons = [
  'Product damaged',
  'Wrong product received',
  'Missing parts or accessories',
  'Product not as described',
  'Size or fit issue',
  'Changed my mind',
  'Other',
];

const card = {
  border: '1px solid var(--border, #e5e7eb)',
  borderRadius: 14,
  background: 'var(--surface, #fff)',
  padding: 18,
};

export default function ReturnRequestPage() {
  const { number } = useParams();

  const [order, setOrder] = useState(null);
  const [returns, setReturns] = useState([]);
  const [quantities, setQuantities] = useState({});
  const [reason, setReason] = useState(reasons[0]);
  const [note, setNote] = useState('');
  const [photos, setPhotos] = useState([]);
  const [video, setVideo] = useState(null);
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  useEffect(() => {
    let active = true;

    async function load() {
      try {
        const me = await warmSession();
        if (!me.authenticated) {
          window.location.href = '/login';
          return;
        }

        const [orderResponse, returnsResponse] = await Promise.all([
          api(`/orders/${encodeURIComponent(number)}`),
          api('/returns'),
        ]);

        if (!active) return;

        setOrder(orderResponse.data);
        setReturns(returnsResponse.data || []);
      } catch (e) {
        if (active) setError(e.message);
      } finally {
        if (active) setLoading(false);
      }
    }

    load();
    return () => { active = false; };
  }, [number]);

  const alreadyRequested = (itemId) => returns
    .filter((r) => Number(r.order_id) === Number(order?.id) && r.status !== 'rejected')
    .flatMap((r) => r.items || [])
    .filter((item) => Number(item.order_item_id) === Number(itemId))
    .reduce((sum, item) => sum + Number(item.quantity || 0), 0);

  const remaining = (item) =>
    Math.max(0, Number(item.qty) - alreadyRequested(item.id));

  const selectedCount = useMemo(
    () => Object.values(quantities).reduce((sum, qty) => sum + Number(qty || 0), 0),
    [quantities]
  );

  function addPhotos(files) {
    const selected = Array.from(files || []);
    setError('');

    if (photos.length + selected.length > 5) {
      setError('You can upload a maximum of 5 photos.');
      return;
    }

    const valid = selected.filter((file) => {
      const okType = ['image/jpeg', 'image/png', 'image/webp'].includes(file.type);
      const okSize = file.size <= 10 * 1024 * 1024;

      if (!okType) setError('Photos must be JPG, PNG or WEBP.');
      else if (!okSize) setError('Each photo must be 10 MB or smaller.');

      return okType && okSize;
    });

    setPhotos((current) => [...current, ...valid]);
  }

  function removePhoto(index) {
    setPhotos((current) => current.filter((_, i) => i !== index));
  }

  function chooseVideo(file) {
    setError('');
    if (!file) {
      setVideo(null);
      return;
    }

    if (!['video/mp4', 'video/quicktime', 'video/webm'].includes(file.type)) {
      setError('Video must be MP4, MOV or WEBM.');
      return;
    }

    if (file.size > 30 * 1024 * 1024) {
      setError('Video must be 30 MB or smaller.');
      return;
    }

    setVideo(file);
  }

  async function submit(e) {
    e.preventDefault();
    setError('');
    setSuccess('');

    const selectedItems = Object.entries(quantities)
      .filter(([, qty]) => Number(qty) > 0);

    if (!selectedItems.length) {
      setError('Choose at least one product and return quantity.');
      return;
    }

    const body = new FormData();
    body.append('reason', reason);
    body.append('customer_note', note);

    selectedItems.forEach(([id, qty], index) => {
      body.append(`items[${index}][order_item_id]`, id);
      body.append(`items[${index}][quantity]`, String(qty));
    });

    photos.forEach((file) => body.append('photos[]', file));
    if (video) body.append('video', video);

    setSubmitting(true);

    try {
      const response = await api(
        `/orders/${encodeURIComponent(number)}/returns`,
        { method: 'POST', body }
      );

      setSuccess(response.message || 'Return request submitted.');
      setQuantities({});
      setPhotos([]);
      setVideo(null);
      setNote('');

      const refreshed = await api('/returns');
      setReturns(refreshed.data || []);
    } catch (e) {
      setError(e.message);
    } finally {
      setSubmitting(false);
    }
  }

  if (loading) return <div className="page-wrap"><Loading /></div>;

  if (!order) {
    return (
      <div className="page-wrap">
        <Notice>{error || 'Order not found.'}</Notice>
        <Link className="text-link" href="/account/orders">Back to orders</Link>
      </div>
    );
  }

  if (order.status !== 'delivered') {
    return (
      <div className="page-wrap">
        <Notice type="error">Returns are available only for delivered orders.</Notice>
        <Link className="text-link" href={`/account/orders/${number}`}>Back to order</Link>
      </div>
    );
  }

  const hasEligibleItems = order.items?.some((item) => remaining(item) > 0);

  return (
    <div className="page-wrap" style={{ maxWidth: 850 }}>
      <Link className="text-link" href={`/account/orders/${number}`}>
        ← Back to order
      </Link>

      <div style={{ margin: '18px 0 24px' }}>
        <span className="eyebrow">ORDER {order.order_number}</span>
        <h1 className="page-title">Request a return</h1>
        <p className="muted">
          Select the items you want to return and tell us what went wrong.
        </p>
      </div>

      <Notice>{error}</Notice>
      <Notice type="success">{success}</Notice>

      {!hasEligibleItems ? (
        <div style={card}>
          <h3>No eligible items remaining</h3>
          <p className="muted">
            All items from this order have already been included in a return request.
          </p>
        </div>
      ) : (
        <form onSubmit={submit} style={{ display: 'grid', gap: 18 }}>
          <section style={card}>
            <h2 style={{ fontSize: 19, fontWeight: 700, marginBottom: 5 }}>
              1. Select products
            </h2>
            <p className="muted" style={{ marginBottom: 16 }}>
              Choose the quantity you want to return for each item.
            </p>

            <div style={{ display: 'grid', gap: 12 }}>
              {(order.items || []).map((item) => {
                const available = remaining(item);
                const image = item.display_image || item.variant_image;

                return (
                  <div
                    key={item.id}
                    style={{
                      display: 'grid',
                      gridTemplateColumns: '72px minmax(0,1fr) 105px',
                      alignItems: 'center',
                      gap: 13,
                      padding: 12,
                      border: '1px solid var(--border, #e5e7eb)',
                      borderRadius: 12,
                      opacity: available ? 1 : 0.55,
                    }}
                  >
                    <div style={{
                      width: 72, height: 82, borderRadius: 9,
                      background: '#f5f5f5', overflow: 'hidden',
                    }}>
                      {image ? (
                        <img
                          src={image.startsWith('http') ? image : assetUrl(image)}
                          alt={item.display_name || item.name}
                          style={{ width: '100%', height: '100%', objectFit: 'cover' }}
                        />
                      ) : (
                        <div style={{ height: '100%', display: 'grid', placeItems: 'center' }}>
                          <span className="muted">No image</span>
                        </div>
                      )}
                    </div>

                    <div style={{ minWidth: 0 }}>
                      <strong>{item.display_name || item.name}</strong>
                      <p className="muted" style={{ margin: '4px 0' }}>
                        {item.variant_label || item.variant_name || item.color || 'Standard'}
                      </p>
                      <p className="muted">
                        {money(item.price)} · Purchased {item.qty}
                      </p>
                      <p style={{ fontSize: 12, color: available ? '#15803d' : '#b91c1c' }}>
                        {available} eligible to return
                      </p>
                    </div>

                    <div>
                      <label
                        className="field-label"
                        htmlFor={`return-qty-${item.id}`}
                      >
                        Quantity
                      </label>
                      <select
                        id={`return-qty-${item.id}`}
                        className="input"
                        value={quantities[item.id] || 0}
                        disabled={!available}
                        onChange={(e) => setQuantities((old) => ({
                          ...old,
                          [item.id]: Number(e.target.value),
                        }))}
                      >
                        {Array.from({ length: available + 1 }, (_, i) => (
                          <option key={i} value={i}>{i}</option>
                        ))}
                      </select>
                    </div>
                  </div>
                );
              })}
            </div>

            <p className="muted" style={{ marginTop: 14 }}>
              Total units selected: <strong>{selectedCount}</strong>
            </p>
          </section>

          <section style={card}>
            <h2 style={{ fontSize: 19, fontWeight: 700, marginBottom: 14 }}>
              2. Why are you returning it?
            </h2>

            <label className="field-label" htmlFor="return-reason">
              Return reason
            </label>
            <select
              id="return-reason"
              className="input"
              value={reason}
              onChange={(e) => setReason(e.target.value)}
            >
              {reasons.map((r) => <option key={r}>{r}</option>)}
            </select>

            <label className="field-label" htmlFor="return-note" style={{ marginTop: 15 }}>
              Additional details
            </label>
            <textarea
              id="return-note"
              className="input"
              rows={4}
              maxLength={2000}
              value={note}
              onChange={(e) => setNote(e.target.value)}
              placeholder="Describe the issue with the product..."
            />
          </section>

          <section style={card}>
            <h2 style={{ fontSize: 19, fontWeight: 700, marginBottom: 5 }}>
              3. Add photos or video
            </h2>
            <p className="muted" style={{ marginBottom: 16 }}>
              Evidence helps us review your return request faster. This is optional.
            </p>

            <label
              htmlFor="return-photos"
              style={{
                display: 'block', border: '1.5px dashed #9ca3af',
                borderRadius: 12, padding: 22, textAlign: 'center',
                cursor: 'pointer',
              }}
            >
              <strong>＋ Add product photos</strong>
              <p className="muted" style={{ marginTop: 5 }}>
                JPG, PNG or WEBP · Up to 5 photos · 10 MB each
              </p>
              <input
                id="return-photos"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                multiple
                hidden
                onChange={(e) => {
                  addPhotos(e.target.files);
                  e.target.value = '';
                }}
              />
            </label>

            {photos.length > 0 && (
              <div style={{
                display: 'grid',
                gridTemplateColumns: 'repeat(auto-fill,minmax(100px,1fr))',
                gap: 10, marginTop: 14,
              }}>
                {photos.map((photo, index) => (
                  <div key={`${photo.name}-${index}`} style={{ position: 'relative' }}>
                    <img
                      src={URL.createObjectURL(photo)}
                      alt={photo.name}
                      style={{
                        width: '100%', height: 105, objectFit: 'cover',
                        borderRadius: 9,
                      }}
                    />
                    <button
                      type="button"
                      onClick={() => removePhoto(index)}
                      aria-label="Remove photo"
                      style={{
                        position: 'absolute', top: 5, right: 5,
                        borderRadius: '50%', background: '#111827',
                        color: 'white', width: 25, height: 25,
                      }}
                    >
                      ×
                    </button>
                  </div>
                ))}
              </div>
            )}

            <div style={{ marginTop: 18 }}>
              <label className="field-label" htmlFor="return-video">
                Product video (optional)
              </label>
              <input
                id="return-video"
                className="input"
                type="file"
                accept="video/mp4,video/quicktime,video/webm"
                onChange={(e) => chooseVideo(e.target.files?.[0])}
              />
              <p className="muted" style={{ marginTop: 5 }}>
                MP4, MOV or WEBM · Maximum 30 MB
              </p>
              {video && (
                <div style={{ marginTop: 8 }}>
                  {video.name}
                  <button
                    type="button"
                    className="text-link"
                    onClick={() => setVideo(null)}
                    style={{ marginLeft: 12 }}
                  >
                    Remove
                  </button>
                </div>
              )}
            </div>
          </section>

          <section style={{ ...card, background: 'var(--surface, #fff)' }}>
            <p className="muted">
              Your request will be reviewed by our team. Submitting a request
              does not automatically approve a return or issue a refund.
            </p>
            <button
              className="button"
              type="submit"
              disabled={submitting || selectedCount < 1}
              style={{ width: '100%', marginTop: 14 }}
            >
              {submitting ? 'Submitting request…' : 'Submit return request'}
            </button>
          </section>
        </form>
      )}
    </div>
  );
}
