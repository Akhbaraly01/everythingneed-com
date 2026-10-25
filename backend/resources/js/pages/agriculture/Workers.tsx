import AppLayout from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { api } from '@/lib/api';
import { useEffect, useState } from 'react';
import { Users, Star, Briefcase, MapPin, BadgeCheck } from 'lucide-react';

interface FarmWorker {
    id: string;
    headline: string;
    category: string;
    city: string | null;
    hourly_rate: number | string | null;
    rating_avg: number | string | null;
    completed_jobs: number;
    availability: 'available' | 'busy' | 'unavailable';
    is_verified: boolean;
    user: { id: string; name: string };
}

const availabilityStyles: Record<string, string> = {
    available: 'bg-green-100 text-green-800',
    busy: 'bg-yellow-100 text-yellow-800',
    unavailable: 'bg-red-100 text-red-800',
};

export default function AgricultureWorkers() {
    const [workers, setWorkers] = useState<FarmWorker[]>([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        // Farm workers live in the job-seekers directory (WorkerProfile with
        // an Agriculture category) — the same source the admin agriculture
        // console moderates. The building-services worker pool has no
        // agriculture type and returned an empty list forever.
        api.get<{ data: FarmWorker[] }>('/api/job-seekers', { params: { category: 'Agriculture', sort: 'rating' } })
            .then((res) => setWorkers(res.data))
            .catch(() => setWorkers([]))
            .finally(() => setLoading(false));
    }, []);

    return (
        <AppLayout title="Agriculture Workers">
            <Head title="Agriculture Workers" />
            <div className="space-y-6">
                <h1 className="flex items-center gap-2 text-2xl font-bold text-gray-900 dark:text-white">
                    <Users className="h-6 w-6 text-green-600" /> Agriculture Workers
                </h1>
                {loading ? (
                    <p className="text-gray-500">Loading...</p>
                ) : workers.length === 0 ? (
                    <div className="rounded-lg bg-white p-12 text-center shadow dark:bg-gray-800">
                        <Users className="mx-auto h-12 w-12 text-gray-400" />
                        <p className="mt-4 text-gray-500">No agriculture workers available</p>
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {workers.map((w) => (
                            <div key={w.id} className="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                                <div className="flex items-start justify-between gap-2">
                                    <p className="font-semibold dark:text-white">{w.user?.name ?? 'Farm worker'}</p>
                                    {w.is_verified && (
                                        <span className="flex items-center gap-1 text-xs text-green-600">
                                            <BadgeCheck className="h-3.5 w-3.5" /> Verified
                                        </span>
                                    )}
                                </div>
                                <p className="text-sm text-gray-500">{w.headline}</p>
                                <div className="mt-2 flex flex-wrap gap-3 text-sm">
                                    <span className="flex items-center gap-1 text-yellow-500">
                                        <Star className="h-3 w-3" />
                                        {Number(w.rating_avg ?? 0) > 0 ? Number(w.rating_avg).toFixed(1) : 'New'}
                                    </span>
                                    <span className="flex items-center gap-1 text-gray-500">
                                        <Briefcase className="h-3 w-3" />
                                        {w.completed_jobs} jobs
                                    </span>
                                    {w.city && (
                                        <span className="flex items-center gap-1 text-gray-500">
                                            <MapPin className="h-3 w-3" />
                                            {w.city}
                                        </span>
                                    )}
                                    {Number(w.hourly_rate ?? 0) > 0 && (
                                        <span className="text-gray-700 dark:text-gray-300">${Number(w.hourly_rate)}/hr</span>
                                    )}
                                </div>
                                <span className={`mt-2 inline-block rounded-full px-2 py-1 text-xs ${availabilityStyles[w.availability] ?? 'bg-gray-100 text-gray-800'}`}>
                                    {w.availability === 'unavailable' ? 'Busy' : w.availability}
                                </span>
                                <Link
                                    href={`/job-seekers/${w.id}`}
                                    className="mt-3 block rounded-lg bg-green-600 px-3 py-1.5 text-center text-sm font-medium text-white hover:bg-green-500"
                                >
                                    View & Hire
                                </Link>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
