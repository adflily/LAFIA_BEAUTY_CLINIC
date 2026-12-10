import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import CustomerLayout from '../../Layouts/CustomerLayout';
import { formatRupiah, initialLetter } from '../../utils/format';

export default function Treatments({ treatments, filters }) {
    const { auth } = usePage().props;
    const [search, setSearch] = useState(filters?.search || '');
    const firstName = (auth?.user?.nama || 'Pelanggan').split(' ')[0];

    const handleSearch = (e) => {
        e.preventDefault();
        router.get('/treatments', search ? { search } : {}, { preserveState: true, replace: true });
    };

    return (
        <CustomerLayout>
            <Head title="Pilih Treatment" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Pilih Treatment</h1>
                    <p className="page-subtitle">Halo {firstName}, mau perawatan apa hari ini?</p>
                </div>

                <form onSubmit={handleSearch} style={{ minWidth: 280, width: 'min(100%, 380px)' }}>
                    <label htmlFor="search-treatment" className="form-label" style={{ display: 'block', marginBottom: 6 }}>
                        Cari treatment
                    </label>
                    <div style={{ display: 'flex', gap: 8 }}>
                        <input
                            id="search-treatment"
                            type="search"
                            className="form-input"
                            placeholder="Nama treatment…"
                            value={search}
                            onChange={(e) => {
                                const val = e.target.value;
                                setSearch(val);
                                router.get('/treatments', val ? { search: val } : {}, { preserveState: true, replace: true });
                            }}
                        />
                    </div>
                </form>
            </div>

            {treatments.length === 0 ? (
                <div className="card">
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Tidak ada layanan treatment yang cocok dengan pencarian Anda.
                    </p>
                </div>
            ) : (
                <div className="catalog-grid">
                    {treatments.map((treatment) => (
                        <article key={treatment.id_treatment} className="catalog-card">
                            <div className="catalog-thumb" aria-hidden="true">
                                {initialLetter(treatment.nama_treatment)}
                            </div>
                            <div className="catalog-body">
                                <h2 className="catalog-title">{treatment.nama_treatment}</h2>
                                <p className="catalog-desc">{treatment.deskripsi || 'Perawatan klinik kecantikan resmi LAFIÀ.'}</p>
                                <div className="catalog-footer">
                                    <span className="price-text">{formatRupiah(treatment.harga)}</span>
                                    <Link
                                        href={`/treatments/${treatment.id_treatment}/schedules`}
                                        className="btn btn-primary"
                                    >
                                        Reservasi
                                    </Link>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            )}
        </CustomerLayout>
    );
}
