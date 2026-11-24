import { Link } from '@inertiajs/react';
import { Flame, Package } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import SectionHeader from '@/components/home/SectionHeader';
import Image from '@/components/shared/Image';
import { formatPrice } from '@/lib/currency';
import { useLanguage } from '@/lib/use-language';

/**
 * G9: a real time-limited deal rail. `endsAt` is an absolute ISO-8601
 * timestamp produced by the server; the browser only renders a countdown
 * and never decides whether a sale is active. Server-side filtering is the
 * source of truth, so a stale tab can never resurrect an expired offer.
 */
export interface FlashDealItem {
    id: string | number;
    title: string;
    subtitle?: string | null;
    image?: string | null;
    url: string;
    price: number;
    originalPrice?: number | null;
    endsAt?: string | null;
}

interface FlashSaleRailProps {
    items?: FlashDealItem[];
}

function pad(value: number): string {
    return String(Math.max(0, value)).padStart(2, '0');
}

function remaining(target: string | null | undefined): string {
    if (!target) return '';
    const ms = new Date(target).getTime() - Date.now();
    if (!Number.isFinite(ms) || ms <= 0) return '00:00:00';

    const totalSeconds = Math.floor(ms / 1000);
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;

    return hours > 99
        ? `${Math.floor(hours / 24)}d ${pad(hours % 24)}h`
        : `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
}

function Countdown({ endsAt }: { endsAt?: string | null }) {
    const [label, setLabel] = useState(() => remaining(endsAt));

    useEffect(() => {
        setLabel(remaining(endsAt));
        if (!endsAt) return;

        const timer = window.setInterval(() => setLabel(remaining(endsAt)), 1000);
        return () => window.clearInterval(timer);
    }, [endsAt]);

    if (!label) return null;

    return (
        <span
            className="inline-flex items-center gap-1 rounded bg-rose-600 px-1.5 py-0.5 font-mono text-[10px] font-bold tabular-nums text-white"
            aria-label={`Offer ends in ${label}`}
        >
            {label}
        </span>
    );
}

export default function FlashSaleRail({ items = [] }: FlashSaleRailProps) {
    const { t } = useLanguage();
    const live = useMemo(
        () => items.filter((item) => !item.endsAt || new Date(item.endsAt).getTime() > Date.now()),
        [items],
    );

    // An empty rail is hidden, never padded with fake offers.
    if (live.length === 0) return null;

    const discount = (item: FlashDealItem): number | null => {
        if (!item.originalPrice || item.originalPrice <= item.price) return null;
        return Math.round((1 - item.price / item.originalPrice) * 100);
    };

    return (
        <section data-testid="home-section-flash-deals" className="space-y-3">
            <SectionHeader
                title={t('home.flashDeals', { defaultValue: 'Flash Deals' })}
                link="/deals?deal_type=flash"
                linkLabel={`${t('nav.seeAll')} >`}
            />
            <div className="flex gap-3 overflow-x-auto pb-2">
                {live.map((item) => {
                    const off = discount(item);
                    return (
                        <Link
                            key={item.id}
                            href={item.url}
                            className="group relative w-40 shrink-0 overflow-hidden rounded-xl border border-rose-200 bg-card transition-all duration-300 hover:-translate-y-0.5 hover:shadow-md dark:border-rose-900"
                        >
                            <div className="relative h-24 bg-muted">
                                <Image
                                    src={item.image ?? null}
                                    alt={item.title}
                                    className="h-24 w-full object-cover"
                                    fallbackNode={
                                        <div className="flex h-24 w-full items-center justify-center text-muted-foreground">
                                            <Package className="h-7 w-7" aria-hidden="true" />
                                        </div>
                                    }
                                />
                                <span className="absolute left-1.5 top-1.5 inline-flex items-center gap-0.5 rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">
                                    <Flame className="h-3 w-3" aria-hidden="true" />
                                    {off !== null ? `-${off}%` : 'Flash'}
                                </span>
                            </div>
                            <div className="space-y-0.5 p-2">
                                <p className="truncate text-sm font-medium text-foreground">{item.title}</p>
                                <div className="flex min-h-5 items-center justify-between gap-2">
                                    <span className="text-sm font-bold text-rose-600 dark:text-rose-400">
                                        {formatPrice(item.price)}
                                    </span>
                                    {item.originalPrice && item.originalPrice > item.price && (
                                        <span className="text-[10px] text-muted-foreground line-through">
                                            {formatPrice(item.originalPrice)}
                                        </span>
                                    )}
                                </div>
                                <div className="pt-0.5">
                                    <Countdown endsAt={item.endsAt} />
                                </div>
                            </div>
                        </Link>
                    );
                })}
            </div>
        </section>
    );
}
