import Link from 'next/link';
import ProductCard from '../components/product-card';
import { getServerData, assetUrl } from '../lib/api';

export default async function HomePage() {
  const result = await getServerData('/home');
  const products = result?.data?.featured_products || [];
  const categories = result?.data?.categories || [];
  const banners = result?.data?.banners || [];
  const hero = banners[0];
  return <div className="container">
    <section className="hero">
      <div className="hero-copy"><span className="eyebrow">{hero?.subtitle || 'The everyday edit'}</span>
        <h1>{hero?.title || 'Discover products you’ll love.'}</h1>
        <p>Thoughtful finds, everyday essentials and new favourites — all in one place. Browse our latest collection.</p>
        <Link className="button" href={hero?.cta_url || '/shop'}>{hero?.cta_label || 'Shop the collection'} <span>→</span></Link>
      </div>
      <div className="hero-art">{hero?.image?<img src={assetUrl(hero.image)} alt={hero.title||'Store promotion'} style={{width:'100%',height:'100%',objectFit:'cover'}}/>:<div className="hero-orb">NEW</div>}</div>
    </section>
    <div className="feature-strip">
      <div className="feature"><strong>Free shipping</strong><span>On qualifying orders</span></div>
      <div className="feature"><strong>Secure payments</strong><span>Protected checkout</span></div>
      <div className="feature"><strong>Easy support</strong><span>We’re here to help</span></div>
      <div className="feature"><strong>Quality picks</strong><span>Selected for you</span></div>
    </div>
    <section className="section">
      <div className="section-heading"><h2>Shop by category</h2><Link className="text-link" href="/shop">View all categories →</Link></div>
      {categories.length ? <div className="category-grid">{categories.map((c,i)=><Link className="category-tile" key={c.id} href={`/shop?category=${encodeURIComponent(c.slug)}`}><strong>{c.name}</strong><span>{c.sub_categories?.length ? `${c.sub_categories.length} collections` : "Explore collection"} ↗</span></Link>)}</div> : <p className="muted">Categories will appear here when added in the admin panel.</p>}
    </section>
    <section className="section">
      <div className="section-heading"><h2>Featured products</h2><Link className="text-link" href="/shop">Shop all →</Link></div>
      {products.length ? <div className="product-grid">{products.slice(0,8).map(p=><ProductCard key={p.id} product={p}/>)}</div> : <p className="muted">No featured products yet. Add active products from the admin panel.</p>}
    </section>
    <section className="promo-grid section">
      <div className="promo orange"><span className="eyebrow" style={{color:'#fff'}}>Special selection</span><div><h3>Find your next favourite.</h3><p>Explore the latest products in our store.</p></div><Link className="button outline" style={{color:'#fff',borderColor:'#ffffff88',alignSelf:'flex-start'}} href="/shop">Shop now →</Link></div>
      <div className="promo"><span className="eyebrow">Your store, your way</span><div><h3>Shopping made simple.</h3><p>Browse, save your favourites and track your orders.</p></div><Link className="button" style={{alignSelf:'flex-start'}} href="/account">My account →</Link></div>
    </section>
  </div>;
}
