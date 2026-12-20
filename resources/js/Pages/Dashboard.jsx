import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Chip from '@/Components/ui/Chip';
import EmptyState from '@/Components/ui/EmptyState';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

function CircleCard({ group }) {
    return (
        <Link
            href={route('groups.board', { group: group.id })}
            className="group block overflow-hidden rounded-card border border-line/70 bg-paper shadow-card transition hover:-translate-y-0.5 hover:shadow-float"
        >
            <div className="relative aspect-[4/5] overflow-hidden bg-lav-1">
                {group.image_url ? (
                    <img
                        src={group.image_url}
                        alt={`${group.title} look`}
                        className="h-full w-full object-cover transition duration-500 group-hover:scale-[1.02]"
                    />
                ) : (
                    <div className="flex h-full flex-col items-center justify-center gap-2 bg-gradient-to-b from-lav-1 to-cream-2 p-6 text-center">
                        <span className="text-2xl">✨</span>
                        <p className="text-sm font-medium text-muted">
                            {group.look_status === 'failed' ? 'Render failed' : 'Styling your look…'}
                        </p>
                    </div>
                )}

                <div className="absolute left-3 top-3 flex flex-wrap gap-1">
                    <Chip variant="solid">Look</Chip>
                    {group.look_status === 'ready' && <Chip variant="green">Ready</Chip>}
                </div>
            </div>

            <div className="p-4">
                <h3 className="font-display text-xl leading-tight text-ink">{group.title}</h3>
                <div className="mt-1 flex items-center justify-between text-xs text-muted">
                    <span>
                        {group.member_count} {group.member_count === 1 ? 'member' : 'members'}
                    </span>
                    <span className="font-semibold text-violet">Open board →</span>
                </div>
            </div>
        </Link>
    );
}

export default function Dashboard({ groups = [], hasPhoto = false }) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-end justify-between gap-3">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-muted-2">
                            Your space
                        </p>
                        <h1 className="font-display text-3xl leading-tight text-ink sm:text-4xl">
                            Style circles
                        </h1>
                    </div>

                    <Link href={route('groups.create')} className="hidden sm:block">
                        <Button>
                            <span aria-hidden="true">+</span> New circle
                        </Button>
                    </Link>
                </div>
            }
        >
            <Head title="Your circles" />

            <div className="space-y-6">
                <Card className="relative overflow-hidden bg-gradient-to-br from-lav-1 via-paper to-cream-2 p-5 sm:p-6">
                    <div className="pointer-events-none absolute -right-10 -top-10 h-40 w-40 rounded-full bg-lav-2 blur-2xl" />

                    <div className="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="max-w-xl">
                            <Chip variant="violet">Social try-on</Chip>
                            <h2 className="mt-2 font-display text-2xl leading-tight text-ink sm:text-3xl">
                                Stop guessing. Ask the circle.
                            </h2>
                            <p className="mt-1 text-sm text-muted">
                                Try on a piece, invite friends, and buy only what gets the yes.
                            </p>
                            {!hasPhoto && (
                                <p className="mt-2 text-xs font-medium text-violet-deep">
                                    First step: add your try-on photo when you create a circle.
                                </p>
                            )}
                        </div>

                        <Link href={route('groups.create')} className="sm:hidden">
                            <Button className="w-full">
                                <span aria-hidden="true">+</span> Start a circle
                            </Button>
                        </Link>

                        <Link href={route('groups.create')} className="hidden shrink-0 sm:block">
                            <Button size="lg">Start a circle →</Button>
                        </Link>
                    </div>
                </Card>

                {groups.length === 0 ? (
                    <EmptyState
                        title="Your first circle is one photo away"
                        body="Pick a piece you're eyeing, see it on you, then let your friends weigh in."
                        action={
                            <Link href={route('groups.create')}>
                                <Button>Create a style circle</Button>
                            </Link>
                        }
                    />
                ) : (
                    <section>
                        <div className="mb-3 flex items-center justify-between">
                            <h2 className="text-sm font-semibold uppercase tracking-wide text-muted">
                                Recent
                            </h2>
                            <span className="text-xs text-muted-2">
                                {groups.length} {groups.length === 1 ? 'circle' : 'circles'}
                            </span>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {groups.map((group) => (
                                <CircleCard key={group.id} group={group} />
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
