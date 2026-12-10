import { Head, router, useForm } from '@inertiajs/react';
import CustomerLayout from '../../Layouts/CustomerLayout';

export default function Profile({ profile }) {
    const { data, setData, patch, processing, errors } = useForm({
        nama: profile.nama || '',
        email: profile.email || '',
        no_telepon: profile.no_telepon || '',
        tanggal_lahir: profile.tanggal_lahir || '',
        alamat: profile.alamat || '',
        password: '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        patch('/profile', {
            onSuccess: () => setData('password', ''),
        });
    };

    const handleLogout = () => {
        router.post('/logout');
    };

    return (
        <CustomerLayout>
            <Head title="Profil Saya" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Profil Saya</h1>
                    <p className="page-subtitle">Data akun dan data pelanggan</p>
                </div>
                <button type="button" className="btn btn-outline" onClick={handleLogout}>
                    Keluar
                </button>
            </div>

            <div className="card" style={{ maxWidth: 680 }}>
                <h2 className="section-card-title">Data diri</h2>
                <form onSubmit={handleSubmit}>
                    <div className="form-group">
                        <label htmlFor="nama" className="form-label">
                            Nama lengkap
                        </label>
                        <input
                            id="nama"
                            type="text"
                            className="form-input"
                            value={data.nama}
                            onChange={(e) => setData('nama', e.target.value)}
                            required
                        />
                        {errors.nama && <div className="form-error">{errors.nama}</div>}
                    </div>

                    <div className="form-row-2">
                        <div className="form-group">
                            <label htmlFor="email" className="form-label">
                                Email
                            </label>
                            <input
                                id="email"
                                type="email"
                                className="form-input"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                required
                            />
                            {errors.email && <div className="form-error">{errors.email}</div>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="no_telepon" className="form-label">
                                No. telepon / WhatsApp
                            </label>
                            <input
                                id="no_telepon"
                                type="text"
                                className="form-input"
                                value={data.no_telepon}
                                onChange={(e) => setData('no_telepon', e.target.value)}
                                required
                            />
                            {errors.no_telepon && <div className="form-error">{errors.no_telepon}</div>}
                        </div>
                    </div>

                    <div className="form-row-2">
                        <div className="form-group">
                            <label htmlFor="tanggal_lahir" className="form-label">
                                Tanggal lahir
                            </label>
                            <input
                                id="tanggal_lahir"
                                type="date"
                                className="form-input"
                                value={data.tanggal_lahir}
                                onChange={(e) => setData('tanggal_lahir', e.target.value)}
                                required
                            />
                            {errors.tanggal_lahir && <div className="form-error">{errors.tanggal_lahir}</div>}
                        </div>

                        <div className="form-group">
                            <label htmlFor="password" className="form-label">
                                Kata sandi baru (opsional)
                            </label>
                            <input
                                id="password"
                                type="password"
                                className="form-input"
                                placeholder="Kosongkan jika tidak diubah"
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                            />
                            {errors.password && <div className="form-error">{errors.password}</div>}
                        </div>
                    </div>

                    <div className="form-group">
                        <label htmlFor="alamat" className="form-label">
                            Alamat lengkap
                        </label>
                        <textarea
                            id="alamat"
                            className="form-textarea"
                            style={{ minHeight: 80 }}
                            value={data.alamat}
                            onChange={(e) => setData('alamat', e.target.value)}
                            required
                        />
                        {errors.alamat && <div className="form-error">{errors.alamat}</div>}
                    </div>

                    <div style={{ display: 'flex', gap: 12, flexWrap: 'wrap' }}>
                        <button type="submit" className="btn btn-primary" disabled={processing}>
                            {processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                        </button>
                    </div>
                </form>
            </div>
        </CustomerLayout>
    );
}
