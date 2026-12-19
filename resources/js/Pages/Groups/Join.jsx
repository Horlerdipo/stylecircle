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
                router.visit(route('groups.board', { group: data.data.group.id }));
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
                    <h1 className="text-xl font-semibold text-gray-900">This invite link is not valid</h1>
                    <p className="mt-2 text-sm text-gray-600">Ask your friend for a fresh link.</p>
                </div>
            </GuestLayout>
        );
    }

    return (
        <GuestLayout>
            <Head title={`Join ${group.title}`} />

            <div className="text-center">
                <p className="text-sm uppercase tracking-wide text-gray-500">You are invited to</p>
                <h1 className="mt-1 text-2xl font-semibold text-gray-900">{group.title}</h1>
                {group.description && <p className="mt-2 text-gray-600">{group.description}</p>}
                <p className="mt-3 text-sm text-gray-500">
                    {group.member_count} {group.member_count === 1 ? 'person' : 'people'} in the circle
                    {group.owner_name ? ` · hosted by ${group.owner_name}` : ''}
                </p>
            </div>

            {status === 'pending' && (
                <div className="mt-6 rounded-md bg-amber-50 p-4 text-sm text-amber-800">
                    Your request is waiting for the host to approve it.
                </div>
            )}

            {status !== 'pending' && (
                <div className="mt-6 space-y-4">
                    {!auth?.user && (
                        <label className="block text-sm">
                            <span className="text-gray-700">Your name</span>
                            <input
                                className="mt-1 w-full rounded-md border-gray-300"
                                value={name}
                                onChange={(event) => setName(event.target.value)}
                                maxLength={60}
                            />
                        </label>
                    )}

                    {error && <p className="text-sm text-red-600">{error}</p>}

                    <button
                        type="button"
                        onClick={join}
                        disabled={busy}
                        className="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                    >
                        {busy ? 'Joining…' : 'Join the circle'}
                    </button>

                    {!auth?.user && (
                        <p className="text-center text-xs text-gray-500">
                            Already have an account?{' '}
                            <Link href={route('login')} className="underline">
                                Log in
                            </Link>
                        </p>
                    )}
                </div>
            )}
        </GuestLayout>
    );
}
