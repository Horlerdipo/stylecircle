import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import Chip from '@/Components/ui/Chip';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import axios from 'axios';
import { useMemo, useState } from 'react';

const categories = ['all', 'top', 'bottom', 'dress', 'outerwear', 'shoes', 'accessory'];

const stepLabels = ['Photo', 'Garments', 'Details'];

function StepDots({ step }) {
    return (
        <div className="flex items-center gap-2">
            {stepLabels.map((label, index) => {
                const number = index + 1;
                const active = step === number;
                const done = step > number;

                return (
                    <div key={label} className="flex items-center gap-2">
                        <span
                            className={`grid h-7 w-7 place-items-center rounded-full text-xs font-bold ${
                                active
                                    ? 'bg-violet text-white'
                                    : done
                                      ? 'bg-lav-2 text-violet-deep'
                                      : 'bg-cream-2 text-muted-2'
                            }`}
                        >
                            {done ? '✓' : number}
                        </span>
                        {active && (
                            <span className="text-xs font-semibold uppercase tracking-wide text-violet">
                                {label}
                            </span>
                        )}
                    </div>
                );
            })}
        </div>
    );
}

export default function Create({ garments, hasPhoto }) {
    const [step, setStep] = useState(hasPhoto ? 2 : 1);
    const [photoReady, setPhotoReady] = useState(hasPhoto);
    const [photo, setPhoto] = useState({ file: null, adult: false, consent: false });
    const [category, setCategory] = useState('all');
    const [form, setForm] = useState({
        title: '',
        description: '',
        garment_ids: [],
        confidence_before: '',
    });
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    const filtered = useMemo(
        () =>
            category === 'all'
                ? garments
                : garments.filter((garment) => garment.category === category),
        [garments, category],
    );

    const selected = useMemo(
        () => garments.filter((garment) => form.garment_ids.includes(garment.id)),
        [garments, form.garment_ids],
    );

    const toggleGarment = (id) => {
        setForm((current) => {
            if (current.garment_ids.includes(id)) {
                return {
                    ...current,
                    garment_ids: current.garment_ids.filter((value) => value !== id),
                };
            }

            if (current.garment_ids.length >= 6) {
                return current;
            }

            return { ...current, garment_ids: [...current.garment_ids, id] };
        });
    };

    const uploadPhoto = async (event) => {
        event.preventDefault();
        setError(null);

        if (!photo.file) {
            setError('Choose a photo first.');
            return;
        }

        const data = new FormData();
        data.append('photo', photo.file);
        data.append('adult_confirmed', photo.adult ? '1' : '0');
        data.append('consent', photo.consent ? '1' : '0');

        try {
            setBusy(true);
            await axios.post('/api/v1/me/photos', data);
            setPhotoReady(true);
            setStep(2);
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'That photo could not be uploaded.');
        } finally {
            setBusy(false);
        }
    };

    const submit = async (event) => {
        event.preventDefault();
        setError(null);

        try {
            setBusy(true);
            const { data } = await axios.post('/api/v1/groups', {
                title: form.title,
                description: form.description || null,
                garment_ids: form.garment_ids,
                confidence_before: form.confidence_before ? Number(form.confidence_before) : null,
            });

            router.visit(route('groups.board', { group: data.data.id }));
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'The circle could not be created.');
        } finally {
            setBusy(false);
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.2em] text-muted-2">
                            New circle
                        </p>
                        <h1 className="font-display text-3xl leading-tight text-ink">
                            Set the scene
                        </h1>
                    </div>
                    <StepDots step={step} />
                </div>
            }
        >
            <Head title="New style circle" />

            <div className="mx-auto max-w-3xl space-y-4 pb-24 sm:pb-6">
                {step === 1 && (
                    <Card className="p-5 sm:p-6">
                        <Chip variant="violet">Step 1 · your photo</Chip>
                        <h2 className="mt-2 font-display text-2xl text-ink">
                            One photo, your fitting room
                        </h2>
                        <p className="mt-1 text-sm text-muted">
                            Full length, one adult, facing the camera. It stays private to you —
                            friends never see your photo.
                        </p>

                        <form onSubmit={uploadPhoto} className="mt-5 space-y-4">
                            <label className="flex cursor-pointer flex-col items-center justify-center rounded-card border border-dashed border-lav-3 bg-lav-1/50 px-4 py-8 text-center">
                                <span className="text-2xl">📷</span>
                                <span className="mt-2 text-sm font-semibold text-violet-deep">
                                    {photo.file ? photo.file.name : 'Tap to choose a photo'}
                                </span>
                                <span className="mt-1 text-xs text-muted">JPEG or PNG · up to 4 MB</span>
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png"
                                    className="sr-only"
                                    onChange={(event) =>
                                        setPhoto({ ...photo, file: event.target.files?.[0] ?? null })
                                    }
                                />
                            </label>

                            <label className="flex items-start gap-3 rounded-panel bg-cream-2 p-3 text-sm text-ink">
                                <input
                                    type="checkbox"
                                    className="mt-0.5 rounded border-line text-violet focus:ring-violet"
                                    checked={photo.adult}
                                    onChange={(event) => setPhoto({ ...photo, adult: event.target.checked })}
                                />
                                I confirm I am an adult.
                            </label>

                            <label className="flex items-start gap-3 rounded-panel bg-cream-2 p-3 text-sm text-ink">
                                <input
                                    type="checkbox"
                                    className="mt-0.5 rounded border-line text-violet focus:ring-violet"
                                    checked={photo.consent}
                                    onChange={(event) => setPhoto({ ...photo, consent: event.target.checked })}
                                />
                                I consent to an AI-generated try-on of this photo.
                            </label>

                            {error && <p className="text-sm font-medium text-coral">{error}</p>}

                            <Button
                                type="submit"
                                size="lg"
                                className="w-full"
                                disabled={busy || !photo.adult || !photo.consent}
                            >
                                {busy ? 'Uploading…' : 'Continue to garments →'}
                            </Button>
                        </form>
                    </Card>
                )}

                {step === 2 && (
                    <>
                        <Card className="p-5 sm:p-6">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <Chip variant="violet">Step 2 · pick pieces</Chip>
                                    <h2 className="mt-2 font-display text-2xl text-ink">
                                        What are we styling?
                                    </h2>
                                </div>
                                <span className="text-sm text-muted">
                                    {form.garment_ids.length}/6 selected
                                </span>
                            </div>

                            <div className="mt-4 flex gap-2 overflow-x-auto pb-1">
                                {categories.map((item) => (
                                    <button
                                        key={item}
                                        type="button"
                                        onClick={() => setCategory(item)}
                                        className={`shrink-0 rounded-pill px-3 py-1.5 text-xs font-semibold capitalize transition ${
                                            category === item
                                                ? 'bg-violet text-white'
                                                : 'bg-cream-2 text-muted hover:text-ink'
                                        }`}
                                    >
                                        {item}
                                    </button>
                                ))}
                            </div>
                        </Card>

                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                            {filtered.map((garment) => {
                                const isSelected = form.garment_ids.includes(garment.id);

                                return (
                                    <button
                                        type="button"
                                        key={garment.id}
                                        onClick={() => toggleGarment(garment.id)}
                                        className={`group overflow-hidden rounded-panel border bg-paper text-left shadow-card transition ${
                                            isSelected
                                                ? 'border-violet ring-2 ring-violet/30'
                                                : 'border-line/70'
                                        }`}
                                    >
                                        <div className="relative aspect-[3/4] overflow-hidden bg-lav-1">
                                            <img
                                                src={garment.image_url}
                                                alt={garment.title}
                                                className="h-full w-full object-cover"
                                            />
                                            {isSelected && (
                                                <span className="absolute right-2 top-2 grid h-6 w-6 place-items-center rounded-full bg-violet text-xs font-bold text-white">
                                                    ✓
                                                </span>
                                            )}
                                        </div>
                                        <div className="p-2">
                                            <p className="truncate text-sm font-semibold text-ink">
                                                {garment.title}
                                            </p>
                                            <p className="text-[11px] capitalize text-muted">
                                                {garment.category}
                                            </p>
                                        </div>
                                    </button>
                                );
                            })}
                        </div>

                        {filtered.length === 0 && (
                            <Card className="p-6 text-center text-sm text-muted">
                                Nothing in this category yet. Seed the catalog with{' '}
                                <code className="rounded bg-cream-2 px-1">php artisan db:seed</code>.
                            </Card>
                        )}

                        <div className="sticky bottom-20 z-20 sm:bottom-4">
                            <Card className="flex items-center justify-between gap-3 p-3">
                                <div className="min-w-0">
                                    <p className="text-xs font-semibold uppercase tracking-wide text-muted">
                                        {selected.length} selected
                                    </p>
                                    <p className="truncate text-sm text-ink">
                                        {selected.map((garment) => garment.title).join(' · ') ||
                                            'Pick at least one piece'}
                                    </p>
                                </div>
                                <Button
                                    onClick={() => setStep(3)}
                                    disabled={form.garment_ids.length === 0}
                                >
                                    Next →
                                </Button>
                            </Card>
                        </div>
                    </>
                )}

                {step === 3 && (
                    <Card className="p-5 sm:p-6">
                        <Chip variant="violet">Step 3 · the invitation</Chip>
                        <h2 className="mt-2 font-display text-2xl text-ink">
                            Name the circle
                        </h2>

                        <div className="mt-4 space-y-4">
                            <label className="block">
                                <span className="text-sm font-medium text-ink">Title</span>
                                <input
                                    className="mt-1 w-full rounded-panel border-line bg-paper text-ink focus:border-violet focus:ring-violet"
                                    placeholder="Date night in Lagos"
                                    value={form.title}
                                    onChange={(event) => setForm({ ...form, title: event.target.value })}
                                    maxLength={120}
                                    required
                                />
                            </label>

                            <label className="block">
                                <span className="text-sm font-medium text-ink">Note for the circle</span>
                                <textarea
                                    className="mt-1 w-full rounded-panel border-line bg-paper text-ink focus:border-violet focus:ring-violet"
                                    placeholder="Which one says 'me'?"
                                    value={form.description}
                                    onChange={(event) =>
                                        setForm({ ...form, description: event.target.value })
                                    }
                                    maxLength={500}
                                    rows={2}
                                />
                            </label>

                            <div>
                                <p className="text-sm font-medium text-ink">
                                    How confident do you feel right now?
                                </p>
                                <div className="mt-2 flex gap-2">
                                    {[1, 2, 3, 4, 5].map((value) => (
                                        <button
                                            key={value}
                                            type="button"
                                            onClick={() =>
                                                setForm({ ...form, confidence_before: String(value) })
                                            }
                                            className={`h-10 w-10 rounded-full text-sm font-semibold transition ${
                                                form.confidence_before === String(value)
                                                    ? 'bg-violet text-white'
                                                    : 'bg-cream-2 text-muted'
                                            }`}
                                        >
                                            {value}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="rounded-panel bg-lav-1 p-3">
                                <p className="text-xs font-semibold uppercase tracking-wide text-violet-deep">
                                    The look
                                </p>
                                <div className="mt-2 flex gap-2 overflow-x-auto">
                                    {selected.map((garment) => (
                                        <img
                                            key={garment.id}
                                            src={garment.image_url}
                                            alt={garment.title}
                                            className="h-16 w-12 rounded-lg object-cover"
                                        />
                                    ))}
                                </div>
                            </div>

                            {error && <p className="text-sm font-medium text-coral">{error}</p>}

                            <div className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                                <Button variant="ghost" onClick={() => setStep(2)}>
                                    ← Back to pieces
                                </Button>
                                <Button type="submit" size="lg" onClick={submit} disabled={busy}>
                                    {busy ? 'Creating…' : 'Start the circle 🎉'}
                                </Button>
                            </div>
                        </div>
                    </Card>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
