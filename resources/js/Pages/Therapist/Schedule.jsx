import { Head, Link } from '@inertiajs/react';
import StatusBadge from '../../Components/StatusBadge';
import SidebarLayout from '../../Layouts/SidebarLayout';

export default function Schedule({ therapist, todayLabel, todayClients, upcomingSlots }) {
    return (
        <SidebarLayout>
            <Head title="Jadwal Saya — Terapis" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Jadwal Saya</h1>
                    <p className="page-subtitle">
                        {therapist.keahlian} · Hari ini · {todayLabel}
                    </p>
                </div>
            </div>

            <div className="card" style={{ marginBottom: 24 }}>
                <h2 className="section-card-title">Pelanggan hari ini</h2>
                {todayClients.length === 0 ? (
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Belum ada jadwal tindakan untuk hari ini.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>Jam</th>
                                    <th>Pasien / Pelanggan</th>
                                    <th>Treatment</th>
                                    <th>Antrean</th>
                                    <th>Status Antrean</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {todayClients.map((p) => (
                                    <tr key={p.id_reservation}>
                                        <td style={{ fontWeight: 600 }}>{p.jam}</td>
                                        <td>{p.pasien}</td>
                                        <td>{p.treatment}</td>
                                        <td style={{ fontWeight: 700 }}>{p.nomor_antrean}</td>
                                        <td>
                                            <StatusBadge status={p.status_antrean} />
                                        </td>
                                        <td>
                                            <Link
                                                href={`/terapis/catatan-tindakan/${p.id_reservation}`}
                                                className="btn-ghost-link"
                                            >
                                                {p.has_record ? 'Lihat catatan' : 'Isi catatan'}
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <div className="card">
                <h2 className="section-card-title">Slot mendatang</h2>
                {upcomingSlots.length === 0 ? (
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Tidak ada slot mendatang.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jam</th>
                                    <th>Status Slot</th>
                                </tr>
                            </thead>
                            <tbody>
                                {upcomingSlots.map((slot) => (
                                    <tr key={slot.id_schedule}>
                                        <td>{slot.tanggal_label}</td>
                                        <td>{slot.jam}</td>
                                        <td>
                                            <StatusBadge status={slot.status} />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </SidebarLayout>
    );
}
