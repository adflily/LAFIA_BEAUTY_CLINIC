import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import StatusBadge from '../../Components/StatusBadge';
import SidebarLayout from '../../Layouts/SidebarLayout';

export default function Schedules({ schedules, doctors, therapists }) {
    const [editingSchedule, setEditingSchedule] = useState(null);

    const { data, setData, post, processing, errors, reset } = useForm({
        jenis_tenaga: 'Dokter',
        tenaga_id: doctors[0]?.id || '',
        tanggal: new Date().toISOString().slice(0, 10),
        jam_mulai: '09:00',
        jam_selesai: '10:00',
    });

    const [editStatus, setEditStatus] = useState('tersedia');

    const handleRoleTypeChange = (nextType) => {
        const list = nextType === 'Dokter' ? doctors : therapists;
        setData({
            ...data,
            jenis_tenaga: nextType,
            tenaga_id: list[0]?.id || '',
        });
    };

    const handleCreate = (e) => {
        e.preventDefault();
        post('/admin/schedules', {
            onSuccess: () => {
                reset('jam_mulai', 'jam_selesai');
            },
        });
    };

    const handleUpdateStatus = (e) => {
        e.preventDefault();
        if (!editingSchedule) return;
        router.patch(
            `/admin/schedules/${editingSchedule.id_schedule}`,
            { status: editStatus },
            {
                onSuccess: () => setEditingSchedule(null),
            },
        );
    };

    const practitioners = data.jenis_tenaga === 'Dokter' ? doctors : therapists;

    return (
        <SidebarLayout>
            <Head title="Jadwal Praktik" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Jadwal Praktik</h1>
                    <p className="page-subtitle">Satu baris = satu slot layanan</p>
                </div>
            </div>

            <div className="split-workspace">
                <div className="card">
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jam</th>
                                    <th>Tenaga Klinik</th>
                                    <th>Peran</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {schedules.map((s) => (
                                    <tr key={s.id_schedule}>
                                        <td>{s.tanggal_label}</td>
                                        <td>
                                            {s.jam_mulai}–{s.jam_selesai}
                                        </td>
                                        <td style={{ fontWeight: 600 }}>{s.tenaga_nama}</td>
                                        <td>{s.peran}</td>
                                        <td>
                                            <StatusBadge status={s.status} />
                                        </td>
                                        <td>
                                            <button
                                                type="button"
                                                className="btn-ghost-link"
                                                onClick={() => {
                                                    setEditingSchedule(s);
                                                    setEditStatus(s.status);
                                                }}
                                            >
                                                Ubah
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside className="card">
                    {editingSchedule ? (
                        <form onSubmit={handleUpdateStatus}>
                            <h2 className="section-card-title">Ubah status slot</h2>
                            <div className="summary-row">
                                <span className="summary-row-label">Tenaga klinik</span>
                                <span className="summary-row-value">{editingSchedule.tenaga_nama}</span>
                            </div>
                            <div className="summary-row">
                                <span className="summary-row-label">Waktu</span>
                                <span className="summary-row-value">
                                    {editingSchedule.tanggal_label} · {editingSchedule.jam_mulai}–{editingSchedule.jam_selesai}
                                </span>
                            </div>
                            <hr className="summary-divider" />
                            <div className="form-group">
                                <label htmlFor="edit_schedule_status" className="form-label">
                                    Status slot
                                </label>
                                <select
                                    id="edit_schedule_status"
                                    className="form-select"
                                    value={editStatus}
                                    onChange={(e) => setEditStatus(e.target.value)}
                                >
                                    <option value="tersedia">tersedia</option>
                                    <option value="penuh">penuh</option>
                                    <option value="tidak_aktif">tidak_aktif</option>
                                </select>
                                {errors.status && <div className="form-error">{errors.status}</div>}
                            </div>
                            <div style={{ display: 'flex', gap: 10 }}>
                                <button type="submit" className="btn btn-primary" style={{ flex: 1 }}>
                                    Simpan Status
                                </button>
                                <button
                                    type="button"
                                    className="btn btn-outline"
                                    onClick={() => setEditingSchedule(null)}
                                >
                                    Batal
                                </button>
                            </div>
                        </form>
                    ) : (
                        <form onSubmit={handleCreate}>
                            <h2 className="section-card-title">Tambah slot</h2>
                            <div className="form-group">
                                <label htmlFor="jenis_tenaga" className="form-label">
                                    Jenis tenaga (pilih salah satu)
                                </label>
                                <select
                                    id="jenis_tenaga"
                                    className="form-select"
                                    value={data.jenis_tenaga}
                                    onChange={(e) => handleRoleTypeChange(e.target.value)}
                                >
                                    <option value="Dokter">Dokter</option>
                                    <option value="Terapis">Terapis</option>
                                </select>
                            </div>

                            <div className="form-group">
                                <label htmlFor="tenaga_id" className="form-label">
                                    Nama
                                </label>
                                <select
                                    id="tenaga_id"
                                    className="form-select"
                                    value={data.tenaga_id}
                                    onChange={(e) => setData('tenaga_id', e.target.value)}
                                    required
                                >
                                    {practitioners.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.nama} ({p.detail})
                                        </option>
                                    ))}
                                </select>
                                {errors.tenaga_id && <div className="form-error">{errors.tenaga_id}</div>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="tanggal_slot" className="form-label">
                                    Tanggal
                                </label>
                                <input
                                    id="tanggal_slot"
                                    type="date"
                                    className="form-input"
                                    value={data.tanggal}
                                    onChange={(e) => setData('tanggal', e.target.value)}
                                    required
                                />
                                {errors.tanggal && <div className="form-error">{errors.tanggal}</div>}
                            </div>

                            <div className="form-row-2">
                                <div className="form-group">
                                    <label htmlFor="jam_mulai" className="form-label">
                                        Jam mulai
                                    </label>
                                    <input
                                        id="jam_mulai"
                                        type="time"
                                        className="form-input"
                                        value={data.jam_mulai}
                                        onChange={(e) => setData('jam_mulai', e.target.value)}
                                        required
                                    />
                                    {errors.jam_mulai && <div className="form-error">{errors.jam_mulai}</div>}
                                </div>

                                <div className="form-group">
                                    <label htmlFor="jam_selesai" className="form-label">
                                        Jam selesai
                                    </label>
                                    <input
                                        id="jam_selesai"
                                        type="time"
                                        className="form-input"
                                        value={data.jam_selesai}
                                        onChange={(e) => setData('jam_selesai', e.target.value)}
                                        required
                                    />
                                    {errors.jam_selesai && <div className="form-error">{errors.jam_selesai}</div>}
                                </div>
                            </div>

                            <button type="submit" className="btn btn-primary btn-full" disabled={processing}>
                                {processing ? 'Menyimpan...' : 'Simpan Jadwal'}
                            </button>
                        </form>
                    )}
                </aside>
            </div>
        </SidebarLayout>
    );
}
