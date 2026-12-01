import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import Icon from './Icon';

const TOAST_DURATION_MS = 4500;
const MAX_VISIBLE_TOASTS = 4;

const TOAST_STYLES = {
    success: { icon: 'checkCircle', iconClass: 'bg-emerald-100 text-emerald-600' },
    error: { icon: 'alert', iconClass: 'bg-rose-100 text-rose-600' },
    info: { icon: 'info', iconClass: 'bg-indigo-100 text-indigo-600' },
};

const ToastContext = createContext(null);

function firstErrorMessage(errors) {
    const firstValue = Object.values(errors ?? {})[0];

    return Array.isArray(firstValue) ? firstValue[0] : firstValue;
}

export function useToast() {
    return useContext(ToastContext);
}

export function ToastProvider({ children }) {
    const [toasts, setToasts] = useState([]);

    const dismissToast = useCallback((id) => {
        setToasts((current) => current.filter((toast) => toast.id !== id));
    }, []);

    const showToast = useCallback(
        (type, message) => {
            if (!message) {
                return;
            }

            const id = `${Date.now()}-${Math.random().toString(36).slice(2)}`;

            setToasts((current) => {
                if (current.some((item) => item.type === type && item.message === message)) {
                    return current;
                }

                return [...current.slice(-(MAX_VISIBLE_TOASTS - 1)), { id, type, message }];
            });
            window.setTimeout(() => dismissToast(id), TOAST_DURATION_MS);
        },
        [dismissToast],
    );

    const toast = useMemo(
        () => ({
            success: (message) => showToast('success', message),
            error: (message) => showToast('error', message),
            info: (message) => showToast('info', message),
        }),
        [showToast],
    );

    useEffect(() => {
        const handleSuccess = (event) => {
            toast.success(event.detail.page.props.status);
        };

        const handleValidationError = (event) => {
            toast.error(firstErrorMessage(event.detail.errors));
        };

        const handleHttpException = (event) => {
            toast.error(`Permintaan gagal (HTTP ${event.detail.response.status}). Coba lagi.`);
        };

        const handleNetworkError = () => {
            toast.error('Koneksi ke server gagal. Periksa internet kamu.');
        };

        document.addEventListener('inertia:success', handleSuccess);
        document.addEventListener('inertia:error', handleValidationError);
        document.addEventListener('inertia:httpException', handleHttpException);
        document.addEventListener('inertia:networkError', handleNetworkError);

        return () => {
            document.removeEventListener('inertia:success', handleSuccess);
            document.removeEventListener('inertia:error', handleValidationError);
            document.removeEventListener('inertia:httpException', handleHttpException);
            document.removeEventListener('inertia:networkError', handleNetworkError);
        };
    }, [toast]);

    return (
        <ToastContext.Provider value={toast}>
            {children}

            <div
                aria-live="polite"
                className="pointer-events-none fixed inset-x-4 bottom-4 z-[70] flex flex-col items-end gap-2 sm:inset-x-auto sm:right-6 sm:bottom-6"
            >
                {toasts.map((item) => {
                    const style = TOAST_STYLES[item.type];

                    return (
                        <div
                            key={item.id}
                            role="status"
                            className="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-lg shadow-slate-900/10"
                        >
                            <span className={`grid size-7 shrink-0 place-items-center rounded-full ${style.iconClass}`}>
                                <Icon name={style.icon} className="size-4" />
                            </span>
                            <p className="min-w-0 flex-1 pt-0.5 text-sm font-medium leading-relaxed text-slate-700">{item.message}</p>
                            <button
                                type="button"
                                onClick={() => dismissToast(item.id)}
                                className="grid size-7 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                aria-label="Tutup notifikasi"
                            >
                                <Icon name="close" className="size-4" />
                            </button>
                        </div>
                    );
                })}
            </div>
        </ToastContext.Provider>
    );
}
