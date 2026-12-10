import { Head, Link, useForm } from '@inertiajs/react';

export default function Login() {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <>
            <Head title="Masuk" />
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
                        Data kesehatan &amp; rekam pelayanan dilindungi dengan pengendalian akses berbasis peran.
                    </p>
                </section>

                <section className="auth-form-panel">
                    <div className="auth-card">
                        <h2 className="auth-title">Masuk</h2>
                        <p className="auth-subtitle">Gunakan akun LAFIÀ kamu</p>

                        <form onSubmit={handleSubmit}>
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
                                    autoFocus
                                />
                                {errors.email && <div className="form-error">{errors.email}</div>}
                            </div>

                            <div className="form-group">
                                <label htmlFor="password" className="form-label">
                                    Kata sandi
                                </label>
                                <input
                                    id="password"
                                    type="password"
                                    className="form-input"
                                    placeholder="••••••••••"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    required
                                />
                                {errors.password && <div className="form-error">{errors.password}</div>}
                            </div>

                            <button type="submit" className="btn btn-primary btn-full" disabled={processing}>
                                {processing ? 'Memproses...' : 'Masuk'}
                            </button>
                        </form>

                        <div className="auth-footer-link">
                            <Link href="/register">Belum punya akun? Daftar</Link>
                        </div>
                        <p className="auth-helper-note">Halaman tujuan mengikuti peran akun</p>
                    </div>
                </section>
            </div>
        </>
    );
}
