import { Link, router, usePage } from '@inertiajs/react';
import { Calendar, ClipboardList, Menu, X } from 'lucide-react';
import { useState } from 'react';
import FlashBanner from '../Components/FlashBanner';

function getMenuForRole(role) {
    if (role === 'Admin') {
        return [
            { label: 'Dashboard', href: '/admin/dashboard' },
            { label: 'Pengguna', href: '/admin/users' },
            { label: 'Treatment', href: '/admin/treatments' },
            { label: 'Jadwal', href: '/admin/schedules' },
            { label: 'Reservasi & Antrean', href: '/admin/reservations' },
            { label: 'Produk & Stok', href: '/admin/products' },
            { label: 'Pesanan & Pengiriman', href: '/admin/orders' },
            { label: 'Pembayaran', href: '/admin/payments' },
        ];
    }

    if (role === 'Petugas Klinik') {
        return [
            { label: 'Dashboard', href: '/admin/dashboard' },
            { label: 'Data Pelanggan', href: '/admin/users' },
            { label: 'Reservasi & Antrean', href: '/admin/reservations' },
            { label: 'Pesanan & Pengiriman', href: '/admin/orders' },
            { label: 'Pembayaran', href: '/admin/payments' },
        ];
    }

    if (role === 'Dokter') {
        return [
            { label: 'Jadwal Saya', href: '/dokter/jadwal', icon: Calendar },
            { label: 'Rekam Medis', href: '/dokter/rekam-medis', icon: ClipboardList },
        ];
    }

    return [
        { label: 'Jadwal Saya', href: '/terapis/jadwal', icon: Calendar },
        { label: 'Catatan Tindakan', href: '/terapis/catatan-tindakan', icon: ClipboardList },
    ];
}

export default function SidebarLayout({ children }) {
    const { url, props } = usePage();
    const user = props.auth?.user;
    const role = user?.role || 'Admin';
    const menuItems = getMenuForRole(role);
    const [drawerOpen, setDrawerOpen] = useState(false);

    const handleLogout = () => {
        router.post('/logout');
    };

    const isItemActive = (href) => url === href || url.startsWith(`${href}/`);
    const isClinical = role === 'Dokter' || role === 'Terapis';

    return (
        <div className="staff-shell">
            <aside className="staff-sidebar" aria-label="Navigasi samping">
                <div className="sidebar-brand">
                    <div className="brand-wordmark">LAFIÀ</div>
                    <div className="brand-subtitle">BEAUTY CLINIC</div>
                </div>

                <div className="sidebar-role-tag">{role}</div>

                <nav className="sidebar-nav">
                    {menuItems.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={`sidebar-link ${isItemActive(item.href) ? 'active' : ''}`}
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                <div className="sidebar-footer">
                    <div className="sidebar-user-name">{user?.nama}</div>
                    {user?.subtitle && <div className="sidebar-user-sub">{user.subtitle}</div>}
                    <button type="button" className="sidebar-logout-btn" onClick={handleLogout}>
                        Keluar
                    </button>
                </div>
            </aside>

            <div className="staff-content-wrap">
                <header className="mobile-staff-topbar">
                    <button
                        type="button"
                        onClick={() => setDrawerOpen(true)}
                        style={{
                            background: 'transparent',
                            border: 'none',
                            color: '#FFFFFF',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: 10,
                            cursor: 'pointer',
                            padding: 0,
                        }}
                        aria-label="Buka menu navigasi"
                    >
                        <Menu size={22} />
                        <span className="brand-wordmark" style={{ fontSize: 20 }}>
                            LAFIÀ
                        </span>
                    </button>
                    <button
                        type="button"
                        className="sidebar-logout-btn"
                        style={{ marginTop: 0, color: '#FFFFFF' }}
                        onClick={handleLogout}
                    >
                        Keluar
                    </button>
                </header>

                {drawerOpen && (
                    <div className="mobile-drawer-backdrop" onClick={() => setDrawerOpen(false)}>
                        <div className="mobile-drawer-panel" onClick={(e) => e.stopPropagation()}>
                            <div
                                style={{
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'space-between',
                                    marginBottom: 24,
                                }}
                            >
                                <div>
                                    <div className="brand-wordmark">LAFIÀ</div>
                                    <div className="brand-subtitle">BEAUTY CLINIC</div>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setDrawerOpen(false)}
                                    style={{
                                        background: 'transparent',
                                        border: 'none',
                                        color: '#FFFFFF',
                                        cursor: 'pointer',
                                    }}
                                    aria-label="Tutup menu"
                                >
                                    <X size={22} />
                                </button>
                            </div>
                            <div className="sidebar-role-tag" style={{ paddingLeft: 0 }}>
                                {role}
                            </div>
                            <nav className="sidebar-nav">
                                {menuItems.map((item) => (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        onClick={() => setDrawerOpen(false)}
                                        className={`sidebar-link ${isItemActive(item.href) ? 'active' : ''}`}
                                    >
                                        {item.label}
                                    </Link>
                                ))}
                            </nav>
                            <div className="sidebar-footer">
                                <div className="sidebar-user-name">{user?.nama}</div>
                                <button type="button" className="sidebar-logout-btn" onClick={handleLogout}>
                                    Keluar
                                </button>
                            </div>
                        </div>
                    </div>
                )}

                <main className="staff-main">
                    <FlashBanner />
                    {children}
                </main>

                {isClinical && (
                    <nav className="mobile-bottom-nav" aria-label="Navigasi bawah tenaga klinik">
                        {menuItems.map((item) => {
                            const Icon = item.icon || Calendar;
                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    className={`mobile-bottom-item ${isItemActive(item.href) ? 'active' : ''}`}
                                >
                                    <Icon size={18} />
                                    <span>{item.label}</span>
                                </Link>
                            );
                        })}
                    </nav>
                )}
            </div>
        </div>
    );
}
