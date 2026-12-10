import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import StatusBadge from '../../Components/StatusBadge';
import SidebarLayout from '../../Layouts/SidebarLayout';
import { formatRupiah } from '../../utils/format';

export default function Orders({ orders, shipments }) {
    const [detailOrder, setDetailOrder] = useState(null);

    const updateOrder = (idOrder, statusOrder) => {
        router.patch(`/admin/orders/${idOrder}/status`, { status_order: statusOrder }, { preserveScroll: true });
    };

    const updateShipment = (idShipment, statusPengiriman) => {
        router.patch(
            `/admin/shipments/${idShipment}/status`,
            { status_pengiriman: statusPengiriman },
            { preserveScroll: true },
        );
    };

    return (
        <SidebarLayout>
            <Head title="Pesanan & Pengiriman" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Pesanan &amp; Pengiriman</h1>
                    <p className="page-subtitle">Proses pesanan dan perbarui status kirim</p>
                </div>
            </div>

            <div className="card" style={{ marginBottom: 24 }}>
                <h2 className="section-card-title">Pesanan</h2>
                <div className="table-wrap">
                    <table className="lafia-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Pelanggan</th>
                                <th>Tanggal</th>
                                <th>Penerimaan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {orders.map((o) => (
                                <tr key={o.id_order}>
                                    <td style={{ fontWeight: 600 }}>#{o.id_order}</td>
                                    <td>{o.pelanggan}</td>
                                    <td>{o.tanggal_label}</td>
                                    <td>{o.metode_label}</td>
                                    <td style={{ fontWeight: 600 }}>{formatRupiah(o.total_harga)}</td>
                                    <td>
                                        <StatusBadge status={o.status_order} />
                                    </td>
                                    <td>
                                        <div className="table-actions">
                                            {o.status_order === 'diproses' && o.metode_penerimaan === 'ambil_di_klinik' && (
                                                <button
                                                    type="button"
                                                    className="btn-ghost-link"
                                                    onClick={() => updateOrder(o.id_order, 'siap_diambil')}
                                                >
                                                    Siap diambil
                                                </button>
                                            )}
                                            {o.status_order === 'diproses' && o.metode_penerimaan === 'dikirim' && (
                                                <button
                                                    type="button"
                                                    className="btn-ghost-link"
                                                    onClick={() => updateOrder(o.id_order, 'dikirim')}
                                                >
                                                    Kirim
                                                </button>
                                            )}
                                            {o.status_order === 'siap_diambil' && (
                                                <button
                                                    type="button"
                                                    className="btn-ghost-link"
                                                    onClick={() => updateOrder(o.id_order, 'selesai')}
                                                >
                                                    Selesai
                                                </button>
                                            )}
                                            <button
                                                type="button"
                                                className="btn-ghost-link"
                                                onClick={() => setDetailOrder(o)}
                                            >
                                                Detail
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            <div className="card">
                <h2 className="section-card-title">Pengiriman</h2>
                <div className="table-wrap">
                    <table className="lafia-table">
                        <thead>
                            <tr>
                                <th>Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Alamat Pengiriman</th>
                                <th>Status Pengiriman</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {shipments.map((s) => (
                                <tr key={s.id_shipment}>
                                    <td style={{ fontWeight: 600 }}>#{s.id_order}</td>
                                    <td>{s.pelanggan}</td>
                                    <td>{s.alamat_pengiriman}</td>
                                    <td>
                                        <StatusBadge status={s.status_pengiriman} />
                                    </td>
                                    <td>
                                        <div className="table-actions">
                                            {s.status_pengiriman === 'menunggu_pengiriman' && (
                                                <button
                                                    type="button"
                                                    className="btn-ghost-link"
                                                    onClick={() => updateShipment(s.id_shipment, 'dalam_pengiriman')}
                                                >
                                                    Kirim
                                                </button>
                                            )}
                                            {s.status_pengiriman === 'dalam_pengiriman' && (
                                                <>
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-link"
                                                        onClick={() => updateShipment(s.id_shipment, 'terkirim')}
                                                    >
                                                        Terkirim
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-danger"
                                                        onClick={() => updateShipment(s.id_shipment, 'gagal')}
                                                    >
                                                        Gagal
                                                    </button>
                                                </>
                                            )}
                                            {(s.status_pengiriman === 'terkirim' ||
                                                s.status_pengiriman === 'gagal') &&
                                                '–'}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>

            {detailOrder && (
                <div
                    className="mobile-drawer-backdrop"
                    style={{ justifyContent: 'center', alignItems: 'center' }}
                    onClick={() => setDetailOrder(null)}
                >
                    <div className="card" style={{ maxWidth: 460, width: '92%' }} onClick={(e) => e.stopPropagation()}>
                        <h3 className="section-card-title">Detail Pesanan #{detailOrder.id_order}</h3>
                        <div className="summary-row">
                            <span className="summary-row-label">Pelanggan</span>
                            <span className="summary-row-value">{detailOrder.pelanggan}</span>
                        </div>
                        <div className="summary-row">
                            <span className="summary-row-label">Pembayaran</span>
                            <StatusBadge status={detailOrder.status_pembayaran} />
                        </div>
                        <hr className="summary-divider" />
                        {detailOrder.items.map((item, i) => (
                            <div key={i} className="summary-row">
                                <span className="summary-row-label">
                                    {item.nama_produk} × {item.jumlah}
                                </span>
                                <span className="summary-row-value">{formatRupiah(item.subtotal)}</span>
                            </div>
                        ))}
                        <hr className="summary-divider" />
                        <div className="summary-row" style={{ marginBottom: 14 }}>
                            <span className="summary-row-label">Total</span>
                            <span className="price-text" style={{ fontSize: 18 }}>
                                {formatRupiah(detailOrder.total_harga)}
                            </span>
                        </div>
                        <button type="button" className="btn btn-primary btn-full" onClick={() => setDetailOrder(null)}>
                            Tutup
                        </button>
                    </div>
                </div>
            )}
        </SidebarLayout>
    );
}
