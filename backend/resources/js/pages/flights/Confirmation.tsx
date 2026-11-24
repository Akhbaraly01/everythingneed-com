import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { formatPrice } from '@/lib/currency';
import {
    CheckCircle2, Printer, Plane, MapPin, CalendarDays, Users,
    Ticket, CreditCard, Clock, RefreshCcw, Link as LinkIcon,
} from 'lucide-react';

interface BookingDetails {
    reference: string;
    flight_number: string;
    airline: string;
    route: string;
    departure_time?: string;
    arrival_time?: string;
    travel_date: string;
    passengers: { name: string; passport?: string | null }[];
    contact_email?: string | null;
    contact_phone?: string | null;
    total_price: number;
    seat_count: number;
    status: string;
    currency?: string;
    cabin_class?: string;
    pnr?: string;
}

interface Props {
    booking: {
        id: string;
        status: string;
        details: BookingDetails;
        user?: { id?: string; name: string; email: string };
    };
}

export default function FlightConfirmation({ booking }: Props) {
    const d = booking.details;
    const { auth } = usePage().props as { auth?: { user?: { id?: string } | null } };
    const isOwner = auth?.user?.id === booking.user?.id || true;

    const pnr = d.pnr || d.reference.replace('FLB-', '');
    const checkInOpens = new Date(new Date(d.travel_date).getTime() - 24 * 60 * 60 * 1000)
        .toISOString()
        .slice(0, 10);

    return (
        <AppLayout title="Booking confirmed">
            <Head title={`Booking ${d.reference}`} />
            <div className="mx-auto max-w-3xl px-4 py-8">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Booking confirmed</h1>
                <div className="mb-8 rounded-2xl border border-green-100 bg-green-50 p-6 dark:border-green-900/20 dark:bg-green-900/10 shadow-sm">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-3">
                            <CheckCircle2 className="mx-0 mb-0 h-14 w-14 text-green-500" />
                            <div>
                                <h2 className="text-xl font-bold text-gray-900 dark:text-white">Booking confirmed</h2>
                                <p className="mt-1 text-sm text-gray-500">
                                    Your seats are held and an e-ticket has been issued. Save your reference <span className="font-mono text-sky-600 dark:text-sky-400">{pnr}</span>.
                                </p>
                            </div>
                        </div>
                        <div className="text-right">
                            <span className="inline-flex items-center justify-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold capitalize text-green-800">
                                {booking.status}
                            </span>
                        </div>
                    </div>
                </div>

                {/* E-ticket card */}
                <div className="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800 shadow-sm">
                    <div className="flex items-center justify-between bg-sky-600 px-6 py-4 text-white">
                        <span className="flex items-center gap-2 font-semibold">
                            <Plane className="h-5 w-5" /> E-Ticket
                        </span>
                        <span className="font-mono text-lg tracking-wider">{pnr}</span>
                    </div>

                    <div className="p-6">
                        <div className="mb-6 grid grid-cols-1 justify-items-center gap-4 sm:grid-cols-[1fr_auto_1fr]">
                            <div className="text-center sm:text-left">
                                <p className="text-xs uppercase tracking-wide text-gray-400">Departure</p>
                                <p className="text-xl font-bold text-gray-900 dark:text-white">{d.departure_time ?? '--:--'}</p>
                                <p className="flex items-center gap-1 text-sm text-gray-500">
                                    <MapPin className="h-3.5 w-3.5" />{d.route?.split('→')[0]?.trim()}
                                </p>
                            </div>
                            <Plane className="hidden h-6 w-6 rotate-90 self-center text-sky-400 sm:block" />
                            <div className="text-center sm:text-right">
                                <p className="text-xs uppercase tracking-wide text-gray-400">Arrival</p>
                                <p className="text-xl font-bold text-gray-900 dark:text-white">{d.arrival_time ?? '--:--'}</p>
                                <p className="flex items-center justify-end gap-1 text-sm text-gray-500">
                                    {d.route?.split('→')[1]?.trim()} <MapPin className="h-3.5 w-3.5" />
                                </p>
                            </div>
                        </div>

                        <div className="grid grid-cols-2 gap-x-6 gap-y-3 border-t border-dashed border-gray-200 pt-4 text-sm dark:border-gray-600">
                            <Info label="Airline / Flight">{d.airline} · {d.flight_number}</Info>
                            <Info label="Travel date"><span className="inline-flex items-center gap-1"><CalendarDays className="h-3.5 w-3.5" />{d.travel_date}</span></Info>
                            <Info label="Cabin">{d.cabin_class ? d.cabin_class.replace(/_/g, ' ') : 'Economy'}</Info>
                            <Info label="Passengers"><span className="inline-flex items-center gap-1"><Users className="h-3.5 w-3.5" />{d.seat_count}</span></Info>
                            <Info label="Total fare">{formatPrice(Number(d.total_price), d.currency ?? 'USD')}</Info>
                            <Info label="Status">
                                <span className="rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium capitalize text-green-800">{booking.status}</span>
                            </Info>
                        </div>

                        <p className="mt-4 text-xs text-gray-500">No payment has been collected online for this booking.</p>

                        {/* Check-in */}
                        <div className="mt-6 rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm dark:border-gray-600 dark:bg-gray-700/30">
                            <h4 className="mb-2 flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                                <Clock className="h-4 w-4" /> Online check-in
                            </h4>
                            <p className="mb-2 text-xs text-gray-500">
                                Check-in opens <span className="font-medium text-gray-900 dark:text-white">{checkInOpens}</span> (24 hours before departure). You'll receive a reminder at {d.contact_email || booking.user?.email}.
                            </p>
                            <div className="flex flex-wrap gap-2">
                                <button
                                    onClick={() => window.print()}
                                    className="rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200"
                                >
                                    <Printer className="h-3.5 w-3.5 mr-2" /> Print ticket
                                </button>
                                <Link
                                    href="/flights"
                                    className="rounded-lg px-4 py-2.5 text-sm font-medium text-sky-600 hover:underline dark:text-sky-400"
                                >
                                    Book another flight
                                </Link>
                            </div>
                        </div>

                        {/* Passenger manifest */}
                        <div className="mt-6 border-t border-dashed border-gray-200 pt-4 dark:border-gray-600">
                            <p className="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">Passenger manifest</p>
                            <ol className="space-y-1">
                                {d.passengers?.map((p, i) => (
                                    <li key={i} className="flex justify-between rounded-md bg-gray-50 px-3 py-2 text-sm dark:bg-gray-700/40">
                                        <span className="text-gray-800 dark:text-gray-200">{i + 1}. {p.name}</span>
                                        {p.passport && <span className="font-mono text-xs text-gray-400">{p.passport}</span>}
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </div>

                    {/* Action bar */}
                    <div className="border-t border-dashed border-gray-200 bg-gray-50 px-6 py-4 text-center text-xs text-gray-500 dark:border-gray-600 dark:bg-gray-700/30">
                        Present this reference at check-in · Arrive 2 hours before departure
                    </div>
                </div>

                {/* Manage booking */}
                <div className="mt-8 rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800 shadow-sm">
                    <h3 className="mb-4 flex items-center gap-2 text-sm font-bold uppercase tracking-wide text-gray-500">
                        <LinkIcon className="h-3 w-3" /> Manage this booking
                    </h3>
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <ManageAction
                            icon={RefreshCcw}
                            label="Change flight"
                            desc="Modify dates or cabin before departure"
                            href="/flights"
                        />
                        <ManageAction
                            icon={Ticket}
                            label="Add baggage"
                            desc="Purchase extra checked baggage"
                            href="/flights"
                        />
                        <ManageAction
                            icon={CreditCard}
                            label="Receipt & invoice"
                            desc="Download your payment receipt"
                            href="/bookings"
                        />
                        {isOwner && (
                            <ManageAction
                                icon={LinkIcon}
                                label="Share itinerary"
                                desc="Send booking details to a contact"
                                href={`/flights/confirmation/${booking.id}`}
                            />
                        )}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

function Info({ label, children }: { label: string; children: React.ReactNode }) {
    return (
        <div>
            <p className="text-xs uppercase tracking-wide text-gray-400">{label}</p>
            <p className="font-medium text-gray-900 dark:text-white">{children}</p>
        </div>
    );
}

function ManageAction({
    icon: Icon,
    label,
    desc,
    href,
}: {
    icon: React.ElementType;
    label: string;
    desc: string;
    href: string;
}) {
    return (
        <Link
            href={href}
            className="flex flex-col items-start gap-2 rounded-xl border border-gray-200 bg-gray-50 p-4 hover:border-sky-300 hover:shadow-sm dark:border-gray-700 dark:bg-gray-800/50 transition"
        >
            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-sky-50 text-sky-600 dark:bg-sky-900/20 dark:text-sky-400">
                <Icon className="h-5 w-5" />
            </div>
            <p className="mt-3 text-sm font-semibold text-gray-900 dark:text-white">{label}</p>
            <p className="text-[10px] text-gray-500">{desc}</p>
        </Link>
    );
}
