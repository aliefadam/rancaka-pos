import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

export default function useRefreshOnFocus(enabled = true, only) {
    const enabledRef = useRef(enabled);
    const onlyRef = useRef(only);

    enabledRef.current = enabled;
    onlyRef.current = only;

    useEffect(() => {
        let visiting = false;
        const stopStart = router.on('start', () => { visiting = true; });
        const stopFinish = router.on('finish', () => { visiting = false; });
        const refresh = () => {
            if (!enabledRef.current || visiting || document.visibilityState !== 'visible') return;
            if (document.activeElement?.matches('input, textarea, select, [contenteditable="true"]')) return;

            router.reload({
                preserveScroll: true,
                ...(onlyRef.current ? { only: onlyRef.current } : {}),
            });
        };

        window.addEventListener('focus', refresh);
        return () => {
            window.removeEventListener('focus', refresh);
            stopStart();
            stopFinish();
        };
    }, []);
}
