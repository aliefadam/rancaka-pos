import LocalizedDateInput from '@/Components/LocalizedDateInput';
import Modal from '@/Components/Modal';
import Select from '@/Components/Select';

const typeLabels = {
    opening: 'Stok awal',
    in: 'Stok masuk',
    sale: 'Terjual',
    sale_void: 'Pembatalan',
    adjustment: 'Penyesuaian',
    transfer_out: 'Pindah stok keluar',
    transfer_in: 'Pindah stok masuk',
    transfer_return: 'Pindah stok dikembalikan',
};

const typeStyles = {
    opening: 'bg-indigo-50 text-indigo-700',
    in: 'bg-emerald-50 text-emerald-700',
    sale: 'bg-slate-100 text-slate-600',
    sale_void: 'bg-rose-50 text-rose-700',
    adjustment: 'bg-amber-50 text-amber-700',
    transfer_out: 'bg-orange-50 text-orange-700',
    transfer_in: 'bg-sky-50 text-sky-700',
    transfer_return: 'bg-violet-50 text-violet-700',
};

const typeOptions = [
    { value: '', label: 'Semua tipe' },
    ...Object.entries(typeLabels).map(([value, label]) => ({ value, label })),
];

function formatDateTime(value) {
    return new Date(value).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatQuantity(value) {
    const num = Number(value);
    return Number.isInteger(num) ? num : num.toFixed(2);
}

export default function StockHistoryModal({
    show,
    onClose,
    entityLabel,
    history,
    loading,
    filters,
    onFiltersChange,
    onPageChange,
}) {
    const change = (field, value) => onFiltersChange({ ...filters, [field]: value });
    // Bahan baku tidak bisa dipindahkan antarcabang.
    const visibleTypeOptions = entityLabel === 'Produk'
        ? typeOptions
        : typeOptions.filter((option) => !option.value.startsWith('transfer_'));
    const hasFilters = Boolean(filters.search || filters.type || filters.from || filters.to);
    const emptyMessage = hasFilters
        ? 'Tidak ada mutasi stok yang cocok dengan filter.'
        : 'Belum ada riwayat mutasi stok.';

    return (
        <Modal show={show} onClose={onClose} maxWidth="4xl">
            <Modal.Header>
                <h2 className="text-lg font-semibold text-slate-900">
                    Riwayat Mutasi Stok {entityLabel}
                </h2>
            </Modal.Header>

            <Modal.Body>
                <div className="relative mb-3">
                    <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <i className="fi fi-rr-search" />
                    </span>
                    <input
                        type="text"
                        value={filters.search}
                        onChange={(e) => change('search', e.target.value)}
                        placeholder={`Cari ${entityLabel.toLowerCase()}...`}
                        className="w-full rounded-lg border border-slate-200 py-2.5 pl-10 pr-3 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                    />
                </div>

                <div className="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end">
                    <div>
                        <label htmlFor="history_from" className="mb-1 block text-xs font-semibold text-slate-600">Dari tanggal</label>
                        <LocalizedDateInput id="history_from" value={filters.from} max={filters.to || undefined} onChange={(value) => change('from', value)} />
                    </div>
                    <div>
                        <label htmlFor="history_to" className="mb-1 block text-xs font-semibold text-slate-600">Sampai tanggal</label>
                        <LocalizedDateInput id="history_to" value={filters.to} min={filters.from || undefined} onChange={(value) => change('to', value)} />
                    </div>
                    <div>
                        <p className="mb-1 text-xs font-semibold text-slate-600">Tipe mutasi</p>
                        <Select value={filters.type} onChange={(value) => change('type', value)} options={visibleTypeOptions} placeholder="Semua tipe" />
                    </div>
                    <button
                        type="button"
                        onClick={() => onFiltersChange({ search: '', type: '', from: '', to: '' })}
                        disabled={!hasFilters}
                        className="h-[42px] rounded-lg px-3.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Hapus filter
                    </button>
                </div>

                {loading || !history ? (
                    <div className="flex flex-col items-center justify-center py-16 text-center">
                        <i className="fi fi-rr-spinner animate-spin text-2xl text-slate-300" />
                    </div>
                ) : (
                    <>
                        <div className="hidden lg:block">
                            <table className="w-full min-w-[720px] text-left text-sm">
                                <thead>
                                    <tr className="border-b border-slate-100 text-xs font-semibold uppercase tracking-wider text-slate-400">
                                        <th className="py-2.5 pr-4 font-semibold">
                                            Tanggal
                                        </th>
                                        <th className="py-2.5 pr-4 font-semibold">
                                            {entityLabel}
                                        </th>
                                        <th className="py-2.5 pr-4 font-semibold">
                                            Tipe
                                        </th>
                                        <th className="py-2.5 pr-4 font-semibold">
                                            Jumlah
                                        </th>
                                        <th className="py-2.5 pr-4 font-semibold">
                                            Keterangan
                                        </th>
                                        <th className="py-2.5 font-semibold">
                                            Oleh
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100">
                                    {history.data.map((movement) => (
                                        <tr key={movement.id}>
                                            <td className="whitespace-nowrap py-3 pr-4 text-slate-500">
                                                {formatDateTime(
                                                    movement.created_at,
                                                )}
                                            </td>
                                            <td className="py-3 pr-4 font-medium text-slate-800">
                                                {movement.stockable?.name ??
                                                    '-'}
                                            </td>
                                            <td className="py-3 pr-4">
                                                <span
                                                    className={`inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium ${
                                                        typeStyles[
                                                            movement.type
                                                        ] ??
                                                        'bg-slate-100 text-slate-600'
                                                    }`}
                                                >
                                                    {typeLabels[
                                                        movement.type
                                                    ] ?? movement.type}
                                                </span>
                                            </td>
                                            <td
                                                className={`py-3 pr-4 font-semibold ${
                                                    movement.quantity < 0
                                                        ? 'text-rose-600'
                                                        : 'text-emerald-600'
                                                }`}
                                            >
                                                {movement.quantity > 0
                                                    ? '+'
                                                    : ''}
                                                {formatQuantity(
                                                    movement.quantity,
                                                )}{' '}
                                                {movement.stockable?.unit ??
                                                    'pcs'}
                                            </td>
                                            <td className="py-3 pr-4 text-slate-500">
                                                {movement.note ?? '-'}
                                            </td>
                                            <td className="py-3 text-slate-500">
                                                {movement.user?.name ?? '-'}
                                            </td>
                                        </tr>
                                    ))}

                                    {history.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="py-16 text-center text-sm text-slate-400"
                                            >
                                                {emptyMessage}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        <div className="space-y-3 divide-y divide-slate-100 lg:hidden">
                            {history.data.map((movement) => (
                                <div key={movement.id} className="pt-3 first:pt-0">
                                    <div className="flex items-start justify-between gap-3">
                                        <p className="font-medium text-slate-800">
                                            {movement.stockable?.name ?? '-'}
                                        </p>
                                        <span
                                            className={`inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-medium ${
                                                typeStyles[movement.type] ??
                                                'bg-slate-100 text-slate-600'
                                            }`}
                                        >
                                            {typeLabels[movement.type] ??
                                                movement.type}
                                        </span>
                                    </div>
                                    <p className="mt-0.5 text-xs text-slate-400">
                                        {formatDateTime(movement.created_at)}
                                    </p>
                                    <div className="mt-2 flex items-center justify-between text-sm">
                                        <span
                                            className={`font-semibold ${
                                                movement.quantity < 0
                                                    ? 'text-rose-600'
                                                    : 'text-emerald-600'
                                            }`}
                                        >
                                            {movement.quantity > 0 ? '+' : ''}
                                            {formatQuantity(
                                                movement.quantity,
                                            )}{' '}
                                            {movement.stockable?.unit ??
                                                'pcs'}
                                        </span>
                                        <span className="text-slate-400">
                                            {movement.user?.name ?? '-'}
                                        </span>
                                    </div>
                                    {movement.note && (
                                        <p className="mt-1 text-xs text-slate-400">
                                            {movement.note}
                                        </p>
                                    )}
                                </div>
                            ))}

                            {history.data.length === 0 && (
                                <p className="py-16 text-center text-sm text-slate-400">
                                    {emptyMessage}
                                </p>
                            )}
                        </div>

                        {history.data.length > 0 && (
                            <div className="flex flex-col items-center justify-between gap-3 border-t border-slate-100 pt-4 sm:flex-row">
                                <p className="text-sm text-slate-500">
                                    Menampilkan {history.from}-{history.to}{' '}
                                    dari {history.total} data
                                </p>
                                <div className="flex flex-wrap items-center gap-1">
                                    <button
                                        type="button"
                                        disabled={history.current_page <= 1}
                                        onClick={() =>
                                            onPageChange(
                                                history.current_page - 1,
                                            )
                                        }
                                        className="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        <i className="fi fi-rr-angle-small-left" />
                                    </button>
                                    {Array.from({
                                        length: history.last_page,
                                    }).map((_, index) => {
                                        const page = index + 1;
                                        return (
                                            <button
                                                key={page}
                                                type="button"
                                                onClick={() =>
                                                    onPageChange(page)
                                                }
                                                className={`min-w-[2.25rem] rounded-lg px-3 py-1.5 text-center text-sm font-medium transition ${
                                                    page ===
                                                    history.current_page
                                                        ? 'bg-indigo-600 text-white'
                                                        : 'text-slate-500 hover:bg-slate-50'
                                                }`}
                                            >
                                                {page}
                                            </button>
                                        );
                                    })}
                                    <button
                                        type="button"
                                        disabled={
                                            history.current_page >=
                                            history.last_page
                                        }
                                        onClick={() =>
                                            onPageChange(
                                                history.current_page + 1,
                                            )
                                        }
                                        className="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40"
                                    >
                                        <i className="fi fi-rr-angle-small-right" />
                                    </button>
                                </div>
                            </div>
                        )}
                    </>
                )}
            </Modal.Body>
        </Modal>
    );
}
