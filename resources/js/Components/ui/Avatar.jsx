import { cn } from '@/lib/cn';

const palettes = [
    'bg-lav-2 text-violet-deep',
    'bg-gold/30 text-[#6d5300]',
    'bg-coral/15 text-coral',
    'bg-violet text-white',
    'bg-emerald-100 text-emerald-800',
];

function initials(name) {
    return (name ?? '?')
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();
}

function paletteFor(name) {
    const sum = [...(name ?? '')].reduce((total, char) => total + char.charCodeAt(0), 0);

    return palettes[sum % palettes.length];
}

export default function Avatar({ name, size = 'md', className = '', ring = false }) {
    const sizes = {
        sm: 'h-7 w-7 text-[10px]',
        md: 'h-9 w-9 text-xs',
        lg: 'h-12 w-12 text-sm',
    };

    return (
        <span
            title={name}
            className={cn(
                'inline-grid shrink-0 place-items-center rounded-full font-semibold',
                sizes[size],
                paletteFor(name),
                ring && 'ring-2 ring-emerald-400 ring-offset-2 ring-offset-paper',
                className,
            )}
        >
            {initials(name)}
        </span>
    );
}
