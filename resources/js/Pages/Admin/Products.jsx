import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import StatusBadge from '../../Components/StatusBadge';
import SidebarLayout from '../../Layouts/SidebarLayout';
import { formatRupiah } from '../../utils/format';

export default function Products({ products }) {
    const [editing, setEditing] = useState(
        products.find((p) => p.keterangan === 'stok menipis') || products[0] || null,
    );

    const { data, setData, post, patch, processing, errors } = useForm({
        nama_produk: editing?.nama_produk || '',
        deskripsi: editing?.deskripsi || '',
        harga: editing ? String(Math.round(editing.harga)) : '',
        jumlah_stok: editing ? String(editing.jumlah_stok) : '0',
        stok_minimum: editing ? String(editing.stok_minimum) : '5',
    });

    const startCreate = () => {
        setEditing(null);
        setData({
            nama_produk: '',
            deskripsi: '',
            harga: '',
            jumlah_stok: '10',
            stok_minimum: '5',
        });
    };

    const startEdit = (p) => {
        setEditing(p);
        setData({
            nama_produk: p.nama_produk,
            deskripsi: p.deskripsi || '',
            harga: String(Math.round(p.harga)),
            jumlah_stok: String(p.jumlah_stok),
            stok_minimum: String(p.stok_minimum),
        });
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editing) {
            patch(`/admin/products/${editing.id_product}`);
        } else {
            post('/admin/products', {
                onSuccess: () => startCreate(),
            });
        }
    };

    return (
        <SidebarLayout>
            <Head title="Produk & Stok" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Produk &amp; Stok</h1>
                    <p className="page-subtitle">Katalog produk dan persediaan</p>
                </div>
                <button type="button" className="btn btn-primary" onClick={startCreate}>
                    + Tambah Produk
                </button>
            </div>

            <div className="split-workspace">
                <div className="card">
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Min.</th>
                                    <th>Keterangan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {products.map((p) => (
                                    <tr key={p.id_product}>
                                        <td style={{ fontWeight: 600 }}>{p.nama_produk}</td>
                                        <td style={{ fontWeight: 600 }}>{formatRupiah(p.harga)}</td>
                                        <td>{p.jumlah_stok}</td>
                                        <td>{p.stok_minimum}</td>
                                        <td>
                                            <StatusBadge status={p.keterangan} />
                                        </td>
                                        <td>
                                            <button
                                                type="button"
                                                className="btn-ghost-link"
                                                onClick={() => startEdit(p)}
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
                    <h2 className="section-card-title">{editing ? 'Ubah produk' : 'Tambah produk'}</h2>
                    <form onSubmit={handleSubmit}>
                        <div className="form-group">
                            <label htmlFor="nama_produk" className="form-label">
                                Nama produk
                            </label>
                            <input
                                id="nama_produk"
                                type="text"
                                className="form-input"
                                value={data.nama_produk}
                                onChange={(e) => setData('nama_produk', e.target.value)}
                                required
                            />
                            {errors.nama_produk && <div className="form-error">{errors.nama_produk}</div>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="deskripsi_produk" className="form-label">
                                Deskripsi
                            </label>
                            <textarea
                                id="deskripsi_produk"
                                className="form-textarea"
                                value={data.deskripsi}
                                onChange={(e) => setData('deskripsi', e.target.value)}
                            />
                            {errors.deskripsi && <div className="form-error">{errors.deskripsi}</div>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="harga_produk" className="form-label">
                                Harga (Rp)
                            </label>
                            <input
                                id="harga_produk"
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

                        <div className="form-row-2">
                            <div className="form-group">
                                <label htmlFor="jumlah_stok" className="form-label">
                                    Jumlah stok
                                </label>
                                <input
                                    id="jumlah_stok"
                                    type="number"
                                    min="0"
                                    className="form-input"
                                    value={data.jumlah_stok}
                                    onChange={(e) => setData('jumlah_stok', e.target.value)}
                                    required
                                />
                                {errors.jumlah_stok && <div className="form-error">{errors.jumlah_stok}</div>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="stok_minimum" className="form-label">
                                    Stok minimum
                                </label>
                                <input
                                    id="stok_minimum"
                                    type="number"
                                    min="0"
                                    className="form-input"
                                    value={data.stok_minimum}
                                    onChange={(e) => setData('stok_minimum', e.target.value)}
                                    required
                                />
                                {errors.stok_minimum && <div className="form-error">{errors.stok_minimum}</div>}
                            </div>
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
