import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import StatusBadge from '../../Components/StatusBadge';
import CustomerLayout from '../../Layouts/CustomerLayout';
import { formatRupiah } from '../../utils/format';

export default function Orders({ orders }) {
    const [selectedOrderId, setSelectedOrderId] = useState(orders[0]?.id_order || null);
    const activeOrder = orders.find((o) => o.id_order === selectedOrderId) || orders[0] || null;

    return (
        <CustomerLayout>
            <Head title="Pesanan Saya" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Pesanan Saya</h1>
                    <p className="page-subtitle">Status pesanan dan pengiriman</p>
                </div>
                <Link href="/products" className="btn btn-primary">
                    Belanja Produk
                </Link>
            </div>

            {orders.length === 0 ? (
                <div className="card">
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Anda belum memiliki pesanan produk skincare.
                    </p>
                </div>
            ) : (
                <div className="split-workspace">
                    <div className="card">
                        <h2 className="section-card-title">Daftar pesanan</h2>
                        <div className="table-wrap">
                            <table className="lafia-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Tanggal</th>
                                        <th>Penerimaan</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {orders.map((order) => (
                                        <tr key={order.id_order}>
                                            <td style={{ fontWeight: 600 }}>#{order.id_order}</td>
                                            <td>{order.tanggal_label}</td>
                                            <td>{order.metode_label}</td>
                                            <td style={{ fontWeight: 600 }}>{formatRupiah(order.total_harga)}</td>
                                            <td>
                                                <StatusBadge status={order.status_order} />
                                            </td>
                                            <td>
                                                <div className="table-actions">
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-link"
                                                        onClick={() => setSelectedOrderId(order.id_order)}
                                                    >
                                                        Detail
                                                    </button>
                                                    {order.status_order === 'menunggu_pembayaran' && (
                                                        <Link href={`/orders/${order.id_order}/pay`} className="btn-ghost-link">
                                                            Bayar
                                                        </Link>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {activeOrder && (
                        <aside className="card">
                            <h2 className="section-card-title">Pesanan #{activeOrder.id_order}</h2>
                            {activeOrder.items.map((item, idx) => (
                                <div key={idx} className="summary-row">
                                    <span className="summary-row-label">
                                        {item.nama_produk} × {item.jumlah}
                                    </span>
                                    <span className="summary-row-value">{formatRupiah(item.subtotal)}</span>
                                </div>
                            ))}

                            <hr className="summary-divider" />

                            <div className="summary-row">
                                <span className="summary-row-label">Total harga</span>
                                <span className="price-text" style={{ fontSize: 16 }}>
                                    {formatRupiah(activeOrder.total_harga)}
                                </span>
                            </div>
                            <div className="summary-row">
                                <span className="summary-row-label">Pembayaran</span>
                                <StatusBadge status={activeOrder.status_pembayaran} />
                            </div>
                            {activeOrder.status_pengiriman && (
                                <div className="summary-row">
                                    <span className="summary-row-label">Pengiriman</span>
                                    <StatusBadge status={activeOrder.status_pengiriman} />
                                </div>
                            )}
                            {activeOrder.alamat_pengiriman && (
                                <div style={{ marginTop: 10 }}>
                                    <div className="summary-row-label" style={{ fontSize: 12, marginBottom: 4 }}>
                                        Alamat pengiriman
                                    </div>
                                    <div style={{ fontSize: 13, fontWeight: 500 }}>{activeOrder.alamat_pengiriman}</div>
                                </div>
                            )}

                            {activeOrder.status_order === 'menunggu_pembayaran' && (
                                <Link
                                    href={`/orders/${activeOrder.id_order}/pay`}
                                    className="btn btn-primary btn-full"
                                    style={{ marginTop: 16 }}
                                >
                                    Bayar Sekarang
                                </Link>
                            )}
                        </aside>
                    )}
                </div>
            )}
        </CustomerLayout>
    );
}
