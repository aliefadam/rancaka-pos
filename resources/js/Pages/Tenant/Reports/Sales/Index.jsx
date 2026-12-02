import Breadcrumb from '@/Components/Breadcrumb';
import OutletScopeFilter from '@/Components/OutletScopeFilter';
import ReportPeriodPicker from '@/Components/ReportPeriodPicker';
import ReportShareActions from '@/Components/ReportShareActions';
import AdminLayout from '@/Layouts/AdminLayout';
import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Area, AreaChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

const periods = [
    { value: 'daily', label: 'Harian' },
    { value: 'monthly', label: 'Bulanan' },
    { value: 'yearly', label: 'Tahunan' },
    { value: 'custom', label: 'Rentang' },
];
const units = { hourly: 'jam', daily: 'hari', monthly: 'bulan' };
const panel = 'rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-900';
const number = (value) => value.toLocaleString('id-ID');
const money = (value) => `Rp ${number(value)}`;

export default function Index({ filters, outletScope, periodLabel, summary, topProducts, paymentMethods, chart, granularity }) {
    const [customStart, setCustomStart] = useState(filters.start_date);
    const [customEnd, setCustomEnd] = useState(filters.end_date);
    useEffect(() => {
        setCustomStart(filters.start_date);
        setCustomEnd(filters.end_date);
    }, [filters.start_date, filters.end_date]);

    const visit = (params) => router.get(route('tenant.reports.sales.index'), { scope: filters.scope, ...params }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
    const hourly = granularity === 'hourly';
    const metrics = [
        ['Omzet', money(summary.revenue)],
        ['Transaksi selesai', number(summary.transactionCount)],
        ['Rata-rata per transaksi', money(summary.average)],
    ];

    return (
        <AdminLayout header="Laporan Penjualan">
            <Head title="Laporan Penjualan" />
            <Breadcrumb items={[{ label: 'Laporan' }, { label: 'Penjualan' }]} />
            <ReportShareActions type="sales" filters={filters} outletScope={outletScope} periodLabel={periodLabel} summary={summary} />
            <div className="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 className="text-xl font-bold text-slate-900 dark:text-slate-100">Laporan Penjualan</h2>
                    <p className="text-sm text-slate-500 dark:text-slate-400">Omzet dan transaksi periode {periodLabel}.</p>
                </div>
                <div className="grid grid-cols-2 rounded-xl border border-slate-200 bg-white p-1 sm:grid-cols-4 dark:border-slate-700 dark:bg-slate-900">
                    {periods.map(({ value, label }) => (
                        <button key={value} type="button" aria-pressed={filters.period === value}
                            onClick={() => visit({ period: value })}
                            className={`rounded-lg px-3 py-2 text-sm font-semibold ${filters.period === value ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'}`}>
                            {label}
                        </button>
                    ))}
                </div>
            </div>
            <OutletScopeFilter scope={outletScope} onChange={(scope) => visit({ ...filters, scope })} className="mb-5" />
            <ReportPeriodPicker
                filters={filters}
                customStart={customStart}
                customEnd={customEnd}
                setCustomStart={setCustomStart}
                setCustomEnd={setCustomEnd}
                onChange={(key, value) => visit({ period: filters.period, [key]: value })}
                onApplyCustom={() => visit({ period: 'custom', start_date: customStart, end_date: customEnd })}
            />
            <dl className="mt-5 grid gap-4 sm:grid-cols-3">
                {metrics.map(([label, value]) => (
                    <div key={label} className={panel}>
                        <dt className="text-sm text-slate-500 dark:text-slate-400">{label}</dt>
                        <dd className="mt-2 break-words text-2xl font-bold text-slate-900 dark:text-slate-100">{value}</dd>
                    </div>
                ))}
            </dl>
            <section className={`${panel} mt-6`}>
                <h3 className="font-bold text-slate-900 dark:text-slate-100">Grafik penjualan per {units[granularity]}</h3>
                <div className="mt-4 h-72">
                    <ResponsiveContainer width="100%" height="100%">
                        <AreaChart data={chart} margin={{ left: 4, right: 8 }}>
                            <CartesianGrid strokeDasharray="4 6" vertical={false} stroke="var(--chart-grid)" />
                            <XAxis dataKey={hourly ? 'hour' : 'label'} type={hourly ? 'number' : 'category'}
                                domain={hourly ? [0, 23] : undefined} ticks={hourly ? [0, 3, 6, 9, 12, 15, 18, 21] : undefined}
                                tickFormatter={hourly ? (hour) => `${String(hour).padStart(2, '0')}:00` : undefined}
                                interval={hourly ? 0 : 'preserveEnd'} axisLine={false} tickLine={false} tick={{ fill: 'var(--chart-tick)', fontSize: 11 }} />
                            <YAxis axisLine={false} tickLine={false} width={72} tickFormatter={(value) => number(value)} tick={{ fill: 'var(--chart-tick)', fontSize: 11 }} />
                            <Tooltip formatter={(value) => [money(value), 'Omzet']} labelFormatter={(_, payload) => payload?.[0]?.payload?.label ?? ''} />
                            <Area type="monotone" dataKey="revenue" name="Omzet" stroke="#4f46e5" fill="#4f46e5" fillOpacity={0.16} />
                        </AreaChart>
                    </ResponsiveContainer>
                </div>
            </section>
            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                <SalesList title="Produk terlaris" emptyMessage="Belum ada produk terjual pada periode ini."
                    rows={topProducts.map(({ name, sold, revenue }) => ({ key: name, label: name, detail: `${number(sold)} terjual`, revenue }))} />
                <SalesList title="Cara pembayaran"
                    rows={paymentMethods.map(({ method, label, transactions, revenue }) => ({ key: method, label, detail: `${number(transactions)} transaksi`, revenue }))} />
                <SalesList title={`Penjualan per ${units[granularity]}`} emptyMessage="Belum ada transaksi pada periode ini."
                    rows={(hourly ? chart.filter(({ transactions }) => transactions > 0) : chart).map(({ key, label, transactions, revenue }) => ({ key, label, detail: `${number(transactions)} transaksi`, revenue }))} />
            </div>
        </AdminLayout>
    );
}

function SalesList({ title, rows, emptyMessage }) {
    return (
        <section className={panel}>
            <h3 className="font-bold text-slate-900 dark:text-slate-100">{title}</h3>
            {rows.length ? (
                <ul className="mt-3 max-h-80 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
                    {rows.map(({ key, label, detail, revenue }) => (
                        <li key={key} className="grid grid-cols-2 gap-3 py-3 text-sm">
                            <div>
                                <p className="break-words font-medium">{label}</p>
                                <p className="text-slate-500 dark:text-slate-400">{detail}</p>
                            </div>
                            <strong className="break-words text-right">{money(revenue)}</strong>
                        </li>
                    ))}
                </ul>
            ) : <p className="mt-3 text-sm text-slate-500 dark:text-slate-400">{emptyMessage}</p>}
        </section>
    );
}
