import assert from 'node:assert/strict';
import { reportWhatsappUrl } from '../../resources/js/utils/report-share.js';

for (const type of ['financial', 'sales']) {
    const url = new URL(reportWhatsappUrl({
        type,
        store: 'Toko A & B + Warung',
        periodLabel: '01 Okt 2026 – 31 Okt 2026',
        outletScope: { label: 'Gabungan pusat + cabang' },
        summary: { revenue: 125000, revenueValue: 125000, transactionCount: 5, average: 25000, operatingExpensesValue: 10000, netProfitValue: -5000 },
    }));
    assert.equal(url.origin, 'https://wa.me');
    assert.equal(url.pathname, '/');
    const text = url.searchParams.get('text');
    assert.ok(text.includes('Toko: Toko A & B + Warung'));
    assert.ok(text.includes('Periode: 01 Okt 2026 – 31 Okt 2026'));
    assert.ok(text.includes('Toko yang dihitung: Gabungan pusat + cabang'));
    assert.ok(text.includes('Rp 125.000'));
    assert.ok(text.includes('Transaksi selesai: 5'));
    assert.ok(text.includes(type === 'financial' ? 'Untung bersih: -Rp 5.000' : 'Rata-rata per transaksi: Rp 25.000'));
}
console.log('Report WhatsApp URL checks passed.');
