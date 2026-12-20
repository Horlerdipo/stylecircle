export default function Checkbox({ className = '', ...props }) {
    return (
        <input
            {...props}
            type="checkbox"
            className={`rounded border-line text-violet shadow-sm focus:ring-violet ${className}`}
        />
    );
}
