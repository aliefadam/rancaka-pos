import BrandLogo from '@/Components/BrandLogo';
import { Head, router, useForm } from '@inertiajs/react';

export default function NewPassword() {
    const { data, setData, put, processing, errors, clearErrors } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (event) => {
        event.preventDefault();
        put(route('password.new.store'));
    };

    return (
        <div className="flex min-h-screen items-center justify-center bg-slate-50 px-6 py-12 dark:bg-slate-950">
            <Head title="Buat password baru" />
            <main className="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm dark:bg-slate-900">
                <BrandLogo className="mb-8 h-11 w-40 justify-start" />
                <h1 className="text-2xl font-bold text-slate-900 dark:text-white">Buat password baru</h1>
                <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">Password sementara hanya dapat dipakai satu kali. Buat password baru untuk melanjutkan.</p>

                <form onSubmit={submit} className="mt-8 space-y-5">
                    <div>
                        <label htmlFor="current_password" className="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Password sementara</label>
                        <input id="current_password" type="password" autoComplete="current-password" value={data.current_password} onChange={(event) => { setData('current_password', event.target.value); clearErrors('current_password'); }} className="w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-950 dark:text-white" autoFocus required />
                        {errors.current_password && <p className="mt-1 text-sm text-red-600 dark:text-red-400">{errors.current_password}</p>}
                    </div>
                    <div>
                        <label htmlFor="password" className="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Password baru</label>
                        <input id="password" type="password" autoComplete="new-password" value={data.password} onChange={(event) => { setData('password', event.target.value); clearErrors('password'); }} className="w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-950 dark:text-white" required />
                        <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">Minimal 8 karakter dan berbeda dari password sementara.</p>
                        {errors.password && <p className="mt-1 text-sm text-red-600 dark:text-red-400">{errors.password}</p>}
                    </div>
                    <div>
                        <label htmlFor="password_confirmation" className="mb-1.5 block text-sm font-medium text-slate-700 dark:text-slate-200">Ulangi password baru</label>
                        <input id="password_confirmation" type="password" autoComplete="new-password" value={data.password_confirmation} onChange={(event) => { setData('password_confirmation', event.target.value); clearErrors('password', 'password_confirmation'); }} className="w-full rounded-lg border-slate-300 dark:border-slate-700 dark:bg-slate-950 dark:text-white" required />
                    </div>
                    <button type="submit" disabled={processing} className="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">{processing ? 'Menyimpan...' : 'Simpan dan lanjutkan'}</button>
                </form>
                <button type="button" onClick={() => router.post(route('logout'))} className="mt-4 w-full text-sm font-medium text-slate-600 hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">Keluar</button>
            </main>
        </div>
    );
}
