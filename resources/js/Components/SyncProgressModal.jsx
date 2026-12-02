import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Icon from './Icon';

const INITIAL_PROGRESS = 8;
const TRICKLE_CEILING = 90;
const TRICKLE_INTERVAL_MS = 300;
const CLOSE_DELAY_MS = 400;

export default function SyncProgressModal({ provider }) {
    const [progress, setProgress] = useState(INITIAL_PROGRESS);
    const [isOpen, setIsOpen] = useState(true);

    useEffect(() => {
        const timer = window.setInterval(() => {
            setProgress((current) => (current < TRICKLE_CEILING ? current + (TRICKLE_CEILING - current) / 12 : current));
        }, TRICKLE_INTERVAL_MS);

        const syncUrl = provider === 'google' ? '/google/sync' : '/inbox/sync';

        router.post(syncUrl, {}, {
            onFinish: () => {
                window.clearInterval(timer);
                setProgress(100);
                window.setTimeout(() => setIsOpen(false), CLOSE_DELAY_MS);
            },
        });

        return () => window.clearInterval(timer);
    }, []);

    if (!isOpen) {
        return null;
    }

    return (
        <div
            className="fixed inset-0 z-[90] grid place-items-center bg-slate-900/40 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-labelledby="sync-progress-title"
            aria-describedby="sync-progress-description"
        >
            <div className="w-full max-w-sm rounded-2xl bg-white p-6 shadow-xl shadow-slate-900/20">
                <div className="flex items-start gap-3">
                    <span className="grid size-10 shrink-0 place-items-center rounded-full bg-indigo-100 text-indigo-600">
                        <Icon name="refresh" className="size-5 animate-spin" />
                    </span>
                    <div className="min-w-0 pt-0.5">
                        <h2 id="sync-progress-title" className="text-sm font-semibold text-slate-900">
                            Menarik email terbaru
                        </h2>
                        <p id="sync-progress-description" className="mt-1 text-xs leading-relaxed text-slate-500">
                            Mohon tunggu, kami sedang mengambil pesan dari server email.
                        </p>
                    </div>
                </div>

                <div className="mt-5 h-2 overflow-hidden rounded-full bg-slate-100">
                    <div
                        className="h-full rounded-full bg-indigo-600 transition-[width] duration-300"
                        style={{ width: `${progress}%` }}
                    />
                </div>
                <p className="mt-2 text-right text-xs font-medium tabular-nums text-slate-500">{Math.round(progress)}%</p>
            </div>
        </div>
    );
}
