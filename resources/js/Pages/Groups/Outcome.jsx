import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Chip from '@/Components/ui/Chip';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import axios from 'axios';
import { useState } from 'react';

const decisions = [
    { value: 'bought', label: 'Bought it', emoji: '🛍️', body: 'The circle said yes and so did you.' },
    { value: 'skipped', label: 'Skipped it', emoji: '🙅', body: 'Saved the money, kept the receipts.' },
    { value: 'undecided', label: 'Still deciding', emoji: '🤔', body: 'Sleep on it. The circle can wait.' },
];

export default function Outcome({ group, outcome, garments, canClose }) {
    const [decision, setDecision] = useState(outcome?.decision ?? 'undecided');
    const [garmentId, setGarmentId] = useState(outcome?.garment_id ?? '');
    const [confidence, setConfidence] = useState(outcome?.confidence_after ?? '');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    const submit = async (event) => {
        event.preventDefault();
        setError(null);

        try {
            setBusy(true);
            await axios.post(`/api/v1/groups/${group.id}/close`, {
                decision,
                garment_id: garmentId || null,
                confidence_after: confidence ? Number(confidence) : null,
            });
            router.visit(route('groups.board', { group: group.id }));
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'That decision could not be saved.');
        } finally {
            setBusy(false);
        }
    };

    const closed = group.status !== 'active' || !canClose;

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <p className="text-xs font-semibold uppercase tracking-[0.2em] text-muted-2">
                        Close the circle
                    </p>
                    <h1 className="font-display text-3xl leading-tight text-ink">{group.title}</h1>
                </div>
            }
        >
            <Head title={`Close ${group.title}`} />

            <div className="mx-auto max-w-2xl space-y-4">
                {outcome && group.status !== 'active' && (
                    <Card className="bg-lav-1 p-5">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <Chip variant="solid">{outcome.decision}</Chip>
                            {outcome.confidence_delta !== null && (
                                <Chip variant={outcome.confidence_delta >= 0 ? 'green' : 'coral'}>
                                    {outcome.confidence_delta >= 0 ? '+' : ''}
                                    {outcome.confidence_delta} confidence
                                </Chip>
                            )}
                        </div>

                        <p className="mt-3 font-display text-2xl text-ink">
                            {decisions.find((item) => item.value === outcome.decision)?.label ??
                                outcome.decision}
                        </p>

                        {outcome.confidence_before !== null && (
                            <p className="mt-2 text-sm text-muted">
                                Confidence {outcome.confidence_before} before
                                {outcome.confidence_after !== null
                                    ? ` → ${outcome.confidence_after} after`
                                    : ''}
                            </p>
                        )}

                        <div className="mt-4">
                            <Link href={route('groups.board', { group: group.id })}>
                                <Button variant="ghost" size="sm">
                                    Back to the board
                                </Button>
                            </Link>
                        </div>
                    </Card>
                )}

                {!closed && (
                    <Card className="p-5 sm:p-6">
                        <h2 className="font-display text-2xl text-ink">What’s the verdict?</h2>
                        <p className="mt-1 text-sm text-muted">
                            Closing locks votes and comments. Your friends still see the board.
                        </p>

                        <form onSubmit={submit} className="mt-4 space-y-4">
                            <div className="grid gap-2 sm:grid-cols-3">
                                {decisions.map((item) => (
                                    <button
                                        type="button"
                                        key={item.value}
                                        onClick={() => setDecision(item.value)}
                                        className={`rounded-panel border p-3 text-left transition ${
                                            decision === item.value
                                                ? 'border-violet bg-lav-1 ring-2 ring-violet/25'
                                                : 'border-line/70 bg-paper'
                                        }`}
                                    >
                                        <span className="text-xl">{item.emoji}</span>
                                        <p className="mt-1 text-sm font-semibold text-ink">{item.label}</p>
                                        <p className="text-[11px] leading-snug text-muted">{item.body}</p>
                                    </button>
                                ))}
                            </div>

                            {decision === 'bought' && (
                                <label className="block">
                                    <span className="text-sm font-medium text-ink">Which piece?</span>
                                    <select
                                        value={garmentId}
                                        onChange={(event) => setGarmentId(event.target.value)}
                                        className="mt-1 w-full rounded-panel border-line bg-paper text-ink focus:border-violet focus:ring-violet"
                                    >
                                        <option value="">Just the look</option>
                                        {garments.map((garment) => (
                                            <option key={garment.id} value={garment.id}>
                                                {garment.title}
                                            </option>
                                        ))}
                                    </select>
                                </label>
                            )}

                            <div>
                                <p className="text-sm font-medium text-ink">
                                    How confident do you feel now?
                                </p>
                                <div className="mt-2 flex gap-2">
                                    {[1, 2, 3, 4, 5].map((value) => (
                                        <button
                                            key={value}
                                            type="button"
                                            onClick={() => setConfidence(String(value))}
                                            className={`h-10 w-10 rounded-full text-sm font-semibold transition ${
                                                confidence === String(value)
                                                    ? 'bg-violet text-white'
                                                    : 'bg-cream-2 text-muted'
                                            }`}
                                        >
                                            {value}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            {error && <p className="text-sm font-medium text-coral">{error}</p>}

                            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                                <Link href={route('groups.board', { group: group.id })}>
                                    <Button variant="ghost" type="button">
                                        Back
                                    </Button>
                                </Link>
                                <Button type="submit" size="lg" disabled={busy}>
                                    {busy ? 'Closing…' : 'Close the circle'}
                                </Button>
                            </div>
                        </form>
                    </Card>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
