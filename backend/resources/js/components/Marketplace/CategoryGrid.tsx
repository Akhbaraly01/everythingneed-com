import { useEffect, useRef, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { useLanguage } from '@/lib/use-language';
import { iconForSlug, iconFromName, verticalFor } from '@/lib/verticals';
import {
    DEFAULT_HOME_QUICK_LINKS,
    resolveHomeQuickLinks,
    type HomeQuickLinkOption,
} from '@/lib/home-catalog';
import type { SiteNav } from '@/types';
import {
    MoreHorizontal,
    type LucideIcon,
} from 'lucide-react';

interface Category {
    name: string;
    icon: LucideIcon;
    link: string;
    gradient: string;
    /** Short pitch shown under the label on the full panel. */
    blurb?: string;
}

const GRADIENTS = [
    'from-blue-500 to-blue-600',
    'from-pink-500 to-rose-500',
    'from-amber-500 to-orange-500',
    'from-green-500 to-emerald-500',
    'from-cyan-500 to-blue-500',
    'from-teal-500 to-emerald-500',
    'from-yellow-500 to-amber-500',
    'from-purple-500 to-fuchsia-500',
];

const DEFAULT_TILES: Category[] = DEFAULT_HOME_QUICK_LINKS.map((link) => ({
    name: link.title,
    icon: iconFromName(link.icon) ?? iconForSlug(link.slug, link.title),
    link: link.href,
    gradient: link.gradient || GRADIENTS[0],
    blurb: link.blurb,
}));

function CategoryTile({ name, icon: Icon, link, gradient }: Category) {
    return (
        <Link href={link} className="group flex flex-col items-center gap-2">
            <span
                className={`relative w-14 h-14 md:w-16 md:h-16 rounded-2xl bg-gradient-to-br ${gradient} flex items-center justify-center transition-all duration-300 group-hover:scale-110 group-hover:shadow-lg group-hover:shadow-primary/20`}
            >
                <span
                    className={`absolute inset-0 rounded-2xl bg-gradient-to-br ${gradient} opacity-0 group-hover:opacity-50 blur-xl transition-opacity duration-300`}
                />
                <Icon className="h-6 w-6 md:h-7 md:w-7 text-white relative z-10" />
            </span>
            <span className="text-xs md:text-sm font-medium text-center text-foreground/80 group-hover:text-foreground transition-colors line-clamp-1">
                {name}
            </span>
        </Link>
    );
}

export interface CategoryOption {
    id?: string | number;
    name: string;
    slug?: string;
    icon?: string | null;
}

export type QuickLinkOption = HomeQuickLinkOption;

export default function CategoryGrid({
    categories = [],
    quickLinks = [],
}: {
    categories?: CategoryOption[];
    quickLinks?: QuickLinkOption[];
}) {
    const { t } = useLanguage();
    const [showAll, setShowAll] = useState(false);
    const rootRef = useRef<HTMLDivElement>(null);
    const { siteNav } = usePage().props as { siteNav?: SiteNav };

    useEffect(() => {
        if (!showAll) return;
        const onDown = (e: MouseEvent) => {
            if (rootRef.current && !rootRef.current.contains(e.target as Node)) {
                setShowAll(false);
            }
        };
        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setShowAll(false);
        };
        document.addEventListener('mousedown', onDown);
        document.addEventListener('keydown', onKey);
        return () => {
            document.removeEventListener('mousedown', onDown);
            document.removeEventListener('keydown', onKey);
        };
    }, [showAll]);

    // Database categories: the icon prefers the admin-entered Lucide name
    // (categories.icon), then the vertical catalogue; the link points at
    // the vertical page when there is one (healthcare -> /healthcare),
    // otherwise at the filtered catalogue.
    const real: Category[] = categories.slice(0, 15).map((c, i) => {
        const vertical = verticalFor(c.slug);

        return {
            name: c.name,
            icon: iconFromName(c.icon) ?? iconForSlug(c.slug, c.name),
            link: vertical?.href ?? (c.slug ? `/products?category=${encodeURIComponent(c.slug)}` : '/products'),
            gradient: vertical?.gradient ?? GRADIENTS[i % GRADIENTS.length],
            blurb: vertical?.blurb,
        };
    });

    // Admin-managed `category` menu (spec S46) merged into the full panel.
    const navCategories: Category[] = (siteNav?.category ?? []).flatMap((item, index) =>
        (item.children?.length ? item.children : [item]).map((child, childIndex) => ({
            name: child.title,
            icon: iconForSlug(child.url, child.title),
            link: child.url,
            gradient: GRADIENTS[(index + childIndex) % GRADIENTS.length],
        })),
    );

    const resolvedLinks = resolveHomeQuickLinks(quickLinks);
    const configured: Category[] = resolvedLinks.map((link, index) => ({
        name: link.title,
        icon: iconFromName(link.icon) ?? iconForSlug(link.slug, link.title),
        link: link.href,
        gradient: link.gradient || GRADIENTS[index % GRADIENTS.length],
    }));

    const quick = configured.slice(0, 7);

    const seen = new Set<string>();
    const all = [...configured, ...DEFAULT_TILES, ...real, ...navCategories].filter((c) => {
        const key = c.name.toLowerCase();
        if (seen.has(key)) return false;
        seen.add(key);
        return true;
    });

    return (
        <div ref={rootRef}>
            <div className="grid grid-cols-4 md:grid-cols-8 gap-3 md:gap-4">
                {quick.map((category) => (
                    <CategoryTile key={category.name} {...category} />
                ))}
                <button
                    type="button"
                    onClick={() => setShowAll((v) => !v)}
                    aria-expanded={showAll}
                    className="flex flex-col items-center gap-1.5 group cursor-pointer"
                >
                    <span className="w-12 h-12 md:w-14 md:h-14 rounded-xl bg-gradient-to-br from-gray-500 to-gray-600 flex items-center justify-center shadow-md transition-all duration-200 group-hover:scale-105 group-hover:shadow-lg">
                        <MoreHorizontal className="h-5 w-5 md:h-6 md:w-6 text-white" />
                    </span>
                    <span className="text-xs font-medium text-center text-muted-foreground group-hover:text-foreground transition-colors">
                        {showAll ? t('home.less') : t('home.more')}
                    </span>
                </button>
            </div>

            {showAll && (
                <div className="mt-4 rounded-xl border border-border bg-card p-4">
                    <h3 className="mb-3 text-sm font-semibold">{t('home.allCategories')}</h3>
                    <div className="grid grid-cols-4 md:grid-cols-6 gap-4 mt-6 overflow-y-auto">
                        {all.map((category) => (
                            <Link
                                key={category.name}
                                href={category.link}
                                onClick={() => setShowAll(false)}
                                className="flex flex-col items-center gap-2 group"
                            >
                                <span
                                    className={`w-14 h-14 rounded-xl bg-gradient-to-br ${category.gradient} flex items-center justify-center shadow-md transition-all group-hover:scale-105`}
                                >
                                    <category.icon className="h-6 w-6 text-white" />
                                </span>
                                <span className="text-xs font-medium text-center">{category.name}</span>
                                {category.blurb && (
                                    <span className="text-[10px] leading-tight text-center text-muted-foreground line-clamp-2">
                                        {category.blurb}
                                    </span>
                                )}
                            </Link>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}
