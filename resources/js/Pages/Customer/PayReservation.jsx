import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import CustomerLayout from '../../Layouts/CustomerLayout';
import { formatRupiah } from '../../utils/format';

const PAYMENT_METHODS = [
    { value: 'QRIS', title: 'QRIS', desc: 'Pindai kode QR' },
    { value: 'Transfer bank', title: 'Transfer bank', desc: 'Transfer ke rekening klinik' },
    { value: 'Kartu debit', title: 'Kartu debit', desc: 'Bayar dengan kartu debit' },
    { value: 'Tunai', title: 'Tunai', desc: 'Bayar di kasir klinik' },
];

export default function PayReservation({ reservation }) {
    const { data, setData, post, processing } = useForm({
        metode_pembayaran: reservation.payment_method || 'QRIS',
    });

    const handlePay = (e) => {
        e.preventDefault();
        post(`/reservations/${reservation.id_reservation}/pay`);
    };

    return (
        <CustomerLayout>
            <Head title={`Pembayaran Reservasi #${reservation.id_reservation}`} />
            <div className="page-header" style={{ marginBottom: 20 }}>
                <div>
                    <Link href="/reservations" className="breadcrumb-link">
                        <ArrowLeft size={15} />
                        Reservasi Saya
                    </Link>
                    <h1 className="page-title">Pembayaran Reservasi #{reservation.id_reservation}</h1>
                    <p className="page-subtitle">Status saat ini: {reservation.status.replace('_', ' ')}</p>
                </div>
            </div>

            <form onSubmit={handlePay} className="split-checkout">
                <div className="card">
                    <h2 className="section-card-title">Metode pembayaran</h2>
                    {PAYMENT_METHODS.map((m) => {
                        const selected = data.metode_pembayaran === m.value;
                        return (
                            <label
                                key={m.value}
                                className={`payment-option ${selected ? 'selected' : ''}`}
                            >
                                <div>
                                    <div style={{ fontWeight: 600, fontSize: 15 }}>{m.title}</div>
                                    <div style={{ fontSize: 13, color: 'var(--text-muted)', marginTop: 2 }}>
                                        {m.desc}
                                    </div>
                                </div>
                                <input
                                    type="radio"
                                    name="metode_pembayaran"
                                    value={m.value}
                                    checked={selected}
                                    onChange={() => setData('metode_pembayaran', m.value)}
                                />
                            </label>
                        );
                    })}
                </div>

                <aside className="card">
                    <h2 className="section-card-title">Rincian</h2>
                    <div className="summary-row">
                        <span className="summary-row-label">Treatment</span>
                        <span className="summary-row-value">{reservation.treatment}</span>
                    </div>
                    <div className="summary-row">
                        <span className="summary-row-label">Jadwal</span>
                        <span className="summary-row-value">{reservation.jadwal_label}</span>
                    </div>
                    <div className="summary-row">
                        <span className="summary-row-label">{reservation.tenaga_peran}</span>
                        <span className="summary-row-value">{reservation.tenaga_nama}</span>
                    </div>

                    <hr className="summary-divider" />

                    <div className="summary-row" style={{ alignItems: 'baseline', marginBottom: 18 }}>
                        <span className="summary-row-label" style={{ fontSize: 14 }}>
                            Jumlah bayar
                        </span>
                        <span className="price-text" style={{ fontSize: 22 }}>
                            {formatRupiah(reservation.total_biaya)}
                        </span>
                    </div>

                    <button type="submit" className="btn btn-primary btn-full" style={{ marginBottom: 10 }} disabled={processing}>
                        {processing ? 'Memproses...' : 'Bayar Sekarang'}
                    </button>
                    <Link href="/reservations" className="btn btn-outline btn-full">
                        Kembali
                    </Link>
                </aside>
            </form>
        </CustomerLayout>
    );
}
