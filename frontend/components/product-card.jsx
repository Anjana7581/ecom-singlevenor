import Link from 'next/link';
import { money, assetUrl } from '../lib/api';

export default function ProductCard({ product }) {
  const image = product.image || (Array.isArray(product.gallery) ? product.gallery[0] : null);
  return <article className="product-card">
    <Link href={`/product/${product.slug}`} className="product-image">
      {image ? <img src={assetUrl(image)} alt={product.name} /> : <div className="image-placeholder"><span>{(product.name || 'P').slice(0,1)}</span></div>}
      {product.badge && <span className="product-badge">{product.badge}</span>}
    </Link>
    <div className="product-info">
      <div className="product-meta"><span>{product.brand?.name || product.category?.name || 'Featured'}</span><span>{Number(product.stock) > 0 ? 'In stock' : 'Sold out'}</span></div>
      <Link href={`/product/${product.slug}`} className="product-name">{product.name}</Link>
      <div className="price-row"><strong>{money(product.final_price ?? product.sale_price ?? product.price)}</strong>{product.sale_price && Number(product.sale_price) < Number(product.price) && <del>{money(product.price)}</del>}</div>
      <Link className="quick-link" href={`/product/${product.slug}`}>View product <span>↗</span></Link>
    </div>
  </article>;
}
