import { usePage } from '@inertiajs/react';
import { reportWhatsappUrl } from '@/utils/report-share';

const action = 'rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-500 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800';

export default function ReportShareActions({ type, filters, outletScope, periodLabel, summary }) {
    const store = usePage().props.tenant_ui.name;

    return (
        <div className="mb-5 flex flex-wrap gap-2">
            <a className={action} href={route(`tenant.reports.${type}.pdf`, { _query: filters })}>
                Unduh PDF
            </a>
            <a className={action} href={reportWhatsappUrl({ type, store, outletScope, periodLabel, summary })} target="_blank" rel="noopener noreferrer" aria-label="Kirim WA (buka WhatsApp di tab baru)">
                Kirim WA
            </a>
        </div>
    );
}
