import { cn } from '@/lib/cn';

export default function Meter({ yes = 0, no = 0, className = '' }) {
    const total = yes + no;
    const percent = total === 0 ? 0 : Math.round((yes / total) * 100);

    return (
        <div className={cn('space-y-1', className)}>
            <div className="flex items-center justify-between text-[11px] font-semibold uppercase tracking-wide text-muted">
                <span>Circle verdict</span>
                <span>{total === 0 ? 'No votes yet' : `${percent}% yes`}</span>
            </div>
            <div className="h-2 overflow-hidden rounded-pill bg-coral/15">
                <div
                    className="h-full rounded-pill bg-gradient-to-r from-violet to-violet-2 transition-all duration-500"
                    style={{ width: `${percent}%` }}
                />
            </div>
        </div>
    );
}
