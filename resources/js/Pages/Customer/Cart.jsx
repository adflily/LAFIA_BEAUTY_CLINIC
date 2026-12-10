import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import CustomerLayout from '../../Layouts/CustomerLayout';
import { formatRupiah } from '../../utils/format';

export default function Cart({ items, totalHarga, totalItems, defaultAlamat }) {
    const { data, setData, post, processing, errors } = useForm({
        metode_penerimaan: 'dikirim',
        alamat_pengiriman: defaultAlamat || '',
    });

    const updateQty = (productId, nextQty) => {
        router.patch(`/cart/${productId}`, { jumlah: nextQty }, { preserveScroll: true });
    };

    const removeItem = (productId) => {
        router.delete(`/cart/${productId}`, { preserveScroll: true });
    };

    const handleCheckout = (e) => {
        e.preventDefault();
        post('/orders');
    };

    return (
        <CustomerLayout>
            <Head title="Keranjang & Checkout" />
            <div className="page-header" style={{ marginBottom: 20 }}>
                <div>
                    <Link href="/products" className="breadcrumb-link">
                        <ArrowLeft size={15} />
                        Produk
                    </Link>
                    <h1 className="page-title">Keranjang &amp; Checkout</h1>
                    <p className="page-subtitle">Periksa pesanan sebelum membayar</p>
                </div>
            </div>

            {items.length === 0 ? (
                <div className="card">
                    <h2 className="section-card-title">Keranjang masih kosong</h2>
                    <p className="page-subtitle" style={{ marginBottom: 18 }}>
                        Pilih produk skincare resmi LAFIÀ terlebih dahulu untuk melanjutkan pemesanan.
                    </p>
                    <Link href="/products" className="btn btn-primary">
                        Jelajahi Produk
                    </Link>
                </div>
            ) : (
                <form onSubmit={handleCheckout} className="split-checkout">
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 20 }}>
                        <div className="card">
                            <h2 className="section-card-title">Produk dipilih</h2>
                            <div className="table-wrap">
                                <table className="lafia-table">
                                    <thead>
                                        <tr>
                                            <th>Produk</th>
                                            <th>Harga Satuan</th>
                                            <th>Jumlah</th>
                                            <th>Subtotal</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {items.map((item) => (
                                            <tr key={item.id_product}>
                                                <td style={{ fontWeight: 600 }}>{item.nama_produk}</td>
                                                <td>{formatRupiah(item.harga_satuan)}</td>
                                                <td>
                                                    <div className="qty-stepper">
                                                        <button
                                                            type="button"
                                                            aria-label={`Kurangi ${item.nama_produk}`}
                                                            onClick={() => updateQty(item.id_product, item.jumlah - 1)}
                                                        >
                                                            −
                                                        </button>
                                                        <span>{item.jumlah}</span>
                                                        <button
                                                            type="button"
                                                            aria-label={`Tambah ${item.nama_produk}`}
                                                            disabled={item.jumlah >= item.stok_tersedia}
                                                            onClick={() => updateQty(item.id_product, item.jumlah + 1)}
                                                        >
                                                            +
                                                        </button>
                                                    </div>
                                                </td>
                                                <td style={{ fontWeight: 600 }}>{formatRupiah(item.subtotal)}</td>
                                                <td>
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-danger"
                                                        onClick={() => removeItem(item.id_product)}
                                                    >
                                                        Hapus
                                                    </button>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div className="card">
                            <h2 className="section-card-title">Metode penerimaan</h2>

                            <label
                                className={`payment-option ${data.metode_penerimaan === 'dikirim' ? 'selected' : ''}`}
                            >
                                <div>
                                    <div style={{ fontWeight: 600 }}>Dikirim</div>
                                    <div style={{ fontSize: 13, color: 'var(--text-muted)' }}>
                                        Diantar ke alamatmu
                                    </div>
                                </div>
                                <input
                                    type="radio"
                                    name="metode_penerimaan"
                                    value="dikirim"
                                    checked={data.metode_penerimaan === 'dikirim'}
                                    onChange={() => setData('metode_penerimaan', 'dikirim')}
                                />
                            </label>

                            <label
                                className={`payment-option ${data.metode_penerimaan === 'ambil_di_klinik' ? 'selected' : ''}`}
                            >
                                <div>
                                    <div style={{ fontWeight: 600 }}>Ambil di klinik</div>
                                    <div style={{ fontSize: 13, color: 'var(--text-muted)' }}>
                                        Ambil saat status siap_diambil
                                    </div>
                                </div>
                                <input
                                    type="radio"
                                    name="metode_penerimaan"
                                    value="ambil_di_klinik"
                                    checked={data.metode_penerimaan === 'ambil_di_klinik'}
                                    onChange={() => setData('metode_penerimaan', 'ambil_di_klinik')}
                                />
                            </label>

                            {data.metode_penerimaan === 'dikirim' && (
                                <div className="form-group" style={{ marginTop: 14, marginBottom: 0 }}>
                                    <label htmlFor="alamat_pengiriman" className="form-label">
                                        Alamat pengiriman
                                    </label>
                                    <textarea
                                        id="alamat_pengiriman"
                                        className="form-textarea"
                                        style={{ minHeight: 74 }}
                                        value={data.alamat_pengiriman}
                                        onChange={(e) => setData('alamat_pengiriman', e.target.value)}
                                        placeholder="Jl. Melati No. 8, Makassar"
                                        required
                                    />
                                    {errors.alamat_pengiriman && (
                                        <div className="form-error">{errors.alamat_pengiriman}</div>
                                    )}
                                </div>
                            )}
                            {errors.items && <div className="form-error" style={{ marginTop: 8 }}>{errors.items}</div>}
                        </div>
                    </div>

                    <aside className="card">
                        <h2 className="section-card-title">Ringkasan</h2>
                        <div className="summary-row">
                            <span className="summary-row-label">Jumlah barang</span>
                            <span className="summary-row-value">{totalItems}</span>
                        </div>
                        <div className="summary-row">
                            <span className="summary-row-label">Penerimaan</span>
                            <span className="summary-row-value">
                                {data.metode_penerimaan === 'dikirim' ? 'Dikirim' : 'Ambil di klinik'}
                            </span>
                        </div>

                        <hr className="summary-divider" />

                        <div className="summary-row" style={{ alignItems: 'baseline', marginBottom: 18 }}>
                            <span className="summary-row-label" style={{ fontSize: 14 }}>
                                Total harga
                            </span>
                            <span className="price-text" style={{ fontSize: 22 }}>
                                {formatRupiah(totalHarga)}
                            </span>
                        </div>

                        <button type="submit" className="btn btn-primary btn-full" disabled={processing}>
                            {processing ? 'Membuat Pesanan...' : 'Buat Pesanan'}
                        </button>
                    </aside>
                </form>
            )}
        </CustomerLayout>
    );
}
