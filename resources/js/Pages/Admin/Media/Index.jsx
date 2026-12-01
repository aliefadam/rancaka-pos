import Breadcrumb from '@/Components/Breadcrumb';
import { useToast } from '@/Contexts/ToastContext';
import AdminLayout from '@/Layouts/AdminLayout';
import { Dialog, DialogPanel, DialogTitle } from '@headlessui/react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';

const acceptedTypes = 'image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime';
const allowedTypes = acceptedTypes.split(',');
const maxFileBytes = 500 * 1024 * 1024;
const formatBytes = (bytes) => {
    if (!bytes) return '0 B';
    const unit = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), 3);
    return `${(bytes / 1024 ** unit).toLocaleString('id-ID', { maximumFractionDigits: 2 })} ${['B', 'KB', 'MB', 'GB'][unit]}`;
};

export default function Index({ folder, breadcrumbs, entries, usedBytes, limitBytes }) {
    const toast = useToast();
    const fileInput = useRef(null);
    const [fileError, setFileError] = useState('');
    const [preview, setPreview] = useState(null);
    const [deleting, setDeleting] = useState(false);
    const folderForm = useForm({ parent_id: folder.id, name: '' });
    const uploadForm = useForm({ parent_id: folder.id, files: [] });
    const uploading = uploadForm.processing;
    const folders = entries.filter((entry) => entry.type === 'folder');
    const files = entries.filter((entry) => entry.type === 'file');
    const percent = Math.min(100, Math.max(0, (usedBytes / limitBytes) * 100));
    const uploadErrors = Object.entries(uploadForm.errors)
        .filter(([key]) => key === 'files' || key.startsWith('files.'))
        .map(([, message]) => message);

    const createFolder = (event) => {
        event.preventDefault();
        folderForm.transform((data) => ({ ...data, parent_id: folder.id }));
        folderForm.post(route('admin.media.folders.store'), {
            preserveScroll: true,
            onSuccess: () => {
                folderForm.reset('name');
                toast.success('Folder berhasil dibuat.');
            },
            onError: () => toast.error('Folder belum dibuat. Periksa nama folder.'),
        });
    };

    const selectFiles = (event) => {
        const selected = Array.from(event.target.files ?? []);
        setFileError('');
        uploadForm.clearErrors();
        uploadForm.setData('files', selected);
        if (selected.length > 10) setFileError('Maksimal 10 file dalam satu unggahan.');
        else if (selected.some((file) => !allowedTypes.includes(file.type)))
            setFileError('Format file harus JPEG, PNG, WebP, MP4, WebM, atau QuickTime.');
        else if (selected.some((file) => file.size > maxFileBytes))
            setFileError('Ukuran setiap file maksimal 500 MB.');
    };

    const upload = (event) => {
        event.preventDefault();
        if (fileError || !uploadForm.data.files.length) return;
        uploadForm.transform((data) => ({ ...data, parent_id: folder.id }));
        uploadForm.post(route('admin.media.files.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                uploadForm.reset('files');
                if (fileInput.current) fileInput.current.value = '';
                toast.success('File berhasil diunggah.');
            },
            onError: () => toast.error('Unggahan gagal. Periksa file dan kapasitas tersedia.'),
        });
    };

    const remove = (entry) => {
        const message = entry.type === 'folder'
            ? `Hapus folder “${entry.name}” beserta seluruh isi di dalamnya? Tindakan ini tidak dapat dibatalkan.`
            : `Hapus file “${entry.name}”? Tindakan ini tidak dapat dibatalkan.`;
        if (!window.confirm(message)) return;
        setDeleting(true);
        router.delete(route('admin.media.destroy', entry.id), {
            preserveScroll: true,
            onSuccess: () => toast.success('Item berhasil dihapus.'),
            onError: () => toast.error('Item gagal dihapus.'),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <AdminLayout header="Media Manager">
            <Head title="Media Manager" />
            <Breadcrumb
                homeHref={route('admin.dashboard')}
                items={[
                    { label: 'Media Manager', href: route('admin.media.index') },
                    ...breadcrumbs.slice(1).map((item) => ({
                        label: item.name,
                        href: route('admin.media.index', { folder: item.id }),
                    })),
                    ...(breadcrumbs.length === 1 ? [{ label: folder.name }] : []),
                ]}
            />

            <div className="max-w-7xl space-y-5">
                <section className="relative overflow-hidden rounded-3xl bg-slate-950 px-5 py-7 text-white shadow-xl shadow-slate-900/10 sm:px-8 sm:py-9">
                    <div className="absolute -right-12 -top-16 h-48 w-48 rounded-full bg-indigo-500/20 blur-2xl" />
                    <div className="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <span className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.2em] text-indigo-200">
                                <i className="fi fi-rr-picture" /> Perpustakaan media
                            </span>
                            <h1 className="mt-4 text-2xl font-black tracking-tight sm:text-3xl">{folder.name}</h1>
                            <p className="mt-2 text-sm text-slate-300">Simpan dan kelola gambar serta video dalam folder.</p>
                        </div>
                        <div className="w-full rounded-2xl border border-white/10 bg-white/5 p-4 sm:w-72">
                            <div className="flex justify-between gap-2 text-xs font-bold">
                                <span>Kapasitas terpakai</span>
                                <span>{Math.round(percent)}%</span>
                            </div>
                            <div className="mt-3 h-2 overflow-hidden rounded-full bg-white/15" role="progressbar" aria-label="Kapasitas terpakai" aria-valuenow={Math.round(percent)} aria-valuemin={0} aria-valuemax={100}>
                                <div className="h-full rounded-full bg-indigo-400" style={{ width: `${percent}%` }} />
                            </div>
                            <p className="mt-2 text-xs text-slate-300">{formatBytes(usedBytes)} dari {formatBytes(limitBytes)} (10 GB)</p>
                        </div>
                    </div>
                </section>

                <div className="grid gap-5 lg:grid-cols-2">
                    <form onSubmit={createFolder} className="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-sm shadow-slate-200/40 sm:p-6">
                        <h2 className="text-base font-black text-slate-900"><i className="fi fi-rr-folder-add mr-2 text-indigo-600" />Buat folder</h2>
                        <p className="mt-1 text-xs text-slate-500">Atur file dalam folder baru di lokasi ini.</p>
                        <label htmlFor="folder-name" className="mt-5 block text-xs font-bold text-slate-700">Nama folder</label>
                        <div className="mt-2 flex flex-col gap-2 sm:flex-row">
                            <input id="folder-name" type="text" maxLength={255} required value={folderForm.data.name} onChange={(event) => folderForm.setData('name', event.target.value)} disabled={uploading || folderForm.processing || deleting} placeholder="Contoh: Produk terbaru" className="min-w-0 flex-1 rounded-xl border-slate-200 text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:opacity-50" />
                            <button type="submit" disabled={uploading || folderForm.processing || deleting || !folderForm.data.name.trim()} className="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">{folderForm.processing ? 'Membuat...' : 'Buat Folder'}</button>
                        </div>
                        {(folderForm.errors.name || folderForm.errors.parent_id) && <p className="mt-2 text-xs text-rose-600" role="alert">{folderForm.errors.name || folderForm.errors.parent_id}</p>}
                    </form>

                    <form onSubmit={upload} className="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-sm shadow-slate-200/40 sm:p-6">
                        <h2 className="text-base font-black text-slate-900"><i className="fi fi-rr-cloud-upload mr-2 text-indigo-600" />Unggah media</h2>
                        <p className="mt-1 text-xs text-slate-500">JPEG, PNG, WebP, MP4, WebM, MOV · Maksimal 500 MB per file, 10 file per unggahan.</p>
                        <div className="mt-5 flex flex-col gap-2 sm:flex-row sm:items-center">
                            <input ref={fileInput} type="file" multiple accept={acceptedTypes} onChange={selectFiles} disabled={uploading || folderForm.processing || deleting} aria-label="Pilih gambar atau video" className="min-w-0 flex-1 text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2.5 file:font-bold file:text-indigo-700 hover:file:bg-indigo-100 disabled:opacity-50" />
                            <button type="submit" disabled={uploading || folderForm.processing || deleting || !!fileError || !uploadForm.data.files.length} className="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">{uploading ? 'Mengunggah...' : 'Unggah File'}</button>
                        </div>
                        {!!uploadForm.data.files.length && <p className="mt-2 text-xs text-slate-500">{uploadForm.data.files.length} file dipilih · {formatBytes(uploadForm.data.files.reduce((total, file) => total + file.size, 0))}</p>}
                        {uploading && <div className="mt-3" role="status"><div className="flex justify-between text-xs font-bold text-indigo-700"><span>Progres unggahan</span><span>{uploadForm.progress?.percentage ?? 0}%</span></div><div className="mt-1 h-2 overflow-hidden rounded-full bg-indigo-100"><div className="h-full rounded-full bg-indigo-600 transition-all" style={{ width: `${uploadForm.progress?.percentage ?? 0}%` }} /></div></div>}
                        {(fileError || uploadForm.errors.parent_id || uploadErrors.length > 0) && <div className="mt-2 space-y-1 text-xs text-rose-600" role="alert">{[fileError, uploadForm.errors.parent_id, ...uploadErrors].filter(Boolean).map((error, index) => <p key={`${index}-${error}`}>{error}</p>)}</div>}
                    </form>
                </div>

                <section className="rounded-3xl border border-slate-200/70 bg-white p-5 shadow-sm shadow-slate-200/40 sm:p-6">
                    <h2 className="text-base font-black text-slate-900">Isi folder <span className="ml-1 text-sm font-medium text-slate-400">({entries.length})</span></h2>
                    {!entries.length && <div className="py-14 text-center"><i className="fi fi-rr-folder-open text-4xl text-slate-300" /><p className="mt-3 text-sm text-slate-500">Folder ini masih kosong. Buat folder atau unggah media untuk memulai.</p></div>}
                    {!!folders.length && <div className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">{folders.map((entry) => <div key={entry.id} className="flex min-w-0 items-center gap-3 rounded-2xl border border-slate-200 p-3 transition hover:border-indigo-200 hover:bg-indigo-50/40"><Link href={route('admin.media.index', { folder: entry.id })} className="flex min-w-0 flex-1 items-center gap-3" aria-label={`Buka folder ${entry.name}`}><span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-xl text-indigo-600"><i className="fi fi-rr-folder" /></span><span className="truncate text-sm font-bold text-slate-800" title={entry.name}>{entry.name}</span></Link><button type="button" onClick={() => remove(entry)} disabled={uploading || deleting} aria-label={`Hapus folder ${entry.name}`} className="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600 disabled:opacity-50"><i className="fi fi-rr-trash" /></button></div>)}</div>}
                    {!!files.length && <div className="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">{files.map((entry) => {
                        const image = entry.mime_type?.startsWith('image/');
                        return <article key={entry.id} className="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white"><button type="button" onClick={() => setPreview(entry)} className="flex h-40 w-full items-center justify-center overflow-hidden bg-slate-100 text-indigo-500 transition hover:bg-slate-200" aria-label={`Pratinjau ${entry.name}`}>{image ? <img src={route('admin.media.preview', entry.id)} alt={entry.name} loading="lazy" className="h-full w-full object-cover" /> : <i className="fi fi-rr-play-circle text-5xl" />}</button><div className="p-3"><p className="truncate text-sm font-bold text-slate-800" title={entry.name}>{entry.name}</p><p className="mt-1 text-xs text-slate-500">{formatBytes(entry.size)}</p><div className="mt-3 flex items-center gap-2"><a href={route('admin.media.download', entry.id)} className="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50" aria-label={`Unduh ${entry.name}`}><i className="fi fi-rr-download mr-1" />Unduh</a><button type="button" onClick={() => remove(entry)} disabled={uploading || deleting} className="rounded-lg px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50 disabled:opacity-50" aria-label={`Hapus ${entry.name}`}>Hapus</button></div></div></article>;
                    })}</div>}
                </section>
            </div>

            <Dialog open={!!preview} onClose={() => setPreview(null)} className="relative z-50">
                <div className="fixed inset-0 bg-slate-950/80" aria-hidden="true" />
                <div className="fixed inset-0 flex items-center justify-center overflow-y-auto p-4">
                    <DialogPanel className="w-full max-w-4xl rounded-2xl bg-white p-4 shadow-xl sm:p-6">
                        <div className="flex items-center justify-between gap-4"><DialogTitle className="min-w-0 truncate text-base font-bold text-slate-900">{preview?.name}</DialogTitle><button type="button" onClick={() => setPreview(null)} aria-label="Tutup pratinjau" className="rounded-lg p-2 text-slate-500 hover:bg-slate-100"><i className="fi fi-rr-cross-small" /></button></div>
                        {preview && (preview.mime_type?.startsWith('image/') ? <img src={route('admin.media.preview', preview.id)} alt={preview.name} className="mt-4 max-h-[75vh] w-full object-contain" /> : <video key={preview.id} src={route('admin.media.preview', preview.id)} controls preload="metadata" className="mt-4 max-h-[75vh] w-full rounded-xl bg-black">Browser tidak mendukung pemutaran video.</video>)}
                    </DialogPanel>
                </div>
            </Dialog>
        </AdminLayout>
    );
}
