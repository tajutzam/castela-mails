import { Link } from '@inertiajs/react';
import Icon from './Icon';
import Avatar from './Avatar';

export default function MessageRow({ message }) {
    return (
        <Link
            href={message.url}
            className={`group flex items-start gap-3 px-5 py-4 transition hover:bg-indigo-50/40 sm:items-center sm:gap-4 sm:px-6 ${
                message.is_read ? '' : 'bg-indigo-50/25'
            }`}
        >
            <span className="relative mt-1 shrink-0 sm:mt-0">
                <Avatar name={message.from_name} src={message.avatar_url} highlighted={!message.is_read} />
                {!message.is_read && (
                    <span className="absolute -right-0.5 -top-0.5 size-2.5 rounded-full border-2 border-white bg-indigo-500" />
                )}
            </span>
            <span className="min-w-0 flex-1">
                <span className="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <span className={`truncate text-sm ${message.is_read ? 'font-medium text-slate-700' : 'font-extrabold text-slate-900'}`}>
                        {message.from_name}{' '}
                        <span className="font-normal text-slate-400">&lt;{message.from_email}&gt;</span>
                        {message.otp_code && (
                            <span className="ml-1.5 inline-flex items-center rounded bg-violet-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-violet-700">
                                OTP {message.otp_code}
                            </span>
                        )}
                        {message.is_spam && (
                            <span className="ml-1.5 inline-flex items-center rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-rose-700">
                                Spam
                            </span>
                        )}
                    </span>
                    <span className={`shrink-0 text-[11px] ${message.is_read ? 'text-slate-400' : 'font-bold text-indigo-600'}`}>
                        {message.received_human}
                    </span>
                </span>
                <span className={`mt-1 block truncate text-sm ${message.is_read ? 'font-medium text-slate-600' : 'font-bold text-slate-800'}`}>
                    {message.subject}
                </span>
                <span className="mt-1 block truncate text-xs text-slate-400">{message.preview}</span>
            </span>
            <Icon name="chevronRight" className="mt-3 size-4 shrink-0 text-slate-300 sm:mt-0" />
        </Link>
    );
}
