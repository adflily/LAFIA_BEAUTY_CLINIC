import { Head, Link, useForm } from '@inertiajs/react';

export default function Register() {
    const { data, setData, post, processing, errors } = useForm({
        nama: '',
        email: '',
        no_telepon: '',
        password: '',
        tanggal_lahir: '',
        alamat: '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/register');
    };

    return (
        <>
            <Head title="Daftar Akun" />
            <div className="auth-shell">
                <section className="auth-brand-panel">
                    <div>
                        <div className="brand-wordmark">LAFIÀ</div>
                        <div className="brand-subtitle">BEAUTY CLINIC</div>
                    </div>

                    <div className="auth-hero-copy">
                        <h1 className="auth-hero-title">
                            Rawat kulitmu,
                            <br />
                            tanpa antre lama.
                        </h1>
                        <p className="auth-hero-desc">
                            Reservasi treatment, pantau nomor antrean, dan belanja skincare dalam satu tempat.
                        </p>
                    </div>

                    <p className="auth-privacy-note">
                        Gunakan data simulasi untuk keperluan pengujian sistem akademik.
                    </p>
                </section>

                <section className="auth-form-panel">
                    <div className="auth-card">
                        <h2 className="auth-title">Daftar Akun</h2>
                        <p className="auth-subtitle">Akun baru terdaftar sebagai Customer</p>

                        <form onSubmit={handleSubmit}>
                            <div className="form-group">
                                <label htmlFor="nama" className="form-label">
                                    Nama lengkap
                                </label>
                                <input
                                    id="nama"
                                    type="text"
                                    className="form-input"
                                    placeholder="Nadia Putri"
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
                                        placeholder="nadia@email.com"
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
                                        placeholder="0812 3456 7890"
                                        value={data.no_telepon}
                                        onChange={(e) => setData('no_telepon', e.target.value)}
                                        required
                                    />
                                    {errors.no_telepon && <div className="form-error">{errors.no_telepon}</div>}
                                </div>
                            </div>

                            <div className="form-row-2">
                                <div className="form-group">
                                    <label htmlFor="password" className="form-label">
                                        Kata sandi
                                    </label>
                                    <input
                                        id="password"
                                        type="password"
                                        className="form-input"
                                        placeholder="Minimal 8 karakter"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        required
                                    />
                                    {errors.password && <div className="form-error">{errors.password}</div>}
                                </div>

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
                            </div>

                            <div className="form-group">
                                <label htmlFor="alamat" className="form-label">
                                    Alamat lengkap
                                </label>
                                <textarea
                                    id="alamat"
                                    className="form-textarea"
                                    style={{ minHeight: 74 }}
                                    placeholder="Jl. Melati No. 8, Makassar"
                                    value={data.alamat}
                                    onChange={(e) => setData('alamat', e.target.value)}
                                    required
                                />
                                {errors.alamat && <div className="form-error">{errors.alamat}</div>}
                            </div>

                            <button type="submit" className="btn btn-primary btn-full" disabled={processing}>
                                {processing ? 'Mendaftarkan...' : 'Buat Akun'}
                            </button>
                        </form>

                        <div className="auth-footer-link">
                            <Link href="/login">Sudah punya akun? Masuk</Link>
                        </div>
                    </div>
                </section>
            </div>
        </>
    );
}
