import AppLayout from '@/layouts/AppLayout';
import { Head, Link, usePage } from '@inertiajs/react';
import { Briefcase, Hotel, UtensilsCrossed, Building2, Sprout, HardHat, Plane, Truck, Handshake, Zap } from 'lucide-react';
import { useEffect, useState } from 'react';
import { api } from '@/lib/api';
import { formatPrice } from '@/lib/currency';

const dealCategories = [
    { name: 'Tasks & Gigs', href: '/tasks', icon: Briefcase, color: 'text-blue-600', desc: 'Find freelancers or get tasks done' },
    { name: 'Hotels', href: '/hotels', icon: Hotel, color: 'text-purple-600', desc: 'Book hotel rooms' },
    { name: 'Food', href: '/food', icon: UtensilsCrossed, color: 'text-orange-600', desc: 'Order from restaurants' },
    { name: 'Real Estate', href: '/properties', icon: Building2, color: 'text-green-600', desc: 'Properties for sale or rent' },
    { name: 'Agriculture', href: '/agriculture', icon: Sprout, color: 'text-emerald-600', desc: 'Agricultural products' },
    { name: 'Building Services', href: '/building-services', icon: HardHat, color: 'text-yellow-600', desc: 'Construction & maintenance' },
    { name: 'Flights', href: '/flights', icon: Plane, color: 'text-sky-600', desc: 'Search and book flights' },
    { name: 'Job Seekers', href: '/job-seekers', icon: Truck, color: 'text-red-600', desc: 'Find workers or jobs' },
    { name: 'Needs & Services', href: '/needs', icon: Handshake, color: 'text-indigo-600', desc: 'Submit service requests' },
];

// Gold vertical landings (deals/{slug}): same destinations, editorial guides.
const dealLandings = [
    { name: 'Food deals guide', href: '/deals/food' },
    { name: 'Jobs deals guide', href: '/deals/jobs' },
    { name: 'Hotels deals guide', href: '/deals/hotels' },
    { name: 'Real-estate deals guide', href: '/deals/real-estate' },
    { name: 'Tasks deals guide', href: '/deals/tasks' },
    { name: 'Transport deals guide', href: '/deals/transportation' },
    { name: 'Agriculture deals guide', href: '/deals/agriculture' },
    { name: 'Booking deals guide', href: '/deals/booking' },
];

interface NeedCategory {
    id: string;
    name: string;
    slug: string;
}

interface DealItem {
    id: string;
    slug?: string | null;
    name: string;
    price?: number | null;
    flash_price?: number | null;
    deal_type?: 'standard' | 'flash' | null;
    ends_at?: string | null;
}

function FlashCountdown({ endsAt }: { endsAt: string }) {
    const [remaining, setRemaining] = useState(() => Math.max(0, new Date(endsAt).getTime() - Date.now()));

    useEffect(() => {
        const id = window.setInterval(() => {
            setRemaining(Math.max(0, new Date(endsAt).getTime() - Date.now()));
        }, 1000);
        return () => window.clearInterval(id);
    }, [endsAt]);

    const totalSeconds = Math.floor(remaining / 1000);
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    const pad = (n: number) => String(n).padStart(2, '0');

    return <span aria-label="Offer ends in">{pad(hours)}:{pad(minutes)}:{pad(seconds)}</span>;
}

export default function DealsIndex() {
    const { url } = usePage();
    const dealType = new URLSearchParams(url.split('?')[1] ?? '').get('deal_type');
    const [live, setLive] = useState<DealItem[]>([]);

    // Live deal items below the hub (the grid above is the directory).
    useEffect(() => {
        const params = new URLSearchParams({ per_page: '9' });
        if (dealType === 'flash' || dealType === 'standard') params.set('deal_type', dealType);
        api.get<{ data: DealItem[] }>(`/api/deals?${params}`)
            .then((res) => setLive(Array.isArray(res.data) ? res.data : []))
            .catch(() => setLive([]));
    }, [dealType]);

    // Deal-category taxonomy (same NeedCategory tree the request form uses).
    const [cats, setCats] = useState<NeedCategory[]>([]);
    useEffect(() => {
        api.get<{ data: NeedCategory[] }>('/api/need-categories')
            .then((res) => setCats(Array.isArray(res.data) ? res.data : []))
            .catch(() => setCats([]));
    }, []);

    return (
        <AppLayout title="Deals">
            <Head title="Deals" />
            <div className="space-y-6">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Deals</h1>
                
                <p className="text-sm text-gray-500">Explore all available services and deals</p>

                <div className="flex flex-wrap gap-2" aria-label="Deal filter">
                    <Link href="/deals"
                        className={`rounded-full border px-4 py-1.5 text-sm font-medium transition ${!dealType ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:border-indigo-400 hover:text-indigo-600 dark:border-gray-600 dark:text-gray-200'}`}>
                        All deals
                    </Link>
                    <Link href="/deals?deal_type=flash"
                        data-testid="deals-flash-filter"
                        className={`inline-flex items-center gap-1 rounded-full border px-4 py-1.5 text-sm font-medium transition ${dealType === 'flash' ? 'border-rose-600 bg-rose-600 text-white' : 'border-rose-300 text-rose-700 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-300'}`}>
                        <Zap className="h-4 w-4" /> Flash sales
                    </Link>
                    <Link href="/deals?deal_type=standard"
                        className={`rounded-full border px-4 py-1.5 text-sm font-medium transition ${dealType === 'standard' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700 hover:border-indigo-400 hover:text-indigo-600 dark:border-gray-600 dark:text-gray-200'}`}>
                        Standard
                    </Link>
                </div>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {dealCategories.map((cat) => (
                        <Link key={cat.href} href={cat.href}
                            className="group rounded-lg bg-white p-6 shadow transition hover:shadow-lg dark:bg-gray-800">
                            <cat.icon className={`h-10 w-10 ${cat.color}`} />
                            <h2 className="mt-3 text-lg font-semibold text-gray-900 group-hover:text-indigo-600 dark:text-white">{cat.name}</h2>
                            <p className="mt-1 text-sm text-gray-500">{cat.desc}</p>
                        </Link>
                    ))}
                </div>

                {live.length > 0 && (
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 dark:text-white">
                            {dealType === 'flash' ? 'Flash sales' : 'Latest deals'}
                        </h2>
                        <div className="mt-3 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {live.map((deal) => {
                                const isFlash = deal.deal_type === 'flash' && deal.ends_at && new Date(deal.ends_at).getTime() > Date.now();
                                const shownPrice = isFlash && deal.flash_price != null ? deal.flash_price : deal.price;
                                const originalPrice = isFlash && deal.flash_price != null ? deal.price : null;
                                return (
                                    <Link
                                        key={deal.id}
                                        href={`/deals/${deal.slug || deal.id}`}
                                        className="rounded-lg bg-white p-4 shadow transition hover:shadow-lg dark:bg-gray-800"
                                    >
                                        <p className="font-semibold text-gray-900 dark:text-white">{deal.name}</p>
                                        {isFlash && deal.ends_at && (
                                            <p className="mt-1 inline-flex items-center gap-1 rounded bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-700 dark:bg-rose-900/40 dark:text-rose-300">
                                                <Zap className="h-3 w-3" /> Flash · ends in <FlashCountdown endsAt={deal.ends_at} />
                                            </p>
                                        )}
                                        {shownPrice != null && (
                                            <p className="mt-1 flex items-baseline gap-2">
                                                <span className="font-bold text-indigo-600">{formatPrice(shownPrice)}</span>
                                                {originalPrice != null && (
                                                    <span className="text-xs text-gray-400 line-through">{formatPrice(originalPrice)}</span>
                                                )}
                                            </p>
                                        )}
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                )}

                {dealType === 'flash' && live.length === 0 && (
                    <p className="rounded-lg border border-dashed border-gray-300 p-6 text-center text-sm text-gray-500 dark:border-gray-700">
                        No live flash sales right now. Check back soon or browse all deals.
                    </p>
                )}

                {cats.length > 0 && (
                    <div>
                        <h2 className="text-xl font-bold text-gray-900 dark:text-white">Shop by category</h2>
                        <div className="mt-3 flex flex-wrap gap-2">
                            {cats.map((c) => (
                                <Link
                                    key={c.id}
                                    href={`/deals/category/${c.slug}`}
                                    className="rounded-full border border-gray-200 bg-white px-4 py-1.5 text-sm font-medium text-gray-700 hover:border-indigo-300 hover:text-indigo-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                >
                                    {c.name}
                                </Link>
                            ))}
                        </div>
                    </div>
                )}

                <div>
                    <h2 className="text-xl font-bold text-gray-900 dark:text-white">Deal guides</h2>
                    <p className="mt-1 text-sm text-gray-500">Editorial walkthroughs for each vertical</p>
                    <div className="mt-3 flex flex-wrap gap-2">
                        {dealLandings.map((l) => (
                            <Link
                                key={l.href}
                                href={l.href}
                                className="rounded-full border border-gray-200 bg-white px-4 py-1.5 text-sm font-medium text-gray-700 hover:border-indigo-300 hover:text-indigo-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300"
                            >
                                {l.name}
                            </Link>
                        ))}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
