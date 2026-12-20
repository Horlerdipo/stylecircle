import { cn } from '@/lib/cn';

const variants = {
    primary:
        'bg-violet text-white shadow-float hover:bg-violet-2 focus-visible:ring-violet',
    dark: 'bg-ink text-white hover:bg-ink-2 focus-visible:ring-ink',
    soft: 'bg-lav-1 text-violet-deep hover:bg-lav-2 focus-visible:ring-violet',
    ghost:
        'border border-line bg-paper text-ink hover:bg-cream-2 focus-visible:ring-violet',
    coral: 'bg-coral text-white hover:brightness-95 focus-visible:ring-coral',
    quiet: 'text-muted hover:text-ink',
};

const sizes = {
    sm: 'h-9 px-3 text-xs',
    md: 'h-11 px-4 text-sm',
    lg: 'h-12 px-6 text-base',
};

export default function Button({
    variant = 'primary',
    size = 'md',
    className = '',
    type = 'button',
    ...props
}) {
    return (
        <button
            type={type}
            className={cn(
                'inline-flex items-center justify-center gap-2 rounded-pill font-semibold transition active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50',
                variants[variant],
                sizes[size],
                className,
            )}
            {...props}
        />
    );
}
