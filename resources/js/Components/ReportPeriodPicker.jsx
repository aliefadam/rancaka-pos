import Select from '@/Components/Select';

const currentYear = new Date().getFullYear();
const reportYears = Array.from(
    { length: currentYear - 1998 },
    (_, index) => currentYear + 1 - index,
);

export default function ReportPeriodPicker({
    filters,
    customStart,
    customEnd,
    setCustomStart,
    setCustomEnd,
    onChange,
    onApplyCustom,
}) {
    return (
        <div className="flex flex-col gap-3 rounded-2xl border border-slate-200/70 bg-white p-4 shadow-sm shadow-slate-200/40 sm:flex-row sm:items-end sm:p-5">
            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                <i className="fi fi-rr-calendar-lines" />
            </div>

            {filters.period === 'daily' && (
                <FilterField label="Pilih Tanggal">
                    <input
                        type="date"
                        value={filters.date}
                        onChange={(event) => onChange('date', event.target.value)}
                        className="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm text-slate-800 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100 sm:w-52"
                    />
                </FilterField>
            )}

            {filters.period === 'monthly' && (
                <FilterField label="Pilih Bulan">
                    <input
                        type="month"
                        value={filters.month}
                        onChange={(event) => onChange('month', event.target.value)}
                        className="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm text-slate-800 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100 sm:w-52"
                    />
                </FilterField>
            )}

            {filters.period === 'yearly' && (
                <FilterField label="Pilih Tahun">
                    <Select
                        value={filters.year}
                        onChange={(value) => onChange('year', value)}
                        options={reportYears.map((year) => ({
                            value: String(year),
                            label: String(year),
                        }))}
                        className="w-full sm:w-40"
                        searchPlaceholder="Cari tahun..."
                    />
                </FilterField>
            )}

            {filters.period === 'custom' && (
                <>
                    <FilterField label="Tanggal Mulai">
                        <input
                            type="date"
                            value={customStart}
                            onChange={(event) => setCustomStart(event.target.value)}
                            className="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm text-slate-800 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100 sm:w-48"
                        />
                    </FilterField>
                    <span className="hidden pb-3 text-slate-300 sm:block">—</span>
                    <FilterField label="Tanggal Selesai">
                        <input
                            type="date"
                            value={customEnd}
                            onChange={(event) => setCustomEnd(event.target.value)}
                            className="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm text-slate-800 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100 sm:w-48"
                        />
                    </FilterField>
                    <button
                        type="button"
                        onClick={onApplyCustom}
                        disabled={!customStart || !customEnd}
                        className="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Terapkan
                    </button>
                </>
            )}

            <p className="text-xs leading-5 text-slate-400 sm:ml-auto sm:max-w-xs sm:text-right">
                {filters.period === 'custom'
                    ? 'Maksimal 366 hari. Grafik otomatis menjadi bulanan untuk rentang panjang.'
                    : 'Seluruh ringkasan, grafik, rincian, dan produk mengikuti periode ini.'}
            </p>
        </div>
    );
}

function FilterField({ label, children }) {
    return (
        <label className="block w-full sm:w-auto">
            <span className="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-400">
                {label}
            </span>
            {children}
        </label>
    );
}
