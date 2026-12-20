import { cn } from '@/lib/cn';

const variants = {
    violet: 'bg-lav-1 text-violet-deep',
    solid: 'bg-violet text-white',
    gold: 'bg-gold/20 text-[#7a5d00]',
    coral: 'bg-coral/10 text-coral',
    cream: 'bg-cream-2 text-muted',
    ink: 'bg-ink text-white',
    green: 'bg-emerald-50 text-emerald-700',
};

export default function Chip({ variant = 'violet', className = '', children }) {
    return (
        <span className={cn('sticker', variants[variant], className)}>{children}</span>
    );
}
