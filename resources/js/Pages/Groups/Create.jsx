import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';
import axios from 'axios';
import { useState } from 'react';

export default function Create({ garments, hasPhoto }) {
    const [photoReady, setPhotoReady] = useState(hasPhoto);
    const [photo, setPhoto] = useState({ file: null, adult: false, consent: false });
    const [form, setForm] = useState({
        title: '',
        description: '',
        garment_ids: [],
        confidence_before: '',
    });
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    const toggleGarment = (id) => {
        setForm((current) => {
            if (current.garment_ids.includes(id)) {
                return { ...current, garment_ids: current.garment_ids.filter((x) => x !== id) };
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
        } catch (exception) {
            setError(exception.response?.data?.error?.message ?? 'The photo could not be uploaded.');
        } finally {
            setBusy(false);
        }
    };

    const submit = async (event) => {
        event.preventDefault();
        setError(null);

        if (form.garment_ids.length === 0) {
            setError('Pick at least one garment.');

            return;
        }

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
            header={<h2 className="text-xl font-semibold leading-tight text-gray-800">New Style Group</h2>}
        >
            <Head title="New Style Group" />

            <div className="mx-auto max-w-5xl space-y-6 py-8 sm:px-6 lg:px-8">
                {!photoReady && (
                    <form onSubmit={uploadPhoto} className="rounded-lg bg-white p-6 shadow-sm">
                        <h3 className="text-lg font-medium text-gray-900">First, your try-on photo</h3>
                        <p className="mt-1 text-sm text-gray-600">
                            One adult, full length, facing the camera. It stays private to you.
                        </p>

                        <input
                            type="file"
                            accept="image/jpeg,image/png"
                            className="mt-4 block w-full text-sm"
                            onChange={(event) => setPhoto({ ...photo, file: event.target.files?.[0] ?? null })}
                        />

                        <label className="mt-4 flex items-start gap-2 text-sm text-gray-700">
                            <input
                                type="checkbox"
                                checked={photo.adult}
                                onChange={(event) => setPhoto({ ...photo, adult: event.target.checked })}
                            />
                            I confirm I am an adult.
                        </label>

                        <label className="mt-2 flex items-start gap-2 text-sm text-gray-700">
                            <input
                                type="checkbox"
                                checked={photo.consent}
                                onChange={(event) => setPhoto({ ...photo, consent: event.target.checked })}
                            />
                            I consent to an AI-generated try-on of this photo.
                        </label>

                        <button
                            type="submit"
                            disabled={busy || !photo.adult || !photo.consent}
                            className="mt-4 rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                        >
                            {busy ? 'Uploading…' : 'Save photo'}
                        </button>
                    </form>
                )}

                <form onSubmit={submit} className="rounded-lg bg-white p-6 shadow-sm">
                    <h3 className="text-lg font-medium text-gray-900">Name your circle</h3>

                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <label className="block text-sm">
                            <span className="text-gray-700">Title</span>
                            <input
                                className="mt-1 w-full rounded-md border-gray-300"
                                value={form.title}
                                onChange={(event) => setForm({ ...form, title: event.target.value })}
                                maxLength={120}
                                required
                            />
                        </label>

                        <label className="block text-sm">
                            <span className="text-gray-700">Confidence before (1–5, optional)</span>
                            <select
                                className="mt-1 w-full rounded-md border-gray-300"
                                value={form.confidence_before}
                                onChange={(event) => setForm({ ...form, confidence_before: event.target.value })}
                            >
                                <option value="">Skip</option>
                                {[1, 2, 3, 4, 5].map((value) => (
                                    <option key={value} value={value}>{value}</option>
                                ))}
                            </select>
                        </label>
                    </div>

                    <label className="mt-4 block text-sm">
                        <span className="text-gray-700">Note (optional)</span>
                        <textarea
                            className="mt-1 w-full rounded-md border-gray-300"
                            value={form.description}
                            onChange={(event) => setForm({ ...form, description: event.target.value })}
                            maxLength={500}
                            rows={2}
                        />
                    </label>

                    <h3 className="mt-6 text-lg font-medium text-gray-900">Pick garments (up to 6)</h3>

                    <div className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {garments.map((garment) => {
                            const selected = form.garment_ids.includes(garment.id);

                            return (
                                <button
                                    type="button"
                                    key={garment.id}
                                    onClick={() => toggleGarment(garment.id)}
                                    className={`rounded-lg border p-2 text-left transition ${
                                        selected ? 'border-gray-900 ring-2 ring-gray-900' : 'border-gray-200'
                                    }`}
                                >
                                    <img
                                        src={garment.image_url}
                                        alt={garment.title}
                                        className="mb-2 h-32 w-full rounded object-cover"
                                    />
                                    <div className="text-sm font-medium text-gray-900">{garment.title}</div>
                                    <div className="text-xs capitalize text-gray-500">{garment.category}</div>
                                </button>
                            );
                        })}
                    </div>

                    {garments.length === 0 && (
                        <p className="mt-3 text-sm text-gray-500">
                            No garments yet. Seed the catalog with <code>php artisan db:seed</code>.
                        </p>
                    )}

                    {error && <p className="mt-4 text-sm text-red-600">{error}</p>}

                    <button
                        type="submit"
                        disabled={busy || !photoReady}
                        className="mt-6 rounded-md bg-gray-900 px-5 py-2 text-sm font-semibold text-white disabled:opacity-50"
                    >
                        {busy ? 'Creating…' : 'Create Style Group'}
                    </button>

                    {!photoReady && (
                        <p className="mt-2 text-xs text-gray-500">Save a try-on photo first.</p>
                    )}
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
