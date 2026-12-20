import { cn } from '@/lib/cn';

export default function Card({ className = '', children, ...props }) {
    return (
        <div
            className={cn(
                'rounded-card border border-line/60 bg-paper shadow-card',
                className,
            )}
            {...props}
        >
            {children}
        </div>
    );
}
