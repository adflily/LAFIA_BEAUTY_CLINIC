import { Link, usePage } from '@inertiajs/react';
import { CalendarCheck, Package, ShoppingBag, Sparkles, User } from 'lucide-react';
import FlashBanner from '../Components/FlashBanner';

export default function CustomerLayout({ children }) {
    const { url, props } = usePage();
    const user = props.auth?.user;
    const cartCount = props.cartCount || 0;

    const navItems = [
        { label: 'Treatment', short: 'Treatment', href: '/treatments', match: ['/treatments'], icon: Sparkles },
        { label: 'Reservasi Saya', short: 'Reservasi', href: '/reservations', match: ['/reservations'], icon: CalendarCheck },
        { label: 'Produk', short: 'Produk', href: '/products', match: ['/products'], icon: ShoppingBag },
        { label: 'Pesanan Saya', short: 'Pesanan', href: '/orders', match: ['/orders'], icon: Package },
    ];

    const isActive = (prefixes) => prefixes.some((p) => url.startsWith(p));

    return (
        <div className="customer-shell">
            <header className="customer-navbar">
                <div className="customer-navbar-inner">
                    <Link href="/treatments">
                        <div className="brand-wordmark">LAFIÀ</div>
                        <div className="brand-subtitle">BEAUTY CLINIC</div>
                    </Link>

                    <nav className="customer-nav-links" aria-label="Menu pelanggan">
                        {navItems.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={`customer-nav-link ${isActive(item.match) ? 'active' : ''}`}
                            >
                                {item.label}
                            </Link>
                        ))}
                    </nav>

                    <div className="customer-nav-actions">
                        <Link href="/cart" className="cart-btn-nav">
                            Keranjang ({cartCount})
                        </Link>
                        <Link href="/profile" className="profile-pill" title="Profil Saya">
                            <span className="profile-avatar">{user?.initials || 'LP'}</span>
                            <span className="profile-name-desktop">{user?.nama}</span>
                        </Link>
                    </div>
                </div>
            </header>

            <main className="customer-main">
                <FlashBanner />
                {children}
            </main>

            <nav className="mobile-bottom-nav" aria-label="Navigasi bawah pelanggan">
                {navItems.map((item) => {
                    const Icon = item.icon;
                    return (
                        <Link
                            key={item.href}
                            href={item.href}
                            className={`mobile-bottom-item ${isActive(item.match) ? 'active' : ''}`}
                        >
                            <Icon size={18} />
                            <span>{item.short}</span>
                        </Link>
                    );
                })}
                <Link
                    href="/profile"
                    className={`mobile-bottom-item ${url.startsWith('/profile') ? 'active' : ''}`}
                >
                    <User size={18} />
                    <span>Profil</span>
                </Link>
            </nav>
        </div>
    );
}
