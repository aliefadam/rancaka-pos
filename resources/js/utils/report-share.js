const money = (value) => `${value < 0 ? '-' : ''}Rp ${Math.abs(Number(value || 0)).toLocaleString('id-ID')}`;

export function reportWhatsappUrl({ type, store, periodLabel, summary, outletScope }) {
    const financial = type === 'financial';
    const lines = [
        financial ? 'Laporan Untung-Rugi' : 'Laporan Penjualan',
        `Toko: ${store}`,
        `Periode: ${periodLabel}`,
        `Toko yang dihitung: ${outletScope.label}`,
        `${financial ? 'Uang masuk' : 'Omzet'}: ${money(financial ? summary.revenueValue : summary.revenue)}`,
        `Transaksi selesai: ${Number(summary.transactionCount).toLocaleString('id-ID')}`,
    ];
    if (financial) {
        lines.push(`Biaya: ${money(summary.operatingExpensesValue)}`, `Untung bersih: ${money(summary.netProfitValue)}`);
    } else {
        lines.push(`Rata-rata per transaksi: ${money(summary.average)}`);
    }
    return `https://wa.me/?text=${encodeURIComponent(lines.join('\n'))}`;
}
