import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function Dashboard({ groups = [], hasPhoto = false }) {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Your circles
                </h2>
            }
        >
            <Head title="Dashboard" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    <section className="overflow-hidden rounded-lg bg-white shadow-sm">
                        <div className="flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 className="text-lg font-semibold text-gray-900">
                                    Validate your fit before you buy
                                </h3>
                                <p className="mt-1 max-w-xl text-sm text-gray-600">
                                    Try on garments, share the look with friends, and let their votes
                                    decide what makes the cut.
                                </p>
                                {!hasPhoto && (
                                    <p className="mt-2 text-sm text-amber-700">
                                        Add a try-on photo when you create your first circle.
                                    </p>
                                )}
                            </div>

                            <Link
                                href={route('groups.create')}
                                className="inline-flex shrink-0 items-center rounded-md bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white"
                            >
                                Create a Style Group
                            </Link>
                        </div>
                    </section>

                    {groups.length === 0 ? (
                        <section className="rounded-lg border border-dashed border-gray-300 bg-white p-10 text-center">
                            <h3 className="text-base font-semibold text-gray-900">No circles yet</h3>
                            <p className="mt-1 text-sm text-gray-600">
                                Start one with a garment you're considering and invite a friend.
                            </p>
                            <Link
                                href={route('groups.create')}
                                className="mt-4 inline-flex rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white"
                            >
                                Start your first circle
                            </Link>
                        </section>
                    ) : (
                        <section>
                            <h3 className="text-sm font-semibold uppercase tracking-wide text-gray-500">
                                Recent
                            </h3>

                            <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {groups.map((group) => (
                                    <Link
                                        key={group.id}
                                        href={route('groups.board', { group: group.id })}
                                        className="group overflow-hidden rounded-lg bg-white shadow-sm transition hover:shadow-md"
                                    >
                                        {group.image_url ? (
                                            <img
                                                src={group.image_url}
                                                alt={`${group.title} look`}
                                                className="h-48 w-full object-cover"
                                            />
                                        ) : (
                                            <div className="flex h-48 items-center justify-center bg-gradient-to-b from-gray-100 to-gray-200 text-sm text-gray-500">
                                                {group.look_status === 'failed'
                                                    ? 'Render failed'
                                                    : 'Rendering…'}
                                            </div>
                                        )}

                                        <div className="p-4">
                                            <h4 className="text-base font-semibold text-gray-900">
                                                {group.title}
                                            </h4>
                                            <p className="mt-1 text-sm text-gray-500">
                                                {group.member_count}{' '}
                                                {group.member_count === 1 ? 'member' : 'members'}
                                            </p>
                                        </div>
                                    </Link>
                                ))}
                            </div>
                        </section>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
