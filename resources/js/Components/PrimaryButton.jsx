export default function PrimaryButton({ className = '', disabled, children, ...props }) {
    return (
        <button
            {...props}
            className={`inline-flex h-11 items-center justify-center rounded-pill bg-violet px-5 text-sm font-semibold text-white shadow-float transition hover:bg-violet-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-violet focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 ${className}`}
            disabled={disabled}
        >
            {children}
        </button>
    );
}
