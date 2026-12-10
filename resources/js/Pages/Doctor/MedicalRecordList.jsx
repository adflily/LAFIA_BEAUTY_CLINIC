import { Head, Link } from '@inertiajs/react';
import StatusBadge from '../../Components/StatusBadge';
import SidebarLayout from '../../Layouts/SidebarLayout';

export default function MedicalRecordList({ reservations }) {
    return (
        <SidebarLayout>
            <Head title="Rekam Medis" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Rekam Medis</h1>
                    <p className="page-subtitle">Daftar konsultasi dan catatan medis pasien pada jadwal Anda</p>
                </div>
            </div>

            <div className="card">
                {reservations.length === 0 ? (
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Belum ada reservasi pasien untuk dokter ini.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Pasien</th>
                                    <th>Treatment</th>
                                    <th>Jadwal</th>
                                    <th>Status Rekam</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {reservations.map((r) => (
                                    <tr key={r.id_reservation}>
                                        <td style={{ fontWeight: 600 }}>#{r.id_reservation}</td>
                                        <td style={{ fontWeight: 600 }}>{r.pasien}</td>
                                        <td>{r.treatment}</td>
                                        <td>{r.tanggal_label}</td>
                                        <td>
                                            <StatusBadge status={r.has_record ? 'selesai' : 'menunggu'} />
                                        </td>
                                        <td>
                                            <Link
                                                href={`/dokter/rekam-medis/${r.id_reservation}`}
                                                className="btn-ghost-link"
                                            >
                                                {r.has_record ? 'Lihat / Ubah rekam' : 'Isi rekam'}
                                            </Link>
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
