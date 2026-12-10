import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import CustomerLayout from '../../Layouts/CustomerLayout';
import { formatRupiah } from '../../utils/format';

const PAYMENT_METHODS = [
    { value: 'QRIS', title: 'QRIS', desc: 'Pindai kode QR (verifikasi sandbox instan)' },
    { value: 'Transfer bank', title: 'Transfer bank', desc: 'Virtual Account bank (verifikasi sandbox)' },
    { value: 'Kartu debit', title: 'Kartu debit', desc: 'Bayar dengan kartu debit (verifikasi sandbox)' },
    { value: 'Tunai', title: 'Tunai', desc: 'Bayar di kasir klinik (verifikasi petugas)' },
];

export default function PayOrder({ order }) {
    const { data, setData, post, processing } = useForm({
        metode_pembayaran: 'QRIS',
        sandbox_outcome: 'success',
    });

    const handlePay = (e) => {
        e.preventDefault();
        post(`/orders/${order.id_order}/pay`);
    };

    return (
        <CustomerLayout>
            <Head title={`Pembayaran Pesanan #${order.id_order}`} />
            <div className="page-header" style={{ marginBottom: 20 }}>
                <div>
                    <Link href="/orders" className="breadcrumb-link">
                        <ArrowLeft size={15} />
                        Pesanan Saya
                    </Link>
                    <h1 className="page-title">Pembayaran Pesanan #{order.id_order}</h1>
                    <p className="page-subtitle">Status saat ini: {order.status_order.replace('_', ' ')}</p>
                </div>
            </div>

            <form onSubmit={handlePay} className="split-checkout">
                <div className="card">
                    <h2 className="section-card-title">Metode pembayaran</h2>
                    {PAYMENT_METHODS.map((m) => {
                        const selected = data.metode_pembayaran === m.value;
                        return (
                            <label key={m.value} className={`payment-option ${selected ? 'selected' : ''}`}>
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

                    {data.metode_pembayaran !== 'Tunai' && (
                        <div
                            style={{
                                marginTop: 16,
                                padding: 14,
                                borderRadius: 8,
                                backgroundColor: 'var(--bg-cream)',
                                border: '1px solid var(--border)',
                            }}
                        >
                            <div style={{ fontSize: 12, fontWeight: 600, color: 'var(--text-muted)', marginBottom: 8 }}>
                                Mode Sandbox Payment Gateway (Simulasi Verifikasi Backend)
                            </div>
                            <div style={{ display: 'flex', gap: 16, flexWrap: 'wrap' }}>
                                <label style={{ display: 'inline-flex', alignItems: 'center', gap: 6, fontSize: 13 }}>
                                    <input
                                        type="radio"
                                        name="sandbox_outcome"
                                        value="success"
                                        checked={data.sandbox_outcome === 'success'}
                                        onChange={() => setData('sandbox_outcome', 'success')}
                                    />
                                    Simulasikan Pembayaran Berhasil
                                </label>
                                <label style={{ display: 'inline-flex', alignItems: 'center', gap: 6, fontSize: 13 }}>
                                    <input
                                        type="radio"
                                        name="sandbox_outcome"
                                        value="fail"
                                        checked={data.sandbox_outcome === 'fail'}
                                        onChange={() => setData('sandbox_outcome', 'fail')}
                                    />
                                    Simulasikan Gagal
                                </label>
                            </div>
                        </div>
                    )}
                </div>

                <aside className="card">
                    <h2 className="section-card-title">Rincian</h2>
                    {order.items.map((item, idx) => (
                        <div key={idx} className="summary-row">
                            <span className="summary-row-label">
                                {item.nama_produk} × {item.jumlah}
                            </span>
                            <span className="summary-row-value">{formatRupiah(item.subtotal)}</span>
                        </div>
                    ))}
                    <div className="summary-row">
                        <span className="summary-row-label">Penerimaan</span>
                        <span className="summary-row-value">{order.metode_label}</span>
                    </div>
                    {order.alamat_pengiriman && (
                        <div className="summary-row">
                            <span className="summary-row-label">Alamat</span>
                            <span className="summary-row-value" style={{ maxWidth: 200 }}>
                                {order.alamat_pengiriman}
                            </span>
                        </div>
                    )}

                    <hr className="summary-divider" />

                    <div className="summary-row" style={{ alignItems: 'baseline', marginBottom: 18 }}>
                        <span className="summary-row-label" style={{ fontSize: 14 }}>
                            Jumlah bayar
                        </span>
                        <span className="price-text" style={{ fontSize: 22 }}>
                            {formatRupiah(order.total_harga)}
                        </span>
                    </div>

                    <button type="submit" className="btn btn-primary btn-full" style={{ marginBottom: 10 }} disabled={processing}>
                        {processing ? 'Memverifikasi...' : 'Bayar Sekarang'}
                    </button>
                    <Link href="/orders" className="btn btn-outline btn-full">
                        Kembali
                    </Link>
                </aside>
            </form>
        </CustomerLayout>
    );
}
