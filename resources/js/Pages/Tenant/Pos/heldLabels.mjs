function dayKey(date) {
    return `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`;
}

// Nomor urut transaksi ditahan per hari, dari yang paling lama. ID basis data tidak pernah ditampilkan.
export function heldLabels(heldTransactions, now = new Date()) {
    const counters = new Map();
    const labels = new Map();

    [...heldTransactions]
        .sort((a, b) => new Date(a.created_at) - new Date(b.created_at) || a.id - b.id)
        .forEach((held) => {
            const date = new Date(held.created_at);
            const key = dayKey(date);
            const number = (counters.get(key) ?? 0) + 1;
            counters.set(key, number);

            const time = date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            const day = key === dayKey(now)
                ? ''
                : `${date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' })}, `;
            labels.set(held.id, `Ditahan ${number} · ${day}${time}`);
        });

    return labels;
}
