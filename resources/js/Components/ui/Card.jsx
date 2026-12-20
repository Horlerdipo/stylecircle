import { cn } from '@/lib/cn';

export default function Card({ className = '', children, ...props }) {
    const hasBackground = /(^|\s)bg-/.test(className);

    return (
        <div
            className={cn(
                'rounded-card border border-line/60 shadow-card',
                !hasBackground && 'bg-paper',
                className,
            )}
            {...props}
        >
            {children}
        </div>
    );
}
