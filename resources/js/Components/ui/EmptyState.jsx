import { cn } from '@/lib/cn';

export default function EmptyState({ title, body, action, className = '' }) {
    return (
        <div
            className={cn(
                'rounded-card border border-dashed border-lav-3 bg-paper/70 p-8 text-center',
                className,
            )}
        >
            <p className="text-2xl">✨</p>
            <h3 className="mt-2 font-display text-xl text-ink">{title}</h3>
            {body && <p className="mx-auto mt-1 max-w-sm text-sm text-muted">{body}</p>}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}
