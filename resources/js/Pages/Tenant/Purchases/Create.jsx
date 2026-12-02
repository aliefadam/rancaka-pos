import LocalizedDateInput from '@/Components/LocalizedDateInput';
import Breadcrumb from '@/Components/Breadcrumb';
import ConfirmDialog from '@/Components/ConfirmDialog';
import FileDropzone from '@/Components/FileDropzone';
import MoneyInput from '@/Components/MoneyInput';
import Select from '@/Components/Select';
import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { shouldWarnAboutPurchaseDraft } from './purchaseDraftGuard.mjs';
const money = (v) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(v || 0);
const today = new Date().toLocaleDateString('en-CA');
const proofAccept =
    'image/jpeg,image/png,image/webp,application/pdf,.jpg,.jpeg,.png,.webp,.pdf';
const maxProofSize = 12 * 1024 * 1024;
const maxProofSizeByType = { 'application/pdf': 2 * 1024 * 1024 };
export default function Create({
    suppliers,
    products,
    rawMaterials,
    openingCostCount = 0,
    canSetOpeningCosts = false,
}) {
    const form = useForm({
        supplier_id: '',
        purchase_date: today,
        supplier_invoice_number: '',
        payment_term: 'paid',
        due_date: '',
        items: [
            { item_type: 'product', item_id: '', quantity: 1, unit_cost: '' },
        ],
        discount_amount: '',
        additional_cost_amount: '',
        additional_cost_note: '',
        initial_payment_amount: 0,
        initial_payment_method: 'cash',
        initial_reference_number: '',
        installments: [],
        supplier_invoice: null,
        initial_payment_proof: null,
        note: '',
    });
    const draft = useRef({ isDirty: false, processing: false, saved: false });
    const submissionVisit = useRef(null);
    const pendingVisit = useRef(null);
    const leaving = useRef(false);
    const [confirmLeaving, setConfirmLeaving] = useState(false);
    draft.current.isDirty = form.isDirty;
    draft.current.processing = form.processing;

    useEffect(() => {
        const removeBefore = router.on('before', (event) => {
            if (
                !leaving.current &&
                !event.detail.visit.prefetch &&
                shouldWarnAboutPurchaseDraft(
                    draft.current,
                    event.detail.visit,
                    submissionVisit.current,
                )
            ) {
                event.preventDefault();
                pendingVisit.current = event.detail.visit;
                setConfirmLeaving(true);
            }
        });
        const beforeUnload = (event) => {
            if (shouldWarnAboutPurchaseDraft(draft.current)) {
                event.preventDefault();
                event.returnValue = '';
            }
        };
        window.addEventListener('beforeunload', beforeUnload);

        return () => {
            removeBefore();
            window.removeEventListener('beforeunload', beforeUnload);
        };
    }, []);

    const leavePage = () => {
        const visit = pendingVisit.current;
        pendingVisit.current = null;
        setConfirmLeaving(false);
        if (!visit) return;

        leaving.current = true;
        try {
            router.visit(visit.url, visit);
        } finally {
            leaving.current = false;
        }
    };

    const updateField = (field, value) => {
        draft.current.saved = false;
        form.setData(field, value);
        form.clearErrors(field);
    };
    const subtotal = form.data.items.reduce(
        (s, i) => s + (Number(i.quantity) || 0) * (Number(i.unit_cost) || 0),
        0,
    );
    const total = Math.max(
        0,
        subtotal -
            Number(form.data.discount_amount || 0) +
            Number(form.data.additional_cost_amount || 0),
    );
    const initial =
        form.data.payment_term === 'paid'
            ? total
            : Number(form.data.initial_payment_amount || 0);
    const balance = total - initial;
    const setItem = (idx, key, value) => {
        updateField(
            'items',
            form.data.items.map((i, n) =>
                n === idx ? { ...i, [key]: value } : i,
            ),
        );
        form.clearErrors(`items.${idx}.${key}`);
    };
    const selectItem = (idx, item, value) => {
        const selected = options(item.item_type).find(
            (entry) => String(entry.id) === String(value),
        );
        updateField(
            'items',
            form.data.items.map((row, rowIndex) =>
                rowIndex === idx
                    ? {
                          ...row,
                          item_id: value,
                          unit_cost: selected?.last_unit_cost ?? '',
                      }
                    : row,
            ),
        );
        form.clearErrors(`items.${idx}.item_id`, `items.${idx}.unit_cost`);
    };
    const options = (type) => (type === 'product' ? products : rawMaterials);
    const submit = (e) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            initial_payment_amount:
                data.payment_term === 'paid'
                    ? total
                    : data.payment_term === 'credit'
                      ? 0
                      : data.initial_payment_amount,
        }));
        form.post(route('tenant.purchases.store'), {
            forceFormData: true,
            onBefore: (visit) => {
                // Only this POST bypasses the warning, not navigation during saving.
                submissionVisit.current = visit;
            },
            onSuccess: () => {
                draft.current.saved = true;
                submissionVisit.current = null;
            },
            onError: () => {
                submissionVisit.current = null;
            },
            onCancel: () => {
                submissionVisit.current = null;
            },
        });
    };
    return (
        <AdminLayout header="Catat Belanja Stok">
            <Head title="Catat Belanja Stok" />
            <Breadcrumb
                items={[
                    { label: 'Belanja & Biaya' },
                    {
                        label: 'Belanja stok',
                        href: route('tenant.purchases.index'),
                    },
                    { label: 'Catat baru' },
                ]}
            />
            <form onSubmit={submit} className="max-w-6xl space-y-5">
                <div className="flex items-end justify-between">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[.2em] text-indigo-600">
                            Dokumen baru
                        </p>
                        <h2 className="mt-1 text-2xl font-bold text-slate-900">
                            Catat belanja stok
                        </h2>
                    </div>
                    <Link
                        href={route('tenant.purchases.index')}
                        className="text-sm font-medium text-slate-500"
                    >
                        Batal
                    </Link>
                </div>
                {Object.keys(form.errors).length > 0 && (
                    <div className="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                        {Object.values(form.errors)[0]}
                    </div>
                )}
                {openingCostCount > 0 && (
                    <div className="flex items-start justify-between gap-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                        <div className="flex min-w-0 items-start gap-3">
                            <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                                <i className="fi fi-rr-triangle-warning" />
                            </span>
                            <div>
                                <p className="font-bold">
                                    {openingCostCount} bahan baku belum memiliki
                                    Modal per item awal
                                </p>
                                <p className="mt-1 leading-5 text-amber-800">
                                    {canSetOpeningCosts
                                        ? 'Tetapkan Modal per item terlebih dahulu agar bahan baku tersebut dapat diterima dalam belanja stok.'
                                        : 'Hubungi owner untuk menetapkan Modal per item sebelum bahan baku tersebut diterima.'}
                                </p>
                            </div>
                        </div>
                        {canSetOpeningCosts && (
                            <Link
                                href={route(
                                    'tenant.purchases.opening-costs.index',
                                )}
                                className="shrink-0 rounded-lg bg-amber-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-amber-700"
                            >
                                Atur Modal per item
                            </Link>
                        )}
                    </div>
                )}
                <section className="grid gap-4 rounded-2xl border border-slate-200/70 bg-white p-5 shadow-sm shadow-slate-200/40 md:grid-cols-3">
                    <label className="text-sm text-slate-600">
                        Pemasok *
                        <Select
                            value={form.data.supplier_id}
                            onChange={(value) =>
                                updateField('supplier_id', value)
                            }
                            options={suppliers.map((supplier) => ({
                                value: String(supplier.id),
                                label: supplier.name,
                            }))}
                            placeholder="Pilih pemasok"
                            searchPlaceholder="Cari pemasok..."
                            className="mt-1 w-full"
                        />
                    </label>
                    <label className="text-sm text-slate-600">
                        Tanggal belanja stok *
                        <LocalizedDateInput
                            max={today}
                            value={form.data.purchase_date}
                            onChange={(value) =>
                                updateField('purchase_date', value)
                            }
                            className="mt-1 w-full rounded-xl border-slate-200"
                        />
                    </label>
                    <label className="text-sm text-slate-600">
                        No. faktur pemasok
                        <input
                            value={form.data.supplier_invoice_number}
                            onChange={(e) =>
                                updateField(
                                    'supplier_invoice_number',
                                    e.target.value,
                                )
                            }
                            className="mt-1 w-full rounded-xl border-slate-200"
                        />
                    </label>
                </section>
                <section className="rounded-2xl border border-slate-200/70 bg-white shadow-sm shadow-slate-200/40">
                    <div className="flex items-center justify-between border-b p-5">
                        <div>
                            <h3 className="font-bold text-slate-900">
                                Barang diterima
                            </h3>
                            <p className="text-xs text-slate-500">
                                Produk dan bahan baku boleh dicampur.
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={() =>
                                updateField('items', [
                                    ...form.data.items,
                                    {
                                        item_type: 'product',
                                        item_id: '',
                                        quantity: 1,
                                        unit_cost: '',
                                    },
                                ])
                            }
                            className="rounded-lg border border-indigo-200 px-3 py-2 text-sm font-semibold text-indigo-700"
                        >
                            + Baris
                        </button>
                    </div>
                    <div className="space-y-3 p-5">
                        {form.data.items.map((item, idx) => (
                            <div
                                key={idx}
                                className="grid gap-3 rounded-xl bg-slate-50 p-3 md:grid-cols-[150px_1fr_120px_170px_40px]"
                            >
                                <Select
                                    value={item.item_type}
                                    onChange={(nextType) => {
                                        updateField(
                                            'items',
                                            form.data.items.map(
                                                (row, rowIndex) =>
                                                    rowIndex === idx
                                                        ? {
                                                              ...row,
                                                              item_type:
                                                                  nextType,
                                                              item_id: '',
                                                              unit_cost: '',
                                                              quantity:
                                                                  nextType ===
                                                                  'product'
                                                                      ? Math.max(
                                                                            1,
                                                                            Math.ceil(
                                                                                Number(
                                                                                    row.quantity,
                                                                                ) ||
                                                                                    1,
                                                                            ),
                                                                        )
                                                                      : row.quantity,
                                                          }
                                                        : row,
                                            ),
                                        );
                                        form.clearErrors(
                                            `items.${idx}.item_type`,
                                            `items.${idx}.item_id`,
                                            `items.${idx}.unit_cost`,
                                            ...(nextType === 'product'
                                                ? [`items.${idx}.quantity`]
                                                : []),
                                        );
                                    }}
                                    options={[
                                        { value: 'product', label: 'Produk' },
                                        {
                                            value: 'raw_material',
                                            label: 'Bahan baku',
                                        },
                                    ]}
                                    searchPlaceholder="Cari tipe..."
                                />
                                <Select
                                    value={item.item_id}
                                    onChange={(value) =>
                                        selectItem(idx, item, value)
                                    }
                                    options={options(item.item_type).map(
                                        (entry) => ({
                                            value: String(entry.id),
                                            label: `${entry.name} · stok ${entry.stock} ${entry.unit || 'pcs'}${item.item_type === 'raw_material' && Number(entry.stock) > 0 && !entry.opening_cost_confirmed_at ? ' · Modal per item belum siap' : ''}`,
                                        }),
                                    )}
                                    placeholder="Pilih barang"
                                    searchPlaceholder="Cari barang..."
                                    autoFocusSearch
                                />
                                <label className="text-xs font-medium text-slate-600">
                                    Jumlah
                                    <input
                                        type="number"
                                        step={
                                            item.item_type === 'product'
                                                ? 1
                                                : 0.01
                                        }
                                        min={
                                            item.item_type === 'product'
                                                ? 1
                                                : 0.01
                                        }
                                        value={item.quantity}
                                        onChange={(e) =>
                                            setItem(
                                                idx,
                                                'quantity',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 w-full rounded-lg border-slate-200 text-sm"
                                        placeholder="Isi jumlah"
                                    />
                                    {form.errors[`items.${idx}.quantity`] && (
                                        <span className="mt-1 block text-rose-600">
                                            {
                                                form.errors[
                                                    `items.${idx}.quantity`
                                                ]
                                            }
                                        </span>
                                    )}
                                </label>
                                <label className="text-xs font-medium text-slate-600">
                                    Harga beli per item
                                    <input
                                        type="number"
                                        inputMode="decimal"
                                        min="0"
                                        step="any"
                                        value={item.unit_cost}
                                        onChange={(e) =>
                                            setItem(
                                                idx,
                                                'unit_cost',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1 w-full rounded-lg border-slate-200 text-sm"
                                        placeholder="Isi harga beli"
                                    />
                                    {form.errors[`items.${idx}.unit_cost`] && (
                                        <span className="mt-1 block text-rose-600">
                                            {
                                                form.errors[
                                                    `items.${idx}.unit_cost`
                                                ]
                                            }
                                        </span>
                                    )}
                                </label>
                                <button
                                    type="button"
                                    disabled={form.data.items.length === 1}
                                    onClick={() =>
                                        updateField(
                                            'items',
                                            form.data.items.filter(
                                                (_, n) => n !== idx,
                                            ),
                                        )
                                    }
                                    className="text-rose-500 disabled:opacity-30"
                                >
                                    ✕
                                </button>
                            </div>
                        ))}
                    </div>
                </section>
                <div className="grid gap-5 lg:grid-cols-[1fr_380px]">
                    <section className="space-y-4 rounded-2xl border border-slate-200/70 bg-white p-5 shadow-sm shadow-slate-200/40">
                        <h3 className="font-bold">Pembayaran</h3>
                        <div className="grid grid-cols-3 gap-2">
                            {[
                                ['paid', 'Lunas'],
                                ['credit', 'Tempo'],
                                ['installment', 'Cicilan'],
                            ].map(([v, l]) => (
                                <button
                                    key={v}
                                    type="button"
                                    onClick={() =>
                                        updateField('payment_term', v)
                                    }
                                    className={`rounded-xl border p-3 text-sm font-semibold ${form.data.payment_term === v ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-slate-200'}`}
                                >
                                    {l}
                                </button>
                            ))}
                        </div>
                        {form.data.payment_term !== 'paid' && (
                            <label className="block text-sm text-slate-600">
                                Jatuh tempo akhir *
                                <LocalizedDateInput
                                    min={form.data.purchase_date}
                                    value={form.data.due_date}
                                    onChange={(value) =>
                                        updateField('due_date', value)
                                    }
                                    className="mt-1 w-full rounded-xl border-slate-200"
                                />
                            </label>
                        )}
                        {form.data.payment_term === 'installment' && (
                            <label className="block text-sm text-slate-600">
                                Pembayaran awal *
                                <MoneyInput
                                    min="1"
                                    max={Math.max(1, total - 1)}
                                    value={form.data.initial_payment_amount}
                                    onValueChange={(value) =>
                                        updateField(
                                            'initial_payment_amount',
                                            value,
                                        )
                                    }
                                    className="mt-1 w-full rounded-xl border-slate-200"
                                />
                            </label>
                        )}
                        {form.data.payment_term === 'installment' && (
                            <div className="rounded-xl border border-slate-200 p-3">
                                <div className="flex items-center justify-between gap-3">
                                    <div>
                                        <b className="text-sm">
                                            Jadwal termin opsional
                                        </b>
                                        <p className="text-xs text-slate-500">
                                            Kosongkan untuk satu jatuh tempo
                                            akhir.
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            updateField('installments', [
                                                ...form.data.installments,
                                                {
                                                    due_date:
                                                        form.data.due_date,
                                                    amount: Math.max(
                                                        0,
                                                        balance -
                                                            form.data.installments.reduce(
                                                                (sum, row) =>
                                                                    sum +
                                                                    Number(
                                                                        row.amount ||
                                                                            0,
                                                                    ),
                                                                0,
                                                            ),
                                                    ),
                                                },
                                            ])
                                        }
                                        className="shrink-0 text-sm font-semibold text-indigo-600"
                                    >
                                        + Termin
                                    </button>
                                </div>
                                {form.data.installments.map((row, index) => (
                                    <div
                                        key={index}
                                        className="mt-3 grid gap-2 rounded-xl bg-slate-50/70 p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                                    >
                                        <label className="text-xs font-medium text-slate-500">
                                            Jatuh tempo
                                            <LocalizedDateInput
                                                min={form.data.purchase_date}
                                                value={row.due_date}
                                                onChange={(value) => {
                                                    updateField(
                                                        'installments',
                                                        form.data.installments.map((item, itemIndex) =>
                                                            itemIndex === index ? { ...item, due_date: value } : item,
                                                        ),
                                                    );
                                                    form.clearErrors(`installments.${index}.due_date`);
                                                }}
                                                className="mt-1 w-full rounded-lg border-slate-200 text-sm"
                                            />
                                        </label>
                                        <label className="text-xs font-medium text-slate-500">
                                            Nominal
                                            <MoneyInput
                                                min="1"
                                                value={row.amount}
                                                onValueChange={(value) =>
                                                    updateField(
                                                        'installments',
                                                        form.data.installments.map(
                                                            (
                                                                item,
                                                                itemIndex,
                                                            ) =>
                                                                itemIndex ===
                                                                index
                                                                    ? {
                                                                          ...item,
                                                                          amount: value,
                                                                      }
                                                                    : item,
                                                        ),
                                                    )
                                                }
                                                className="mt-1 w-full rounded-lg border-slate-200 text-sm"
                                            />
                                        </label>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                updateField(
                                                    'installments',
                                                    form.data.installments.filter(
                                                        (_, itemIndex) =>
                                                            itemIndex !== index,
                                                    ),
                                                )
                                            }
                                            className="flex h-10 items-center justify-center gap-2 rounded-lg border border-rose-100 text-sm font-semibold text-rose-500 transition hover:bg-rose-50 sm:w-10"
                                            aria-label={`Hapus termin ${index + 1}`}
                                        >
                                            <i className="fi fi-rr-trash" />
                                            <span className="sm:hidden">
                                                Hapus termin
                                            </span>
                                        </button>
                                    </div>
                                ))}
                            </div>
                        )}
                        {form.data.payment_term !== 'credit' && (
                            <>
                                <label className="block text-sm text-slate-600">
                                    Metode pembayaran awal
                                    <Select
                                        value={form.data.initial_payment_method}
                                        onChange={(value) =>
                                            updateField(
                                                'initial_payment_method',
                                                value,
                                            )
                                        }
                                        options={[
                                            { value: 'cash', label: 'Tunai' },
                                            {
                                                value: 'transfer',
                                                label: 'Transfer bank',
                                            },
                                            { value: 'qris', label: 'QRIS' },
                                            {
                                                value: 'other',
                                                label: 'Lainnya',
                                            },
                                        ]}
                                        className="mt-1 w-full"
                                        searchPlaceholder="Cari metode..."
                                    />
                                </label>
                                <FileDropzone
                                    label="Bukti pembayaran"
                                    required={
                                        form.data.initial_payment_method !==
                                        'cash'
                                    }
                                    file={form.data.initial_payment_proof}
                                    onFileChange={(file) =>
                                        updateField(
                                            'initial_payment_proof',
                                            file,
                                        )
                                    }
                                    accept={proofAccept}
                                    maxSize={maxProofSize}
                                    maxSizeByType={maxProofSizeByType}
                                    helperText="JPG, PNG, WEBP, atau PDF"
                                    error={form.errors.initial_payment_proof}
                                />
                            </>
                        )}
                    </section>
                    <aside className="rounded-2xl bg-slate-900 p-5 text-white">
                        <h3 className="font-bold">Ringkasan nilai</h3>
                        <div className="mt-5 space-y-3 text-sm">
                            <div className="flex justify-between text-slate-300">
                                <span>Subtotal</span>
                                <b className="text-white">{money(subtotal)}</b>
                            </div>
                            <label className="flex items-center justify-between gap-3 text-slate-300">
                                <span>Diskon</span>
                                <MoneyInput
                                    min="0"
                                    value={form.data.discount_amount}
                                    onValueChange={(value) =>
                                        updateField('discount_amount', value)
                                    }
                                    placeholder="Isi diskon"
                                    className="w-32 rounded-lg border-slate-700 bg-slate-800 text-right text-white placeholder-slate-400"
                                />
                            </label>
                            <label className="flex items-center justify-between gap-3 text-slate-300">
                                <span>Biaya tambahan</span>
                                <MoneyInput
                                    min="0"
                                    value={form.data.additional_cost_amount}
                                    onValueChange={(value) =>
                                        updateField(
                                            'additional_cost_amount',
                                            value,
                                        )
                                    }
                                    placeholder="Isi biaya tambahan"
                                    className="w-32 rounded-lg border-slate-700 bg-slate-800 text-right text-white placeholder-slate-400"
                                />
                            </label>
                            <div className="border-t border-slate-700 pt-4">
                                <div className="flex justify-between text-lg">
                                    <span>Total</span>
                                    <b>{money(total)}</b>
                                </div>
                                {balance > 0 && (
                                    <div className="mt-2 flex justify-between text-amber-300">
                                        <span>Menjadi hutang</span>
                                        <b>{money(balance)}</b>
                                    </div>
                                )}
                            </div>
                        </div>
                        <div className="mt-6">
                            <FileDropzone
                                label="Nota / faktur pemasok"
                                file={form.data.supplier_invoice}
                                onFileChange={(file) =>
                                    updateField('supplier_invoice', file)
                                }
                                accept={proofAccept}
                                maxSize={maxProofSize}
                                maxSizeByType={maxProofSizeByType}
                                helperText="JPG, PNG, WEBP, atau PDF"
                                error={form.errors.supplier_invoice}
                                variant="dark"
                            />
                        </div>
                        <button
                            disabled={form.processing || total <= 0}
                            className="mt-6 w-full rounded-xl bg-indigo-500 px-4 py-3 font-bold text-white disabled:opacity-50"
                        >
                            {form.processing
                                ? 'Memproses...'
                                : 'Posting belanja stok'}
                        </button>
                    </aside>
                </div>
            </form>
            <ConfirmDialog
                show={confirmLeaving}
                title="Belanja stok belum disimpan"
                message="Tinggalkan halaman dan buang isian belanja stok?"
                confirmText="Tinggalkan halaman"
                cancelText="Tetap mengisi"
                onClose={() => {
                    pendingVisit.current = null;
                    setConfirmLeaving(false);
                }}
                onConfirm={leavePage}
            />
        </AdminLayout>
    );
}
