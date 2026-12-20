import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
            colors: {
                cream: {
                    DEFAULT: '#faf7f3',
                    2: '#f4f0e9',
                },
                paper: '#ffffff',
                ink: {
                    DEFAULT: '#16131c',
                    2: '#332e3d',
                },
                muted: {
                    DEFAULT: '#6e6878',
                    2: '#8b8598',
                },
                violet: {
                    DEFAULT: '#5b21e8',
                    2: '#6d3bf5',
                    deep: '#2e1a6b',
                },
                navy: '#1b1735',
                lav: {
                    1: '#f1edfd',
                    2: '#e3dcfb',
                    3: '#cfc4f6',
                },
                line: {
                    DEFAULT: '#e8e2da',
                    2: '#ded6ee',
                },
                coral: '#e14d4d',
                gold: '#e6c34a',
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['"Playfair Display"', 'Georgia', ...defaultTheme.fontFamily.serif],
            },
            borderRadius: {
                card: '28px',
                panel: '18px',
                pill: '999px',
            },
            boxShadow: {
                card: '0 1px 2px rgba(22,19,28,0.04), 0 18px 40px -28px rgba(22,19,28,0.25)',
                float: '0 30px 60px -32px rgba(46,26,107,0.45)',
                glow: '0 0 0 6px rgba(91,33,232,0.12)',
            },
            backgroundImage: {
                'violet-fade': 'linear-gradient(135deg, #5b21e8 0%, #8b5cf6 100%)',
                'cream-fade': 'linear-gradient(180deg, #faf7f3 0%, #f1edfd 100%)',
            },
            keyframes: {
                floaty: {
                    '0%, 100%': { transform: 'translateY(0px) rotate(-2deg)' },
                    '50%': { transform: 'translateY(-10px) rotate(1deg)' },
                },
                pop: {
                    '0%': { transform: 'scale(0.9)', opacity: '0' },
                    '70%': { transform: 'scale(1.03)', opacity: '1' },
                    '100%': { transform: 'scale(1)' },
                },
                shimmer: {
                    '0%': { backgroundPosition: '-200% 0' },
                    '100%': { backgroundPosition: '200% 0' },
                },
                confetti: {
                    '0%': { transform: 'translate3d(0,0,0) rotate(0)', opacity: '1' },
                    '100%': { transform: 'translate3d(var(--dx), var(--dy), 0) rotate(var(--rot))', opacity: '0' },
                },
            },
            animation: {
                floaty: 'floaty 7s ease-in-out infinite',
                pop: 'pop 220ms ease-out both',
                shimmer: 'shimmer 1.6s linear infinite',
                confetti: 'confetti 900ms ease-out forwards',
            },
        },
    },

    plugins: [forms],
};
