export default function Avatar({ name, src, highlighted = false, className = 'size-10' }) {
    const initial = (name || '?').charAt(0).toUpperCase();

    return (
        <span
            className={`relative grid shrink-0 place-items-center rounded-full bg-gradient-to-br text-sm font-bold ${className} ${
                highlighted ? 'from-indigo-100 to-violet-100 text-indigo-700' : 'from-slate-100 to-slate-200 text-slate-600'
            }`}
        >
            {src ? (
                <img src={src} alt="" className="size-full rounded-full object-cover" loading="lazy" referrerPolicy="no-referrer" />
            ) : (
                initial
            )}
        </span>
    );
}
