import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function Board({ group, members, look, garments, tallies, comments, canManage }) {
    const [copied, setCopied] = useState(false);

    useEffect(() => {
        if (look?.status !== 'rendering') {
            return undefined;
        }

        const timer = setInterval(() => {
            router.reload({ only: ['group', 'look', 'garments', 'last_seq'] });
        }, 4000);

        return () => clearInterval(timer);
    }, [look?.status]);

    const copyInvite = async () => {
        try {
            await navigator.clipboard.writeText(group.invite_url);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">{group.title}</h2>
                    <button
                        type="button"
                        onClick={copyInvite}
                        className="rounded-md border border-gray-300 px-3 py-1 text-sm font-medium text-gray-700"
                    >
                        {copied ? 'Link copied' : 'Copy invite link'}
                    </button>
                </div>
            }
        >
            <Head title={group.title} />

            <div className="mx-auto grid max-w-6xl gap-6 py-8 sm:px-6 lg:grid-cols-3 lg:px-8">
                <section className="lg:col-span-2">
                    <div className="overflow-hidden rounded-lg bg-white shadow-sm">
                        {look?.image_url ? (
                            <img src={look.image_url} alt="AI-generated try-on" className="w-full object-cover" />
                        ) : (
                            <div className="flex aspect-[3/4] flex-col items-center justify-center bg-gradient-to-b from-gray-100 to-gray-200">
                                <p className="text-sm font-medium text-gray-600">
                                    {look?.status === 'failed' ? 'This render failed.' : 'Rendering your look…'}
                                </p>
                                {look?.status === 'rendering' && (
                                    <p className="mt-1 text-xs text-gray-500">This usually takes a few seconds.</p>
                                )}
                            </div>
                        )}
                        <div className="flex items-center justify-between border-t border-gray-100 px-4 py-2 text-xs text-gray-500">
                            <span>AI-generated try-on</span>
                            <span>{look ? `Look v${look.version}` : 'No look yet'}</span>
                        </div>
                    </div>

                    <div className="mt-6 grid grid-cols-2 gap-4">
                        {garments.map((garment) => {
                            const tally = tallies[garment.id] ?? { yes: 0, no: 0, mine: null };

                            return (
                                <article key={garment.id} className="rounded-lg bg-white p-3 shadow-sm">
                                    <img
                                        src={garment.image_url}
                                        alt={garment.title}
                                        className="h-40 w-full rounded object-cover"
                                    />
                                    <h3 className="mt-2 text-sm font-semibold text-gray-900">{garment.title}</h3>
                                    <p className="text-xs capitalize text-gray-500">
                                        {garment.category} · {garment.vto_supported ? 'try-on ready' : 'not tryable'}
                                    </p>
                                    <div className="mt-2 flex items-center gap-3 text-sm">
                                        <span className="text-green-700">Yes {tally.yes}</span>
                                        <span className="text-red-600">No {tally.no}</span>
                                        {tally.mine !== null && (
                                            <span className="text-xs text-gray-500">
                                                You voted {tally.mine === 1 ? 'yes' : 'no'}
                                            </span>
                                        )}
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                </section>

                <aside className="space-y-6">
                    <div className="rounded-lg bg-white p-4 shadow-sm">
                        <h3 className="text-sm font-semibold text-gray-900">In this circle</h3>
                        <ul className="mt-3 space-y-2">
                            {members.map((member) => (
                                <li key={member.id} className="flex items-center justify-between text-sm">
                                    <span className="text-gray-800">{member.name}</span>
                                    {member.role === 'owner' && (
                                        <span className="text-xs uppercase tracking-wide text-gray-400">host</span>
                                    )}
                                </li>
                            ))}
                        </ul>
                        {canManage && (
                            <p className="mt-4 text-xs text-gray-500">
                                Share the invite link so friends can vote on each garment.
                            </p>
                        )}
                    </div>

                    <div className="rounded-lg bg-white p-4 shadow-sm">
                        <h3 className="text-sm font-semibold text-gray-900">Comments</h3>
                        {comments.length === 0 ? (
                            <p className="mt-2 text-sm text-gray-500">
                                No comments yet. Voting and comments arrive with the live board.
                            </p>
                        ) : (
                            <ul className="mt-3 space-y-3">
                                {comments.map((comment) => (
                                    <li key={comment.id} className="text-sm">
                                        <span className="font-medium text-gray-800">{comment.user?.name}</span>
                                        <p className="text-gray-600">{comment.body}</p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    <div className="rounded-lg bg-white p-4 text-xs text-gray-500 shadow-sm">
                        <p>Group closes {new Date(group.expires_at).toLocaleDateString()}.</p>
                        <p className="mt-1">Invite code: {group.invite_code}</p>
                    </div>
                </aside>
            </div>
        </AuthenticatedLayout>
    );
}
