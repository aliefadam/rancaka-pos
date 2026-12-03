import Modal from '@/Components/Modal';
import { Dialog } from '@headlessui/react';
import { useEffect, useState } from 'react';

const whatsappPhone = (phone) => {
    const digits = String(phone ?? '').replace(/\D/g, '');
    if (!digits) return null;
    if (digits.startsWith('62')) return digits;
    if (digits.startsWith('0')) return `62${digits.slice(1)}`;
    return `62${digits}`;
};

export default function TemporaryPasswordModal({ show, onClose, password, username, phone, storeName }) {
    const [copyStatus, setCopyStatus] = useState('');
    useEffect(() => setCopyStatus(''), [password, show]);

    if (!show || !password) return null;

    const number = whatsappPhone(phone);
    const message = `${storeName ? `Akun ${storeName}\n` : ''}Nama pengguna: ${username}\nPassword sementara: ${password}\nSilakan masuk dan segera buat password baru.`;

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(password);
            setCopyStatus('Password tersalin.');
        } catch {
            setCopyStatus('Tidak bisa menyalin otomatis. Pilih dan salin password secara manual.');
        }
    };

    return (
        <Modal show={show} onClose={onClose}>
            <Modal.Header><Dialog.Title className="text-lg font-bold text-slate-900 dark:text-slate-100">Password sementara</Dialog.Title></Modal.Header>
            <Modal.Body>
                <p className="text-sm text-slate-600 dark:text-slate-300">Simpan password ini sekarang. Password hanya ditampilkan satu kali.</p>
                <dl className="mt-4 space-y-3 text-sm">
                    <div><dt className="text-slate-500">Username</dt><dd className="font-semibold text-slate-900 dark:text-slate-100">{username}</dd></div>
                    <div><dt className="text-slate-500">Password sementara</dt><dd className="mt-1 break-all rounded-lg bg-slate-100 p-3 font-mono font-bold text-slate-900 dark:bg-slate-800 dark:text-slate-100">{password}</dd></div>
                </dl>
                <p role="status" className="mt-3 text-xs text-slate-600 dark:text-slate-300">{copyStatus}</p>
            </Modal.Body>
            <Modal.Footer>
                <button type="button" onClick={copy} className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200">{copyStatus === 'Password tersalin.' ? 'Tersalin' : 'Salin'}</button>
                {number && <a href={`https://wa.me/${number}?text=${encodeURIComponent(message)}`} target="_blank" rel="noreferrer" className="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Kirim WhatsApp</a>}
                <button type="button" onClick={onClose} className="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Tutup</button>
            </Modal.Footer>
        </Modal>
    );
}
