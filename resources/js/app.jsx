import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import LoadingBar from './Components/LoadingBar';
import { ToastProvider } from './Components/Toast';

createInertiaApp({
    title: (title) => (title ? `${title} · Castela` : 'Castela Mail · Castela'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true });

        return pages[`./Pages/${name}.jsx`].default;
    },
    setup({ el, App, props }) {
        createRoot(el).render(
            <>
                <LoadingBar />
                <ToastProvider>
                    <App {...props} />
                </ToastProvider>
            </>,
        );
    },
    progress: false,
});
