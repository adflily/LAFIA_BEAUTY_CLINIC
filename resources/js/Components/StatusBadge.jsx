const BADGE_CLASS_MAP = {
    tersedia: 'badge-success',
    lunas: 'badge-success',
    terkirim: 'badge-success',
    selesai: 'badge-success',
    aman: 'badge-success',

    menunggu: 'badge-warning',
    menunggu_pembayaran: 'badge-warning',
    dipanggil: 'badge-warning',
    'stok menipis': 'badge-warning',
    menunggu_pengiriman: 'badge-warning',
    diproses: 'badge-warning',

    terkonfirmasi: 'badge-accent',
    dilayani: 'badge-accent',
    dikirim: 'badge-accent',
    dalam_pengiriman: 'badge-accent',
    siap_diambil: 'badge-accent',

    dibatalkan: 'badge-danger',
    gagal: 'badge-danger',
    'stok habis': 'badge-danger',

    penuh: 'badge-neutral',
    tidak_aktif: 'badge-neutral',
    refund: 'badge-neutral',
    lewati: 'badge-neutral',
};

export default function StatusBadge({ status }) {
    const key = String(status || '').toLowerCase();
    const variant = BADGE_CLASS_MAP[key] || 'badge-neutral';

    return <span className={`badge ${variant}`}>{status}</span>;
}
