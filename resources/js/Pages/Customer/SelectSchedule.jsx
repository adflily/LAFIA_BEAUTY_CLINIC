import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useMemo, useState } from 'react';
import StatusBadge from '../../Components/StatusBadge';
import CustomerLayout from '../../Layouts/CustomerLayout';
import { formatRupiah } from '../../utils/format';

export default function SelectSchedule({ treatment, dates }) {
    const [activeDateIdx, setActiveDateIdx] = useState(0);

    const firstAvailableId = useMemo(() => {
        for (const d of dates) {
            const avail = d.slots.find((s) => s.status === 'tersedia');
            if (avail) return avail.id_schedule;
        }
        return null;
    }, [dates]);

    const [selectedSlotId, setSelectedSlotId] = useState(firstAvailableId);
    const [submitting, setSubmitting] = useState(false);

    const activeDate = dates[activeDateIdx] || null;
    const selectedSlot = useMemo(() => {
        for (const d of dates) {
            const match = d.slots.find((s) => s.id_schedule === selectedSlotId);
            if (match) return { ...match, fullDateLabel: d.fullLabel };
        }
        return null;
    }, [dates, selectedSlotId]);

    const handleSubmitReservation = () => {
        if (!selectedSlot) return;
        setSubmitting(true);
        router.post(
            '/reservations',
            {
                id_treatment: treatment.id_treatment,
                id_schedule: selectedSlot.id_schedule,
            },
            {
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <CustomerLayout>
            <Head title={`Pilih Jadwal — ${treatment.nama_treatment}`} />
            <div className="page-header" style={{ marginBottom: 20 }}>
                <div>
                    <Link href="/treatments" className="breadcrumb-link">
                        <ArrowLeft size={15} />
                        Treatment / Pilih jadwal
                    </Link>
                    <h1 className="page-title">{treatment.nama_treatment}</h1>
                    <p className="page-subtitle">Satu slot hanya untuk satu reservasi aktif.</p>
                </div>
            </div>

            {dates.length === 0 ? (
                <div className="card">
                    <p>Belum ada jadwal praktik yang tersedia saat ini. Silakan periksa kembali nanti.</p>
                </div>
            ) : (
                <div className="split-workspace">
                    <div>
                        <div className="date-tabs" role="tablist" aria-label="Pilih tanggal jadwal">
                            {dates.map((d, idx) => (
                                <button
                                    key={d.date}
                                    type="button"
                                    role="tab"
                                    aria-selected={idx === activeDateIdx}
                                    className={`date-tab ${idx === activeDateIdx ? 'active' : ''}`}
                                    onClick={() => setActiveDateIdx(idx)}
                                >
                                    {d.shortLabel}
                                </button>
                            ))}
                        </div>

                        <div className="slot-list">
                            {activeDate?.slots.map((slot) => {
                                const isAvailable = slot.status === 'tersedia';
                                const isSelected = selectedSlotId === slot.id_schedule;

                                return (
                                    <button
                                        key={slot.id_schedule}
                                        type="button"
                                        disabled={!isAvailable}
                                        onClick={() => isAvailable && setSelectedSlotId(slot.id_schedule)}
                                        className={`slot-card ${isSelected ? 'selected' : ''} ${!isAvailable ? 'disabled' : ''}`}
                                    >
                                        <div style={{ fontWeight: 700, fontSize: 16 }}>
                                            {slot.jam_mulai} – {slot.jam_selesai}
                                        </div>
                                        <div>
                                            <div style={{ fontWeight: 600, fontSize: 15 }}>{slot.tenaga_nama}</div>
                                            <div style={{ fontSize: 13, color: 'var(--text-muted)', marginTop: 2 }}>
                                                {slot.tenaga_peran} · {slot.tenaga_keahlian}
                                            </div>
                                        </div>
                                        <div>
                                            <StatusBadge status={slot.status} />
                                        </div>
                                        <div style={{ fontWeight: 700, fontSize: 13, color: 'var(--mocha)' }}>
                                            {isAvailable ? (isSelected ? 'Dipilih' : 'Pilih') : ''}
                                        </div>
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    <aside className="card">
                        <h2 className="section-card-title">Ringkasan reservasi</h2>
                        <div className="summary-row">
                            <span className="summary-row-label">Treatment</span>
                            <span className="summary-row-value">{treatment.nama_treatment}</span>
                        </div>
                        <div className="summary-row">
                            <span className="summary-row-label">Tanggal</span>
                            <span className="summary-row-value">{selectedSlot ? selectedSlot.fullDateLabel : '-'}</span>
                        </div>
                        <div className="summary-row">
                            <span className="summary-row-label">Jam</span>
                            <span className="summary-row-value">
                                {selectedSlot ? `${selectedSlot.jam_mulai} – ${selectedSlot.jam_selesai}` : '-'}
                            </span>
                        </div>
                        <div className="summary-row">
                            <span className="summary-row-label">Tenaga klinik</span>
                            <span className="summary-row-value">{selectedSlot ? selectedSlot.tenaga_nama : '-'}</span>
                        </div>

                        <hr className="summary-divider" />

                        <div className="summary-row" style={{ alignItems: 'baseline', marginBottom: 18 }}>
                            <span className="summary-row-label" style={{ fontSize: 14 }}>
                                Total biaya
                            </span>
                            <span className="price-text" style={{ fontSize: 22 }}>
                                {formatRupiah(treatment.harga)}
                            </span>
                        </div>

                        <button
                            type="button"
                            className="btn btn-primary btn-full"
                            style={{ marginBottom: 10 }}
                            disabled={!selectedSlot || submitting}
                            onClick={handleSubmitReservation}
                        >
                            {submitting ? 'Memproses...' : 'Lanjut ke Pembayaran'}
                        </button>
                        <Link href="/treatments" className="btn btn-outline btn-full">
                            Kembali
                        </Link>
                    </aside>
                </div>
            )}
        </CustomerLayout>
    );
}
