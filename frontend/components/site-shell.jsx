
'use client';

import { useEffect, useRef, useState } from 'react';
import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { api, warmSession } from '../lib/api';

const nav = [
  ['Home', '/'],
  ['Shop', '/shop'],
  ['New arrivals', '/shop?sort=latest'],
  ['About', '/about'],
  ['Contact', '/contact'],
];

export function Header({ siteName }) {
  const storeName =
    siteName || process.env.NEXT_PUBLIC_APP_NAME || 'Your Store';

  const pathname = usePathname();

  const [authOpen, setAuthOpen] = useState(false);
  const [isAuthenticated, setIsAuthenticated] = useState(false);
  const [cartCount, setCartCount] = useState(0);
  const [wishlistCount, setWishlistCount] = useState(0);
  const [loggingOut, setLoggingOut] = useState(false);

  const authRef = useRef(null);

  function getCartCount(cart) {
    return (cart?.data || []).reduce(
      (total, item) => total + Number(item.qty || 0),
      0
    );
  }

  async function refreshHeader() {
    try {
      await warmSession();

      const me = await api('/customer');

      setIsAuthenticated(!!me.authenticated);

      if (!me.authenticated) {
        setCartCount(0);
        setWishlistCount(0);
        return;
      }

      const [cartResult, wishlistResult] = await Promise.all([
        api('/cart'),
        api('/wishlist'),
      ]);

      setCartCount(getCartCount(cartResult));
      setWishlistCount((wishlistResult.data || []).length);
    } catch (error) {
      console.error('Unable to refresh header:', error);
    }
  }

  // Load customer authentication and shopping counts.
  useEffect(() => {
    refreshHeader();
  }, [pathname]);

  // Listen for cart, wishlist and authentication updates.
  useEffect(() => {
    function handleCartUpdate(event) {
      if (event.detail?.data) {
        setCartCount(getCartCount(event.detail));
      } else {
        refreshHeader();
      }
    }

    function handleWishlistUpdate(event) {
      if (typeof event.detail === 'number') {
        setWishlistCount(event.detail);
      } else {
        refreshHeader();
      }
    }

    function handleAuthUpdate() {
      refreshHeader();
    }

    window.addEventListener('cart-updated', handleCartUpdate);
    window.addEventListener('wishlist-updated', handleWishlistUpdate);
    window.addEventListener('auth-updated', handleAuthUpdate);

    return () => {
      window.removeEventListener('cart-updated', handleCartUpdate);
      window.removeEventListener('wishlist-updated', handleWishlistUpdate);
      window.removeEventListener('auth-updated', handleAuthUpdate);
    };
  }, []);

  // Close dropdown when clicking outside or pressing Escape.
  useEffect(() => {
    if (!authOpen) return;

    function handleOutsideClick(event) {
      if (!authRef.current?.contains(event.target)) {
        setAuthOpen(false);
      }
    }

    function handleEscape(event) {
      if (event.key === 'Escape') {
        setAuthOpen(false);
      }
    }

    document.addEventListener('pointerdown', handleOutsideClick);
    document.addEventListener('keydown', handleEscape);

    return () => {
      document.removeEventListener('pointerdown', handleOutsideClick);
      document.removeEventListener('keydown', handleEscape);
    };
  }, [authOpen]);

  // Logout customer.
  async function handleLogout() {
    if (loggingOut) return;

    setLoggingOut(true);

    try {
      await warmSession();

      await api('/logout', {
        method: 'POST',
      });

      setIsAuthenticated(false);
      setCartCount(0);
      setWishlistCount(0);
      setAuthOpen(false);

      window.dispatchEvent(new Event('auth-updated'));

      window.location.href = '/';
    } catch (error) {
      console.error('Logout failed:', error);
      alert(error.message || 'Unable to logout. Please try again.');
    } finally {
      setLoggingOut(false);
    }
  }

  return (
    <header className="site-header">
      <div className="announcement">
        <span>✦ Free shipping on qualifying orders</span>
        <span>Secure checkout · Easy returns · Customer support</span>
      </div>

      <div className="header-main container">
        <Link className="brand" href="/">
          {storeName}<i>.</i>
        </Link>

        <nav className="desktop-nav" aria-label="Main navigation">
          {nav.map(([label, href]) => (
            <Link key={label} href={href}>
              {label}
            </Link>
          ))}
        </nav>

        <div className="header-actions">

          {/* Wishlist */}
          <Link
            href="/wishlist"
            className="header-action wishlist-header-link"
          >
            <span className="wishlist-header-icon" aria-hidden="true">
              ♡
            </span>

            <span>Wishlist</span>

            {wishlistCount > 0 && (
              <span className="wishlist-count">
                {wishlistCount > 99 ? '99+' : wishlistCount}
              </span>
            )}
          </Link>

          {/* Account / Sign in */}
          <div className="auth-dropdown" ref={authRef}>
            <button
              type="button"
              className="auth-trigger"
              aria-expanded={authOpen}
              aria-haspopup="true"
              onClick={() => setAuthOpen((open) => !open)}
            >
              <span>{isAuthenticated ? 'Account' : 'Sign in'}</span>

              <span
                className={`auth-arrow ${authOpen ? 'is-open' : ''}`}
                aria-hidden="true"
              />
            </button>

            {authOpen && (
              <div className="auth-dropdown-menu">

                {isAuthenticated ? (
                  <>
                    <Link
                      href="/account"
                      onClick={() => setAuthOpen(false)}
                    >
                      My Account
                    </Link>

                    <Link
                      href="/account/orders"
                      onClick={() => setAuthOpen(false)}
                    >
                      My Orders
                    </Link>

                    <Link
                      href="/wishlist"
                      onClick={() => setAuthOpen(false)}
                    >
                      Wishlist
                    </Link>

                    {/* <Link
                      href="/account/settings"
                      onClick={() => setAuthOpen(false)}
                    >
                      Settings
                    </Link> */}

                    <button
                      type="button"
                      onClick={handleLogout}
                      disabled={loggingOut}
                    >
                      {loggingOut ? 'Logging out...' : 'Logout'}
                    </button>
                  </>
                ) : (
                  <>
                    <Link
                      href="/login"
                      onClick={() => setAuthOpen(false)}
                    >
                      Sign in
                    </Link>

                    <Link
                      href="/register"
                      onClick={() => setAuthOpen(false)}
                    >
                      Create an account
                    </Link>
                  </>
                )}

              </div>
            )}
          </div>

          {/* Cart */}
          <Link className="cart-link" href="/cart">
            Cart

            {cartCount > 0 && (
              <span
                className="cart-count"
                aria-label={`${cartCount} items in cart`}
              >
                {cartCount > 99 ? '99+' : cartCount}
              </span>
            )}
          </Link>

        </div>
      </div>

      <nav className="mobile-nav container" aria-label="Mobile navigation">
        {nav.map(([label, href]) => (
          <Link key={label} href={href}>
            {label}
          </Link>
        ))}
      </nav>
    </header>
  );
}

export function Footer({ settings }) {
  const storeName =
    settings?.site_name ||
    process.env.NEXT_PUBLIC_APP_NAME ||
    'Your Store';

  return (
    <footer className="footer">
      <div className="container footer-grid">
        <div>
          <Link className="brand footer-brand" href="/">
            {storeName}<i>.</i>
          </Link>

          <p className="muted">
            A considered collection of everyday essentials.
            Explore products selected for quality, value and everyday use.
          </p>
        </div>

        <div>
          <h3>Explore</h3>
          <Link href="/shop">All products</Link>
          <Link href="/about">About us</Link>
          <Link href="/contact">Contact</Link>
        </div>

        <div>
          <h3>Customer care</h3>
          <Link href="/account">My account</Link>
          <Link href="/cart">Shopping bag</Link>
          <Link href="/wishlist">Wishlist</Link>
          <Link href="/account/addresses">Addresses</Link>
        </div>

        <div>
          <h3>Need help?</h3>
          <p className="muted">
            {settings?.phone || 'Questions about an order or product?'}
            <br />
            {settings?.email || ''}
            <br />
            {settings?.address || ''}
          </p>

          <Link href="/contact" className="text-link">
            Get in touch →
          </Link>
        </div>
      </div>

      <div className="container footer-bottom">
        <span>
          {settings?.footer_copyright ||
            `© ${new Date().getFullYear()} ${storeName}. All rights reserved.`}
        </span>

        <span>Demo storefront · Client branding can be updated later</span>
      </div>
    </footer>
  );
}
