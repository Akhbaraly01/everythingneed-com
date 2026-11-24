import AppLayout from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { api } from '@/lib/api';
import { formatDate } from '@/lib/utils';
import { useEffect, useState } from 'react';
import {User, Star, Clock, Briefcase, BadgeCheck} from 'lucide-react';
import Image from '@/components/shared/Image';

interface Worker {
    id: string;
    full_name: string;
    worker_type: string;
    bio: string;
    avatar_url?: string | null;
    hourly_rate: number;
    experience_years: number;
    completed_jobs: number;
    rating: number;
    is_available: boolean;
}

interface Review {
    id: string;
    rating: number;
    comment?: string | null;
    is_verified_purchase: boolean;
    created_at: string;
}

export default function WorkerProfile({ worker_id }: { worker_id?: string }) {
    const [worker, setWorker] = useState<Worker | null>(null);
    const [reviews, setReviews] = useState<Review[]>([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        if (worker_id) {
            api.get<{ data: Worker }>(`/api/building-services/workers/${worker_id}`)
                .then((res) => setWorker(res.data))
                .catch(() => {})
                .finally(() => setLoading(false));
            api.get<{ data: Review[] }>(`/api/reviews?reviewable_type=worker&reviewable_id=${worker_id}`)
                .then((res) => setReviews(Array.isArray(res.data) ? res.data.filter((r) => r.is_verified_purchase) : []))
                .catch(() => setReviews([]));
        } else {
            setLoading(false);
        }
    }, [worker_id]);

    if (loading) return <AppLayout title="Worker Profile"><p className="p-12 text-center text-gray-500">Loading...</p></AppLayout>;
    if (!worker) return <AppLayout title="Worker Profile"><p className="p-12 text-center text-red-500">Worker not found</p></AppLayout>;

    return (
        <AppLayout title={worker.full_name}>
            <Head title={worker.full_name} />
            <div className="mx-auto max-w-2xl space-y-6">
                <div className="rounded-lg bg-white p-8 shadow dark:bg-gray-800">
                    <div className="flex items-center gap-6">
                        <div className="h-20 w-20 overflow-hidden rounded-full bg-blue-100 flex items-center justify-center">
                            <Image
                                src={worker.avatar_url ?? null}
                                alt={worker.full_name}
                                className="h-20 w-20 rounded-full object-cover"
                                fallbackNode={<User className="h-10 w-10 text-blue-600" />}
                            />
                        </div>
                        <div>
                            <h1 className="text-xl font-bold text-gray-900 dark:text-white">{worker.full_name}</h1>
                            <p className="text-gray-500 capitalize">{worker.worker_type}</p>
                            <div className="mt-2 flex items-center gap-4 text-sm">
                                <span className="flex items-center gap-1 text-yellow-500"><Star className="h-4 w-4" /> {worker.rating || 'New'}</span>
                                <span className="flex items-center gap-1 text-gray-500"><Briefcase className="h-4 w-4" /> {worker.completed_jobs} jobs</span>
                                <span className="flex items-center gap-1 text-gray-500"><Clock className="h-4 w-4" /> {worker.experience_years}yr exp</span>
                            </div>
                        </div>
                    </div>
                    {worker.bio && <p className="mt-6 text-gray-600 dark:text-gray-400">{worker.bio}</p>}
                    <div className="mt-4 flex items-center gap-4">
                        <span className="text-lg font-bold text-green-600">${worker.hourly_rate}/hr</span>
                        <span className={`rounded-full px-2 py-1 text-xs font-medium ${worker.is_available ? 'bg-green-100 text-green-800 dark:bg-green-900/30' : 'bg-red-100 text-red-800 dark:bg-red-900/30'}`}>
                            {worker.is_available ? 'Available' : 'Busy'}
                        </span>
                    </div>
                </div>
                <Link
                    href={`/building-services/book?worker=${worker.id}`}
                    className="block w-full rounded-lg bg-blue-600 px-4 py-3 text-center text-white hover:bg-blue-700"
                >
                    Book This Worker
                </Link>

                <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <h2 className="font-semibold text-gray-900 dark:text-white">Verified reviews</h2>
                    {reviews.length === 0 ? (
                        <p className="mt-2 text-sm text-gray-500">No verified reviews yet.</p>
                    ) : (
                        <div className="mt-3 space-y-4">
                            {reviews.map((review) => (
                                <div key={review.id} className="border-b border-gray-100 pb-4 last:border-0 last:pb-0 dark:border-gray-700">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="flex items-center gap-0.5">
                                            {[1, 2, 3, 4, 5].map((star) => (
                                                <Star
                                                    key={star}
                                                    className={`h-4 w-4 ${star <= review.rating ? 'text-amber-500' : 'text-gray-300'}`}
                                                    fill={star <= review.rating ? 'currentColor' : 'none'}
                                                />
                                            ))}
                                        </span>
                                        <span className="flex items-center gap-1 text-xs text-green-700 dark:text-green-400">
                                            <BadgeCheck className="h-3.5 w-3.5" /> Verified booking
                                        </span>
                                    </div>
                                    {review.comment && <p className="mt-2 text-sm text-gray-700 dark:text-gray-300">{review.comment}</p>}
                                    <p className="mt-1 text-xs text-gray-400">{formatDate(review.created_at)}</p>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
