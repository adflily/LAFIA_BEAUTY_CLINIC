import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import StatusBadge from '../../Components/StatusBadge';
import SidebarLayout from '../../Layouts/SidebarLayout';

export default function Dashboard({ todayLabel, stats, todayQueues, lowStockItems }) {
    const { auth } = usePage().props;
    const isAdmin = auth?.user?.role === 'Admin';
    const [restockTarget, setRestockTarget] = useState(null);
    const [restockAmount, setRestockAmount] = useState(10);

    const transitionQueue = (idQueue, status) => {
        router.post(`/admin/queues/${idQueue}/transition`, { status_antrean: status }, { preserveScroll: true });
    };

    const submitRestock = (e) => {
        e.preventDefault();
        if (!restockTarget) return;
        router.post(
            `/admin/inventories/${restockTarget.id_inventory}/restock`,
            { tambah_stok: Number(restockAmount) },
            {
                preserveScroll: true,
                onSuccess: () => setRestockTarget(null),
            },
        );
    };

    return (
        <SidebarLayout>
            <Head title="Dashboard" />
            <div className="page-header">
                <div>
                    <h1 className="page-title">Dashboard</h1>
                    <p className="page-subtitle">{todayLabel}</p>
                </div>
            </div>

            <div className="kpi-grid">
                <div className="kpi-card">
                    <div className="kpi-label">Reservasi hari ini</div>
                    <div className="kpi-value">{stats.todayReservations}</div>
                    <div className="kpi-note">{stats.todayCompleted} sudah selesai</div>
                </div>

                <div className="kpi-card">
                    <div className="kpi-label">Antrean menunggu</div>
                    <div className="kpi-value">{stats.waitingQueueCount}</div>
                    <div className="kpi-note">
                        {stats.nextWaitingNumber ? `nomor ${stats.nextWaitingNumber}` : 'tidak ada antrean menunggu'}
                    </div>
                </div>

                <div className="kpi-card">
                    <div className="kpi-label">Pesanan diproses</div>
                    <div className="kpi-value">{stats.ordersInProcess}</div>
                    <div className="kpi-note">perlu ditindaklanjuti</div>
                </div>

                <div className="kpi-card">
                    <div className="kpi-label">Stok di bawah minimum</div>
                    <div className="kpi-value">{stats.lowStockCount}</div>
                    <div className="kpi-note">
                        {isAdmin ? (
                            <Link href="/admin/products" style={{ textDecoration: 'underline' }}>
                                cek Produk &amp; Stok
                            </Link>
                        ) : (
                            'perlu perhatian admin stok'
                        )}
                    </div>
                </div>
            </div>

            <div className="card" style={{ marginBottom: 24 }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 14 }}>
                    <h2 className="section-card-title" style={{ marginBottom: 0 }}>
                        Antrean hari ini
                    </h2>
                    <Link href="/admin/reservations" className="btn-ghost-link">
                        Lihat semua reservasi
                    </Link>
                </div>

                {todayQueues.length === 0 ? (
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Belum ada antrean untuk hari ini.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>Antrean</th>
                                    <th>Pelanggan</th>
                                    <th>Treatment</th>
                                    <th>Tenaga Klinik</th>
                                    <th>Jam</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {todayQueues.map((q) => (
                                    <tr key={q.id_queue}>
                                        <td style={{ fontWeight: 700 }}>{q.nomor_antrean}</td>
                                        <td>{q.pelanggan}</td>
                                        <td>{q.treatment}</td>
                                        <td>{q.tenaga_klinik}</td>
                                        <td>{q.jam}</td>
                                        <td>
                                            <StatusBadge status={q.status_antrean} />
                                        </td>
                                        <td>
                                            <div className="table-actions">
                                                {q.status_antrean === 'menunggu' && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            className="btn-ghost-link"
                                                            onClick={() => transitionQueue(q.id_queue, 'dipanggil')}
                                                        >
                                                            Panggil
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="btn-ghost-danger"
                                                            onClick={() => transitionQueue(q.id_queue, 'lewati')}
                                                        >
                                                            Lewati
                                                        </button>
                                                    </>
                                                )}
                                                {q.status_antrean === 'dipanggil' && (
                                                    <>
                                                        <button
                                                            type="button"
                                                            className="btn-ghost-link"
                                                            onClick={() => transitionQueue(q.id_queue, 'dilayani')}
                                                        >
                                                            Layani
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="btn-ghost-danger"
                                                            onClick={() => transitionQueue(q.id_queue, 'lewati')}
                                                        >
                                                            Lewati
                                                        </button>
                                                    </>
                                                )}
                                                {q.status_antrean === 'dilayani' && (
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-link"
                                                        onClick={() => transitionQueue(q.id_queue, 'selesai')}
                                                    >
                                                        Selesai
                                                    </button>
                                                )}
                                                {q.status_antrean === 'lewati' && (
                                                    <button
                                                        type="button"
                                                        className="btn-ghost-link"
                                                        onClick={() => transitionQueue(q.id_queue, 'dipanggil')}
                                                    >
                                                        Panggil ulang
                                                    </button>
                                                )}
                                                {q.status_antrean === 'selesai' && '–'}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            <div className="card">
                <h2 className="section-card-title">Peringatan stok</h2>
                {lowStockItems.length === 0 ? (
                    <p className="page-subtitle" style={{ marginTop: 0 }}>
                        Seluruh stok produk dalam kondisi aman.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="lafia-table">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Jumlah Stok</th>
                                    <th>Stok Minimum</th>
                                    <th>Keterangan</th>
                                    {isAdmin && <th>Aksi</th>}
                                </tr>
                            </thead>
                            <tbody>
                                {lowStockItems.map((item) => (
                                    <tr key={item.id_inventory}>
                                        <td style={{ fontWeight: 600 }}>{item.nama_produk}</td>
                                        <td>{item.jumlah_stok}</td>
                                        <td>{item.stok_minimum}</td>
                                        <td>
                                            <StatusBadge status={item.keterangan} />
                                        </td>
                                        {isAdmin && (
                                            <td>
                                                <button
                                                    type="button"
                                                    className="btn-ghost-link"
                                                    onClick={() => {
                                                        setRestockTarget(item);
                                                        setRestockAmount(10);
                                                    }}
                                                >
                                                    Tambah stok
                                                </button>
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>

            {restockTarget && (
                <div
                    className="mobile-drawer-backdrop"
                    style={{ justifyContent: 'center', alignItems: 'center' }}
                    onClick={() => setRestockTarget(null)}
                >
                    <form
                        className="card"
                        style={{ maxWidth: 400, width: '92%' }}
                        onClick={(e) => e.stopPropagation()}
                        onSubmit={submitRestock}
                    >
                        <h3 className="section-card-title">Tambah stok: {restockTarget.nama_produk}</h3>
                        <p className="page-subtitle" style={{ marginTop: 0, marginBottom: 16 }}>
                            Stok saat ini: {restockTarget.jumlah_stok} unit
                        </p>
                        <div className="form-group">
                            <label htmlFor="tambah_stok" className="form-label">
                                Jumlah penambahan stok
                            </label>
                            <input
                                id="tambah_stok"
                                type="number"
                                min="1"
                                className="form-input"
                                value={restockAmount}
                                onChange={(e) => setRestockAmount(e.target.value)}
                                required
                            />
                        </div>
                        <div style={{ display: 'flex', gap: 10 }}>
                            <button type="submit" className="btn btn-primary" style={{ flex: 1 }}>
                                Simpan
                            </button>
                            <button type="button" className="btn btn-outline" onClick={() => setRestockTarget(null)}>
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            )}
        </SidebarLayout>
    );
}
