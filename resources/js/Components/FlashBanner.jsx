import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { X } from 'lucide-react';

export default function FlashBanner() {
    const { flash } = usePage().props;
    const [dismissed, setDismissed] = useState(false);

    useEffect(() => {
        setDismissed(false);
    }, [flash?.success, flash?.error, flash?.info]);

    if (dismissed) return null;

    if (flash?.error) {
        return (
            <div className="alert alert-error" role="alert">
                <span>{flash.error}</span>
                <button
                    type="button"
                    className="btn-ghost-danger"
                    aria-label="Tutup notifikasi"
                    onClick={() => setDismissed(true)}
                >
                    <X size={16} />
                </button>
            </div>
        );
    }

    if (flash?.success) {
        return (
            <div className="alert alert-success" role="status">
                <span>{flash.success}</span>
                <button
                    type="button"
                    className="btn-ghost-link"
                    aria-label="Tutup notifikasi"
                    onClick={() => setDismissed(true)}
                >
                    <X size={16} />
                </button>
            </div>
        );
    }

    if (flash?.info) {
        return (
            <div className="alert alert-info" role="status">
                <span>{flash.info}</span>
                <button
                    type="button"
                    className="btn-ghost-link"
                    aria-label="Tutup notifikasi"
                    onClick={() => setDismissed(true)}
                >
                    <X size={16} />
                </button>
            </div>
        );
    }

    return null;
}
