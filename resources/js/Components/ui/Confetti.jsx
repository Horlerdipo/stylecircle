import { useMemo } from 'react';

const colors = ['#5b21e8', '#e14d4d', '#e6c34a', '#8b5cf6', '#1b1735'];

export default function Confetti({ pieces = 20 }) {
    const bits = useMemo(
        () =>
            Array.from({ length: pieces }).map((_, index) => ({
                id: index,
                left: `${Math.random() * 100}%`,
                dx: `${(Math.random() - 0.5) * 260}px`,
                dy: `${-80 - Math.random() * 220}px`,
                rot: `${Math.random() * 720 - 360}deg`,
                color: colors[index % colors.length],
                delay: `${Math.random() * 150}ms`,
                size: 6 + Math.round(Math.random() * 6),
            })),
        [pieces],
    );

    return (
        <div className="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            {bits.map((bit) => (
                <span
                    key={bit.id}
                    className="absolute bottom-6 animate-confetti rounded-sm"
                    style={{
                        left: bit.left,
                        width: bit.size,
                        height: bit.size * 0.6,
                        backgroundColor: bit.color,
                        '--dx': bit.dx,
                        '--dy': bit.dy,
                        '--rot': bit.rot,
                        animationDelay: bit.delay,
                    }}
                />
            ))}
        </div>
    );
}
