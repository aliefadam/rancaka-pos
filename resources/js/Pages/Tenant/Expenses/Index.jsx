import Breadcrumb from '@/Components/Breadcrumb';
import BulkSelectionBar from '@/Components/BulkSelectionBar';
import Pagination from '@/Components/Pagination';
import PasswordConfirmDialog from '@/Components/PasswordConfirmDialog';
import { useToast } from '@/Contexts/ToastContext';
import AdminLayout from '@/Layouts/AdminLayout';
import usePermission from '@/Hooks/usePermission';
import ExpenseFormModal from '@/Pages/Tenant/Expenses/ExpenseFormModal';
import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const categoryStyles = {
    'Belanja Bahan': 'bg-amber-100 text-amber-900 dark:!bg-amber-950 dark:!text-amber-200',
    Operasional: 'bg-blue-100 text-blue-900 dark:!bg-blue-950 dark:!text-blue-200',
    Transportasi: 'bg-cyan-100 text-cyan-900 dark:!bg-cyan-950 dark:!text-cyan-200',
    'Gaji Karyawan': 'bg-emerald-100 text-emerald-900 dark:!bg-emerald-950 dark:!text-emerald-200',
    'Lain-lain': 'bg-indigo-100 text-indigo-900 dark:!bg-indigo-950 dark:!text-indigo-200',
};

function CategoryBadge({ category }) {
    return (
        <span
            className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${categoryStyles[category] ?? categoryStyles['Lain-lain']}`}
        >
            {category}
        </span>
    );
}

export default function Index({
    expenses,
    filters,
    categories,
    monthlyTotal,
}) {
    const toast = useToast();
    const can = usePermission();
    const [search, setSearch] = useState(filters.search ?? '');
    const [refreshing, setRefreshing] = useState(false);
    const [modalOpen, setModalOpen] = useState(false);
    const [editingExpense, setEditingExpense] = useState(null);
    const [selected, setSelected] = useState([]);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [deleting, setDeleting] = useState(false);
    const [deleteErrors, setDeleteErrors] = useState({});
    const isFirstRun = useRef(true);
    const selectedExpenses = expenses.data.filter((expense) => selected.includes(expense.id));
    const selectedTotal = selectedExpenses.reduce((sum, expense) => sum + Number(expense.amount), 0);
    const pageSelectionKey = expenses.data.map((expense) => expense.id).join(',');

    useEffect(() => setSelected([]), [pageSelectionKey]);

    useEffect(() => {
        if (isFirstRun.current) {
            isFirstRun.current = false;
            return;
        }

        const timeout = setTimeout(() => {
            router.get(
                route('tenant.expenses.index'),
                search ? { search } : {},
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                    only: ['expenses', 'filters'],
                },
            );
        }, 400);

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const openCreateModal = () => {
        setEditingExpense(null);
        setModalOpen(true);
    };

    const openEditModal = (expense) => {
        setEditingExpense(expense);
        setModalOpen(true);
    };

    const refresh = () => {
        setRefreshing(true);
        router.reload({
            only: ['expenses', 'monthlyTotal'],
            onFinish: () => setRefreshing(false),
        });
    };

    const toggleSelected = (id) => setSelected((current) => current.includes(id) ? current.filter((item) => item !== id) : [...current, id]);
    const togglePage = () => {
        const pageIds = expenses.data.map((expense) => expense.id);
        const allSelected = pageIds.length > 0 && pageIds.every((id) => selected.includes(id));
        setSelected(allSelected ? selected.filter((id) => !pageIds.includes(id)) : [...new Set([...selected, ...pageIds])]);
    };
    const requestDelete = (expensesToDelete) => {
        const items = Array.isArray(expensesToDelete) ? expensesToDelete : [expensesToDelete];
        setDeleteErrors({});
        setDeleteTarget({
            ids: items.map((expense) => expense.id),
            count: items.length,
            total: items.reduce((sum, expense) => sum + Number(expense.amount), 0),
            description: items.length === 1 ? items[0].description : null,
        });
    };

    const confirmDelete = (credentials) => {
        if (!deleteTarget) return;

        setDeleting(true);
        setDeleteErrors({});
        const bulk = deleteTarget.ids.length > 1;
        router.delete(bulk ? route('tenant.expenses.bulk-destroy') : route('tenant.expenses.destroy', deleteTarget.ids[0]), {
            data: { ...credentials, ...(bulk ? { ids: deleteTarget.ids } : {}) },
            preserveScroll: true,
            onError: (errors) => {
                setDeleteErrors(errors);
                if (!errors.password && !errors.reason && !errors.expenses) toast.error('Gagal menghapus biaya. Silakan coba lagi.');
            },
            onSuccess: () => {
                setDeleteTarget(null);
                setSelected([]);
            },
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <AdminLayout header="Biaya">
            <Head title="Biaya" />

            <Breadcrumb
                items={[{ label: 'Belanja & Biaya' }, { label: 'Biaya operasional' }]}
            />

            <div className="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 className="text-xl font-bold text-slate-900">
                        Biaya
                    </h2>
                    <p className="mt-1 text-sm text-slate-500">
                        Total bulan ini:{' '}
                        <span className="font-semibold text-slate-700">
                            {monthlyTotal}
                        </span>
                    </p>
                </div>

                <div className="flex shrink-0 items-center gap-2.5">
                    <button
                        type="button"
                        onClick={refresh}
                        className="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                    >
                        <i
                            className={`fi fi-rr-refresh ${refreshing ? 'animate-spin' : ''}`}
                        />
                        <span className="hidden sm:inline">Refresh</span>
                    </button>
                    {can('expenses.create') && (
                        <button
                            type="button"
                            onClick={openCreateModal}
                            className="flex flex-1 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 sm:flex-none"
                        >
                            <i className="fi fi-rr-add" />
                            Tambah Biaya
                        </button>
                    )}
                </div>
            </div>

            <div className="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-sm shadow-slate-200/40">
                <div className="border-b border-slate-100 p-4 sm:p-6">
                    <div className="relative w-full sm:max-w-md">
                        <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <i className="fi fi-rr-search" />
                        </span>
                        <input
                            type="text"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Cari kategori atau keterangan..."
                            className="w-full rounded-lg border border-slate-200 py-2.5 pl-10 pr-3 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        />
                    </div>
                </div>

                <BulkSelectionBar
                    count={selected.length}
                    totalLabel={`Rp ${selectedTotal.toLocaleString('id-ID')}`}
                    actionLabel="Hapus biaya"
                    onClear={() => setSelected([])}
                    onAction={() => requestDelete(selectedExpenses)}
                />

                <div className="scrollbar-thin hidden overflow-x-auto md:block">
                    <table className="w-full min-w-[760px] text-left text-sm">
                        <thead>
                            <tr className="border-b border-slate-100 text-xs font-semibold uppercase tracking-wider text-slate-400">
                                {can('expenses.delete') && <th className="w-12 px-4 py-3.5"><input type="checkbox" checked={expenses.data.length > 0 && expenses.data.every((expense) => selected.includes(expense.id))} onChange={togglePage} aria-label="Pilih semua biaya di halaman ini" className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" /></th>}
                                <th className="px-6 py-3.5">Tanggal</th>
                                <th className="px-6 py-3.5">Kategori</th>
                                <th className="px-6 py-3.5">Nominal</th>
                                <th className="px-6 py-3.5">Keterangan</th>
                                <th className="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-slate-100">
                            {expenses.data.map((expense) => (
                                <tr
                                    key={expense.id}
                                    className={`transition hover:bg-slate-50/60 ${selected.includes(expense.id) ? 'bg-indigo-50/40' : ''}`}
                                >
                                    {can('expenses.delete') && <td className="px-4 py-4"><input type="checkbox" checked={selected.includes(expense.id)} onChange={() => toggleSelected(expense.id)} aria-label={`Pilih biaya ${expense.description}`} className="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" /></td>}
                                    <td className="whitespace-nowrap px-6 py-4 text-slate-500">
                                        {expense.formatted_date}
                                    </td>
                                    <td className="px-6 py-4">
                                        <CategoryBadge
                                            category={expense.category}
                                        />
                                    </td>
                                    <td className="whitespace-nowrap px-6 py-4 font-semibold text-slate-800">
                                        {expense.formatted_amount}
                                    </td>
                                    <td className="max-w-sm px-6 py-4 text-slate-500">
                                        <p className="truncate">
                                            {expense.description}
                                        </p>
                                    </td>
                                    <td className="px-6 py-4">
                                        <ExpenseActions
                                            expense={expense}
                                            onEdit={openEditModal}
                                            onDelete={requestDelete}
                                            can={can}
                                        />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {expenses.data.length === 0 && <EmptyState />}
                </div>

                <div className="divide-y divide-slate-100 md:hidden">
                    {expenses.data.map((expense) => (
                        <article key={expense.id} className={`p-4 ${selected.includes(expense.id) ? 'bg-indigo-50/40' : ''}`}>
                            <div className="flex items-start justify-between gap-3">
                                <div className="flex items-start gap-3">
                                    {can('expenses.delete') && <input type="checkbox" checked={selected.includes(expense.id)} onChange={() => toggleSelected(expense.id)} aria-label={`Pilih biaya ${expense.description}`} className="mt-1 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" />}
                                    <div>
                                    <CategoryBadge
                                        category={expense.category}
                                    />
                                    <p className="mt-2 text-lg font-bold text-slate-900">
                                        {expense.formatted_amount}
                                    </p>
                                    </div>
                                </div>
                                <ExpenseActions
                                    expense={expense}
                                    onEdit={openEditModal}
                                    onDelete={requestDelete}
                                    can={can}
                                />
                            </div>
                            <p className="mt-3 text-sm text-slate-600">
                                {expense.description}
                            </p>
                            <p className="mt-2 flex items-center gap-1.5 text-xs text-slate-400">
                                <i className="fi fi-rr-calendar" />
                                {expense.formatted_date}
                            </p>
                        </article>
                    ))}
                    {expenses.data.length === 0 && <EmptyState />}
                </div>

                {expenses.links.length > 3 && (
                    <div className="flex justify-center border-t border-slate-100 px-4 py-4 sm:justify-end sm:px-6">
                        <Pagination links={expenses.links} />
                    </div>
                )}
            </div>

            <ExpenseFormModal
                show={modalOpen}
                onClose={() => setModalOpen(false)}
                expense={editingExpense}
                categories={categories}
            />

            <PasswordConfirmDialog
                show={Boolean(deleteTarget)}
                onClose={() => !deleting && setDeleteTarget(null)}
                onConfirm={confirmDelete}
                processing={deleting}
                errors={deleteErrors}
                title={deleteTarget?.count > 1 ? 'Hapus biaya terpilih' : 'Hapus biaya'}
                message={deleteTarget?.description ? `Biaya “${deleteTarget.description}” akan dihapus dari laporan. Bukti tetap disimpan untuk audit.` : 'Seluruh biaya terpilih akan dihapus dari laporan. Bukti tetap disimpan untuk audit.'}
                count={deleteTarget?.count ?? 1}
                totalLabel={`Rp ${Number(deleteTarget?.total ?? 0).toLocaleString('id-ID')}`}
                actionLabel="Konfirmasi penghapusan"
                reasonLabel="Alasan penghapusan"
                reasonPlaceholder="Contoh: data duplikat atau salah input nominal…"
            />
        </AdminLayout>
    );
}

function ExpenseActions({ expense, onEdit, onDelete, can }) {
    return (
        <div className="flex items-center justify-end gap-1">
            {expense.receipt_url && (
                <a
                    href={expense.receipt_url}
                    target="_blank"
                    rel="noreferrer"
                    title="Lihat bukti"
                    className="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-600"
                >
                    <i className="fi fi-rr-picture" />
                </a>
            )}
            {can('expenses.edit') && (
                <button
                    type="button"
                    title="Edit biaya"
                    onClick={() => onEdit(expense)}
                    className="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600"
                >
                    <i className="fi fi-rr-pencil" />
                </button>
            )}
            {can('expenses.delete') && (
                <button
                    type="button"
                    title="Hapus biaya"
                    onClick={() => onDelete(expense)}
                    className="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                >
                    <i className="fi fi-rr-trash" />
                </button>
            )}
        </div>
    );
}

function EmptyState() {
    return (
        <div className="px-6 py-16 text-center">
            <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-50 text-slate-400">
                <i className="fi fi-rr-receipt text-xl" />
            </span>
            <p className="mt-4 text-sm font-medium text-slate-600">
                Belum ada biaya
            </p>
            <p className="mt-1 text-sm text-slate-400">
                Tambahkan biaya operasional pertama Anda.
            </p>
        </div>
    );
}
