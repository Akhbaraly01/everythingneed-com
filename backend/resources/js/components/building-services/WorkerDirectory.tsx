import { useEffect, useMemo, useState, type ReactNode } from 'react';
import { Head, Link } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { Briefcase, Search, Star, Wrench, HardHat } from 'lucide-react';
import Image from '@/components/shared/Image';
import { Button } from '@/components/shared/Button';

/**
 * Public worker projection served by GET /api/building-services/workers
 * (Modules/BuildingServices/Http/Resources/ServiceWorkerResource.php).
 * `phone` and `user_id` are deliberately absent from the API.
 */
export interface DirectoryWorker {
    id: string;
    full_name: string;
    worker_type: string;
    bio?: string | null;
    avatar_url?: string | null;
    hourly_rate?: number | string | null;
    experience_years?: number | null;
    completed_jobs?: number | null;
    is_available?: boolean;
    is_verified?: boolean;
    rating?: number | string | null;
}

interface WorkerDirectoryProps {
    title: string;
    subtitle: string;
    heading: string;
    icon: ReactNode;
    /**
     * Worker types this vertical lists (client-side filter on top of the
     * API result). Empty or omitted lists every trade.
     */
    types?: string[];
    /** Renders the trade dropdown (server-side `type=` query). */
    tradeFilter?: boolean;
    /** Trade list for the dropdown; defaults to every dispatchable trade. */
    tradeOptions?: string[];
    /** Empty-state hint shown when no providers match. */
    emptyHint?: string;
}

/**
 * Shared provider directory for the building-services verticals. Every
 * listing comes live from the public workers API; nothing is invented here.
 * Booking reuses the existing /building-services/book page (auth-guarded).
 */
export default function WorkerDirectory({
    title,
    subtitle,
    heading,
    icon,
    types = [],
    tradeFilter = false,
    tradeOptions = [
        'plumber', 'electrician', 'carpenter', 'mason', 'painter', 'welder',
        'general', 'construction', 'architect', 'contractor', 'roofer',
        'tiler', 'hvac', 'landscaper', 'inspector',
    ],
    emptyHint = 'No providers match this search yet.',
}: WorkerDirectoryProps) {
    const [workers, setWorkers] = useState<DirectoryWorker[]>([]);
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState(false);
    const [search, setSearch] = useState('');
    const [trade, setTrade] = useState('all');

    useEffect(() => {
        let active = true;
        setLoading(true);
        setFailed(false);

        api
            .get<{ data: DirectoryWorker[] }>('/api/building-services/workers', {
                params: tradeFilter && trade !== 'all' ? { type: trade } : undefined,
            })
            .then((res) => {
                if (active) setWorkers(res.data ?? []);
            })
            .catch((err) => {
                if (active) {
                    setFailed(true);
                    toast.error(errorMessage(err, 'Could not load providers'));
                }
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
        };
    }, [trade, tradeFilter]);

    const filtered = useMemo(() => {
        const needle = search.trim().toLowerCase();
        return workers.filter((w) => {
            if (types.length > 0 && !types.includes(w.worker_type)) return false;
            if (!needle) return true;
            return `${w.full_name} ${w.worker_type} ${w.bio ?? ''}`.toLowerCase().includes(needle);
        });
    }, [workers, types, search]);

    return (
        <div className="mx-auto max-w-6xl px-4 py-8">
            <Head title={title} />
            <div className="mb-8 flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-3">
                    <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-100">{icon}</span>
                    <div>
                        <h1 className="text-xl font-bold text-gray-900 dark:text-white">{title}</h1>
                        <p className="text-sm text-gray-500">{subtitle}</p>
                    </div>
                </div>
                <div className="flex flex-wrap items-center gap-4 text-sm font-medium">
                    <Link href="/building-services/worker/jobs" className="text-orange-600 hover:underline">
                        Provider? View your jobs
                    </Link>
                    <Link href="/building-services/worker/register" className="text-gray-600 hover:underline dark:text-gray-300">
                        Join as a provider
                    </Link>
                </div>
            </div>

            <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 className="font-bold text-gray-900 dark:text-white">{heading} ({filtered.length})</h2>
                <div className="flex flex-wrap items-center gap-2">
                    <div className="relative">
                        <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search providers"
                            data-testid="worker-directory-search"
                            className="w-56 rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm dark:border-gray-600 dark:bg-gray-800"
                        />
                    </div>
                    {tradeFilter && (
                        <select
                            value={trade}
                            onChange={(e) => setTrade(e.target.value)}
                            data-testid="worker-directory-trade"
                            className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm capitalize dark:border-gray-600 dark:bg-gray-800"
                        >
                            <option value="all">All trades</option>
                            {tradeOptions.map((t) => <option key={t} value={t}>{t}</option>)}
                        </select>
                    )}
                </div>
            </div>

            {loading ? (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {[0, 1, 2].map((i) => (
                        <div key={i} className="h-40 animate-pulse rounded-xl bg-gray-100 dark:bg-gray-800" />
                    ))}
                </div>
            ) : failed ? (
                <div className="rounded-xl border border-dashed border-red-300 p-12 text-center dark:border-red-700">
                    <Wrench className="mx-auto mb-3 h-9 w-9 text-red-300" />
                    <p className="text-sm text-gray-500">Providers could not be loaded. Please retry shortly.</p>
                </div>
            ) : filtered.length === 0 ? (
                <div className="rounded-xl border border-dashed border-gray-300 p-12 text-center dark:border-gray-600">
                    <Wrench className="mx-auto mb-3 h-9 w-9 text-gray-300" />
                    <p className="text-sm text-gray-500">{emptyHint}</p>
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3" data-testid="worker-directory-grid">
                    {filtered.map((w) => (
                        <div
                            key={w.id}
                            className="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800"
                            data-testid={`worker-card-${w.id}`}
                        >
                            <div className="mb-2 flex items-start justify-between">
                                <span className="flex h-10 w-10 items-center justify-center overflow-hidden rounded-full bg-orange-100">
                                    <Image
                                        src={w.avatar_url ?? null}
                                        alt={w.full_name}
                                        className="h-10 w-10 rounded-full object-cover"
                                        fallbackNode={<HardHat className="h-5 w-5 text-orange-600" />}
                                    />
                                </span>
                                <div className="flex items-center gap-2">
                                    {w.is_verified && (
                                        <span className="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-medium text-green-700">
                                            Verified
                                        </span>
                                    )}
                                    {Number(w.rating ?? 0) > 0 && (
                                        <span className="flex items-center gap-1 text-sm font-medium text-gray-900 dark:text-white">
                                            <Star className="h-4 w-4 fill-yellow-400 text-yellow-400" /> {Number(w.rating).toFixed(1)}
                                        </span>
                                    )}
                                </div>
                            </div>
                            <h3 className="font-semibold text-gray-900 dark:text-white">{w.full_name}</h3>
                            <p className="text-xs capitalize text-gray-500">{String(w.worker_type).replace('_', ' ')}</p>
                            {w.bio && <p className="mt-1.5 line-clamp-2 text-xs text-gray-500">{w.bio}</p>}
                            <div className="mt-3 flex items-center gap-3 text-[11px] text-gray-400">
                                {w.hourly_rate != null && Number(w.hourly_rate) > 0 && (
                                    <span>{formatPrice(Number(w.hourly_rate))}/hr</span>
                                )}
                                <span>{w.experience_years ?? 0} yrs exp</span>
                                <span>{w.completed_jobs ?? 0} jobs</span>
                            </div>
                            <div className="mt-4 flex gap-2">
                                <Link
                                    href={`/building-services/workers/${w.id}`}
                                    className="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-center text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700"
                                >
                                    Profile
                                </Link>
                                <Link
                                    href={`/building-services/book?worker=${w.id}`}
                                    className="flex-1 rounded-lg bg-orange-600 px-3 py-2 text-center text-sm font-medium text-white hover:bg-orange-500"
                                    data-testid={`book-worker-${w.id}`}
                                >
                                    Request this provider
                                </Link>
                            </div>
                        </div>
                    ))}
                </div>
            )}

            <div className="mt-10 rounded-xl border border-blue-200 bg-blue-50 p-5 dark:border-blue-900 dark:bg-blue-950/30">
                <h2 className="flex items-center gap-2 font-bold text-gray-900 dark:text-white">
                    <Briefcase className="h-5 w-5 text-blue-600" /> Planning a larger project?
                </h2>
                <p className="mt-1 text-sm text-gray-600 dark:text-gray-300">
                    Post a brief through EverythingNeed and receive competing quotes from building providers.
                </p>
                <div className="mt-3 flex flex-wrap gap-3">
                    <Link
                        href="/needs/create?category=building-trades&title=Building%20trades%20project"
                        className="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                    >
                        Post a project
                    </Link>
                    <Button variant="outline" onClick={() => { window.location.href = '/building-services'; }}>
                        Back to building services
                    </Button>
                </div>
            </div>
        </div>
    );
}
