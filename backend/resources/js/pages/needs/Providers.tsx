import AppLayout from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { ArrowLeft, Bookmark, BookmarkCheck, MapPin, Search, Send } from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import type { NeedCategory } from '@/types';

interface DirectoryProvider {
    user_id: string;
    display_name: string;
    bio?: string | null;
    category_ids: string[];
    service_areas: { state?: string | null; lga?: string | null; city?: string | null }[];
    is_available: boolean;
    status: string;
}

interface SavedRow {
    id: string;
    item_type: string;
    item_id?: string | null;
}

/**
 * Public-facing (authenticated) provider directory built on the same
 * /api/need-providers source as the invite picker. Saving a provider stores
 * a `provider` row in need_saved_items; "Invite" deep-links into request
 * creation with the provider preselected and visibility=invite_only.
 */
export default function NeedsProviders() {
    const [providers, setProviders] = useState<DirectoryProvider[]>([]);
    const [categories, setCategories] = useState<NeedCategory[]>([]);
    const [saved, setSaved] = useState<Record<string, string>>({});
    const [q, setQ] = useState('');
    const [categoryId, setCategoryId] = useState('');
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [busyId, setBusyId] = useState<string | null>(null);

    const categoryName = useMemo(() => {
        const map = new Map(categories.map((c) => [c.id, c.name]));
        return (id: string) => map.get(id) ?? null;
    }, [categories]);

    useEffect(() => {
        api.get<{ data: NeedCategory[] }>('/api/need-categories')
            .then((res) => setCategories(res.data ?? []))
            .catch(() => setCategories([]));
    }, []);

    const loadSaved = useCallback(() => {
        api.get<{ data: SavedRow[] }>('/api/needs/saved')
            .then((res) => {
                const map: Record<string, string> = {};
                for (const row of res.data ?? []) {
                    if (row.item_type === 'provider' && row.item_id) map[row.item_id] = row.id;
                }
                setSaved(map);
            })
            .catch(() => setSaved({}));
    }, []);

    useEffect(() => {
        loadSaved();
    }, [loadSaved]);

    useEffect(() => {
        const handle = window.setTimeout(() => {
            setLoading(true);
            const params = new URLSearchParams({ per_page: '50' });
            if (q.trim()) params.set('q', q.trim());
            if (categoryId) params.set('category_id', categoryId);
            api.get<{ data: DirectoryProvider[] }>(`/api/need-providers?${params.toString()}`)
                .then((res) => setProviders(res.data ?? []))
                .catch((e) => setError(errorMessage(e, 'Could not load providers')))
                .finally(() => setLoading(false));
        }, 250);

        return () => window.clearTimeout(handle);
    }, [q, categoryId]);

    const toggleSave = async (provider: DirectoryProvider) => {
        setBusyId(provider.user_id);
        setError(null);
        try {
            const existing = saved[provider.user_id];
            if (existing) {
                await api.del(`/api/needs/saved/${existing}`);
                setSaved((prev) => {
                    const next = { ...prev };
                    delete next[provider.user_id];
                    return next;
                });
            } else {
                const res = await api.post<{ data: SavedRow }>('/api/needs/saved', {
                    item_type: 'provider',
                    item_id: provider.user_id,
                });
                setSaved((prev) => ({ ...prev, [provider.user_id]: res.data.id }));
            }
        } catch (e) {
            setError(errorMessage(e, 'Could not update your saved providers'));
        } finally {
            setBusyId(null);
        }
    };

    return (
        <AppLayout title="Service providers">
            <Head title="Service providers" />
            <div className="mx-auto max-w-5xl space-y-6 px-3 py-4">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Service providers</h1>
                <Link href="/needs/my-needs" className="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-700">
                    <ArrowLeft className="h-4 w-4" /> My Needs
                </Link>

                <div>
                    
                    <p className="mt-1 text-sm text-gray-500">
                        Browse approved providers, save the ones you like, or invite them straight to a request.
                    </p>
                </div>

                <div className="flex flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4 sm:flex-row dark:border-gray-700 dark:bg-gray-800">
                    <label className="relative flex-1">
                        <span className="sr-only">Search providers</span>
                        <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder="Search by name or bio"
                            className="h-10 w-full rounded-md border border-gray-300 pl-9 pr-3 text-sm dark:border-gray-600 dark:bg-gray-900"
                        />
                    </label>
                    <label className="sm:w-56">
                        <span className="sr-only">Filter by category</span>
                        <select
                            value={categoryId}
                            onChange={(e) => setCategoryId(e.target.value)}
                            className="h-10 w-full rounded-md border border-gray-300 px-3 text-sm dark:border-gray-600 dark:bg-gray-900"
                        >
                            <option value="">All categories</option>
                            {categories.filter((c) => c.is_active !== false).map((c) => (
                                <option key={c.id} value={c.id}>{c.name}</option>
                            ))}
                        </select>
                    </label>
                </div>

                {error && (
                    <p role="alert" className="rounded-md bg-red-50 p-3 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-300">{error}</p>
                )}

                {loading && <p className="text-sm text-gray-500">Loading providers...</p>}

                {!loading && providers.length === 0 && (
                    <div className="rounded-lg border border-gray-200 bg-white p-10 text-center dark:border-gray-700 dark:bg-gray-800">
                        <h2 className="text-lg font-medium">No providers match yet</h2>
                        <p className="mt-1 text-sm text-gray-500">Try a different search or category.</p>
                    </div>
                )}

                <ul className="grid gap-3 sm:grid-cols-2">
                    {providers.map((provider) => {
                        const isSaved = !!saved[provider.user_id];
                        const areas = provider.service_areas
                            .map((a) => [a.city, a.lga, a.state].filter(Boolean).join(', '))
                            .filter(Boolean)
                            .slice(0, 2);
                        return (
                            <li key={provider.user_id} className="flex flex-col gap-3 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                                <div className="flex items-start justify-between gap-2">
                                    <div className="min-w-0">
                                        <h2 className="truncate font-semibold text-gray-900 dark:text-white">{provider.display_name}</h2>
                                        <p className="text-xs text-gray-500">
                                            {provider.is_available ? 'Available for work' : 'Currently paused'}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => void toggleSave(provider)}
                                        disabled={busyId === provider.user_id}
                                        aria-pressed={isSaved}
                                        aria-label={isSaved ? `Remove ${provider.display_name} from saved providers` : `Save ${provider.display_name}`}
                                        className={`inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border ${
                                            isSaved
                                                ? 'border-indigo-200 bg-indigo-50 text-indigo-600 dark:border-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300'
                                                : 'border-gray-300 text-gray-500 hover:bg-gray-50 dark:border-gray-600'
                                        }`}
                                    >
                                        {isSaved ? <BookmarkCheck className="h-4 w-4" /> : <Bookmark className="h-4 w-4" />}
                                    </button>
                                </div>

                                {provider.bio && (
                                    <p className="line-clamp-3 text-sm text-gray-600 dark:text-gray-300">{provider.bio}</p>
                                )}

                                {provider.category_ids.length > 0 && (
                                    <div className="flex flex-wrap gap-1">
                                        {provider.category_ids.slice(0, 3).map((id) => (
                                            categoryName(id) ? (
                                                <span key={id} className="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                                    {categoryName(id)}
                                                </span>
                                            ) : null
                                        ))}
                                    </div>
                                )}

                                {areas.length > 0 && (
                                    <p className="flex items-center gap-1 text-xs text-gray-500">
                                        <MapPin className="h-3.5 w-3.5" /> {areas.join(' · ')}
                                    </p>
                                )}

                                <div className="mt-auto flex gap-2">
                                    <Link
                                        href={`/needs/create?invite=${provider.user_id}`}
                                        className="inline-flex items-center gap-1 rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                                    >
                                        <Send className="h-3.5 w-3.5" /> Invite to a need
                                    </Link>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={busyId === provider.user_id}
                                        onClick={() => void toggleSave(provider)}
                                    >
                                        {isSaved ? 'Saved' : 'Save'}
                                    </Button>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            </div>
        </AppLayout>
    );
}
