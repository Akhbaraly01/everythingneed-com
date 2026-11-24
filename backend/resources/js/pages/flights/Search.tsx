import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import SearchForm from '@/components/flights/SearchForm';
import { Badge, Busy, Notice, Panel, PanelTitle, Stat } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import {
    FS_API, isoDate, searchToQuery, defaultSearchState,
    type ReferenceData,
} from '@/lib/flight-services';
import {
    CalendarDays, Activity, Ticket, CircleCheck, Bell, Award,
    ArrowRight, Globe2, ShieldCheck, Wallet, Headphones, Sparkles, Plane,
} from 'lucide-react';

const TOOLS = [
    {
        href: '/flights/calendar',
        icon: CalendarDays,
        title: 'Fare calendar',
        text: 'See the cheapest day to fly across a 30-day window and jump straight to that fare.',
    },
    {
        href: '/flights/status',
        icon: Activity,
        title: 'Live flight status',
        text: 'Gates, delays, diversions and baggage belts from the operations feed.',
    },
    {
        href: '/flights/manage',
        icon: Ticket,
        title: 'Manage booking',
        text: 'Change a flight, add seats or baggage, cancel and request a refund with your PNR.',
    },
    {
        href: '/flights/check-in',
        icon: CircleCheck,
        title: 'Online check-in',
        text: 'Check in from 24 hours before departure and download a mobile boarding pass.',
    },
    {
        href: '/flights/alerts',
        icon: Bell,
        title: 'Price alerts',
        text: 'Track a route or a target price and be notified the moment the fare drops.',
    },
    {
        href: '/flights/loyalty',
        icon: Award,
        title: 'Miles & rewards',
        text: 'Earn miles on every ticket, redeem them at checkout and climb the tiers.',
    },
];

const TRUST = [
    { icon: ShieldCheck, title: 'Branded fares', text: 'Compare baggage, change and refund rules before you pay.' },
    { icon: Wallet, title: 'Price intelligence', text: '30-day price history, trend and a buy-or-wait signal.' },
    { icon: Sparkles, title: 'Full self-service', text: 'Seats, extras, changes, refunds, waitlists and check-in.' },
    { icon: Headphones, title: 'Human help', text: 'Category admins handle bespoke charters and group requests.' },
];

const ROUTES = [
    ['JFK', 'LHR', 'New York', 'London'],
    ['ACC', 'DXB', 'Accra', 'Dubai'],
    ['LHR', 'CDG', 'London', 'Paris'],
    ['SIN', 'NRT', 'Singapore', 'Tokyo'],
    ['LAX', 'JFK', 'Los Angeles', 'New York'],
    ['FRA', 'JNB', 'Frankfurt', 'Johannesburg'],
];

export default function FlightServicesHome() {
    const [reference, setReference] = useState<ReferenceData | null>(null);
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;
        api.get<{ data: ReferenceData }>(`${FS_API}/reference-data`)
            .then((res) => {
                if (active) setReference(res.data ?? null);
            })
            .catch((e: unknown) => {
                if (active) setError(errorMessage(e, 'Could not load flight reference data'));
            });
        return () => {
            active = false;
        };
    }, []);

    const routeHref = (origin: string, destination: string) => {
        const state = {
            ...defaultSearchState(),
            origin,
            destination,
            depart_date: isoDate(14),
        };
        return `/flights/results?${searchToQuery(state)}`;
    };

    return (
        <FlightShell
            title="Book flights worldwide"
            description="Search live schedules, compare branded fares, pick your seat, check in and manage every part of your trip — all in one place."
            active="/flights"
            heroAside={
                <div className="flex gap-2">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Book flights worldwide</h1>
                    <Badge tone="custom" className="bg-white/15 text-white backdrop-blur">
                        <Globe2 className="h-3.5 w-3.5" /> {reference?.airports.length ?? '—'} airports
                    </Badge>
                    <Badge tone="custom" className="bg-white/15 text-white backdrop-blur">
                        <Plane className="h-3.5 w-3.5" /> {reference?.airlines.length ?? '—'} airlines
                    </Badge>
                </div>
            }
        >
            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}

            <SearchForm airports={reference?.airports} airlines={reference?.airlines} />

            {/* Live counters */}
            <div className="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <Stat label="Airports" value={reference?.airports.length ?? '—'} hint="IATA / ICAO autocomplete" />
                <Stat label="Airlines" value={reference?.airlines.length ?? '—'} hint="Alliances & baggage policies" />
                <Stat label="Cabins" value={reference?.cabin_classes.length ?? 4} hint="Economy through First" />
                <Stat label="Fare families" value="6 / flight" hint="Baggage, changes, refunds, miles" />
            </div>

            {/* Tools */}
            <div className="mt-10">
                <PanelTitle
                    title="Everything for your trip"
                    hint="Discovery, booking, operations and post-booking self-service."
                />
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {TOOLS.map((tool) => (
                        <Link
                            key={tool.href}
                            href={tool.href}
                            className="group rounded-xl border border-border bg-card p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-md"
                        >
                            <span className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <tool.icon className="h-5 w-5" />
                            </span>
                            <h3 className="mt-3 flex items-center gap-1 font-semibold group-hover:text-primary">
                                {tool.title}
                                <ArrowRight className="h-3.5 w-3.5 opacity-0 transition group-hover:opacity-100" />
                            </h3>
                            <p className="mt-1 text-sm leading-relaxed text-muted-foreground">{tool.text}</p>
                        </Link>
                    ))}
                </div>
            </div>

            {/* Popular routes — all links resolve to live server-side search */}
            <Panel className="mt-10">
                <PanelTitle
                    title="Popular routes"
                    hint="Tap a route to see live schedules, fare families and the cheapest date."
                    action={
                        <Link href="/flights/calendar" className="text-sm font-medium text-primary hover:underline">
                            Explore fare calendar →
                        </Link>
                    }
                />
                {!reference ? (
                    <Busy label="Loading routes…" />
                ) : (
                    <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        {ROUTES.map(([o, d, oc, dc]) => {
                            const known =
                                reference.airports.some((a) => a.iata_code === o) &&
                                reference.airports.some((a) => a.iata_code === d);
                            return (
                                <Link
                                    key={`${o}-${d}`}
                                    href={routeHref(o, d)}
                                    className="flex items-center justify-between gap-2 rounded-lg border border-border bg-background/60 px-4 py-3 transition hover:border-primary/40 hover:bg-primary/5"
                                >
                                    <span className="min-w-0">
                                        <span className="block font-mono text-sm font-semibold">{o} → {d}</span>
                                        <span className="block truncate text-xs text-muted-foreground">
                                            {oc} to {dc}{known ? '' : ' · request a route'}
                                        </span>
                                    </span>
                                    <ArrowRight className="h-4 w-4 shrink-0 text-primary" />
                                </Link>
                            );
                        })}
                    </div>
                )}
            </Panel>

            {/* Trust / differentiators */}
            <div className="mt-10 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {TRUST.map(({ icon: Icon, title, text }) => (
                    <div key={title} className="rounded-xl border border-border bg-card p-4">
                        <Icon className="h-5 w-5 text-primary" />
                        <h3 className="mt-2 text-sm font-semibold">{title}</h3>
                        <p className="mt-1 text-xs leading-relaxed text-muted-foreground">{text}</p>
                    </div>
                ))}
            </div>
        </FlightShell>
    );
}
