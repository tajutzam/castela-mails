import { useEffect, useRef, useState } from 'react';

const INITIAL_PROGRESS = 12;
const TRICKLE_CEILING = 90;
const TRICKLE_INTERVAL_MS = 200;
const HIDE_DELAY_MS = 250;

export default function LoadingBar() {
    const [progress, setProgress] = useState(0);
    const [isVisible, setIsVisible] = useState(false);
    const pendingRequests = useRef(0);
    const trickleTimer = useRef(null);
    const hideTimer = useRef(null);

    useEffect(() => {
        const stopTrickle = () => {
            window.clearInterval(trickleTimer.current);
            trickleTimer.current = null;
        };

        const handleStart = () => {
            pendingRequests.current += 1;

            if (trickleTimer.current !== null) {
                return;
            }

            window.clearTimeout(hideTimer.current);
            setIsVisible(true);
            setProgress(INITIAL_PROGRESS);
            trickleTimer.current = window.setInterval(() => {
                setProgress((current) => (current < TRICKLE_CEILING ? current + (TRICKLE_CEILING - current) * 0.08 : current));
            }, TRICKLE_INTERVAL_MS);
        };

        const handleFinish = () => {
            pendingRequests.current = Math.max(0, pendingRequests.current - 1);

            if (pendingRequests.current > 0) {
                return;
            }

            stopTrickle();
            setProgress(100);
            hideTimer.current = window.setTimeout(() => {
                setIsVisible(false);
                setProgress(0);
            }, HIDE_DELAY_MS);
        };

        document.addEventListener('inertia:start', handleStart);
        document.addEventListener('inertia:finish', handleFinish);

        return () => {
            document.removeEventListener('inertia:start', handleStart);
            document.removeEventListener('inertia:finish', handleFinish);
            stopTrickle();
            window.clearTimeout(hideTimer.current);
        };
    }, []);

    return (
        <div
            aria-hidden="true"
            className={`pointer-events-none fixed inset-x-0 top-0 z-[80] h-1 transition-opacity duration-200 ${isVisible ? 'opacity-100' : 'opacity-0'}`}
        >
            <div
                className="h-full bg-indigo-600 shadow-[0_0_10px_rgba(79,70,229,.6)] transition-[width] duration-200 ease-out"
                style={{ width: `${progress}%` }}
            />
        </div>
    );
}
