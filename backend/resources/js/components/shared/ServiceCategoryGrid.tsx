import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import type { ServiceEntry } from '@/data/serviceCatalog';

interface ServiceCategoryCardProps {
    entry: ServiceEntry;
}

/**
 * One interactive service tile: whole card opens the service page
 * (overlay link), optional "Requests" pill opens the matching need list.
 */
export function ServiceCategoryCard({ entry }: ServiceCategoryCardProps) {
    return (
        <div className="group relative flex min-h-[156px] flex-col gap-2 rounded-xl border border-border bg-card p-3.5 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:border-primary/50 hover:shadow-lg hover:shadow-primary/10 sm:p-4">
            <Link
                href={entry.href}
                aria-label={entry.title}
                className="absolute inset-0 z-0 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-card"
            />
            <div className="pointer-events-none relative z-10 flex items-start gap-3">
                <span
                    className="relative flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-white shadow-md ring-1 ring-black/5 transition-transform duration-200 group-hover:scale-105"
                    style={{ background: `linear-gradient(135deg, ${entry.color}, ${entry.color}b3)` }}
                >
                    <entry.Icon className="h-5 w-5" />
                    <span className="absolute -bottom-1.5 -right-1.5 text-sm leading-none drop-shadow-sm">{entry.emoji}</span>
                </span>
                <div className="min-w-0 flex-1">
                    <h3 className="truncate text-sm font-semibold text-foreground transition-colors group-hover:text-primary">
                        {entry.title}
                    </h3>
                    <p className="text-[11px] text-muted-foreground">Explore service</p>
                </div>
            </div>
            <p className="pointer-events-none relative z-10 line-clamp-2 text-xs text-muted-foreground">{entry.description}</p>
            <div className="pointer-events-none relative z-10 mt-auto flex items-center justify-between gap-2 pt-1">
                <span className="inline-flex items-center gap-1 text-xs font-medium text-primary">
                    Open <ArrowRight className="h-3 w-3 transition-transform duration-200 group-hover:translate-x-0.5" />
                </span>
                {entry.needSlug && entry.href !== `/needs/${entry.needSlug}` && (
                    <Link
                        href={`/needs/${entry.needSlug}`}
                        className="pointer-events-auto rounded-full border border-border px-2.5 py-0.5 text-[11px] font-medium text-muted-foreground transition hover:border-primary/50 hover:text-primary"
                    >
                        Requests
                    </Link>
                )}
            </div>
        </div>
    );
}

interface ServiceCategoryGridProps {
    entries: ServiceEntry[];
}

/**
 * Responsive service grid: 2-up on phones, 3-up on tablets, 4-up on
 * desktop. Renders nothing when there are no entries (caller shows its
 * own empty state).
 */
export default function ServiceCategoryGrid({ entries }: ServiceCategoryGridProps) {
    if (entries.length === 0) {
        return null;
    }

    return (
        <div className="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 xl:grid-cols-4">
            {entries.map((entry) => (
                <ServiceCategoryCard key={`${entry.title}|${entry.href}`} entry={entry} />
            ))}
        </div>
    );
}
