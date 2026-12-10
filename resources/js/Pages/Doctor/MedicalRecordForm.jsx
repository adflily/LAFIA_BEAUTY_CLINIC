import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import SidebarLayout from '../../Layouts/SidebarLayout';

export default function MedicalRecordForm({ reservation, record, previousRecords }) {
    const { data, setData, post, processing, errors } = useForm({
        tanggal_pemeriksaan: record.tanggal_pemeriksaan,
        keluhan: record.keluhan || '',
        diagnosis: record.diagnosis || '',
        catatan: record.catatan || '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(`/dokter/rekam-medis/${reservation.id_reservation}`);
    };

    return (
        <SidebarLayout>
            <Head title={`Rekam Medis — ${reservation.pasien}`} />
            <div className="page-header" style={{ marginBottom: 20 }}>
                <div>
                    <Link href="/dokter/jadwal" className="breadcrumb-link">
                        <ArrowLeft size={15} />
                        Jadwal Saya
                    </Link>
                    <h1 className="page-title">Rekam Medis</h1>
                    <p className="page-subtitle">
                        {reservation.pasien} · Reservasi #{reservation.id_reservation}
                    </p>
                </div>
            </div>

            <div className="split-workspace">
                <form onSubmit={handleSubmit} className="card">
                    <h2 className="section-card-title">Catatan baru</h2>

                    <div className="form-group">
                        <label htmlFor="tanggal_pemeriksaan" className="form-label">
                            Tanggal pemeriksaan
                        </label>
                        <input
                            id="tanggal_pemeriksaan"
                            type="datetime-local"
                            className="form-input"
                            value={data.tanggal_pemeriksaan}
                            onChange={(e) => setData('tanggal_pemeriksaan', e.target.value)}
                            required
                        />
                        {errors.tanggal_pemeriksaan && <div className="form-error">{errors.tanggal_pemeriksaan}</div>}
                    </div>

                    <div className="form-group">
                        <label htmlFor="keluhan" className="form-label">
                            Keluhan
                        </label>
                        <textarea
                            id="keluhan"
                            className="form-textarea"
                            placeholder="Jerawat meradang di area pipi sejak dua minggu."
                            value={data.keluhan}
                            onChange={(e) => setData('keluhan', e.target.value)}
                            required
                        />
                        {errors.keluhan && <div className="form-error">{errors.keluhan}</div>}
                    </div>

                    <div className="form-group">
                        <label htmlFor="diagnosis" className="form-label">
                            Diagnosis
                        </label>
                        <textarea
                            id="diagnosis"
                            className="form-textarea"
                            placeholder="Acne vulgaris derajat sedang."
                            value={data.diagnosis}
                            onChange={(e) => setData('diagnosis', e.target.value)}
                            required
                        />
                        {errors.diagnosis && <div className="form-error">{errors.diagnosis}</div>}
                    </div>

                    <div className="form-group">
                        <label htmlFor="catatan" className="form-label">
                            Catatan (opsional)
                        </label>
                        <textarea
                            id="catatan"
                            className="form-textarea"
                            placeholder="Hindari memencet jerawat. Kontrol ulang dua minggu lagi."
                            value={data.catatan}
                            onChange={(e) => setData('catatan', e.target.value)}
                        />
                        {errors.catatan && <div className="form-error">{errors.catatan}</div>}
                    </div>

                    <div style={{ display: 'flex', gap: 12, flexWrap: 'wrap' }}>
                        <button type="submit" className="btn btn-primary" disabled={processing}>
                            {processing ? 'Menyimpan...' : 'Simpan Rekam Medis'}
                        </button>
                        <Link href="/dokter/jadwal" className="btn btn-outline">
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
                                Belum ada riwayat rekam medis sebelumnya.
                            </p>
                        ) : (
                            previousRecords.map((item) => (
                                <div key={item.id_record} className="history-item">
                                    <div style={{ fontSize: 12, color: 'var(--text-muted)', marginBottom: 4 }}>
                                        {item.tanggal_label}
                                    </div>
                                    <div style={{ fontWeight: 600, fontSize: 13 }}>{item.diagnosis}</div>
                                    {item.catatan && (
                                        <div style={{ fontSize: 12, color: 'var(--text-muted)', marginTop: 2 }}>
                                            {item.catatan}
                                        </div>
                                    )}
                                </div>
                            ))
                        )}
                    </div>
                </aside>
            </div>
        </SidebarLayout>
    );
}
