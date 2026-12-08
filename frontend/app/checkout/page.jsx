
'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { api, money, assetUrl } from '../../lib/api';
import styles from './checkout.module.css';

const initialForm = {
  name: '',
  phone: '',
  email: '',
  address: '',
  post_name: '',
  city: '',
  state: 'Kerala',
  pincode: '',
  notes: '',
  payment_method: 'cod',
  save_address: true,
};

export default function CheckoutPage() {
  const [form, setForm] = useState(initialForm);
  const [items, setItems] = useState([]);
  const [totals, setTotals] = useState({
    subtotal: 0,
    shipping: 0,
    discount: 0,
    total: 0,
  });

  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');

  useEffect(() => {
    let active = true;

    async function loadCart() {
      try {
        const result = await api('/cart');

        if (!active) return;

        setItems(result.data || []);
        setTotals(result.totals || {});
      } catch (err) {
        if (active) setError(err.message || 'Unable to load your cart.');
      } finally {
        if (active) setLoading(false);
      }
    }

    loadCart();

    return () => {
      active = false;
    };
  }, []);

  function updateField(event) {
    const { name, value, checked, type } = event.target;

    setForm((current) => ({
      ...current,
      [name]: type === 'checkbox' ? checked : value,
    }));
  }

  async function loadRazorpayScript() {
    if (window.Razorpay) return true;

    const existingScript = document.querySelector(
      'script[src="https://checkout.razorpay.com/v1/checkout.js"]'
    );

    if (existingScript) {
      return new Promise((resolve) => {
        existingScript.addEventListener('load', () => resolve(true), {
          once: true,
        });
        existingScript.addEventListener('error', () => resolve(false), {
          once: true,
        });
      });
    }

    return new Promise((resolve) => {
      const script = document.createElement('script');

      script.src = 'https://checkout.razorpay.com/v1/checkout.js';
      script.async = true;

      script.onload = () => resolve(true);
      script.onerror = () => resolve(false);

      document.body.appendChild(script);
    });
  }

  function calculateDisplayedTotal() {
    const subtotal = Number(totals.subtotal || 0);
    const shipping = Number(totals.shipping || 0);

    // The backend must provide the applicable discount.
    const discount =
      form.payment_method === 'razorpay'
        ? Number(totals.discount || 0)
        : 0;

    return Math.max(0, subtotal + shipping - discount);
  }

  async function submitOrder(event) {
    event.preventDefault();

    setError('');
    setSuccess('');

    if (!items.length) {
      setError('Your cart is empty.');
      return;
    }

    setBusy(true);

    try {
      // Laravel validates the address, stock, price and payment method.
      const result = await api('/checkout', {
        method: 'POST',
        body: form,
      });

      if (!result.payment_required) {
        setSuccess(
          `Your order ${result.data.order_number} was placed successfully.`
        );

        setItems([]);
        window.dispatchEvent(new Event('cart-updated'));
        return;
      }

      const loaded = await loadRazorpayScript();

      if (!loaded || !window.Razorpay) {
        throw new Error(
          'Unable to load Razorpay. Please refresh and try again.'
        );
      }

      const options = {
        key: result.key,
        amount: result.amount,
        currency: result.currency,
        name: 'Your Store',
        description: `Order ${result.data.order_number}`,
        order_id: result.razorpay_order_id,

        prefill: {
          name: form.name,
          email: form.email,
          contact: form.phone,
        },

        theme: {
          color: '#e85d32',
        },

        handler: async function (payment) {
          try {
            setError('');

            const verified = await api('/checkout/razorpay/verify', {
              method: 'POST',
              body: payment,
            });

            setSuccess(
              `Payment successful! Your order number is ${verified.data.order_number}.`
            );

            setItems([]);
            window.dispatchEvent(new Event('cart-updated'));
          } catch (err) {
            setError(
              err.message ||
                'Payment was received, but order verification failed. Please contact the store.'
            );
          } finally {
            setBusy(false);
          }
        },

        modal: {
          ondismiss: function () {
            setBusy(false);
          },
        },
      };

      const paymentWindow = new window.Razorpay(options);

      paymentWindow.on('payment.failed', function (response) {
        setError(
          response.error?.description ||
            'Payment failed. Please try again.'
        );

        setBusy(false);
      });

      paymentWindow.open();
    } catch (err) {
      setError(err.message || 'Unable to place your order.');
      setBusy(false);
    }
  }

  if (loading) {
    return (
      <main className={styles.page}>
        <p>Loading your checkout...</p>
      </main>
    );
  }

  if (items.length === 0 && !success) {
    return (
      <main className={styles.page}>
        <div className={styles.empty}>
          <h1>Your cart is empty</h1>
          <p>Add some products before proceeding to checkout.</p>

          <Link href="/shop" className={styles.button}>
            Continue shopping
          </Link>
        </div>
      </main>
    );
  }

  return (
    <main className={styles.page}>
      <div className={styles.breadcrumb}>
        <Link href="/">Home</Link>
        {' / '}
        <Link href="/cart">Cart</Link>
        {' / Checkout'}
      </div>

      <div className={styles.heading}>
        <span>ALMOST THERE</span>
        <h1>Secure checkout</h1>
        <p>
          Enter your delivery details and complete your order.
        </p>
      </div>

      {error && (
        <div className={styles.error} role="alert">
          {error}
        </div>
      )}

      {success && (
        <div className={styles.success} role="status">
          <h2>Thank you for your order!</h2>
          <p>{success}</p>
          <Link href="/account/orders" className={styles.button}>
            View my orders
          </Link>
          <Link href="/shop" className={styles.continueShopping}>
            Continue shopping
          </Link>
        </div>
      )}

      {!success && (
        <form className={styles.layout} onSubmit={submitOrder}>
          <section className={styles.formCard}>
            <h2>Delivery details</h2>

            <div className={styles.fields}>
              <label>
                Full name *
                <input
                  name="name"
                  value={form.name}
                  onChange={updateField}
                  required
                  maxLength={120}
                  autoComplete="name"
                />
              </label>

              <label>
                Phone / WhatsApp *
                <input
                  name="phone"
                  type="tel"
                  value={form.phone}
                  onChange={updateField}
                  placeholder="10 digit mobile number"
                  required
                  autoComplete="tel"
                />
              </label>

              <label>
                Email (optional)
                <input
                  name="email"
                  type="email"
                  value={form.email}
                  onChange={updateField}
                  autoComplete="email"
                />
              </label>

              <label className={styles.full}>
                Full address *
                <textarea
                  name="address"
                  value={form.address}
                  onChange={updateField}
                  placeholder="House / building, street, landmark"
                  required
                  autoComplete="street-address"
                />
              </label>

              <label>
                Post name *
                <input
                  name="post_name"
                  value={form.post_name}
                  onChange={updateField}
                  required
                />
              </label>

              <label>
                City / town *
                <input
                  name="city"
                  value={form.city}
                  onChange={updateField}
                  required
                  autoComplete="address-level2"
                />
              </label>

              <label>
                Pincode *
                <input
                  name="pincode"
                  value={form.pincode}
                  onChange={updateField}
                  inputMode="numeric"
                  maxLength={6}
                  pattern="[0-9]{6}"
                  required
                  autoComplete="postal-code"
                />
              </label>

              <label>
                State *
                <input
                  name="state"
                  value={form.state}
                  onChange={updateField}
                  required
                  autoComplete="address-level1"
                />
              </label>

              <label className={styles.full}>
                Order notes (optional)
                <textarea
                  name="notes"
                  value={form.notes}
                  onChange={updateField}
                  placeholder="Any special instructions?"
                />
              </label>
            </div>

            <label className={styles.checkbox}>
              <input
                type="checkbox"
                name="save_address"
                checked={form.save_address}
                onChange={updateField}
              />
              Save this address to my account
            </label>

            <div className={styles.payment}>
              <h3>Choose payment method</h3>

              <label className={styles.paymentOption}>
                <input
                  type="radio"
                  name="payment_method"
                  value="cod"
                  checked={form.payment_method === 'cod'}
                  onChange={updateField}
                />

                <span>
                  <strong>Cash on Delivery</strong>
                  <small>Pay when your order is delivered.</small>
                </span>
              </label>

              <label className={styles.paymentOption}>
                <input
                  type="radio"
                  name="payment_method"
                  value="razorpay"
                  checked={form.payment_method === 'razorpay'}
                  onChange={updateField}
                />

                <span>
                  <strong>Pay Online with Razorpay</strong>
                  <small>UPI, cards and net banking.</small>
                </span>
              </label>
            </div>
          </section>

          <aside className={styles.summary}>
            <h2>Your order</h2>

            {items.map((item) => (
              <div className={styles.item} key={item.key}>
                {item.image && assetUrl(item.image) ? (
  <img
    src={assetUrl(item.image)}
    alt={item.name || 'Product'}
    onError={(event) => {
      event.currentTarget.style.display = 'none';
    }}
  />
) : (
  <div className={styles.imagePlaceholder}>
    No image
  </div>
)}

                <div className={styles.itemDetails}>
                  <strong>{item.name}</strong>

                  {item.variant_name && (
                    <small>{item.variant_name}</small>
                  )}

                  <small>
                    {item.qty} × {money(item.unit_price)}
                  </small>
                </div>

                <strong>{money(item.line_total)}</strong>
              </div>
            ))}

            <div className={styles.totalRow}>
              <span>Subtotal</span>
              <strong>{money(totals.subtotal)}</strong>
            </div>

            <div className={styles.totalRow}>
              <span>Shipping</span>
              <strong>
                {Number(totals.shipping || 0) === 0
                  ? 'Free'
                  : money(totals.shipping)}
              </strong>
            </div>

            {form.payment_method === 'razorpay' &&
              Number(totals.discount || 0) > 0 && (
                <div className={styles.discount}>
                  <span>Online payment discount</span>
                  <strong>
                    − {money(totals.discount)}
                  </strong>
                </div>
              )}

            <div className={styles.grandTotal}>
              <span>Total</span>
              <strong>{money(calculateDisplayedTotal())}</strong>
            </div>

            <button
              type="submit"
              className={styles.button}
              disabled={busy || items.length === 0}
            >
              {busy
                ? 'Please wait...'
                : form.payment_method === 'razorpay'
                  ? 'Pay securely'
                  : 'Place order'}
            </button>

            <Link href="/cart" className={styles.back}>
              ← Back to cart
            </Link>

            <div className={styles.secureNote}>
              <span>🔒</span>
              <p>
                Your payment information is processed securely.
              </p>
            </div>
          </aside>
        </form>
      )}
    </main>
  );
}
