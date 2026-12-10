import { Head, router } from '@inertiajs/react';
import StatusBadge from '../../Components/StatusBadge';
import SidebarLayout from '../../Layouts/SidebarLayout';
import { formatRupiah } from '../../utils/format';

export default function Reservations({ todayQueues, reservations }) {
    const transitionQueue = (idQueue, status) => {
        router.post(`/admin/queues/${idQueue}/transition`, { status_antrean: status }, { preserveScroll: true });
    };

    const completeReservation = (idReservation) => {
        router.post(`/admin/reservations/${idReservation}/complete`, {}, { preserveScroll: true });
    };

    const cancelReservation = (idReservation) => {
        if (!window.confirm(`Batalkan reservasi #${idReservation}?`)) return;
        router.post(`/admin/reservations/${idReservation}/cancel`, {}, { preserveScroll: true });
    };

    return (
        <SidebarLayout>
            <Head title="Reservasi & Antrean" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Reservasi &amp; Antrean</h1>
                    <p className="page-subtitle">Konfirmasi reservasi dan panggil antrean</p>
                </div>
            </div>

            <div className="card" style={{ marginBottom: 24 }}>
                <h2 className="section-card-title">Antrean hari ini</h2>
                {todayQueues.length === 0 ? (
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Belum ada antrean aktif untuk hari ini.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>Antrean</th>
                                    <th>Pelanggan</th>
                                    <th>Treatment</th>
                                    <th>Tenaga Klinik</th>
                                    <th>Jam</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {todayQueues.map((q) => (
                                    <tr key={q.id_queue}>
                                        <td style={{ fontWeight: 700 }}>{q.nomor_antrean}</td>
                                        <td>{q.pelanggan}</td>
                                        <td>{q.treatment}</td>
                                        <td>{q.tenaga_klinik}</td>
                                        <td>{q.jam}</td>
                                        <td>
                                            <StatusBadge status={q.status_antrean} />
                                        </td>
                                        <td>
                                            <div className="table-actions">
                                                {q.status_antrean === 'menunggu' && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            className="btn-ghost-link"
                                                            onClick={() => transitionQueue(q.id_queue, 'dipanggil')}
                                                        >
                                                            Panggil
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="btn-ghost-danger"
                                                            onClick={() => transitionQueue(q.id_queue, 'lewati')}
                                                        >
                                                            Lewati
                                                        </button>
                                                    </>
                                                )}
                                                {q.status_antrean === 'dipanggil' && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            className="btn-ghost-link"
                                                            onClick={() => transitionQueue(q.id_queue, 'dilayani')}
                                                        >
                                                            Layani
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="btn-ghost-danger"
                                                            onClick={() => transitionQueue(q.id_queue, 'lewati')}
                                                        >
                                                            Lewati
                                                        </button>
                                                    </>
                                                )}
                                                {q.status_antrean === 'dilayani' && (
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-link"
                                                        onClick={() => transitionQueue(q.id_queue, 'selesai')}
                                                    >
                                                        Selesai
                                                    </button>
                                                )}
                                                {q.status_antrean === 'lewati' && (
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-link"
                                                        onClick={() => transitionQueue(q.id_queue, 'dipanggil')}
                                                    >
                                                        Panggil ulang
                                                    </button>
                                                )}
                                                {q.status_antrean === 'selesai' && '–'}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <div className="card">
                <h2 className="section-card-title">Semua reservasi</h2>
                <div className="table-wrap">
                    <table className="lafia-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Pelanggan</th>
                                <th>Treatment</th>
                                <th>Jadwal</th>
                                <th>Biaya</th>
                                <th>Antrean</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {reservations.map((r) => (
                                <tr key={r.id_reservation}>
                                    <td style={{ fontWeight: 600 }}>#{r.id_reservation}</td>
                                    <td>{r.pelanggan}</td>
                                    <td>{r.treatment}</td>
                                    <td>{r.jadwal_label}</td>
                                    <td style={{ fontWeight: 600 }}>{formatRupiah(r.total_biaya)}</td>
                                    <td>{r.nomor_antrean || '–'}</td>
                                    <td>
                                        <StatusBadge status={r.status} />
                                    </td>
                                    <td>
                                        <div className="table-actions">
                                            {r.status === 'terkonfirmasi' && (
                                                <button
                                                    type="button"
                                                    className="btn-ghost-link"
                                                    onClick={() => completeReservation(r.id_reservation)}
                                                >
                                                    Selesai
                                                </button>
                                            )}
                                            {(r.status === 'menunggu_pembayaran' || r.status === 'terkonfirmasi') && (
                                                <button
                                                    type="button"
                                                    className="btn-ghost-danger"
                                                    onClick={() => cancelReservation(r.id_reservation)}
                                                >
                                                    Batalkan
                                                </button>
                                            )}
                                            {(r.status === 'selesai' || r.status === 'dibatalkan') && '–'}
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
