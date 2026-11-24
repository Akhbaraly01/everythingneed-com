import { Head, Link, usePage } from '@inertiajs/react';
import MarketplaceLayout from '@/layouts/MarketplaceLayout';
import SectionRail from '@/components/home/SectionRail';
import NeedCarousel from '@/components/Marketplace/NeedCarousel';
import { Search, ArrowRight, MapPin } from 'lucide-react';
import NeedsTrust from '@/components/needs/NeedsTrust';
import ServiceCategoryGrid from '@/components/shared/ServiceCategoryGrid';
import { SERVICE_ENTRIES, buildServiceCatalog, type ServiceEntry } from '@/data/serviceCatalog';
import { useMemo, useState } from 'react';
import type { HomeSectionItem, NeedCategory } from '@/types';

interface NeedsSections {
    activeRequests?: HomeSectionItem[];
    nearbyServices?: HomeSectionItem[];
    featuredServices?: HomeSectionItem[];
    deals?: HomeSectionItem[];
    workers?: HomeSectionItem[];
    professionals?: HomeSectionItem[];
    transportation?: HomeSectionItem[];
    hotels?: HomeSectionItem[];
    construction?: HomeSectionItem[];
    agriculture?: HomeSectionItem[];
    food?: HomeSectionItem[];
    jobs?: HomeSectionItem[];
    realEstate?: HomeSectionItem[];
    pharmacy?: HomeSectionItem[];
    healthcare?: HomeSectionItem[];
    generalServices?: HomeSectionItem[];
}

interface NeedsIndexProps {
    categories?: NeedCategory[];
    nearbyCity?: string | null;
    sections?: NeedsSections;
}

/**
 * Spec S10 - /needs main page. Every rail is driven by real rows from the
 * server payload; empty rails hide themselves and the two navigation
 * sections fall back to honest link tiles (never fabricated listings).
 */
export default function NeedsIndex({ categories = [], nearbyCity = null, sections = {} }: NeedsIndexProps) {
    const { auth } = usePage().props as { auth?: { user?: { id: string } | null } };
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');

    const STATUS_TABS = ['all', 'published', 'offered', 'negotiating', 'reviewing', 'in_progress', 'completed', 'rejected', 'cancelled', 'expired', 'disputed', 'refunded'];
    const statusLabel = (s: string) => (s === 'all' ? 'All' : s === 'open' ? 'Open' : s.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()));

    // Filter the active requests rail by status; other rails unaffected.
    const filteredSections = useMemo<NeedsSections>(
        () => ({
            ...sections,
            activeRequests: (sections.activeRequests ?? []).filter(
                (r) => statusFilter === 'all' || r.status === statusFilter,
            ),
        }),
        [sections, statusFilter],
    );

    // Every service plus any extra root categories the database adds later.
    const catalog = useMemo<ServiceEntry[]>(() => buildServiceCatalog(categories), [categories]);

    const filtered = useMemo(
        () => catalog.filter((entry) => `${entry.title} ${entry.description}`.toLowerCase().includes(search.toLowerCase())),
        [catalog, search],
    );

    const rails: { key: keyof NeedsSections; title: string; seeAll?: string }[] = [
        { key: 'activeRequests', title: 'Active requests' },
        { key: 'nearbyServices', title: nearbyCity ? `Nearby services in ${nearbyCity}` : 'Nearby services' },
        { key: 'featuredServices', title: 'Featured services', seeAll: '/building-services' },
        { key: 'deals', title: 'Deals', seeAll: '/deals' },
        { key: 'workers', title: 'Workers', seeAll: '/job-seekers' },
        { key: 'professionals', title: 'Professionals', seeAll: '/experts' },
        { key: 'transportation', title: 'Transportation', seeAll: '/transportation' },
        { key: 'hotels', title: 'Hotels', seeAll: '/hotels' },
        { key: 'construction', title: 'Construction', seeAll: '/building-services' },
        { key: 'agriculture', title: 'Agriculture', seeAll: '/agriculture' },
        { key: 'food', title: 'Food', seeAll: '/food' },
        { key: 'jobs', title: 'Jobs', seeAll: '/jobs' },
        { key: 'realEstate', title: 'Real estate', seeAll: '/properties' },
        { key: 'pharmacy', title: 'Pharmacy', seeAll: '/pharmacy' },
        { key: 'healthcare', title: 'Healthcare', seeAll: '/healthcare' },
        { key: 'generalServices', title: 'General services', seeAll: '/building-services' },
    ];

    const hasNearbyItems = (sections.nearbyServices?.length ?? 0) > 0;

    return (
        <MarketplaceLayout title="Needs">
            <Head title="Needs" />
            <div className="container mx-auto space-y-8 px-3 py-4">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Needs</h1>

                {/* Status filter — slidable strip (like Services): swipe through statuses without scrolling the page. */}
                <section data-testid="need-status-filter" className="rounded-xl border border-border bg-card p-3">
                    <div className="mb-2 text-sm font-semibold text-foreground">Filter by status</div>
                    {/* Mobile: two rows of buttons that scroll horizontally. Desktop: wrapped row. */}
                    <div className="scrollbar-hide grid snap-x snap-mandatory grid-flow-col grid-rows-2 gap-2 overflow-x-auto overscroll-x-contain pb-1 md:flex md:flex-wrap md:overflow-visible md:pb-0">
                        {STATUS_TABS.map((s) => (
                            <button
                                key={s}
                                type="button"
                                onClick={() => setStatusFilter(s)}
                                className={`shrink-0 whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-medium ${statusFilter === s ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'}`}
                                aria-pressed={statusFilter === s}
                            >
                                {statusLabel(s)}
                            </button>
                        ))}
                    </div>
                </section>

                {/* Top service navigation (spec 6.A): horizontally scrollable strip. */}
                <section data-testid="need-section-service-nav">
                    <div className="mb-2 flex items-end justify-between gap-2">
                        <h2 className="text-sm font-bold text-foreground uppercase tracking-wider text-gray-500">
                            Services
                        </h2>
                        <span className="text-[11px] font-medium text-muted-foreground">Swipe to see all</span>
                    </div>
                    <div className="relative">
                        <div className="scrollbar-hide flex snap-x snap-mandatory gap-2 overflow-x-auto overscroll-x-contain pb-1">
                            {SERVICE_ENTRIES.map(({ title, href, Icon, emoji, color }) => (
                                <Link
                                    key={`${title}|${href}`}
                                    href={href}
                                    title={title}
                                    className="group flex min-w-[96px] shrink-0 snap-start flex-col items-center gap-1.5 rounded-xl border border-border bg-gradient-to-b from-card to-muted/40 px-2 py-2.5 text-center transition-all duration-200 hover:-translate-y-0.5 hover:border-primary/60 hover:shadow-md hover:shadow-primary/10 active:translate-y-0"
                                >
                                    <span
                                        className="relative flex h-8 w-8 items-center justify-center rounded-full text-white shadow-sm transition-transform duration-200 group-hover:scale-110"
                                        style={{ background: `linear-gradient(135deg, ${color}, ${color}cc)` }}
                                    >
                                        <Icon className="h-4 w-4" />
                                        <span className="absolute -bottom-1.5 -right-1.5 text-[11px] leading-none drop-shadow-sm">{emoji}</span>
                                    </span>
                                    <span className="line-clamp-2 text-[11px] font-medium leading-tight text-foreground/80 transition-colors group-hover:text-primary">
                                        {title}
                                    </span>
                                </Link>
                            ))}
                        </div>
                        <div className="pointer-events-none absolute inset-y-0 right-0 w-6 bg-gradient-to-l from-background to-transparent" aria-hidden="true" />
                    </div>
                </section>

                {/* Find a Need */}
                <section data-testid="need-section-find">
                    <h2 className="mb-3 text-base font-bold text-foreground md:text-lg">Find your need</h2>
                    <NeedCarousel />
                </section>

                {/* Submit a Need */}
                <section
                    data-testid="need-section-submit"
                    className="flex flex-col items-start justify-between gap-3 rounded-xl border border-border bg-card p-5 shadow-sm sm:flex-row sm:items-center"
                >
                    <div>
                        <h2 className="text-base font-bold text-foreground">Have something specific in mind?</h2>
                        <p className="text-sm text-muted-foreground">
                            Describe what you need and let providers come to you.
                        </p>
                    </div>
                    <Link
                        href="/needs/create"
                        className="inline-flex h-10 shrink-0 items-center gap-2 rounded-md bg-primary px-5 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                    >
                        Request Your Need <ArrowRight className="h-4 w-4" />
                    </Link>
                </section>

                {/* Browse categories: every service, icon + emoji, interactive cards. */}
                <section data-testid="need-section-browse-categories" className="space-y-3">
                    <div className="flex items-center justify-between gap-2">
                        <h2 className="text-base font-bold text-foreground md:text-lg">Browse categories</h2>
                        <div className="flex items-center gap-3">
                            <a href="/needs/providers" className="text-sm font-medium text-primary hover:underline">
                                Providers
                            </a>
                            <a href="/needs/cost-guides" className="text-sm font-medium text-primary hover:underline">
                                Cost guides
                            </a>
                        </div>
                    </div>
                    <div className="relative">
                        <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search categories..."
                            className="h-10 w-full rounded-full border border-border bg-muted/50 pl-9 pr-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring"
                        />
                    </div>
                    {filtered.length === 0 ? (
                        <div className="rounded-lg border border-border bg-card p-10 text-center">
                            <h3 className="text-lg font-medium">No categories yet</h3>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Try a different search or submit a request.
                            </p>
                        </div>
                    ) : (
                        <ServiceCategoryGrid entries={filtered} />
                    )}
                </section>

                {/* Spec S10 rails - real rows only */}
                {rails.map(({ key, title, seeAll }) => (
                    <SectionRail
                        key={key}
                        testId={`need-section-${key}`}
                        title={title}
                        items={filteredSections[key]}
                        seeAllHref={seeAll}
                    />
                ))}

                {/* Nearby services honest prompts (spec S75 - never fabricated) */}
                {!hasNearbyItems && (
                    <section data-testid="need-section-nearby-empty" className="rounded-xl border border-border bg-card p-5 text-sm text-muted-foreground">
                        <p className="flex items-center gap-2">
                            <MapPin className="h-4 w-4" />
                            {!auth?.user
                                ? 'Sign in and set your default address to see services near you.'
                                : nearbyCity
                                    ? `No available providers listed in ${nearbyCity} right now.`
                                    : 'Set your default delivery address to see services near you.'}
                        </p>
                    </section>
                )}

                {/* How it works, trust and FAQ — directly before the footer, after all rails. */}
                <NeedsTrust />
            </div>
        </MarketplaceLayout>
    );
}
