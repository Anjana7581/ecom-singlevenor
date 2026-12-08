'use client';
import { useEffect, useState } from 'react';
import ProductCard from '../../components/product-card';
import { Loading } from '../../components/feedback';
import { api } from '../../lib/api';

export default function ShopPage() {
  const [products,setProducts]=useState([]);
  const [categories,setCategories]=useState([]);
  const [brands,setBrands]=useState([]);
  const [loading,setLoading]=useState(true);
  const [error,setError]=useState('');
  const [filters,setFilters]=useState({q:'',category:'',brand:'',sort:'latest',min_price:'',max_price:''});
  async function load(next=filters) {
    setLoading(true);setError('');
    try {
      const qs=new URLSearchParams();
      Object.entries(next).forEach(([k,v])=>{if(v)qs.set(k,v);});
      const [p,c]=await Promise.all([api(`/products?${qs.toString()}`),api('/categories')]);
      setProducts(p.data||[]);setCategories(c.data||[]);
      try { const b=await api('/brands');setBrands(b.data||[]); } catch { setBrands([]); }
    } catch(e) {setError(e.message);}
    finally {setLoading(false);}
  }
  useEffect(()=>{const search=new URLSearchParams(window.location.search);const initial={q:search.get('q')||'',category:search.get('category')||'',brand:search.get('brand')||'',sort:search.get('sort')||'latest',min_price:search.get('min_price')||'',max_price:search.get('max_price')||''};setFilters(initial);load(initial);},[]);
  function change(e){setFilters({...filters,[e.target.name]:e.target.value});}
  function submit(e){e.preventDefault();load(filters);}
  return <div className="page-wrap"><div className="breadcrumbs"><a href="/">Home</a> / Shop</div><span className="eyebrow">The collection</span><h1 className="page-title">Shop all products</h1><p className="page-intro">Explore our complete collection. Use search and filters to find what you’re looking for.</p>
    <form className="toolbar" onSubmit={submit}><input className="field" name="q" value={filters.q} onChange={change} placeholder="Search products…"/><select className="select" name="category" value={filters.category} onChange={change}><option value="">All categories</option>{categories.map(c=><option key={c.id} value={c.slug}>{c.name}</option>)}</select><select className="select" name="brand" value={filters.brand} onChange={change}><option value="">All brands</option>{brands.map(b=><option key={b.id} value={b.slug}>{b.name}</option>)}</select><select className="select" name="sort" value={filters.sort} onChange={change}><option value="latest">Latest</option><option value="price_asc">Price: low to high</option><option value="price_desc">Price: high to low</option><option value="name_asc">Name</option></select><button className="button">Apply filters</button></form>
    {error&&<p className="notice error">{error}</p>}{loading?<Loading label="Loading products…"/>:products.length?<><p className="muted" style={{marginBottom:16}}>{products.length} products shown</p><div className="product-grid">{products.map(p=><ProductCard key={p.id} product={p}/>)}</div></>:<div className="empty-state"><div className="empty-icon">⌕</div><h2>No products found</h2><p>Try a different search or clear your filters.</p><button className="button outline" onClick={()=>{const reset={q:'',category:'',brand:'',sort:'latest',min_price:'',max_price:''};setFilters(reset);load(reset);}}>Clear filters</button></div>}
  </div>;
}
