import { useState } from 'react';
import { useToast } from './Toast';

export default function OtpCard({ otp }) {
    const [copied, setCopied] = useState(false);
    const toast = useToast();

    const copyCode = () => {
        navigator.clipboard.writeText(otp.otp_code);
        toast.success('Kode OTP berhasil disalin.');
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);
    };

    return (
        <div className="mb-5 flex flex-col gap-4 rounded-2xl border border-violet-200 bg-gradient-to-r from-violet-50 to-indigo-50 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p className="text-xs font-bold uppercase tracking-[.16em] text-violet-700">Kode OTP terbaru</p>
                <p className="mt-1 text-xs text-slate-500">
                    Dari {otp.from_email} · {otp.received_human}
                </p>
            </div>
            <div className="flex items-center gap-3">
                <span className="font-display text-3xl font-extrabold tracking-[.2em] text-slate-900">{otp.otp_code}</span>
                <button
                    type="button"
                    onClick={copyCode}
                    className="rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-violet-700 shadow-sm ring-1 ring-violet-200 transition hover:bg-violet-50"
                >
                    {copied ? 'Tersalin!' : 'Salin'}
                </button>
            </div>
        </div>
    );
}
