export function formatRupiah(amount) {
    const number = Math.round(Number(amount) || 0);
    return 'Rp' + number.toLocaleString('id-ID');
}

export function initialLetter(text) {
    if (!text) return 'L';
    return text.trim().charAt(0).toUpperCase();
}
