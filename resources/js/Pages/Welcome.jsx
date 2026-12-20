import Logo from '@/Components/ui/Logo';
import Button from '@/Components/ui/Button';
import Chip from '@/Components/ui/Chip';
import { Head, Link, usePage } from '@inertiajs/react';

const steps = [
    {
        title: 'Try it on',
        body: 'Add one clear photo and see the piece on you, not on a stranger.',
        emoji: '📸',
    },
    {
        title: 'Ask the circle',
        body: 'Share a private link. Friends vote yes or no and leave the real talk.',
        emoji: '💬',
    },
    {
        title: 'Decide together',
        body: 'Buy the pieces the circle actually loves. Send the rest back to the rack.',
        emoji: '🛍️',
    },
];

export default function Welcome({ canLogin, canRegister }) {
    const user = usePage().props.auth?.user;

    return (
        <div className="min-h-screen overflow-hidden bg-cream">
            <Head title="Style Circle — decide together" />

            <div className="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-lav-2 blur-3xl" />
            <div className="pointer-events-none absolute -left-20 top-64 h-64 w-64 rounded-full bg-gold/20 blur-3xl" />

            <header className="relative z-10 mx-auto flex max-w-6xl items-center justify-between px-4 py-5 sm:px-6">
                <Logo />

                <nav className="flex items-center gap-2">
                    {user ? (
                        <Link href={route('dashboard')}>
                            <Button size="sm">Your circles</Button>
                        </Link>
                    ) : (
                        <>
                            {canLogin && (
                                <Link
                                    href={route('login')}
                                    className="rounded-pill px-3 py-2 text-sm font-medium text-muted hover:text-ink"
                                >
                                    Log in
                                </Link>
                            )}
                            {canRegister && (
                                <Link href={route('register')}>
                                    <Button size="sm">Start free</Button>
                                </Link>
                            )}
                        </>
                    )}
                </nav>
            </header>

            <main className="relative z-10 mx-auto max-w-6xl px-4 pb-16 pt-6 sm:px-6 sm:pt-10">
                <section className="grid items-center gap-10 lg:grid-cols-[1.05fr_0.95fr]">
                    <div>
                        <Chip variant="violet">Virtual try-on · friend approved</Chip>

                        <h1 className="mt-4 font-display text-4xl font-semibold leading-[1.02] tracking-tight text-ink sm:text-5xl lg:text-6xl">
                            Decide together,
                            <br />
                            <em className="text-violet">not alone.</em>
                        </h1>

                        <p className="mt-4 max-w-xl text-base leading-relaxed text-muted sm:text-lg">
                            Try on the fit, send it to your circle, and let the people who
                            know your style vote before you buy.
                        </p>

                        <div className="mt-7 flex flex-col gap-3 sm:flex-row">
                            <Link href={user ? route('groups.create') : route('register')}>
                                <Button size="lg" className="w-full sm:w-auto">
                                    Start a style circle
                                    <span aria-hidden="true">→</span>
                                </Button>
                            </Link>
                            {!user && canLogin && (
                                <Link href={route('login')}>
                                    <Button size="lg" variant="ghost" className="w-full sm:w-auto">
                                        I have an invite
                                    </Button>
                                </Link>
                            )}
                        </div>

                        <p className="mt-4 text-xs font-medium uppercase tracking-wide text-muted-2">
                            100% private photo · AI try-on · no app download
                        </p>
                    </div>

                    <div className="relative mx-auto w-full max-w-sm">
                        <div className="animate-floaty absolute -left-4 top-8 z-10 w-32 rotate-[-6deg] rounded-panel border border-line bg-paper p-2 shadow-float sm:w-36">
                            <div className="aspect-[3/4] rounded-[14px] bg-gradient-to-b from-lav-2 to-lav-3" />
                            <p className="mt-2 text-center text-[10px] font-semibold uppercase tracking-wide text-muted">
                                the look
                            </p>
                        </div>

                        <div className="relative mx-auto w-56 rounded-card border border-line bg-paper p-3 shadow-float sm:w-64">
                            <div className="relative aspect-[3/4] overflow-hidden rounded-[20px] bg-gradient-to-b from-lav-1 via-paper to-cream-2">
                                <span className="absolute left-3 top-3 sticker bg-violet text-white">
                                    AI try-on
                                </span>
                                <div className="absolute inset-x-6 bottom-4 h-24 rounded-t-[40px] bg-gradient-to-b from-violet/80 to-violet-deep" />
                            </div>

                            <div className="mt-3 flex items-center justify-between">
                                <div>
                                    <p className="text-sm font-semibold text-ink">Date night</p>
                                    <p className="text-[11px] text-muted">4 friends voting</p>
                                </div>
                                <div className="flex -space-x-2">
                                    {['Ada', 'Tayo', 'Zee'].map((name) => (
                                        <span
                                            key={name}
                                            className="grid h-7 w-7 place-items-center rounded-full border-2 border-paper bg-lav-2 text-[9px] font-bold text-violet-deep"
                                        >
                                            {name[0]}
                                        </span>
                                    ))}
                                </div>
                            </div>

                            <div className="mt-3 h-2 overflow-hidden rounded-pill bg-coral/15">
                                <div className="h-full w-2/3 rounded-pill bg-gradient-to-r from-violet to-violet-2" />
                            </div>
                        </div>

                        <div className="animate-floaty absolute -bottom-2 right-0 z-10 rotate-6 rounded-panel border border-line bg-paper px-3 py-2 shadow-float [animation-delay:1.2s]">
                            <p className="text-[10px] font-semibold uppercase tracking-wide text-muted">
                                verdict
                            </p>
                            <p className="font-display text-lg text-ink">3 yes · 1 no</p>
                        </div>
                    </div>
                </section>

                <section className="mt-16 grid gap-3 sm:grid-cols-3 sm:gap-4">
                    {steps.map((step, index) => (
                        <div
                            key={step.title}
                            className="rounded-card border border-line/70 bg-paper p-5 shadow-card"
                        >
                            <div className="flex items-center justify-between">
                                <span className="grid h-10 w-10 place-items-center rounded-full bg-lav-1 text-lg">
                                    {step.emoji}
                                </span>
                                <span className="font-display text-2xl text-lav-3">
                                    0{index + 1}
                                </span>
                            </div>
                            <h2 className="mt-3 font-display text-xl text-ink">{step.title}</h2>
                            <p className="mt-1 text-sm leading-relaxed text-muted">{step.body}</p>
                        </div>
                    ))}
                </section>

                <section className="mt-14 overflow-hidden rounded-card bg-ink px-6 py-10 text-center sm:px-10">
                    <p className="text-xs font-semibold uppercase tracking-[0.2em] text-lav-3">
                        Your friends have opinions
                    </p>
                    <h2 className="mx-auto mt-3 max-w-2xl font-display text-3xl leading-tight text-white sm:text-4xl">
                        The fitting room is better <em className="text-gold">with the group chat.</em>
                    </h2>
                    <p className="mx-auto mt-3 max-w-xl text-sm text-white/70">
                        Fewer “I’ll return it later” moments. More pieces that actually feel
                        like you.
                    </p>
                    <div className="mt-6">
                        <Link href={user ? route('groups.create') : route('register')}>
                            <Button size="lg" variant="soft">
                                Create your first circle
                            </Button>
                        </Link>
                    </div>
                </section>
            </main>

            <footer className="relative z-10 border-t border-line/70 py-6 text-center text-xs text-muted-2">
                Style Circle · social try-on for better buys
            </footer>
        </div>
    );
}
