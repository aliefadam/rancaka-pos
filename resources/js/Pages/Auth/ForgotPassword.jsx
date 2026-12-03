import BrandLogo from '@/Components/BrandLogo';
import { Head, Link, useForm } from '@inertiajs/react';

export default function ForgotPassword({ status, googleAuthEnabled, supportWhatsappUrl }) {
    const { data, setData, post, processing, errors, clearErrors } = useForm({ identifier: '' });

    const submit = (event) => {
        event.preventDefault();
        post(route('password.email'));
    };

    return (
        <main className="flex min-h-screen items-center justify-center bg-slate-50 px-6 py-12 dark:bg-slate-950">
            <Head title="Lupa password" />
            <section className="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm dark:bg-slate-900">
                <BrandLogo className="mb-8 h-10 w-36" />
                <h1 className="text-2xl font-bold text-slate-900 dark:text-white">Lupa password?</h1>
                <p className="mt-2 text-sm text-slate-600 dark:text-slate-300">Masukkan email atau username pemilik toko. Kami akan mengirim tautan ke email pemilik yang terdaftar.</p>
                {status && <p className="mt-5 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">{status}</p>}
                <form onSubmit={submit} className="mt-6 space-y-4">
                    <div>
                        <label htmlFor="identifier" className="block text-sm font-medium text-slate-700 dark:text-slate-200">Email atau username pemilik</label>
                        <input id="identifier" value={data.identifier} onChange={(e) => { setData('identifier', e.target.value); clearErrors('identifier'); }} autoComplete="username" autoFocus className="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" placeholder="Masukkan email atau username" />
                        {errors.identifier && <p className="mt-1 text-sm text-red-600">{errors.identifier}</p>}
                    </div>
                    <button disabled={processing} className="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white disabled:opacity-60">Kirim tautan pengaturan ulang</button>
                </form>
                <div className="mt-6 space-y-2 text-sm text-slate-600 dark:text-slate-300">
                    <p>Karyawan dapat meminta pemilik toko mengatur ulang password dari menu karyawan.</p>
                    {googleAuthEnabled && <p>Anda juga dapat mencoba <Link href={route('login')} className="font-semibold text-indigo-600">Masuk dengan Google</Link>.</p>}
                    {supportWhatsappUrl && <p>Masih kesulitan? <a href={supportWhatsappUrl} target="_blank" rel="noreferrer" className="font-semibold text-indigo-600">Hubungi bantuan lewat WhatsApp</a>.</p>}
                </div>
                <Link href={route('login')} className="mt-6 block text-center text-sm font-semibold text-indigo-600">Kembali ke halaman masuk</Link>
            </section>
        </main>
    );
}
