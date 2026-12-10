import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import SidebarLayout from '../../Layouts/SidebarLayout';

export default function TreatmentRecordForm({ reservation, record, previousRecords }) {
    const { data, setData, post, processing, errors } = useForm({
        tanggal_treatment: record.tanggal_treatment,
        catatan: record.catatan || '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(`/terapis/catatan-tindakan/${reservation.id_reservation}`);
    };

    return (
        <SidebarLayout>
            <Head title={`Catatan Tindakan — ${reservation.pasien}`} />
            <div className="page-header" style={{ marginBottom: 20 }}>
                <div>
                    <Link href="/terapis/jadwal" className="breadcrumb-link">
                        <ArrowLeft size={15} />
                        Jadwal Saya
                    </Link>
                    <h1 className="page-title">Catatan Tindakan</h1>
                    <p className="page-subtitle">
                        {reservation.pasien} · Reservasi #{reservation.id_reservation}
                    </p>
                </div>
            </div>

            <div className="split-workspace">
                <form onSubmit={handleSubmit} className="card">
                    <h2 className="section-card-title">Catatan baru</h2>

                    <div className="form-group">
                        <label htmlFor="tanggal_treatment" className="form-label">
                            Tanggal treatment
                        </label>
                        <input
                            id="tanggal_treatment"
                            type="datetime-local"
                            className="form-input"
                            value={data.tanggal_treatment}
                            onChange={(e) => setData('tanggal_treatment', e.target.value)}
                            required
                        />
                        {errors.tanggal_treatment && <div className="form-error">{errors.tanggal_treatment}</div>}
                    </div>

                    <div className="form-group">
                        <label htmlFor="catatan_tindakan" className="form-label">
                            Catatan (jalannya tindakan, alat, reaksi kulit)
                        </label>
                        <textarea
                            id="catatan_tindakan"
                            className="form-textarea"
                            style={{ minHeight: 130 }}
                            placeholder="Tindakan berjalan lancar, kemerahan ringan di area hidung."
                            value={data.catatan}
                            onChange={(e) => setData('catatan', e.target.value)}
                            required
                        />
                        {errors.catatan && <div className="form-error">{errors.catatan}</div>}
                    </div>

                    <div style={{ display: 'flex', gap: 12, flexWrap: 'wrap' }}>
                        <button type="submit" className="btn btn-primary" disabled={processing}>
                            {processing ? 'Menyimpan...' : 'Simpan Catatan'}
                        </button>
                        <Link href="/terapis/jadwal" className="btn btn-outline">
                            Batal
                        </Link>
                    </div>
                </form>

                <aside style={{ display: 'flex', flexDirection: 'column', gap: 20 }}>
                    <div className="card">
                        <h2 className="section-card-title">Info reservasi</h2>
                        <div className="summary-row">
                            <span className="summary-row-label">Reservasi</span>
                            <span className="summary-row-value">#{reservation.id_reservation}</span>
                        </div>
                        <div className="summary-row">
                            <span className="summary-row-label">Treatment</span>
                            <span className="summary-row-value">{reservation.treatment}</span>
                        </div>
                        <div className="summary-row">
                            <span className="summary-row-label">Jadwal</span>
                            <span className="summary-row-value">{reservation.jadwal_label}</span>
                        </div>
                        <div className="summary-row">
                            <span className="summary-row-label">Antrean</span>
                            <span className="summary-row-value">{reservation.nomor_antrean}</span>
                        </div>
                    </div>

                    <div className="card">
                        <h2 className="section-card-title">Riwayat sebelumnya</h2>
                        {previousRecords.length === 0 ? (
                            <p className="page-subtitle" style={{ marginTop: 0 }}>
                                Belum ada catatan tindakan sebelumnya.
                            </p>
                        ) : (
                            previousRecords.map((item) => (
                                <div key={item.id_treatment_record} className="history-item">
                                    <div style={{ fontSize: 12, color: 'var(--text-muted)', marginBottom: 4 }}>
                                        {item.tanggal_label} · {item.treatment}
                                    </div>
                                    <div style={{ fontSize: 13 }}>{item.catatan}</div>
                                </div>
                            ))
                        )}
                    </div>
                </aside>
            </div>
        </SidebarLayout>
    );
}
