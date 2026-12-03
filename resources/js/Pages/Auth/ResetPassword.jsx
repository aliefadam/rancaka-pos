import BrandLogo from '@/Components/BrandLogo';
import { Head, Link, useForm } from '@inertiajs/react';

export default function ResetPassword({ token, email }) {
    const { data, setData, post, processing, errors, clearErrors } = useForm({ token, email: email || '', password: '', password_confirmation: '' });
    const update = (field, value) => { setData(field, value); clearErrors(field); if (field === 'password_confirmation') clearErrors('password'); };

    const submit = (event) => {
        event.preventDefault();
        post(route('password.update'), { onFinish: () => { setData('password', ''); setData('password_confirmation', ''); } });
    };

    return (
        <main className="flex min-h-screen items-center justify-center bg-slate-50 px-6 py-12 dark:bg-slate-950">
            <Head title="Atur ulang password" />
            <section className="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm dark:bg-slate-900">
                <BrandLogo className="mb-8 h-10 w-36" />
                <h1 className="text-2xl font-bold text-slate-900 dark:text-white">Atur ulang password</h1>
                <form onSubmit={submit} className="mt-6 space-y-4">
                    {[
                        { name: 'email', label: 'Email pemilik', type: 'email', autoComplete: 'email' },
                        { name: 'password', label: 'Password baru', type: 'password', autoComplete: 'new-password' },
                        { name: 'password_confirmation', label: 'Ulangi password baru', type: 'password', autoComplete: 'new-password' },
                    ].map(({ name, label, type, autoComplete }) => (
                        <div key={name}>
                            <label htmlFor={name} className="block text-sm font-medium text-slate-700 dark:text-slate-200">{label}</label>
                            <input id={name} type={type} autoComplete={autoComplete} value={data[name]} onChange={(e) => update(name, e.target.value)} className="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-white" />
                            {errors[name] && <p className="mt-1 text-sm text-red-600">{errors[name]}</p>}
                        </div>
                    ))}
                    <p className="text-sm text-slate-600 dark:text-slate-300">Gunakan sedikitnya 8 karakter.</p>
                    <button disabled={processing} className="w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-semibold text-white disabled:opacity-60">Simpan password baru</button>
                </form>
                <Link href={route('password.request')} className="mt-6 block text-center text-sm font-semibold text-indigo-600">Minta tautan baru</Link>
            </section>
        </main>
    );
}
