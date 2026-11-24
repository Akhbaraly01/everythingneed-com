import { type ReactNode } from 'react';
import { Head, Link } from '@inertiajs/react';
import MarketplaceLayout from '@/layouts/MarketplaceLayout';
import { cn } from '@/lib/utils';
import { FLIGHT_NAV } from '@/lib/flight-services';
import {
    Plane, Search, List, CalendarDays, Activity, Ticket, CircleCheck,
    Briefcase, Bell, Award, LifeBuoy, ArrowRight,
} from 'lucide-react';

const ICONS: Record<string, typeof Search> = {
    search: Search,
    list: List,
    calendar: CalendarDays,
    activity: Activity,
    ticket: Ticket,
    check: CircleCheck,
    briefcase: Briefcase,
    bell: Bell,
    award: Award,
};

interface Props {
    title: string;
    description?: string;
    active?: string;
    children: ReactNode;
    /** Optional node rendered on the right of the hero (e.g. a live counter). */
    heroAside?: ReactNode;
}

/**
 * Shared chrome for the Flight Services vertical: consistent hero, sub-nav,
 * and the "Request Your Need" escape hatch that the spec requires on every
 * service. Keeps all ten pages responsive with the same grid rules.
 */
export default function FlightShell({ title, description, active, children, heroAside }: Props) {
    return (
        <MarketplaceLayout title={`${title} · Flight Services`}>
            <Head title={`${title} · Flight Services`} />

            <div className="mx-auto max-w-7xl px-4 pb-16 pt-6 sm:px-6 lg:px-8">
                {/* Hero */}
                <section className="relative overflow-hidden rounded-2xl border border-border bg-gradient-to-br from-sky-600 via-blue-700 to-indigo-800 px-5 py-8 text-white shadow-lg sm:px-8 sm:py-10">
                    <div className="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-white/10 blur-2xl" />
                    <div className="pointer-events-none absolute -bottom-24 right-24 h-56 w-56 rounded-full bg-sky-300/20 blur-3xl" />
                    <div className="relative flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                        <div className="max-w-2xl">
                            <span className="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-medium tracking-wide backdrop-blur">
                                <Plane className="h-3.5 w-3.5" /> Flight Services
                            </span>
                            <h1 className="mt-4 text-2xl font-bold leading-tight sm:text-3xl lg:text-4xl">{title}</h1>
                            {description && (
                                <p className="mt-2 text-sm leading-relaxed text-sky-100 sm:text-base">{description}</p>
                            )}
                        </div>
                        {heroAside && <div className="relative shrink-0">{heroAside}</div>}
                    </div>
                </section>

                {/* Sub navigation — horizontally scrollable on phones */}
                <nav
                    aria-label="Flight Services"
                    className="mt-4 -mx-4 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:px-0"
                >
                    {FLIGHT_NAV.map((item) => {
                        const Icon = ICONS[item.icon] ?? Search;
                        const isActive = active === item.href;
                        return (
                            <Link
                                key={item.href}
                                href={item.href}
                                className={cn(
                                    'inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-medium transition sm:text-sm',
                                    isActive
                                        ? 'border-primary bg-primary text-primary-foreground shadow-sm'
                                        : 'border-border bg-card text-muted-foreground hover:border-primary/50 hover:text-primary',
                                )}
                            >
                                <Icon className="h-3.5 w-3.5" />
                                {item.label}
                            </Link>
                        );
                    })}
                </nav>

                <main className="mt-6">{children}</main>

                {/* Every service must expose Request Your Need */}
                <section className="mt-12 rounded-2xl border border-dashed border-primary/40 bg-primary/5 p-5 sm:p-7">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-start gap-3">
                            <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                <LifeBuoy className="h-5 w-5" />
                            </span>
                            <div>
                                <h2 className="text-base font-semibold sm:text-lg">Can't find the flight you need?</h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Request Your Need — charter, group travel, special assistance, cargo
                                    or any bespoke itinerary. Category admins and providers worldwide can respond.
                                </p>
                            </div>
                        </div>
                        <Link
                            href="/needs/request?category=flight-services"
                            className="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground transition hover:opacity-90"
                        >
                            Request Your Need <ArrowRight className="h-4 w-4" />
                        </Link>
                    </div>
                </section>
            </div>
        </MarketplaceLayout>
    );
}
