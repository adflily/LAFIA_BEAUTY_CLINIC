import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import SidebarLayout from '../../Layouts/SidebarLayout';
import { formatRupiah } from '../../utils/format';

export default function Treatments({ treatments }) {
    const [editing, setEditing] = useState(treatments[0] || null);
    const { data, setData, post, patch, processing, errors } = useForm({
        nama_treatment: treatments[0]?.nama_treatment || '',
        deskripsi: treatments[0]?.deskripsi || '',
        harga: treatments[0]?.harga ?? '',
    });

    const startCreate = () => {
        setEditing(null);
        setData({ nama_treatment: '', deskripsi: '', harga: '' });
    };

    const startEdit = (t) => {
        setEditing(t);
        setData({
            nama_treatment: t.nama_treatment,
            deskripsi: t.deskripsi || '',
            harga: String(Math.round(t.harga)),
        });
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editing) {
            patch(`/admin/treatments/${editing.id_treatment}`);
        } else {
            post('/admin/treatments', {
                onSuccess: () => startCreate(),
            });
        }
    };

    const handleDelete = (t) => {
        if (!window.confirm(`Hapus layanan treatment "${t.nama_treatment}"?`)) return;
        router.delete(`/admin/treatments/${t.id_treatment}`, {
            onSuccess: () => {
                if (editing?.id_treatment === t.id_treatment) {
                    startCreate();
                }
            },
        });
    };

    return (
        <SidebarLayout>
            <Head title="Layanan Treatment" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Layanan Treatment</h1>
                    <p className="page-subtitle">Nama, deskripsi, dan harga layanan</p>
                </div>
                <button type="button" className="btn btn-primary" onClick={startCreate}>
                    + Tambah Treatment
                </button>
            </div>

            <div className="split-workspace">
                <div className="card">
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>Nama Treatment</th>
                                    <th>Harga</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {treatments.map((t) => (
                                    <tr key={t.id_treatment}>
                                        <td>
                                            <div style={{ fontWeight: 600 }}>{t.nama_treatment}</div>
                                            {t.deskripsi && (
                                                <div style={{ fontSize: 12, color: 'var(--text-muted)', marginTop: 2 }}>
                                                    {t.deskripsi}
                                                </div>
                                            )}
                                        </td>
                                        <td style={{ fontWeight: 600 }}>{formatRupiah(t.harga)}</td>
                                        <td>
                                            <div className="table-actions">
                                                <button
                                                    type="button"
                                                    className="btn-ghost-link"
                                                    onClick={() => startEdit(t)}
                                                >
                                                    Ubah
                                                </button>
                                                <button
                                                    type="button"
                                                    className="btn-ghost-danger"
                                                    onClick={() => handleDelete(t)}
                                                >
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside className="card">
                    <h2 className="section-card-title">{editing ? 'Ubah treatment' : 'Tambah treatment'}</h2>
                    <form onSubmit={handleSubmit}>
                        <div className="form-group">
                            <label htmlFor="nama_treatment" className="form-label">
                                Nama treatment
                            </label>
                            <input
                                id="nama_treatment"
                                type="text"
                                className="form-input"
                                value={data.nama_treatment}
                                onChange={(e) => setData('nama_treatment', e.target.value)}
                                required
                            />
                            {errors.nama_treatment && <div className="form-error">{errors.nama_treatment}</div>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="deskripsi_treatment" className="form-label">
                                Deskripsi
                            </label>
                            <textarea
                                id="deskripsi_treatment"
                                className="form-textarea"
                                value={data.deskripsi}
                                onChange={(e) => setData('deskripsi', e.target.value)}
                            />
                            {errors.deskripsi && <div className="form-error">{errors.deskripsi}</div>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="harga_treatment" className="form-label">
                                Harga (Rp)
                            </label>
                            <input
                                id="harga_treatment"
                                type="number"
                                min="0"
                                step="1000"
                                className="form-input"
                                value={data.harga}
                                onChange={(e) => setData('harga', e.target.value)}
                                required
                            />
                            {errors.harga && <div className="form-error">{errors.harga}</div>}
                        </div>

                        <button type="submit" className="btn btn-primary btn-full" disabled={processing}>
                            {processing ? 'Menyimpan...' : 'Simpan'}
                        </button>
                    </form>
                </aside>
            </div>
        </SidebarLayout>
    );
}
