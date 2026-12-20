import { Link } from '@inertiajs/react';

export default function Logo({ href = '/', light = false, compact = false }) {
    return (
        <Link href={href} className="group inline-flex items-center gap-2">
            <span
                className={`grid h-9 w-9 place-items-center rounded-full ${
                    light ? 'bg-white/15 text-white' : 'bg-violet text-white'
                }`}
            >
                <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true">
                    <path d="M12 2.5 13.9 9 20.5 11 13.9 13 12 19.5 10.1 13 3.5 11 10.1 9z" />
                </svg>
            </span>
            {!compact && (
                <span
                    className={`font-display text-xl font-semibold tracking-tight ${
                        light ? 'text-white' : 'text-ink'
                    }`}
                >
                    Style Circle
                </span>
            )}
        </Link>
    );
}
