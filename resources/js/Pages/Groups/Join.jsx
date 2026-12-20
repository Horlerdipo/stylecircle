import Button from '@/Components/ui/Button';
import Chip from '@/Components/ui/Chip';
import Confetti from '@/Components/ui/Confetti';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { useState } from 'react';

export default function Join({ group, inviteCode, membership }) {
    const { auth } = usePage().props;
    const [name, setName] = useState('');
    const [status, setStatus] = useState(membership);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);
    const [celebrate, setCelebrate] = useState(false);

    const join = async () => {
        setError(null);
        setBusy(true);

        try {
            if (!auth?.user) {
                if (!name.trim()) {
                    setError('Tell your friends your name first.');
                    setBusy(false);
                    return;
                }

                await axios.post('/api/v1/auth/guest', { name: name.trim() });
            }

            const { data } = await axios.post('/api/v1/groups/join', { invite_code: inviteCode });

            if (data.data.status === 'active') {
                setCelebrate(true);
                setTimeout(() => {
                    router.visit(route('groups.board', { group: data.data.group.id }));
                }, 700);
            } else {
                setStatus('pending');
            }
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'That invite could not be joined.');
        } finally {
            setBusy(false);
        }
    };

    if (!group) {
        return (
            <GuestLayout>
                <Head title="Invite not found" />
                <div className="text-center">
                    <p className="text-3xl">🫥</p>
                    <h1 className="mt-2 font-display text-2xl text-ink">This invite isn’t here</h1>
                    <p className="mt-2 text-sm text-muted">Ask your friend for a fresh link.</p>
                    <Link href="/" className="mt-5 inline-block">
                        <Button variant="ghost">Back home</Button>
                    </Link>
                </div>
            </GuestLayout>
        );
    }

    return (
        <GuestLayout>
            <Head title={`Join ${group.title}`} />

            <div className="relative overflow-hidden text-center">
                {celebrate && <Confetti />}

                <p className="text-xs font-semibold uppercase tracking-[0.2em] text-muted-2">
                    You’re invited
                </p>
                <h1 className="mt-2 font-display text-3xl leading-tight text-ink">
                    {group.title}
                </h1>
                {group.description && (
                    <p className="mt-2 text-sm text-muted">{group.description}</p>
                )}

                <div className="mt-4 flex items-center justify-center gap-2">
                    <Chip variant="violet">
                        {group.member_count} {group.member_count === 1 ? 'member' : 'members'}
                    </Chip>
                    {group.owner_name && <Chip variant="cream">Host {group.owner_name}</Chip>}
                </div>
            </div>

            {status === 'pending' && (
                <div className="mt-6 rounded-panel border border-gold/40 bg-gold/15 p-4 text-center">
                    <p className="text-sm font-semibold text-[#6d5300]">Waiting for the host</p>
                    <p className="mt-1 text-xs text-[#6d5300]/80">
                        Your request is in. You’ll get in as soon as they approve.
                    </p>
                </div>
            )}

            {status !== 'pending' && (
                <div className="mt-6 space-y-3">
                    {!auth?.user && (
                        <label className="block text-left">
                            <span className="text-sm font-medium text-ink">Your name</span>
                            <input
                                className="mt-1 w-full rounded-panel border-line bg-paper text-ink focus:border-violet focus:ring-violet"
                                placeholder="Ada"
                                value={name}
                                onChange={(event) => setName(event.target.value)}
                                maxLength={60}
                            />
                        </label>
                    )}

                    {error && <p className="text-sm font-medium text-coral">{error}</p>}

                    <Button size="lg" className="w-full" onClick={join} disabled={busy}>
                        {busy ? 'Joining…' : 'Join the circle'}
                    </Button>

                    <p className="text-center text-xs text-muted-2">
                        No account needed. Vote, comment, and keep the receipts.
                    </p>

                    {!auth?.user && (
                        <p className="text-center text-xs text-muted">
                            Already have an account?{' '}
                            <Link href={route('login')} className="font-semibold text-violet underline">
                                Log in
                            </Link>
                        </p>
                    )}
                </div>
            )}
        </GuestLayout>
    );
}
