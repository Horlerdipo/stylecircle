export default function InputError({ message, className = '', ...props }) {
    return message ? (
        <p {...props} className={`text-sm font-medium text-coral ${className}`}>
            {message}
        </p>
    ) : null;
}
