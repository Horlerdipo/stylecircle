import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, usePage } from '@inertiajs/react';
import axios from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

const emptyTally = { yes: 0, no: 0, mine: null };

export default function Board({
    group: initialGroup,
    members: initialMembers,
    look: initialLook,
    garments,
    tallies: initialTallies,
    comments: initialComments,
    last_seq: initialSeq,
    canManage,
    hasPhoto = false,
    extracts: initialExtracts = [],
}) {
    const { auth } = usePage().props;
    const userId = auth?.user?.id;

    const [group] = useState(initialGroup);
    const [members, setMembers] = useState(initialMembers ?? []);
    const [look, setLook] = useState(initialLook);
    const [tallies, setTallies] = useState(initialTallies ?? {});
    const [comments, setComments] = useState(initialComments ?? []);
    const [extracts, setExtracts] = useState(initialExtracts ?? []);
    const [online, setOnline] = useState([]);
    const [lastSeq, setLastSeq] = useState(Number(initialSeq ?? 0));
    const [commentBody, setCommentBody] = useState('');
    const [commentGarment, setCommentGarment] = useState('');
    const [busyVote, setBusyVote] = useState(null);
    const [busyExtract, setBusyExtract] = useState(null);
    const [busyComment, setBusyComment] = useState(false);
    const [error, setError] = useState(null);

    const lastSeqRef = useRef(lastSeq);
    const connectedRef = useRef(false);

    useEffect(() => {
        lastSeqRef.current = lastSeq;
    }, [lastSeq]);

    useEffect(() => {
        setLook(initialLook);
        setLastSeq(Number(initialSeq ?? 0));
    }, [initialLook, initialSeq]);

    const applyEvent = useCallback(
        (event) => {
            const { type, payload, seq } = event;

            if (typeof seq === 'number') {
                lastSeqRef.current = Math.max(lastSeqRef.current, seq);
                setLastSeq(lastSeqRef.current);
            }

            switch (type) {
                case 'VoteCast':
                case 'VoteRetracted':
                    setTallies((current) => {
                        const tally = current[payload.garment_id] ?? { ...emptyTally };
                        const next = {
                            ...tally,
                            yes: payload.tally.yes,
                            no: payload.tally.no,
                        };

                        if (payload.user_id === userId) {
                            next.mine = type === 'VoteCast' ? payload.value : null;
                        }

                        return { ...current, [payload.garment_id]: next };
                    });
                    break;

                case 'CommentPosted':
                    setComments((current) =>
                        current.some((comment) => comment.id === payload.comment.id)
                            ? current
                            : [...current, payload.comment],
                    );
                    break;

                case 'CommentDeleted':
                    setComments((current) => current.filter((comment) => comment.id !== payload.comment_id));
                    break;

                case 'LookReady':
                    setLook((current) => ({
                        ...(current ?? {}),
                        status: 'ready',
                        image_url: payload.image_url,
                    }));
                    break;

                case 'LookFailed':
                    setLook((current) => ({ ...(current ?? {}), status: 'failed' }));
                    break;

                case 'LookRendering':
                    setLook((current) => ({ ...(current ?? {}), status: 'rendering' }));
                    break;

                case 'UserJoinedGroup':
                case 'UserLeftGroup':
                case 'GroupUpdated':
                    router.reload({ only: ['members', 'group', 'last_seq'] });
                    break;

                default:
                    break;
            }
        },
        [userId],
    );

    useEffect(() => {
        if (!window.Echo) {
            return undefined;
        }

        const channel = window.Echo.join(`group.${group.id}`)
            .here((users) => setOnline(users))
            .joining((user) => setOnline((current) => [...current.filter((u) => u.id !== user.id), user]))
            .leaving((user) => setOnline((current) => current.filter((u) => u.id !== user.id)))
            .listen('.GroupEvent', applyEvent);

        return () => {
            window.Echo.leave(`group.${group.id}`);
        };
    }, [group.id, applyEvent]);

    const upsertExtract = useCallback((update) => {
        setExtracts((current) => {
            const index = current.findIndex((item) => item.id === update.id);

            if (index === -1) {
                return [update, ...current].slice(0, 12);
            }

            const next = [...current];
            next[index] = { ...next[index], ...update };

            return next;
        });
    }, []);

    useEffect(() => {
        if (!window.Echo || !userId) {
            return undefined;
        }

        window.Echo.private(`user.${userId}`)
            .listen('.VtoSessionCompleted', (event) =>
                upsertExtract({
                    id: event.session_id,
                    status: 'succeeded',
                    image_url: event.result_url,
                }),
            )
            .listen('.VtoSessionUpdated', (event) =>
                upsertExtract({ id: event.session_id, status: event.status }),
            )
            .listen('.VtoSessionFailed', (event) => {
                upsertExtract({ id: event.session_id, status: 'failed' });
                setError(event.message ?? 'A try-on failed.');
            });

        return () => {
            window.Echo.leave(`user.${userId}`);
        };
    }, [userId, upsertExtract]);

    useEffect(() => {
        const connection = window.Echo?.connector?.pusher?.connection;

        if (!connection) {
            return undefined;
        }

        const onConnected = async () => {
            if (!connectedRef.current) {
                connectedRef.current = true;

                return;
            }

            try {
                const { data } = await axios.get(`/api/v1/groups/${group.id}/events`, {
                    params: { after_seq: lastSeqRef.current },
                });

                data.data.forEach(applyEvent);
            } catch {
                // The next reconnect or poll will repair state again.
            }
        };

        connection.bind('connected', onConnected);

        return () => connection.unbind('connected', onConnected);
    }, [group.id, applyEvent]);

    // Fallback while rendering in case the socket is down.
    useEffect(() => {
        if (look?.status !== 'rendering') {
            return undefined;
        }

        const timer = setInterval(() => {
            router.reload({ only: ['group', 'look', 'garments', 'last_seq'] });
        }, 4000);

        return () => clearInterval(timer);
    }, [look?.status]);

    const castVote = async (garmentId, value) => {
        setError(null);
        setBusyVote(garmentId);

        const previous = tallies[garmentId] ?? { ...emptyTally };

        setTallies((current) => {
            const next = { ...(current[garmentId] ?? emptyTally) };

            if (next.mine === value) {
                return current;
            }

            if (next.mine === 1) next.yes = Math.max(0, next.yes - 1);
            if (next.mine === -1) next.no = Math.max(0, next.no - 1);
            if (value === 1) next.yes += 1;
            else next.no += 1;
            next.mine = value;

            return { ...current, [garmentId]: next };
        });

        try {
            const { data } = await axios.put(
                `/api/v1/groups/${group.id}/garments/${garmentId}/vote`,
                { value },
            );

            setTallies((current) => ({
                ...current,
                [garmentId]: { ...data.data.tally, mine: data.data.value },
            }));
        } catch (exception) {
            setTallies((current) => ({ ...current, [garmentId]: previous }));
            setError(exception.response?.data?.error?.message ?? 'Your vote could not be saved.');
        } finally {
            setBusyVote(null);
        }
    };

    const extractGarment = async (garment) => {
        setError(null);

        if (!hasPhoto) {
            setError('Add a try-on photo first — create a circle and upload one there.');
            return;
        }

        setBusyExtract(garment.id);

        try {
            const { data } = await axios.post(
                `/api/v1/groups/${group.id}/garments/${garment.id}/extract`,
                {},
                { headers: { 'Idempotency-Key': crypto.randomUUID() } },
            );

            upsertExtract({
                ...data.data,
                garment_id: garment.id,
                garment_title: garment.title,
            });
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'Your try-on could not be started.');
        } finally {
            setBusyExtract(null);
        }
    };

    const shareExtract = async (sessionId) => {
        try {
            await axios.post(`/api/v1/vto-sessions/${sessionId}/share`);
            upsertExtract({ id: sessionId, is_shared: true });
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'That try-on could not be shared.');
        }
    };

    const retractVote = async (garmentId) => {
        setError(null);
        setBusyVote(garmentId);

        const previous = tallies[garmentId] ?? { ...emptyTally };

        try {
            const { data } = await axios.delete(
                `/api/v1/groups/${group.id}/garments/${garmentId}/vote`,
            );

            setTallies((current) => ({
                ...current,
                [garmentId]: { ...data.data.tally, mine: null },
            }));
        } catch (exception) {
            setTallies((current) => ({ ...current, [garmentId]: previous }));
            setError(exception.response?.data?.error?.message ?? 'Your vote could not be removed.');
        } finally {
            setBusyVote(null);
        }
    };

    const postComment = async (event) => {
        event.preventDefault();
        setError(null);
        setBusyComment(true);

        try {
            await axios.post(`/api/v1/groups/${group.id}/comments`, {
                body: commentBody,
                garment_id: commentGarment || null,
            });
            setCommentBody('');
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'Your comment could not be posted.');
        } finally {
            setBusyComment(false);
        }
    };

    const deleteComment = async (commentId) => {
        try {
            await axios.delete(`/api/v1/groups/${group.id}/comments/${commentId}`);
            setComments((current) => current.filter((comment) => comment.id !== commentId));
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'That comment could not be deleted.');
        }
    };

    const garmentName = (comment) =>
        comment.garment?.title ??
        garments.find((garment) => garment.id === comment.garment_id)?.title ??
        null;

    const [copied, setCopied] = useState(false);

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

                    {error && (
                        <div className="mt-4 rounded-md bg-red-50 p-3 text-sm text-red-700">{error}</div>
                    )}

                    <div className="mt-6 grid grid-cols-2 gap-4">
                        {garments.map((garment) => {
                            const tally = tallies[garment.id] ?? emptyTally;
                            const busy = busyVote === garment.id;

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

                                    <div className="mt-3 flex items-center gap-2">
                                        <button
                                            type="button"
                                            disabled={busy}
                                            onClick={() => castVote(garment.id, 1)}
                                            className={`rounded-md px-3 py-1 text-sm font-semibold disabled:opacity-50 ${
                                                tally.mine === 1
                                                    ? 'bg-green-600 text-white'
                                                    : 'bg-green-50 text-green-700'
                                            }`}
                                        >
                                            Yes {tally.yes}
                                        </button>
                                        <button
                                            type="button"
                                            disabled={busy}
                                            onClick={() => castVote(garment.id, -1)}
                                            className={`rounded-md px-3 py-1 text-sm font-semibold disabled:opacity-50 ${
                                                tally.mine === -1
                                                    ? 'bg-red-600 text-white'
                                                    : 'bg-red-50 text-red-700'
                                            }`}
                                        >
                                            No {tally.no}
                                        </button>
                                        {tally.mine !== null && (
                                            <button
                                                type="button"
                                                disabled={busy}
                                                onClick={() => retractVote(garment.id)}
                                                className="text-xs text-gray-500 underline"
                                            >
                                                Retract
                                            </button>
                                        )}
                                    </div>

                                    {garment.vto_supported && (
                                        <button
                                            type="button"
                                            disabled={busyExtract === garment.id}
                                            onClick={() => extractGarment(garment)}
                                            className="mt-2 w-full rounded-md border border-gray-300 px-3 py-1 text-xs font-semibold text-gray-700 disabled:opacity-50"
                                        >
                                            {busyExtract === garment.id ? 'Starting…' : 'Try on me'}
                                        </button>
                                    )}
                                </article>
                            );
                        })}
                    </div>
                </section>

                <aside className="space-y-6">
                    <div className="rounded-lg bg-white p-4 shadow-sm">
                        <h3 className="text-sm font-semibold text-gray-900">
                            {members.length} in this circle
                            {online.length > 0 && (
                                <span className="ml-2 text-xs font-normal text-green-600">
                                    {online.length} online
                                </span>
                            )}
                        </h3>
                        <ul className="mt-3 space-y-2">
                            {members.map((member) => (
                                <li key={member.id} className="flex items-center justify-between text-sm">
                                    <span className="text-gray-800">
                                        {member.name}
                                        {online.some((user) => user.id === member.id) && (
                                            <span className="ml-1 inline-block h-2 w-2 rounded-full bg-green-500" />
                                        )}
                                    </span>
                                    {member.role === 'owner' && (
                                        <span className="text-xs uppercase tracking-wide text-gray-400">host</span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div className="rounded-lg bg-white p-4 shadow-sm">
                        <h3 className="text-sm font-semibold text-gray-900">Your try-ons</h3>

                        {extracts.length === 0 ? (
                            <p className="mt-2 text-sm text-gray-500">
                                Tap “Try on me” on a garment to see it on your own photo.
                            </p>
                        ) : (
                            <ul className="mt-3 space-y-3">
                                {extracts.map((extract) => (
                                    <li key={extract.id} className="flex gap-3">
                                        {extract.image_url ? (
                                            <img
                                                src={extract.image_url}
                                                alt="AI-generated try-on"
                                                className="h-24 w-20 rounded object-cover"
                                            />
                                        ) : (
                                            <div className="flex h-24 w-20 items-center justify-center rounded bg-gray-100 px-1 text-center text-[10px] text-gray-500">
                                                {extract.status === 'failed' ? 'Failed' : 'Rendering…'}
                                            </div>
                                        )}

                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-medium text-gray-800">
                                                {extract.garment_title ?? 'Garment'}
                                            </p>

                                            {extract.image_url ? (
                                                <p className="text-[10px] uppercase tracking-wide text-gray-400">
                                                    AI-generated try-on
                                                </p>
                                            ) : (
                                                <p className="text-xs text-gray-500">{extract.status}</p>
                                            )}

                                            {extract.status === 'succeeded' && !extract.is_shared && (
                                                <button
                                                    type="button"
                                                    onClick={() => shareExtract(extract.id)}
                                                    className="mt-1 text-xs text-gray-600 underline"
                                                >
                                                    Share to circle
                                                </button>
                                            )}

                                            {extract.is_shared && (
                                                <p className="mt-1 text-xs text-green-700">Shared</p>
                                            )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>

                    <div className="rounded-lg bg-white p-4 shadow-sm">
                        <h3 className="text-sm font-semibold text-gray-900">Comments</h3>

                        <ul className="mt-3 max-h-72 space-y-3 overflow-y-auto">
                            {comments.map((comment) => (
                                <li key={comment.id} className="text-sm">
                                    <div className="flex items-center justify-between">
                                        <span className="font-medium text-gray-800">{comment.user?.name}</span>
                                        {(comment.user?.id === userId || canManage) && (
                                            <button
                                                type="button"
                                                onClick={() => deleteComment(comment.id)}
                                                className="text-xs text-gray-400 hover:text-red-600"
                                            >
                                                delete
                                            </button>
                                        )}
                                    </div>
                                    <p className="text-gray-600">{comment.body}</p>
                                    {comment.garment_id && (
                                        <p className="mt-0.5 text-xs text-gray-400">
                                            on {garmentName(comment) ?? 'a garment'}
                                        </p>
                                    )}
                                </li>
                            ))}
                            {comments.length === 0 && (
                                <li className="text-sm text-gray-500">No comments yet.</li>
                            )}
                        </ul>

                        <form onSubmit={postComment} className="mt-4 space-y-2">
                            <select
                                value={commentGarment}
                                onChange={(event) => setCommentGarment(event.target.value)}
                                className="w-full rounded-md border-gray-300 text-sm"
                            >
                                <option value="">Whole look</option>
                                {garments.map((garment) => (
                                    <option key={garment.id} value={garment.id}>
                                        {garment.title}
                                    </option>
                                ))}
                            </select>
                            {commentGarment && (
                                <p className="text-xs text-gray-500">
                                    Commenting on{' '}
                                    {garments.find((garment) => garment.id === commentGarment)?.title ??
                                        'this garment'}
                                </p>
                            )}
                            <textarea
                                value={commentBody}
                                onChange={(event) => setCommentBody(event.target.value)}
                                maxLength={500}
                                rows={2}
                                placeholder="Say something kind…"
                                className="w-full rounded-md border-gray-300 text-sm"
                                required
                            />
                            <button
                                type="submit"
                                disabled={busyComment || commentBody.trim() === ''}
                                className="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                            >
                                {busyComment ? 'Posting…' : 'Post comment'}
                            </button>
                        </form>
                    </div>

                    <div className="rounded-lg bg-white p-4 text-xs text-gray-500 shadow-sm">
                        <p>Group closes {new Date(group.expires_at).toLocaleDateString()}.</p>
                        <p className="mt-1">Invite code: {group.invite_code}</p>
                        <p className="mt-1">Live updates on · last event #{lastSeq}</p>
                    </div>
                </aside>
            </div>
        </AuthenticatedLayout>
    );
}
