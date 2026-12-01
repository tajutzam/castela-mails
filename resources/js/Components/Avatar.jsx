import { useState } from 'react';

export default function Avatar({ name, src, highlighted = false, className = 'size-10' }) {
    const [hasImageError, setHasImageError] = useState(false);
    const initial = (name || '?').charAt(0).toUpperCase();

    return (
        <span
            className={`relative grid shrink-0 place-items-center rounded-full bg-gradient-to-br text-sm font-bold ${className} ${
                highlighted ? 'from-indigo-100 to-violet-100 text-indigo-700' : 'from-slate-100 to-slate-200 text-slate-600'
            }`}
        >
            {src && !hasImageError ? (
                <img
                    src={src}
                    alt=""
                    className="size-full rounded-full object-cover"
                    loading="lazy"
                    referrerPolicy="no-referrer"
                    onError={() => setHasImageError(true)}
                />
            ) : (
                initial
            )}
        </span>
    );
}
