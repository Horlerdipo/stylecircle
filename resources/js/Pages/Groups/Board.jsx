import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import Avatar from '@/Components/ui/Avatar';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Chip from '@/Components/ui/Chip';
import Confetti from '@/Components/ui/Confetti';
import Meter from '@/Components/ui/Meter';
import Skeleton from '@/Components/ui/Skeleton';
import { Head, Link, router, usePage } from '@inertiajs/react';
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
    catalog = [],
    looks: initialLooks = [],
    outcome = null,
    canClose = false,
    pendingMembers = [],
}) {
    const { auth } = usePage().props;
    const userId = auth?.user?.id;

    const [group] = useState(initialGroup);
    const isActive = group.status === 'active';
    const [members, setMembers] = useState(initialMembers ?? []);
    const [look, setLook] = useState(initialLook);
    const [tallies, setTallies] = useState(initialTallies ?? {});
    const [comments, setComments] = useState(initialComments ?? []);
    const [extracts, setExtracts] = useState(initialExtracts ?? []);
    const [looks, setLooks] = useState(initialLooks ?? []);
    const [online, setOnline] = useState([]);
    const [lastSeq, setLastSeq] = useState(Number(initialSeq ?? 0));
    const [commentBody, setCommentBody] = useState('');
    const [commentGarment, setCommentGarment] = useState('');
    const [busyVote, setBusyVote] = useState(null);
    const [busyExtract, setBusyExtract] = useState(null);
    const [busyComment, setBusyComment] = useState(false);
    const [error, setError] = useState(null);
    const [celebrate, setCelebrate] = useState(false);
    const [copied, setCopied] = useState(false);
    const [remixOpen, setRemixOpen] = useState(false);
    const [remixSelection, setRemixSelection] = useState([]);
    const [remixNote, setRemixNote] = useState('');
    const [remixBusy, setRemixBusy] = useState(false);
    const [remixError, setRemixError] = useState(null);

    const lastSeqRef = useRef(lastSeq);
    const connectedRef = useRef(false);
    const votedRef = useRef(false);

    useEffect(() => {
        lastSeqRef.current = lastSeq;
    }, [lastSeq]);

    useEffect(() => {
        setLook(initialLook);
        setLastSeq(Number(initialSeq ?? 0));
    }, [initialLook, initialSeq]);

    useEffect(() => {
        setLooks(initialLooks ?? []);
    }, [initialLooks]);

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
                    setComments((current) =>
                        current.filter((comment) => comment.id !== payload.comment_id),
                    );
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

                case 'GarmentRemixed':
                case 'LookRestored':
                    router.reload({
                        only: ['look', 'garments', 'group', 'last_seq', 'looks', 'members'],
                    });
                    break;

                case 'GroupClosed':
                    router.reload({ only: ['group', 'outcome', 'last_seq', 'members', 'pendingMembers'] });
                    break;

                case 'JoinRejected':
                    router.reload({ only: ['members', 'pendingMembers', 'group', 'last_seq'] });
                    break;

                case 'UserJoinedGroup':
                case 'UserLeftGroup':
                case 'GroupUpdated':
                    router.reload({ only: ['members', 'group', 'last_seq', 'pendingMembers'] });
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

        window.Echo.join(`group.${group.id}`)
            .here((users) => setOnline(users))
            .joining((user) =>
                setOnline((current) => [...current.filter((u) => u.id !== user.id), user]),
            )
            .leaving((user) => setOnline((current) => current.filter((u) => u.id !== user.id)))
            .listen('.GroupEvent', applyEvent);

        return () => {
            window.Echo.leave(`group.${group.id}`);
        };
    }, [group.id, applyEvent]);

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
                // The next reconnect or poll repairs state again.
            }
        };

        connection.bind('connected', onConnected);

        return () => connection.unbind('connected', onConnected);
    }, [group.id, applyEvent]);

    useEffect(() => {
        if (look?.status !== 'rendering') {
            return undefined;
        }

        const timer = setInterval(() => {
            router.reload({ only: ['group', 'look', 'garments', 'last_seq'] });
        }, 4000);

        return () => clearInterval(timer);
    }, [look?.status]);

    const celebrateOnce = () => {
        if (votedRef.current) {
            return;
        }

        votedRef.current = true;
        setCelebrate(true);
        setTimeout(() => setCelebrate(false), 1200);
    };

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
            celebrateOnce();
        } catch (exception) {
            setTallies((current) => ({ ...current, [garmentId]: previous }));
            setError(exception.response?.data?.error?.message ?? 'Your vote could not be saved.');
        } finally {
            setBusyVote(null);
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

    const remixCatalog = [
        ...catalog,
        ...garments.filter((garment) => !catalog.some((item) => item.id === garment.id)),
    ];

    const openRemix = () => {
        setRemixSelection(garments.map((garment) => garment.id));
        setRemixNote('');
        setRemixError(null);
        setRemixOpen(true);
    };

    const toggleRemixGarment = (garmentId) => {
        setRemixSelection((current) => {
            if (current.includes(garmentId)) {
                return current.filter((id) => id !== garmentId);
            }

            if (current.length >= 6) {
                return current;
            }

            return [...current, garmentId];
        });
    };

    const submitRemix = async () => {
        setRemixError(null);
        const currentIds = garments.map((garment) => garment.id);
        const add = remixSelection.filter((id) => !currentIds.includes(id));
        const remove = currentIds.filter((id) => !remixSelection.includes(id));

        if (add.length === 0 && remove.length === 0) {
            setRemixError('Move at least one piece first.');
            return;
        }

        try {
            setRemixBusy(true);
            const { data } = await axios.post(`/api/v1/groups/${group.id}/looks`, {
                base_version: look?.version ?? 1,
                add,
                remove,
                swap: [],
                note: remixNote || null,
            });

            setRemixOpen(false);
            setLook({ ...(look ?? {}), status: data.data.status, image_url: data.data.image_url });
            router.reload({ only: ['look', 'garments', 'group', 'last_seq', 'looks'] });
        } catch (exception) {
            setRemixError(
                exception.response?.data?.error?.message ?? 'That remix could not be saved.',
            );
        } finally {
            setRemixBusy(false);
        }
    };

    const restoreLook = async (lookId) => {
        try {
            setRemixBusy(true);
            await axios.post(`/api/v1/groups/${group.id}/looks/${lookId}/restore`);
            setRemixOpen(false);
            setLook({ ...(look ?? {}), status: 'rendering' });
            router.reload({ only: ['look', 'garments', 'group', 'last_seq', 'looks'] });
        } catch (exception) {
            setRemixError(
                exception.response?.data?.error?.message ?? 'That look could not be restored.',
            );
        } finally {
            setRemixBusy(false);
        }
    };

    const approveMember = async (memberId) => {
        try {
            await axios.post(`/api/v1/groups/${group.id}/members/${memberId}/approve`);
            router.reload({ only: ['members', 'pendingMembers', 'group', 'last_seq'] });
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'That request could not be approved.');
        }
    };

    const rejectMember = async (memberId) => {
        try {
            await axios.post(`/api/v1/groups/${group.id}/members/${memberId}/reject`);
            router.reload({ only: ['members', 'pendingMembers', 'group', 'last_seq'] });
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'That request could not be rejected.');
        }
    };

    const copyInvite = async () => {
        try {
            await navigator.clipboard.writeText(group.invite_url);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            setCopied(false);
        }
    };

    const overall = Object.values(tallies).reduce(
        (total, tally) => ({
            yes: total.yes + (tally.yes ?? 0),
            no: total.no + (tally.no ?? 0),
        }),
        { yes: 0, no: 0 },
    );

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-muted-2">
                            Style circle
                        </p>
                        <h1 className="truncate font-display text-2xl leading-tight text-ink sm:text-3xl">
                            {group.title}
                        </h1>
                        {group.description && (
                            <p className="mt-1 line-clamp-2 text-sm text-muted">{group.description}</p>
                        )}
                    </div>

                    <div className="flex shrink-0 flex-wrap justify-end gap-2">
                        {canManage && canClose && isActive && (
                            <Link href={route('groups.outcome', { group: group.id })}>
                                <Button variant="dark" size="sm">
                                    Close
                                </Button>
                            </Link>
                        )}
                        {isActive && canManage && look && (
                            <Button variant="soft" size="sm" onClick={openRemix}>
                                Remix
                            </Button>
                        )}
                        {isActive && (
                            <Button variant="ghost" size="sm" onClick={copyInvite}>
                                {copied ? 'Copied ✓' : 'Invite'}
                            </Button>
                        )}
                        {!isActive && <Chip variant="cream">Closed</Chip>}
                    </div>
                </div>
            }
        >
            <Head title={group.title} />

            <div className="relative space-y-4 lg:grid lg:grid-cols-[1.15fr_0.85fr] lg:items-start lg:gap-6 lg:space-y-0">
                {celebrate && <Confetti />}

                <div className="space-y-4">
                    {!isActive && (
                        <Card className="bg-ink p-4 text-white">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p className="text-[11px] font-semibold uppercase tracking-[0.2em] text-lav-3">
                                        Circle closed
                                    </p>
                                    <p className="mt-1 font-display text-2xl">
                                        {outcome?.decision === 'bought'
                                            ? 'Bought it'
                                            : outcome?.decision === 'skipped'
                                              ? 'Skipped it'
                                              : 'Still deciding'}
                                    </p>
                                </div>
                                {outcome?.confidence_delta !== null && outcome?.confidence_delta !== undefined && (
                                    <Chip variant="gold">
                                        {outcome.confidence_delta >= 0 ? '+' : ''}
                                        {outcome.confidence_delta} confidence
                                    </Chip>
                                )}
                            </div>
                            {outcome?.confidence_before !== null && outcome?.confidence_before !== undefined && (
                                <p className="mt-2 text-sm text-white/70">
                                    Confidence {outcome.confidence_before} before
                                    {outcome.confidence_after !== null
                                        ? ` → ${outcome.confidence_after} after`
                                        : ''}
                                </p>
                            )}
                        </Card>
                    )}

                    {canManage && pendingMembers.length > 0 && (
                        <Card className="p-4">
                            <h2 className="font-display text-xl text-ink">Join requests</h2>
                            <ul className="mt-2 space-y-2">
                                {pendingMembers.map((member) => (
                                    <li key={member.id} className="flex items-center justify-between gap-2">
                                        <span className="text-sm text-ink">{member.name}</span>
                                        <div className="flex gap-2">
                                            <button
                                                type="button"
                                                onClick={() => rejectMember(member.id)}
                                                className="text-xs font-semibold text-muted underline"
                                            >
                                                Reject
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => approveMember(member.id)}
                                                className="text-xs font-semibold text-violet underline"
                                            >
                                                Approve
                                            </button>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}

                    <Card className="flex items-center justify-between gap-3 bg-lav-1 p-3">
                        <div className="min-w-0">
                            <p className="text-[11px] font-semibold uppercase tracking-wide text-violet-deep">
                                Invite friends
                            </p>
                            <p className="truncate text-sm font-medium text-ink">{group.invite_url}</p>
                        </div>
                        <Button size="sm" onClick={copyInvite}>
                            {copied ? 'Copied ✓' : 'Copy link'}
                        </Button>
                    </Card>

                    <Card className="overflow-hidden">
                        <div className="relative h-[360px] w-full bg-lav-1 sm:h-[460px] lg:h-[520px]">
                            {look?.image_url ? (
                                <img
                                    src={look.image_url}
                                    alt="AI-generated try-on"
                                    className="h-full w-full object-cover"
                                />
                            ) : (
                                <div className="flex h-full flex-col items-center justify-center gap-3 p-8 text-center">
                                    <Skeleton className="h-16 w-16 rounded-full" />
                                    <p className="text-sm font-semibold text-ink">
                                        {look?.status === 'failed'
                                            ? 'This render didn’t make it'
                                            : 'Styling your look…'}
                                    </p>
                                    <p className="max-w-[16rem] text-xs text-muted">
                                        {look?.status === 'failed'
                                            ? 'Try the circle again with a cleaner garment shot.'
                                            : 'A few seconds and it’s ready for the group chat.'}
                                    </p>
                                </div>
                            )}

                            <div className="absolute left-3 top-3 flex flex-wrap gap-1">
                                <Chip variant="solid">AI try-on</Chip>
                                {look?.status === 'rendering' && <Chip variant="violet">Styling…</Chip>}
                                {look?.status === 'failed' && <Chip variant="coral">Failed</Chip>}
                            </div>

                            <div className="absolute bottom-3 right-3 flex -space-x-2">
                                {members.slice(0, 4).map((member) => (
                                    <Avatar
                                        key={member.id}
                                        name={member.name}
                                        size="sm"
                                        className="border-2 border-paper"
                                    />
                                ))}
                                {members.length > 4 && (
                                    <span className="grid h-7 w-7 place-items-center rounded-full border-2 border-paper bg-ink text-[9px] font-bold text-white">
                                        +{members.length - 4}
                                    </span>
                                )}
                            </div>
                        </div>

                        <div className="space-y-3 p-4">
                            <div className="flex items-center justify-between text-xs text-muted">
                                <span>{look ? `Look v${look.version}` : 'No look yet'}</span>
                                <span>
                                    {online.length > 0
                                        ? `${online.length} online now`
                                        : `${members.length} in the circle`}
                                </span>
                            </div>
                            <Meter yes={overall.yes} no={overall.no} />
                        </div>
                    </Card>

                    {error && (
                        <Card className="border-coral/30 bg-coral/5 p-3 text-sm font-medium text-coral">
                            {error}
                        </Card>
                    )}

                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        {garments.map((garment) => {
                            const tally = tallies[garment.id] ?? emptyTally;
                            const busy = busyVote === garment.id;

                            return (
                                <Card key={garment.id} className="overflow-hidden">
                                    <div className="relative aspect-[4/5] bg-lav-1">
                                        <img
                                            src={garment.image_url}
                                            alt={garment.title}
                                            className="h-full w-full object-cover"
                                        />
                                        <span className="absolute left-2 top-2 sticker bg-paper/90 text-ink">
                                            {garment.category}
                                        </span>
                                    </div>

                                    <div className="p-3">
                                        <h3 className="truncate text-sm font-semibold text-ink">
                                            {garment.title}
                                        </h3>

                                        {isActive ? (
                                        <div className="mt-2 flex gap-2">
                                            <button
                                                type="button"
                                                disabled={busy}
                                                onClick={() => castVote(garment.id, 1)}
                                                className={`flex-1 rounded-pill px-3 py-2 text-xs font-bold transition disabled:opacity-50 ${
                                                    tally.mine === 1
                                                        ? 'bg-violet text-white'
                                                        : 'bg-lav-1 text-violet-deep'
                                                }`}
                                            >
                                                Yes {tally.yes}
                                            </button>
                                            <button
                                                type="button"
                                                disabled={busy}
                                                onClick={() => castVote(garment.id, -1)}
                                                className={`flex-1 rounded-pill px-3 py-2 text-xs font-bold transition disabled:opacity-50 ${
                                                    tally.mine === -1
                                                        ? 'bg-coral text-white'
                                                        : 'bg-coral/10 text-coral'
                                                }`}
                                            >
                                                No {tally.no}
                                            </button>
                                        </div>
                                        ) : (
                                            <p className="mt-2 text-xs font-medium uppercase tracking-wide text-muted">
                                                Yes {tally.yes} · No {tally.no} · voting closed
                                            </p>
                                        )}

                                        <div className="mt-2 flex items-center justify-between">
                                            {isActive && tally.mine !== null ? (
                                                <button
                                                    type="button"
                                                    disabled={busy}
                                                    onClick={() => retractVote(garment.id)}
                                                    className="text-[11px] font-medium text-muted underline"
                                                >
                                                    Retract vote
                                                </button>
                                            ) : (
                                                <span className="text-[11px] text-muted-2">
                                                    {isActive ? 'Your call' : 'Voting closed'}
                                                </span>
                                            )}

                                            {isActive && garment.vto_supported && (
                                                <button
                                                    type="button"
                                                    disabled={busyExtract === garment.id}
                                                    onClick={() => extractGarment(garment)}
                                                    className="text-[11px] font-semibold text-violet disabled:opacity-50"
                                                >
                                                    {busyExtract === garment.id
                                                        ? 'Starting…'
                                                        : 'Try on me →'}
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                </Card>
                            );
                        })}
                    </div>
                </div>

                <aside className="space-y-4">
                    <Card className="p-4">
                        <div className="flex items-center justify-between">
                            <h2 className="font-display text-xl text-ink">Your try-ons</h2>
                            <Chip variant="cream">{extracts.length}</Chip>
                        </div>

                        {extracts.length === 0 ? (
                            <p className="mt-2 text-sm text-muted">
                                Tap “Try on me” to see a piece on your own photo.
                            </p>
                        ) : (
                            <div className="mt-3 flex gap-3 overflow-x-auto pb-1">
                                {extracts.map((extract) => (
                                    <div key={extract.id} className="w-28 shrink-0">
                                        <div className="relative aspect-[3/4] overflow-hidden rounded-panel bg-lav-1">
                                            {extract.image_url ? (
                                                <img
                                                    src={extract.image_url}
                                                    alt="AI-generated try-on"
                                                    className="h-full w-full object-cover"
                                                />
                                            ) : (
                                                <div className="grid h-full place-items-center px-2 text-center text-[10px] text-muted">
                                                    {extract.status === 'failed' ? 'Failed' : 'Styling…'}
                                                </div>
                                            )}
                                            {extract.image_url && (
                                                <span className="absolute left-1 top-1 sticker bg-paper/90 text-[8px] text-ink">
                                                    AI
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-1 truncate text-[11px] font-medium text-ink">
                                            {extract.garment_title ?? 'Garment'}
                                        </p>
                                        {extract.status === 'succeeded' && !extract.is_shared && (
                                            <button
                                                type="button"
                                                onClick={() => shareExtract(extract.id)}
                                                className="text-[10px] font-semibold text-violet underline"
                                            >
                                                Share
                                            </button>
                                        )}
                                        {extract.is_shared && (
                                            <p className="text-[10px] font-semibold text-emerald-700">
                                                Shared ✓
                                            </p>
                                        )}
                                    </div>
                                ))}
                            </div>
                        )}
                    </Card>

                    <Card className="p-4">
                        <div className="flex items-center justify-between">
                            <h2 className="font-display text-xl text-ink">The circle</h2>
                            <Chip variant="green">{online.length} online</Chip>
                        </div>

                        <ul className="mt-3 space-y-2">
                            {members.map((member) => (
                                <li key={member.id} className="flex items-center gap-2">
                                    <Avatar
                                        name={member.name}
                                        size="sm"
                                        ring={online.some((user) => user.id === member.id)}
                                    />
                                    <span className="min-w-0 flex-1 truncate text-sm text-ink">
                                        {member.name}
                                    </span>
                                    {member.role === 'owner' && <Chip variant="gold">Host</Chip>}
                                </li>
                            ))}
                        </ul>
                    </Card>

                    <Card className="p-4">
                        <h2 className="font-display text-xl text-ink">Group chat</h2>

                        <ul className="mt-3 max-h-64 space-y-3 overflow-y-auto pr-1">
                            {comments.map((comment) => (
                                <li key={comment.id}>
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-sm font-semibold text-ink">
                                            {comment.user?.name}
                                        </span>
                                        {(comment.user?.id === userId || canManage) && (
                                            <button
                                                type="button"
                                                onClick={() => deleteComment(comment.id)}
                                                className="text-[10px] uppercase tracking-wide text-muted-2 hover:text-coral"
                                            >
                                                delete
                                            </button>
                                        )}
                                    </div>
                                    <p className="text-sm text-muted">{comment.body}</p>
                                    {comment.garment_id && (
                                        <p className="text-[10px] font-medium uppercase tracking-wide text-violet">
                                            on {garmentName(comment) ?? 'a garment'}
                                        </p>
                                    )}
                                </li>
                            ))}

                            {comments.length === 0 && (
                                <li className="text-sm text-muted">
                                    No comments yet. Start the group chat.
                                </li>
                            )}
                        </ul>

                        {isActive ? (
                        <form onSubmit={postComment} className="mt-3 space-y-2 border-t border-line/70 pt-3">
                            <select
                                value={commentGarment}
                                onChange={(event) => setCommentGarment(event.target.value)}
                                className="w-full rounded-panel border-line bg-paper text-xs text-ink focus:border-violet focus:ring-violet"
                            >
                                <option value="">Whole look</option>
                                {garments.map((garment) => (
                                    <option key={garment.id} value={garment.id}>
                                        {garment.title}
                                    </option>
                                ))}
                            </select>

                            {commentGarment && (
                                <p className="text-[11px] text-muted">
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
                                className="w-full rounded-panel border-line bg-paper text-sm text-ink focus:border-violet focus:ring-violet"
                                required
                            />

                            <Button
                                type="submit"
                                size="sm"
                                className="w-full"
                                disabled={busyComment || commentBody.trim() === ''}
                            >
                                {busyComment ? 'Posting…' : 'Post comment'}
                            </Button>
                        </form>
                        ) : (
                            <p className="mt-3 border-t border-line/70 pt-3 text-xs text-muted">
                                Comments are closed. The board stays readable.
                            </p>
                        )}
                    </Card>

                    <p className="px-1 text-center text-[10px] uppercase tracking-wide text-muted-2">
                        Group closes {new Date(group.expires_at).toLocaleDateString()} · last event #{lastSeq}
                    </p>
                </aside>
            </div>

            {remixOpen && isActive && (
                <div
                    className="fixed inset-0 z-50 flex items-end justify-center bg-ink/50 sm:items-center sm:p-4"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Remix the look"
                >
                    <div className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-t-card bg-paper p-5 shadow-float sm:rounded-card sm:p-6">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <p className="text-xs font-semibold uppercase tracking-[0.2em] text-muted-2">
                                    Remix · v{look?.version ?? 1}
                                </p>
                                <h2 className="font-display text-2xl text-ink">Move the pieces</h2>
                                <p className="mt-1 text-sm text-muted">
                                    Pick 1–6 pieces, one per category. Votes stay attached to each garment.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setRemixOpen(false)}
                                className="text-sm font-semibold text-muted hover:text-ink"
                            >
                                Close
                            </button>
                        </div>

                        <div className="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-4">
                            {remixCatalog.map((garment) => {
                                const selected = remixSelection.includes(garment.id);

                                return (
                                    <button
                                        type="button"
                                        key={garment.id}
                                        onClick={() => toggleRemixGarment(garment.id)}
                                        className={`overflow-hidden rounded-panel border text-left transition ${
                                            selected
                                                ? 'border-violet ring-2 ring-violet/30'
                                                : 'border-line/70'
                                        }`}
                                    >
                                        <img
                                            src={garment.image_url}
                                            alt={garment.title}
                                            className="aspect-[3/4] w-full object-cover"
                                        />
                                        <span className="block truncate px-1.5 py-1 text-[10px] font-medium text-ink">
                                            {garment.title}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>

                        <label className="mt-4 block">
                            <span className="text-sm font-medium text-ink">Note (optional)</span>
                            <input
                                value={remixNote}
                                onChange={(event) => setRemixNote(event.target.value)}
                                maxLength={160}
                                placeholder="Swapped the jacket"
                                className="mt-1 w-full rounded-panel border-line bg-paper text-sm text-ink focus:border-violet focus:ring-violet"
                            />
                        </label>

                        {remixError && (
                            <p className="mt-3 text-sm font-medium text-coral">{remixError}</p>
                        )}

                        <div className="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                            <Button variant="ghost" onClick={() => setRemixOpen(false)}>
                                Cancel
                            </Button>
                            <Button onClick={submitRemix} disabled={remixBusy || remixSelection.length === 0}>
                                {remixBusy ? 'Saving…' : 'Remix the look →'}
                            </Button>
                        </div>

                        {looks.length > 1 && (
                            <div className="mt-5 border-t border-line/70 pt-4">
                                <p className="text-xs font-semibold uppercase tracking-wide text-muted">
                                    History
                                </p>
                                <ul className="mt-2 divide-y divide-line/70">
                                    {looks.map((item) => (
                                        <li key={item.id} className="flex items-center justify-between gap-3 py-2">
                                            <div className="flex min-w-0 items-center gap-2">
                                                {item.image_url ? (
                                                    <img
                                                        src={item.image_url}
                                                        alt={`Look v${item.version}`}
                                                        className="h-12 w-9 rounded object-cover"
                                                    />
                                                ) : (
                                                    <div className="grid h-12 w-9 place-items-center rounded bg-lav-1 text-[9px] text-muted">
                                                        v{item.version}
                                                    </div>
                                                )}
                                                <div className="min-w-0">
                                                    <p className="text-sm font-semibold text-ink">
                                                        v{item.version}
                                                        {item.version === look?.version && ' · current'}
                                                    </p>
                                                    <p className="truncate text-xs text-muted">
                                                        {item.note ?? item.status}
                                                    </p>
                                                </div>
                                            </div>

                                            {item.version !== look?.version && (
                                                <button
                                                    type="button"
                                                    onClick={() => restoreLook(item.id)}
                                                    disabled={remixBusy}
                                                    className="shrink-0 text-xs font-semibold text-violet underline disabled:opacity-50"
                                                >
                                                    Restore
                                                </button>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
