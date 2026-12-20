import Logo from '@/Components/ui/Logo';

export default function GuestLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col bg-cream-fade">
            <header className="mx-auto flex w-full max-w-6xl items-center justify-between px-4 py-5 sm:px-6">
                <Logo />
            </header>

            <main className="flex flex-1 items-start justify-center px-4 pb-10 sm:items-center">
                <div className="w-full max-w-md rounded-card border border-line/70 bg-paper p-6 shadow-float sm:p-8">
                    {children}
                </div>
            </main>

            <footer className="pb-6 text-center text-xs text-muted-2">
                Style Circle · decide together
            </footer>
        </div>
    );
}
