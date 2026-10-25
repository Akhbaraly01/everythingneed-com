import { api, errorMessage } from '@/lib/api';
import { Loader2, Plus, Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';

export interface DirectoryProvider {
    user_id: string;
    display_name: string;
    bio?: string | null;
    category_ids?: string[] | null;
    service_areas?: { state?: string | null; lga?: string | null; city?: string | null }[] | null;
    is_available?: boolean;
    status?: string;
}

interface ProviderPickerProps {
    selected: string[];
    onChange: (ids: string[]) => void;
    categoryId?: string;
    disabled?: boolean;
}

const MAX_INVITES = 50;

function providerName(provider: DirectoryProvider | undefined, id: string): string {
    return provider?.display_name ?? `Provider ${id.slice(0, 8)}`;
}

/**
 * Searchable directory picker for invitation-only requests. Results come
 * from the approved/available directory; already-selected providers are
 * resolved by id so paused accounts stay visible to the owner who chose
 * them (the server refuses suspended accounts).
 */
export function ProviderPicker({ selected, onChange, categoryId, disabled = false }: ProviderPickerProps) {
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<DirectoryProvider[]>([]);
    const [known, setKnown] = useState<Record<string, DirectoryProvider>>({});
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const selectedKey = selected.join(',');

    useEffect(() => {
        const missing = selected.filter((id) => !known[id]);
        if (missing.length === 0) return;
        let live = true;
        api.get<{ data: DirectoryProvider[] }>(`/api/need-providers?ids=${missing.map(encodeURIComponent).join(',')}`)
            .then((res) => {
                if (!live) return;
                setKnown((prev) => {
                    const next = { ...prev };
                    for (const provider of res.data ?? []) next[provider.user_id] = provider;
                    return next;
                });
            })
            .catch(() => {
                // Name resolution is best-effort; ids stay removable.
            });
        return () => {
            live = false;
        };
        // Known updates must not re-trigger this effect (unresolvable ids
        // would otherwise loop forever).
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [selectedKey]);

    useEffect(() => {
        let live = true;
        const timer = setTimeout(() => {
            setLoading(true);
            setError(null);
            const params: Record<string, string | number> = { per_page: 8 };
            if (query.trim()) params.q = query.trim();
            if (categoryId) params.category_id = categoryId;
            api.get<{ data: DirectoryProvider[] }>('/api/need-providers', { params })
                .then((res) => {
                    if (!live) return;
                    const rows = res.data ?? [];
                    setResults(rows);
                    setKnown((prev) => {
                        const next = { ...prev };
                        for (const provider of rows) next[provider.user_id] = provider;
                        return next;
                    });
                })
                .catch((e) => {
                    if (live) setError(errorMessage(e, 'Could not load providers'));
                })
                .finally(() => {
                    if (live) setLoading(false);
                });
        }, 250);
        return () => {
            live = false;
            clearTimeout(timer);
        };
    }, [query, categoryId]);

    const add = (provider: DirectoryProvider) => {
        if (disabled || selected.length >= MAX_INVITES || selected.includes(provider.user_id)) return;
        setKnown((prev) => ({ ...prev, [provider.user_id]: provider }));
        onChange([...selected, provider.user_id]);
    };

    const remove = (userId: string) => {
        if (disabled) return;
        onChange(selected.filter((id) => id !== userId));
    };

    return (
        <div className="mt-3 space-y-3">
            {selected.length > 0 && (
                <ul className="flex flex-wrap gap-2" aria-label="Invited providers">
                    {selected.map((id) => {
                        const provider = known[id];
                        return (
                            <li
                                key={id}
                                className="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-1 text-xs text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-200"
                            >
                                <span>{providerName(provider, id)}</span>
                                {provider?.is_available === false && (
                                    <span className="rounded bg-amber-100 px-1 text-[10px] font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">
                                        paused
                                    </span>
                                )}
                                <button
                                    type="button"
                                    onClick={() => remove(id)}
                                    disabled={disabled}
                                    className="rounded-full p-0.5 hover:bg-indigo-100 disabled:opacity-50 dark:hover:bg-indigo-900/50"
                                    aria-label={`Remove ${providerName(provider, id)}`}
                                >
                                    <X className="h-3 w-3" />
                                </button>
                            </li>
                        );
                    })}
                </ul>
            )}

            <div className="relative">
                <Search className="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-gray-400" />
                <input
                    type="search"
                    value={query}
                    onChange={(e) => setQuery(e.target.value)}
                    disabled={disabled}
                    placeholder="Search providers by name…"
                    aria-label="Search providers"
                    className="block w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:outline-none disabled:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:disabled:bg-gray-800"
                />
            </div>

            {error && <p role="alert" className="text-xs text-red-600">{error}</p>}

            <div className="max-h-56 overflow-y-auto rounded-lg border border-gray-200 dark:border-gray-700">
                {loading && results.length === 0 && (
                    <p className="flex items-center gap-2 p-3 text-xs text-gray-500">
                        <Loader2 className="h-3.5 w-3.5 animate-spin" /> Loading providers…
                    </p>
                )}
                {!loading && results.length === 0 && !error && (
                    <p className="p-3 text-xs text-gray-500">No matching providers yet.</p>
                )}
                {results.length > 0 && (
                    <ul className="divide-y divide-gray-100 dark:divide-gray-700">
                        {results.map((provider) => {
                            const already = selected.includes(provider.user_id);
                            return (
                                <li key={provider.user_id} className="flex items-center justify-between gap-3 p-2.5">
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium text-gray-900 dark:text-white">
                                            {provider.display_name}
                                        </p>
                                        {provider.bio && (
                                            <p className="truncate text-xs text-gray-500">{provider.bio}</p>
                                        )}
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => add(provider)}
                                        disabled={disabled || already || selected.length >= MAX_INVITES}
                                        className="inline-flex shrink-0 items-center gap-1 rounded border border-indigo-200 px-2 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-indigo-800 dark:text-indigo-300 dark:hover:bg-indigo-900/30"
                                    >
                                        <Plus className="h-3 w-3" />
                                        {already ? 'Invited' : 'Invite'}
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </div>
            <p className="text-xs text-gray-500">
                {selected.length} of {MAX_INVITES} providers selected. Only invited providers can see and bid on this request.
            </p>
        </div>
    );
}
