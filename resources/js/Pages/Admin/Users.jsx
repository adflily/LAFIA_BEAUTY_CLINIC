import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import StatusBadge from '../../Components/StatusBadge';
import SidebarLayout from '../../Layouts/SidebarLayout';

export default function Users({ users, roles, filters, canManageAllRoles }) {
    const [search, setSearch] = useState(filters?.search || '');
    const [roleFilter, setRoleFilter] = useState(filters?.role || '');
    const [editingUser, setEditingUser] = useState(null);
    const [showPanel, setShowPanel] = useState(false);

    const defaultRoleId = roles[0]?.id_role || '';

    const { data, setData, post, patch, processing, errors, reset } = useForm({
        id_role: defaultRoleId,
        nama: '',
        email: '',
        no_telepon: '',
        password: '',
        spesialisasi: '',
        keahlian: '',
        alamat: '',
        tanggal_lahir: '',
    });

    const selectedRoleName = roles.find((r) => String(r.id_role) === String(data.id_role))?.nama_role || '';

    const applyFilter = (nextSearch, nextRole) => {
        const params = {};
        if (nextSearch) params.search = nextSearch;
        if (nextRole) params.role = nextRole;
        router.get('/admin/users', params, { preserveState: true, replace: true });
    };

    const openCreate = () => {
        setEditingUser(null);
        reset();
        setData({
            id_role: defaultRoleId,
            nama: '',
            email: '',
            no_telepon: '',
            password: '',
            spesialisasi: '',
            keahlian: '',
            alamat: '',
            tanggal_lahir: '',
        });
        setShowPanel(true);
    };

    const openEdit = (u) => {
        setEditingUser(u);
        setData({
            id_role: u.id_role,
            nama: u.nama,
            email: u.email,
            no_telepon: u.no_telepon,
            password: '',
            spesialisasi: u.spesialisasi || '',
            keahlian: u.keahlian || '',
            alamat: u.alamat || '',
            tanggal_lahir: u.tanggal_lahir || '',
        });
        setShowPanel(true);
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (editingUser) {
            patch(`/admin/users/${editingUser.id_user}`, {
                onSuccess: () => {
                    setShowPanel(false);
                    setEditingUser(null);
                },
            });
        } else {
            post('/admin/users', {
                onSuccess: () => {
                    setShowPanel(false);
                    reset();
                },
            });
        }
    };

    return (
        <SidebarLayout>
            <Head title={canManageAllRoles ? 'Pengguna' : 'Data Pelanggan'} />
            <div className="page-header">
                <div>
                    <h1 className="page-title">{canManageAllRoles ? 'Pengguna' : 'Data Pelanggan'}</h1>
                    <p className="page-subtitle">
                        {canManageAllRoles ? 'Akun dan peran pengguna' : 'Kelola data pasien / pelanggan klinik'}
                    </p>
                </div>
                <button type="button" className="btn btn-primary" onClick={openCreate}>
                    + {canManageAllRoles ? 'Tambah Pengguna' : 'Tambah Pelanggan'}
                </button>
            </div>

            <div className={showPanel ? 'split-workspace' : ''}>
                <div className="card">
                    <div className="filter-bar" style={{ marginBottom: 20 }}>
                        <div style={{ flex: 1, minWidth: 220 }}>
                            <label htmlFor="cari-pengguna" className="form-label" style={{ display: 'block', marginBottom: 6 }}>
                                Cari pengguna
                            </label>
                            <input
                                id="cari-pengguna"
                                type="search"
                                className="form-input"
                                placeholder="Nama atau email…"
                                value={search}
                                onChange={(e) => {
                                    const val = e.target.value;
                                    setSearch(val);
                                    applyFilter(val, roleFilter);
                                }}
                            />
                        </div>

                        {canManageAllRoles && (
                            <div style={{ minWidth: 190 }}>
                                <label htmlFor="filter-peran" className="form-label" style={{ display: 'block', marginBottom: 6 }}>
                                    Peran
                                </label>
                                <select
                                    id="filter-peran"
                                    className="form-select"
                                    value={roleFilter}
                                    onChange={(e) => {
                                        const val = e.target.value;
                                        setRoleFilter(val);
                                        applyFilter(search, val);
                                    }}
                                >
                                    <option value="">Semua peran</option>
                                    {roles.map((r) => (
                                        <option key={r.id_role} value={r.nama_role}>
                                            {r.nama_role}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}
                    </div>

                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Email</th>
                                    <th>No. Telepon</th>
                                    <th>Peran</th>
                                    <th>Spesialisasi / Keahlian</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {users.map((u) => (
                                    <tr key={u.id_user}>
                                        <td style={{ fontWeight: 600 }}>{u.nama}</td>
                                        <td>{u.email}</td>
                                        <td>{u.no_telepon}</td>
                                        <td>
                                            <StatusBadge status={u.nama_role} />
                                        </td>
                                        <td>{u.detail}</td>
                                        <td>
                                            <button
                                                type="button"
                                                className="btn-ghost-link"
                                                onClick={() => openEdit(u)}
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

                {showPanel && (
                    <aside className="card">
                        <h2 className="section-card-title">
                            {editingUser ? `Ubah ${editingUser.nama}` : 'Tambah pengguna baru'}
                        </h2>
                        <form onSubmit={handleSubmit}>
                            <div className="form-group">
                                <label htmlFor="user_role" className="form-label">
                                    Peran
                                </label>
                                <select
                                    id="user_role"
                                    className="form-select"
                                    value={data.id_role}
                                    disabled={editingUser !== null}
                                    onChange={(e) => setData('id_role', e.target.value)}
                                >
                                    {roles.map((r) => (
                                        <option key={r.id_role} value={r.id_role}>
                                            {r.nama_role}
                                        </option>
                                    ))}
                                </select>
                                {errors.id_role && <div className="form-error">{errors.id_role}</div>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="user_nama" className="form-label">
                                    Nama lengkap
                                </label>
                                <input
                                    id="user_nama"
                                    type="text"
                                    className="form-input"
                                    value={data.nama}
                                    onChange={(e) => setData('nama', e.target.value)}
                                    required
                                />
                                {errors.nama && <div className="form-error">{errors.nama}</div>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="user_email" className="form-label">
                                    Email
                                </label>
                                <input
                                    id="user_email"
                                    type="email"
                                    className="form-input"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    required
                                />
                                {errors.email && <div className="form-error">{errors.email}</div>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="user_phone" className="form-label">
                                    No. telepon
                                </label>
                                <input
                                    id="user_phone"
                                    type="text"
                                    className="form-input"
                                    value={data.no_telepon}
                                    onChange={(e) => setData('no_telepon', e.target.value)}
                                    required
                                />
                                {errors.no_telepon && <div className="form-error">{errors.no_telepon}</div>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="user_password" className="form-label">
                                    {editingUser ? 'Kata sandi baru (opsional)' : 'Kata sandi'}
                                </label>
                                <input
                                    id="user_password"
                                    type="password"
                                    className="form-input"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required={!editingUser}
                                />
                                {errors.password && <div className="form-error">{errors.password}</div>}
                            </div>

                            {selectedRoleName === 'Dokter' && (
                                <div className="form-group">
                                    <label htmlFor="user_spesialisasi" className="form-label">
                                        Spesialisasi
                                    </label>
                                    <input
                                        id="user_spesialisasi"
                                        type="text"
                                        className="form-input"
                                        placeholder="Aesthetic Medicine"
                                        value={data.spesialisasi}
                                        onChange={(e) => setData('spesialisasi', e.target.value)}
                                        required
                                    />
                                    {errors.spesialisasi && <div className="form-error">{errors.spesialisasi}</div>}
                                </div>
                            )}

                            {selectedRoleName === 'Terapis' && (
                                <div className="form-group">
                                    <label htmlFor="user_keahlian" className="form-label">
                                        Keahlian
                                    </label>
                                    <input
                                        id="user_keahlian"
                                        type="text"
                                        className="form-input"
                                        placeholder="Facial Treatment, Body Spa"
                                        value={data.keahlian}
                                        onChange={(e) => setData('keahlian', e.target.value)}
                                        required
                                    />
                                    {errors.keahlian && <div className="form-error">{errors.keahlian}</div>}
                                </div>
                            )}

                            {selectedRoleName === 'Pelanggan' && (
                                <>
                                    <div className="form-group">
                                        <label htmlFor="user_dob" className="form-label">
                                            Tanggal lahir
                                        </label>
                                        <input
                                            id="user_dob"
                                            type="date"
                                            className="form-input"
                                            value={data.tanggal_lahir}
                                            onChange={(e) => setData('tanggal_lahir', e.target.value)}
                                            required
                                        />
                                        {errors.tanggal_lahir && (
                                            <div className="form-error">{errors.tanggal_lahir}</div>
                                        )}
                                    </div>
                                    <div className="form-group">
                                        <label htmlFor="user_alamat" className="form-label">
                                            Alamat
                                        </label>
                                        <textarea
                                            id="user_alamat"
                                            className="form-textarea"
                                            style={{ minHeight: 72 }}
                                            value={data.alamat}
                                            onChange={(e) => setData('alamat', e.target.value)}
                                            required
                                        />
                                        {errors.alamat && <div className="form-error">{errors.alamat}</div>}
                                    </div>
                                </>
                            )}

                            <div style={{ display: 'flex', gap: 10 }}>
                                <button type="submit" className="btn btn-primary" style={{ flex: 1 }} disabled={processing}>
                                    {processing ? 'Menyimpan...' : 'Simpan'}
                                </button>
                                <button type="button" className="btn btn-outline" onClick={() => setShowPanel(false)}>
                                    Batal
                                </button>
                            </div>
                        </form>
                    </aside>
                )}
            </div>
        </SidebarLayout>
    );
}
