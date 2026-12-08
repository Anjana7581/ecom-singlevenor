import Link from 'next/link';
import { notFound } from 'next/navigation';
import { getServerData, money, assetUrl } from '../../../lib/api';
import AddToCart from './add-to-cart';
import WishlistButton from './wishlist-button';
import ReviewForm from './review-form';

export async function generateMetadata({params}) {
  const {slug}=await params; const result=await getServerData(`/products/${encodeURIComponent(slug)}`); const p=result?.data;
  return p?{title:p.name,description:(p.description||`Shop ${p.name}`).slice(0,160)}:{title:'Product not found'};
}
export default async function ProductPage({params}) {
  const {slug}=await params;const result=await getServerData(`/products/${encodeURIComponent(slug)}`);const p=result?.data;if(!p)notFound();
  const images=[p.image,...(p.gallery||[])].filter(Boolean);
  return <div className="page-wrap"><div className="breadcrumbs"><Link href="/">Home</Link> / <Link href="/shop">Shop</Link> / {p.name}</div>
    <div className="product-detail"><div className="product-detail-image">{images[0]?<img src={assetUrl(images[0])} alt={p.name}/>:<div className="image-placeholder"><span>{p.name.slice(0,1)}</span></div>}</div>
      <div className="product-detail-copy"><span className="eyebrow">{p.category?.name||p.brand?.name||'Selected product'}</span><h1>{p.name}</h1><div className="detail-price">{money(p.final_price??p.sale_price??p.price)} {p.sale_price&&Number(p.sale_price)<Number(p.price)&&<del style={{fontSize:15,color:'#999',marginLeft:8}}>{money(p.price)}</del>}</div><p className="muted">{p.description||'A carefully selected product from our collection.'}</p><p className="muted">{Number(p.stock)>0?`${p.stock} available`:'Currently out of stock'}</p>
        {p.variants?.length>0&&<div className="detail-block"><strong>Available options</strong><div style={{display:'flex',gap:8,flexWrap:'wrap',marginTop:12}}>{p.variants.map(v=><span className="pill" key={v.id}>{v.name} · {v.stock} left</span>)}</div></div>}
        <AddToCart product={p}/><WishlistButton productId={p.id}/>
        <div className="detail-block"><strong>Product information</strong><p className="muted" style={{margin:'10px 0 0'}}>SKU: {p.sku||'—'}<br/>Category: {p.category?.name||'—'}<br/>Brand: {p.brand?.name||'—'}</p></div>
      </div>
    </div>
    {images.length>1&&<section className="section"><h2 style={{fontFamily:'Manrope'}}>More product views</h2><div className="category-grid">{images.slice(1).map((src,i)=><div className="product-detail-image" style={{aspectRatio:'1/1'}} key={i}><img src={assetUrl(src)} alt={`${p.name} view ${i+2}`}/></div>)}</div></section>}
    {p.specifications&&<section className="section"><h2 style={{fontFamily:'Manrope'}}>Product specifications</h2><div className="panel">{Object.entries(p.specifications).map(([key,value])=><div className="summary-row" key={key}><span>{key}</span><strong>{String(value)}</strong></div>)}</div></section>}
    <section className="section"><h2 style={{fontFamily:'Manrope'}}>Customer reviews</h2>{p.reviews?.length?p.reviews.map(r=><article className="review" key={r.id}><strong>{r.title||'Customer review'}</strong><span style={{float:'right'}}>★ {r.rating}/5</span><p className="muted" style={{margin:'8px 0'}}>{r.comment}</p><small className="muted">{r.customer||'Customer'}</small></article>):<p className="muted">No approved reviews yet.</p>}<ReviewForm productId={p.id}/></section>
  </div>;
}
