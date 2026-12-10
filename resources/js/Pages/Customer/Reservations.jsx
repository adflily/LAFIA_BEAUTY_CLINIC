import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import StatusBadge from '../../Components/StatusBadge';
import CustomerLayout from '../../Layouts/CustomerLayout';
import { formatRupiah } from '../../utils/format';

export default function Reservations({ activeQueue, reservations }) {
    const [selectedSummary, setSelectedSummary] = useState(null);

    const handleCancel = (id) => {
        if (!window.confirm(`Batalkan reservasi #${id}?`)) return;
        router.post(`/reservations/${id}/cancel`);
    };

    return (
        <CustomerLayout>
            <Head title="Reservasi Saya" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Reservasi Saya</h1>
                    <p className="page-subtitle">Pantau status reservasi dan nomor antrean</p>
                </div>
                <Link href="/treatments" className="btn btn-primary">
                    + Reservasi Baru
                </Link>
            </div>

            {activeQueue && (
                <div className="queue-hero-card">
                    <div>
                        <div style={{ fontSize: 13, color: 'var(--text-muted)', marginBottom: 4 }}>
                            Nomor antrean · {activeQueue.tanggal_label}
                        </div>
                        <div style={{ display: 'flex', alignItems: 'center', gap: 14, flexWrap: 'wrap' }}>
                            <span className="queue-code">{activeQueue.nomor_antrean}</span>
                            <StatusBadge status={activeQueue.status_antrean} />
                        </div>
                    </div>

                    <div style={{ textAlign: 'right' }}>
                        <div style={{ fontWeight: 600, fontSize: 15 }}>
                            {activeQueue.treatment} · {activeQueue.jam}
                        </div>
                        <div style={{ fontSize: 13, color: 'var(--text-muted)', marginTop: 4 }}>
                            {activeQueue.tenaga_nama}
                        </div>
                    </div>
                </div>
            )}

            <div className="card">
                <h2 className="section-card-title">Riwayat reservasi</h2>
                {reservations.length === 0 ? (
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Anda belum memiliki riwayat reservasi.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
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
                                        <td>
                                            <div style={{ fontWeight: 600 }}>{r.treatment}</div>
                                            <div style={{ fontSize: 12, color: 'var(--text-muted)' }}>{r.tenaga_nama}</div>
                                        </td>
                                        <td>
                                            {r.tanggal_label}, {r.jam}
                                        </td>
                                        <td style={{ fontWeight: 600 }}>{formatRupiah(r.total_biaya)}</td>
                                        <td>
                                            {r.nomor_antrean ? (
                                                <div style={{ display: 'inline-flex', alignItems: 'center', gap: 6 }}>
                                                    <strong>{r.nomor_antrean}</strong>
                                                    <StatusBadge status={r.status_antrean} />
                                                </div>
                                            ) : (
                                                '–'
                                            )}
                                        </td>
                                        <td>
                                            <StatusBadge status={r.status} />
                                        </td>
                                        <td>
                                            <div className="table-actions">
                                                {r.status === 'menunggu_pembayaran' && (
                                                    <>
                                                        <Link
                                                            href={`/reservations/${r.id_reservation}/pay`}
                                                            className="btn-ghost-link"
                                                        >
                                                            Bayar
                                                        </Link>
                                                        <button
                                                            type="button"
                                                            className="btn-ghost-danger"
                                                            onClick={() => handleCancel(r.id_reservation)}
                                                        >
                                                            Batalkan
                                                        </button>
                                                    </>
                                                )}
                                                {r.status === 'terkonfirmasi' && (
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-danger"
                                                        onClick={() => handleCancel(r.id_reservation)}
                                                    >
                                                        Batalkan
                                                    </button>
                                                )}
                                                {r.status === 'selesai' && r.visit_summary && (
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-link"
                                                        onClick={() => setSelectedSummary(r)}
                                                    >
                                                        Ringkasan
                                                    </button>
                                                )}
                                                {(r.status === 'dibatalkan' ||
                                                    (r.status === 'selesai' && !r.visit_summary)) &&
                                                    '–'}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {selectedSummary && (
                <div className="mobile-drawer-backdrop" style={{ justifyContent: 'center', alignItems: 'center' }} onClick={() => setSelectedSummary(null)}>
                    <div className="card" style={{ maxWidth: 480, width: '92%' }} onClick={(e) => e.stopPropagation()}>
                        <h3 className="section-card-title">
                            Ringkasan Kunjungan #{selectedSummary.id_reservation}
                        </h3>
                        <div className="summary-row">
                            <span className="summary-row-label">Treatment</span>
                            <span className="summary-row-value">{selectedSummary.treatment}</span>
                        </div>
                        <div className="summary-row">
                            <span className="summary-row-label">Tenaga Klinik</span>
                            <span className="summary-row-value">{selectedSummary.tenaga_nama}</span>
                        </div>
                        <hr className="summary-divider" />
                        {selectedSummary.visit_summary?.diagnosis && (
                            <div style={{ marginBottom: 10 }}>
                                <div className="form-label">Diagnosis</div>
                                <p style={{ fontSize: 13 }}>{selectedSummary.visit_summary.diagnosis}</p>
                            </div>
                        )}
                        {selectedSummary.visit_summary?.catatan_dokter && (
                            <div style={{ marginBottom: 10 }}>
                                <div className="form-label">Catatan Dokter</div>
                                <p style={{ fontSize: 13 }}>{selectedSummary.visit_summary.catatan_dokter}</p>
                            </div>
                        )}
                        {selectedSummary.visit_summary?.catatan_terapis && (
                            <div style={{ marginBottom: 10 }}>
                                <div className="form-label">Catatan Tindakan Terapis</div>
                                <p style={{ fontSize: 13 }}>{selectedSummary.visit_summary.catatan_terapis}</p>
                            </div>
                        )}
                        {!selectedSummary.visit_summary?.diagnosis &&
                            !selectedSummary.visit_summary?.catatan_dokter &&
                            !selectedSummary.visit_summary?.catatan_terapis && (
                                <p className="page-subtitle" style={{ marginTop: 0, marginBottom: 12 }}>
                                    Belum ada catatan pelayanan yang dipublikasikan.
                                </p>
                            )}
                        <button type="button" className="btn btn-primary btn-full" onClick={() => setSelectedSummary(null)}>
                            Tutup
                        </button>
                    </div>
                </div>
            )}
        </CustomerLayout>
    );
}
