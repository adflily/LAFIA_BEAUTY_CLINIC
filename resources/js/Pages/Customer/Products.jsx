import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import CustomerLayout from '../../Layouts/CustomerLayout';
import { formatRupiah, initialLetter } from '../../utils/format';

export default function Products({ products, filters }) {
    const [search, setSearch] = useState(filters?.search || '');

    const handleAddToCart = (productId) => {
        router.post('/cart/add', { id_product: productId, jumlah: 1 }, { preserveScroll: true });
    };

    return (
        <CustomerLayout>
            <Head title="Produk Skincare" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Produk Skincare</h1>
                    <p className="page-subtitle">Produk resmi LAFIÀ Beauty Clinic</p>
                </div>

                <div style={{ minWidth: 280, width: 'min(100%, 380px)' }}>
                    <label htmlFor="search-product" className="form-label" style={{ display: 'block', marginBottom: 6 }}>
                        Cari produk
                    </label>
                    <input
                        id="search-product"
                        type="search"
                        className="form-input"
                        placeholder="Nama produk…"
                        value={search}
                        onChange={(e) => {
                            const val = e.target.value;
                            setSearch(val);
                            router.get('/products', val ? { search: val } : {}, { preserveState: true, replace: true });
                        }}
                    />
                </div>
            </div>

            {products.length === 0 ? (
                <div className="card">
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Produk tidak ditemukan.
                    </p>
                </div>
            ) : (
                <div className="catalog-grid">
                    {products.map((product) => {
                        const outOfStock = product.jumlah_stok <= 0;

                        return (
                            <article key={product.id_product} className="catalog-card">
                                <div className="catalog-thumb" aria-hidden="true">
                                    {initialLetter(product.nama_produk)}
                                </div>
                                <div className="catalog-body">
                                    <h2 className="catalog-title">{product.nama_produk}</h2>
                                    <p className="catalog-desc">
                                        {product.deskripsi || 'Produk skincare resmi LAFIÀ Beauty Clinic.'}
                                    </p>
                                    <div style={{ fontSize: 12, color: 'var(--text-muted)', marginBottom: 10 }}>
                                        Stok tersedia: <strong>{product.jumlah_stok}</strong>
                                    </div>
                                    <div className="catalog-footer">
                                        <span className="price-text">{formatRupiah(product.harga)}</span>
                                        <button
                                            type="button"
                                            className={outOfStock ? 'btn btn-outline' : 'btn btn-primary'}
                                            disabled={outOfStock}
                                            onClick={() => handleAddToCart(product.id_product)}
                                        >
                                            {outOfStock ? 'Stok habis' : '+ Keranjang'}
                                        </button>
                                    </div>
                                </div>
                            </article>
                        );
                    })}
                </div>
            )}
        </CustomerLayout>
    );
}
