import { Head, router } from '@inertiajs/react';
import StatusBadge from '../../Components/StatusBadge';
import SidebarLayout from '../../Layouts/SidebarLayout';
import { formatRupiah } from '../../utils/format';

export default function Payments({ payments }) {
    const verify = (idPayment, status) => {
        router.post(`/admin/payments/${idPayment}/verify`, { status_pembayaran: status }, { preserveScroll: true });
    };

    const refund = (idPayment) => {
        if (!window.confirm(`Lakukan refund untuk pembayaran #${idPayment}?`)) return;
        router.post(`/admin/payments/${idPayment}/refund`, {}, { preserveScroll: true });
    };

    return (
        <SidebarLayout>
            <Head title="Pembayaran" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Pembayaran</h1>
                    <p className="page-subtitle">Verifikasi pembayaran reservasi dan pesanan</p>
                </div>
            </div>

            <div className="card">
                <div className="table-wrap">
                    <table className="lafia-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Untuk</th>
                                <th>Pelanggan</th>
                                <th>Metode</th>
                                <th>Jumlah Bayar</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {payments.map((p) => (
                                <tr key={p.id_payment}>
                                    <td style={{ fontWeight: 600 }}>#{p.id_payment}</td>
                                    <td>{p.untuk}</td>
                                    <td>{p.pelanggan}</td>
                                    <td>{p.metode_pembayaran}</td>
                                    <td style={{ fontWeight: 600 }}>{formatRupiah(p.jumlah_bayar)}</td>
                                    <td>
                                        <StatusBadge status={p.status_pembayaran} />
                                    </td>
                                    <td>
                                        <div className="table-actions">
                                            {p.status_pembayaran === 'menunggu' && (
                                                <>
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-link"
                                                        onClick={() => verify(p.id_payment, 'lunas')}
                                                    >
                                                        Lunas
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-danger"
                                                        onClick={() => verify(p.id_payment, 'gagal')}
                                                    >
                                                        Gagal
                                                    </button>
                                                </>
                                            )}
                                            {p.status_pembayaran === 'lunas' && (
                                                <button
                                                    type="button"
                                                    className="btn-ghost-danger"
                                                    onClick={() => refund(p.id_payment)}
                                                >
                                                    Refund
                                                </button>
                                            )}
                                            {(p.status_pembayaran === 'gagal' || p.status_pembayaran === 'refund') &&
                                                '–'}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </SidebarLayout>
    );
}
