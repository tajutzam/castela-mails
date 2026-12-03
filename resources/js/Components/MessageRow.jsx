import { Link, router } from '@inertiajs/react';
import Icon from './Icon';
import Avatar from './Avatar';


export function decodeMimeHeader(str) {
    if (!str) return '(No Subject)';

    return str
        .replace(/\?=\s+=\?/g, '?==?')
        .replace(/=\?([^?]+)\?([QB])\?([^?]*)\?=/gi, (_, charset, encoding, text) => {
            try {
                const enc = encoding.toUpperCase();
                let bytes;

                if (enc === 'Q') {
                    const normalized = text.replace(/_/g, ' ');
                    const byteList = [];
                    for (let i = 0; i < normalized.length; i++) {
                        if (normalized[i] === '=' && /^[0-9A-Fa-f]{2}$/.test(normalized.slice(i + 1, i + 3))) {
                            byteList.push(parseInt(normalized.slice(i + 1, i + 3), 16));
                            i += 2;
                        } else {
                            byteList.push(normalized.charCodeAt(i));
                        }
                    }
                    bytes = new Uint8Array(byteList);
                } else {
                    // Base64 ('B')
                    const binary = atob(text);
                    bytes = Uint8Array.from(binary, (c) => c.charCodeAt(0));
                }

                return new TextDecoder(charset).decode(bytes);
            } catch {
                return text;
            }
        });
}

export default function MessageRow({ message, isArchived = false }) {
    const receivedAt = new Date(message.received_human);
    const isCurrentMessageArchived = message.is_archived || isArchived;

    const updateArchive = (event) => {
        event.preventDefault();
        event.stopPropagation();
        router.patch(`/inbox/${message.id}/${isCurrentMessageArchived ? 'restore' : 'archive'}`);
    };





    return (
        <div
            className={`group flex items-start gap-3 border-l-2 px-5 py-4 transition hover:bg-indigo-50/40 sm:items-center sm:gap-4 sm:px-6 ${
                message.is_read ? 'border-l-transparent' : 'border-l-indigo-500 bg-indigo-50/60'
            }`}
        >
            <Link href={message.url} className="flex min-w-0 flex-1 items-start gap-3 sm:items-center sm:gap-4">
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
                            {message.is_spam && (
                                <span className="ml-1.5 inline-flex items-center rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-rose-700">
                                    Spam
                                </span>
                            )}
                        </span>
                        <span className={`shrink-0 text-[11px] ${message.is_read ? 'text-slate-400' : 'font-bold text-indigo-600'}`}>
                            {receivedAt.toLocaleString('id-ID', {
                                timeZone: 'Asia/Jakarta',
                                day: '2-digit',
                                month: 'short',
                                year: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit',
                            })}
                        </span>
                    </span>
                    <span className="mt-1 flex min-w-0 items-center gap-2">
                        <span className={`min-w-0 flex-1 truncate text-sm ${message.is_read ? 'font-medium text-slate-600' : 'font-bold text-slate-900'}`}>
                            {decodeMimeHeader(message.subject)}
                        </span>
                        <span
                            className={`shrink-0 rounded-full px-2 py-0.5 text-[9px] font-bold leading-4 sm:text-[10px] ${
                                message.is_read ? 'bg-slate-100 text-slate-500' : 'bg-indigo-100 text-indigo-700'
                            }`}
                        >
                            {message.is_read ? 'Sudah dibaca' : 'Belum dibaca'}
                        </span>
                    </span>
                </span>
                <Icon name="chevronRight" className="mt-3 size-4 shrink-0 text-slate-300 sm:mt-0" />
            </Link>
            <button
                type="button"
                onClick={updateArchive}
                aria-label={isCurrentMessageArchived ? 'Pulihkan email' : 'Arsipkan email'}
                title={isCurrentMessageArchived ? 'Pulihkan dari arsip' : 'Arsipkan email'}
                className="grid size-9 shrink-0 place-items-center rounded-lg text-slate-400 transition hover:bg-indigo-50 hover:text-indigo-700"
            >
                <Icon name={isCurrentMessageArchived ? 'inbox' : 'archive'} />
            </button>
        </div>
    );
}
