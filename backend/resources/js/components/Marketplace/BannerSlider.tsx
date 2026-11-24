import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import { api } from '@/lib/api';
import {
    Sparkles,
    Gift,
    Percent,
    TrendingUp,
    Zap,
    Star,
    ChevronLeft,
    ChevronRight,
} from 'lucide-react';
import { useLanguage } from '@/lib/use-language';

type BannerIcon = 'zap' | 'gift' | 'sparkles' | 'percent' | 'trending' | 'star';

interface Campaign {
    id: number | string;
    title: string;
    subtitle: string;
    cta: string;
    link: string;
    gradient: string;
    icon: BannerIcon;
    image_url?: string | null;
    mobile_image_url?: string | null;
    alt_text?: string | null;
    image_position?: string | null;
    background?: string | null;
}

const DEFAULT_GRADIENTS = [
    'from-orange-500 via-rose-500 to-red-500',
    'from-purple-500 via-pink-500 to-rose-500',
    'from-blue-500 via-indigo-500 to-purple-500',
    'from-emerald-500 via-teal-500 to-cyan-500',
    'from-amber-500 via-orange-500 to-red-500',
    'from-yellow-500 via-amber-500 to-orange-500',
];

const DEFAULT_ICONS: BannerIcon[] = ['zap', 'gift', 'sparkles', 'percent', 'trending', 'star'];

const OBJECT_POSITION: Record<string, string> = {
    center: 'center',
    top: 'center top',
    bottom: 'center bottom',
    left: 'left center',
    right: 'right center',
};

/** Shape returned by /api/cms/banners/public (all fields are CMS-managed). */
interface CmsBanner {
    id: number | string;
    title: string;
    subtitle?: string | null;
    cta_label?: string | null;
    image_url?: string | null;
    mobile_image_url?: string | null;
    alt_text?: string | null;
    link_url?: string | null;
    position?: string;
    gradient?: string | null;
    icon?: string | null;
    image_position?: string | null;
    background?: string | null;
}

function CampaignIcon({ icon }: { icon: BannerIcon }) {
    const cls = 'h-6 w-6 text-white';
    switch (icon) {
        case 'zap':
            return <Zap className={cls} />;
        case 'gift':
            return <Gift className={cls} />;
        case 'sparkles':
            return <Sparkles className={cls} />;
        case 'percent':
            return <Percent className={cls} />;
        case 'trending':
            return <TrendingUp className={cls} />;
        case 'star':
            return <Star className={cls} />;
    }
}

function isBannerIcon(value: string | null | undefined): value is BannerIcon {
    return value !== null && value !== undefined && (DEFAULT_ICONS as string[]).includes(value);
}

export default function BannerSlider() {
    const { t } = useLanguage();
    const [currentIndex, setCurrentIndex] = useState(0);
    const [isAutoPlaying, setIsAutoPlaying] = useState(true);
    const [campaigns, setCampaigns] = useState<Campaign[]>([]);

    useEffect(() => {
        let cancelled = false;
        // G17: the hero owns the `homepage` slot only; CMS side banners are
        // served to TripleBanner through the Home Inertia props.
        api.get<{ data: CmsBanner[] | null }>('/api/cms/banners/public?position=homepage')
            .then((payload) => {
                if (cancelled) return;
                const rows: CmsBanner[] = Array.isArray(payload?.data) ? payload.data : [];
                setCampaigns(
                    rows.map((b, i) => ({
                        id: b.id,
                        title: b.title,
                        // G4: subtitle/CTA/gradient/icon now come from CMS.
                        // Fallbacks exist only for legacy rows created before
                        // the Phase 16 migration.
                        subtitle: b.subtitle ?? '',
                        cta: b.cta_label ?? t('floating.view', { defaultValue: 'View' }),
                        link: b.link_url || '/products',
                        gradient: b.gradient || DEFAULT_GRADIENTS[i % DEFAULT_GRADIENTS.length],
                        icon: isBannerIcon(b.icon)
                            ? b.icon
                            : DEFAULT_ICONS[i % DEFAULT_ICONS.length],
                        image_url: b.image_url,
                        mobile_image_url: b.mobile_image_url,
                        alt_text: b.alt_text,
                        image_position: b.image_position,
                        background: b.background,
                    })),
                );
            })
            .catch(() => {
                if (!cancelled) setCampaigns([]);
            });
        return () => {
            cancelled = true;
        };
    }, [t]);

    useEffect(() => {
        if (!isAutoPlaying || campaigns.length === 0) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        const interval = setInterval(() => {
            setCurrentIndex((prev) => (prev + 1) % campaigns.length);
        }, 5000);
        return () => clearInterval(interval);
    }, [isAutoPlaying, campaigns.length]);

    if (campaigns.length === 0) {
        return (
            <div
                data-testid="home-banners"
                className="rounded-xl bg-gradient-to-r from-primary/90 to-primary p-4 text-primary-foreground"
            >
                <p className="text-sm font-semibold">{t('banner.welcomeTitle')}</p>
                <p className="text-xs opacity-80">{t('banner.welcomeText')}</p>
            </div>
        );
    }

    const goNext = () => setCurrentIndex((prev) => (prev + 1) % campaigns.length);
    const goPrev = () =>
        setCurrentIndex((prev) => (prev - 1 + campaigns.length) % campaigns.length);

    return (
        <div
            data-testid="home-banners"
            className="relative overflow-hidden rounded-xl"
            role="region"
            aria-roledescription="carousel"
            aria-label={t('banner.carouselAria', { defaultValue: 'Promotional banners' })}
            onMouseEnter={() => setIsAutoPlaying(false)}
            onMouseLeave={() => setIsAutoPlaying(true)}
            onTouchStart={() => setIsAutoPlaying(false)}
            onTouchEnd={() => setIsAutoPlaying(true)}
            onKeyDown={(event) => {
                if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    goPrev();
                } else if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    goNext();
                }
            }}
            tabIndex={0}
        >
            <div
                className="flex transition-transform duration-500 ease-out motion-reduce:transition-none"
                style={{ transform: `translateX(-${currentIndex * 100}%)` }}
            >
                {campaigns.map((campaign, idx) => (
                    <Link
                        key={campaign.id}
                        href={campaign.link}
                        className="min-w-full"
                        aria-label={campaign.alt_text || campaign.title}
                    >
                        <div
                            className={`relative h-24 md:h-28 overflow-hidden rounded-xl bg-gradient-to-r ${campaign.gradient} p-4`}
                            style={campaign.background ? { backgroundImage: campaign.background } : undefined}
                        >
                            {campaign.image_url ? (
                                <picture>
                                    {campaign.mobile_image_url ? (
                                        <source media="(max-width: 640px)" srcSet={campaign.mobile_image_url} />
                                    ) : null}
                                    <img
                                        src={campaign.image_url}
                                        // G6: descriptive alt text from CMS, with
                                        // the headline as a guaranteed fallback.
                                        alt={campaign.alt_text || campaign.title}
                                        className="absolute inset-0 h-full w-full object-cover"
                                        style={{
                                            objectPosition:
                                                OBJECT_POSITION[campaign.image_position ?? 'center'] ?? 'center',
                                        }}
                                        loading={idx === 0 ? 'eager' : 'lazy'}
                                        fetchPriority={idx === 0 ? 'high' : 'auto'}
                                    />
                                </picture>
                            ) : null}
                            <div className="absolute inset-0 bg-black/10" aria-hidden="true" />
                            <div className="relative z-10 h-full flex items-center justify-between">
                                <div className="flex-1">
                                    <div className="flex items-center gap-2 mb-1">
                                        <div className="p-1.5 bg-white/20 rounded-lg backdrop-blur-sm">
                                            <CampaignIcon icon={campaign.icon} />
                                        </div>
                                        <h3 className="font-bold text-white text-sm md:text-base line-clamp-1">
                                            {campaign.title}
                                        </h3>
                                    </div>
                                    {campaign.subtitle ? (
                                        <p className="text-white/80 text-xs md:text-sm line-clamp-1 ml-10">
                                            {campaign.subtitle}
                                        </p>
                                    ) : null}
                                </div>
                                <span className="h-8 text-xs px-4 bg-white/20 hover:bg-white/30 text-white border-0 shrink-0 ml-2 inline-flex items-center rounded-md font-medium">
                                    {campaign.cta}
                                </span>
                            </div>
                        </div>
                    </Link>
                ))}
            </div>

            <button
                type="button"
                onClick={goPrev}
                aria-label="Previous banner"
                className="tap-safe absolute left-1 top-1/2 z-10 h-7 w-7 -translate-y-1/2 rounded-full bg-black/35 text-white backdrop-blur-sm transition-transform duration-fast hover:bg-black/50 active:scale-90"
            >
                <ChevronLeft className="mx-auto h-4 w-4" />
            </button>
            <button
                type="button"
                onClick={goNext}
                aria-label="Next banner"
                className="tap-safe absolute right-1 top-1/2 z-10 h-7 w-7 -translate-y-1/2 rounded-full bg-black/35 text-white backdrop-blur-sm transition-transform duration-fast hover:bg-black/50 active:scale-90"
            >
                <ChevronRight className="mx-auto h-4 w-4" />
            </button>

            <div className="absolute bottom-2 left-1/2 z-10 flex -translate-x-1/2 justify-center gap-1">
                {campaigns.map((_, idx) => (
                    <button
                        key={idx}
                        type="button"
                        onClick={() => setCurrentIndex(idx)}
                        aria-label={`Go to banner ${idx + 1}`}
                        aria-current={idx === currentIndex ? 'true' : undefined}
                        className={`h-1.5 rounded-full transition-all ${
                            idx === currentIndex ? 'w-4 bg-white' : 'w-1.5 bg-white/50'
                        }`}
                    />
                ))}
            </div>
        </div>
    );
}
