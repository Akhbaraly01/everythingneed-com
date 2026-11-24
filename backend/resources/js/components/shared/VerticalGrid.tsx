import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import { api } from '@/lib/api';
import { Layers } from 'lucide-react';

export interface VerticalChild {
    id: string;
    name: string;
    slug: string;
    description?: string | null;
    icon?: string | null;
    color?: string | null;
    requests_count: number;
    items_count: number;
}

export interface VerticalOverview {
    id: string;
    name: string;
    slug: string;
    description?: string | null;
    children: VerticalChild[];
    requests_count: number;
    items_count: number;
}

interface Props {
    /** Slug of the root needs category, e.g. "building-services". */
    slug: string;
    title?: string;
    subtitle?: string;
    /** Tailwind accent classes applied to the tile borders/icons. */
    accent?: string;
}

/**
 * Renders the verticals underneath a root needs category with the live
 * counts of published listings and open requests in each one.
 *
 * Every number comes from the API; nothing is hard-coded or invented.
 */
export default function VerticalGrid({ slug, title, subtitle, accent = 'text-orange-600' }: Props) {
    const [overview, setOverview] = useState<VerticalOverview | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let active = true;

        api
            .get<{ data: VerticalOverview }>(`/api/need-categories/${slug}/overview`)
            .then((res) => {
                if (active) setOverview(res.data);
            })
            .catch(() => {
                if (active) setFailed(true);
            });

        return () => {
            active = false;
        };
    }, [slug]);

    if (failed) return null;

    if (!overview) {
        return (
            <div className="mb-10 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {[0, 1, 2].map((i) => (
                    <div key={i} className="h-24 animate-pulse rounded-xl bg-gray-100 dark:bg-gray-800" />
                ))}
            </div>
        );
    }

    const children = overview.children ?? [];

    if (children.length === 0) return null;

    return (
        <section className="mb-10" data-testid={`vertical-grid-${slug}`}>
            <div className="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 className="flex items-center gap-2 font-bold text-gray-900 dark:text-white">
                        <Layers className={`h-5 w-5 ${accent}`} />
                        {title ?? `${overview.name} verticals`}
                    </h2>
                    {subtitle && <p className="mt-1 text-sm text-gray-500">{subtitle}</p>}
                </div>
                <p className="text-xs text-gray-500">
                    {overview.items_count} listings · {overview.requests_count} open requests
                </p>
            </div>

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {children.map((child) => (
                    <Link
                        key={child.id}
                        href={`/needs/${child.slug}`}
                        data-testid={`vertical-${child.slug}`}
                        className="group flex flex-col rounded-xl border border-gray-200 bg-white p-5 transition hover:border-orange-300 hover:shadow-sm dark:border-gray-700 dark:bg-gray-800"
                    >
                        <h3 className="font-semibold text-gray-900 group-hover:text-orange-600 dark:text-white">
                            {child.name}
                        </h3>
                        {child.description && (
                            <p className="mt-1 line-clamp-2 text-xs text-gray-500">{child.description}</p>
                        )}
                        <div className="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-gray-500">
                            <span className="font-medium text-gray-700 dark:text-gray-200">
                                {child.items_count} {child.items_count === 1 ? 'listing' : 'listings'}
                            </span>
                            <span>·</span>
                            <span>
                                {child.requests_count} {child.requests_count === 1 ? 'request' : 'requests'}
                            </span>
                        </div>
                        <span className="mt-3 text-xs font-medium text-orange-600">Browse →</span>
                    </Link>
                ))}
            </div>
        </section>
    );
}
