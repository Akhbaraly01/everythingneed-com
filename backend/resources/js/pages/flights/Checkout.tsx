import { useEffect, useMemo, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import SeatMapPicker from '@/components/flights/SeatMapPicker';
import { Badge, Busy, Notice, Panel, PanelTitle, Stat, inputClass, labelClass } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import {
    FS_API, clearSelection, isoDate, loadSelection, money, shortDate,
    titleCase,
    type Ancillary, type FlightDetail, type FlightOrder, type LoyaltyAccount,
    type SeatCell, type SelectedSegment, type TripType,
} from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import {
    Users, Armchair, Luggage, CreditCard, Check, ArrowLeft, ArrowRight,
    Plane, Ticket, ShieldCheck, Sparkles, AlertCircle,
} from 'lucide-react';

interface PassengerInput {
    passenger_type: 'adult' | 'child' | 'infant';
    title: string;
    first_name: string;
    last_name: string;
    date_of_birth: string;
    gender: string;
    nationality: string;
    passport_number: string;
    passport_expiry: string;
    frequent_flyer_number: string;
    meal_preference: string;
    special_assistance: string;
}

interface SeatChoice extends SeatCell {
    segment_index: number;
    passenger_index: number;
}

const STEPS = [
    { label: 'Passengers', icon: Users },
    { label: 'Seats', icon: Armchair },
    { label: 'Extras', icon: Luggage },
    { label: 'Payment', icon: CreditCard },
];

const emptyPassenger = (): PassengerInput => ({
    passenger_type: 'adult',
    title: '',
    first_name: '',
    last_name: '',
    date_of_birth: '',
    gender: '',
    nationality: '',
    passport_number: '',
    passport_expiry: '',
    frequent_flyer_number: '',
    meal_preference: '',
    special_assistance: '',
});

export default function FlightCheckout({ flight_id }: { flight_id?: string }) {
    const shared = usePage().props as {
        auth?: { email?: string; phone?: string; name?: string; user?: { email?: string } } | null;
    };
    const authName = shared.auth?.name ?? '';
    const [first, ...rest] = authName.split(' ');

    const [segments, setSegments] = useState<SelectedSegment[]>([]);
    const [details, setDetails] = useState<FlightDetail[]>([]);
    const [loading, setLoading] = useState(true);
    const [loadError, setLoadError] = useState('');
    const [step, setStep] = useState(0);
    const [submitting, setSubmitting] = useState(false);
    const [error, setError] = useState('');
    const [confirmed, setConfirmed] = useState<{ order: FlightOrder; mode: 'issued' | 'assisted' } | null>(null);

    const [passengers, setPassengers] = useState<PassengerInput[]>([
        { ...emptyPassenger(), first_name: first ?? '', last_name: rest.join(' ') || '' },
    ]);
    const [contactEmail, setContactEmail] = useState(shared.auth?.email ?? '');
    const [contactPhone, setContactPhone] = useState(shared.auth?.phone ?? '');
    const [seatChoices, setSeatChoices] = useState<SeatChoice[]>([]);
    const [activeSeatSegment, setActiveSeatSegment] = useState(0);
    const [activeSeatPassenger, setActiveSeatPassenger] = useState(0);
    const [extras, setExtras] = useState<Record<string, number>>({});
    const [promo, setPromo] = useState('');
    const [miles, setMiles] = useState('');
    const [loyalty, setLoyalty] = useState<LoyaltyAccount | null>(null);

    useEffect(() => {
        let active = true;
        const stored = loadSelection();
        const fallback = flight_id
            ? [{ flight_id, fare_id: '', travel_date: isoDate(7) }]
            : [];

        const effective = stored.length > 0 ? stored : fallback;
        if (effective.length === 0) {
            setLoading(false);
            setLoadError('No flights selected. Start a new search to choose your itinerary.');
            return () => {
                active = false;
            };
        }

        Promise.all(
            effective.map((s) =>
                api.get<{ data: FlightDetail }>(`${FS_API}/flights/${encodeURIComponent(s.flight_id)}`),
            ),
        )
            .then((responses) => {
                if (!active) return;
                const resolvedDetails = responses.map((r) => r.data);
                setDetails(resolvedDetails);
                setSegments(
                    effective.map((s, i) => ({
                        ...s,
                        fare_id: s.fare_id || resolvedDetails[i]?.fares?.[0]?.id || '',
                    })),
                );
            })
            .catch((e: unknown) => {
                if (active) setLoadError(errorMessage(e, 'Could not load your selected flights'));
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        api.get<{ data: LoyaltyAccount }>(`${FS_API}/loyalty`)
            .then((res) => {
                if (active) setLoyalty(res.data ?? null);
            })
            .catch(() => undefined);

        return () => {
            active = false;
        };
    }, [flight_id]);

    const tripType: TripType = useMemo(() => {
        if (segments.length <= 1) return 'one_way';
        if (segments.length === 2 && details.length === 2) {
            const a = details[0];
            const b = details[1];
            if (a.destination_code === b.origin_code && a.origin_code === b.destination_code) return 'return';
        }
        return 'multi_city';
    }, [segments.length, details]);

    const ancillaries: Ancillary[] = useMemo(
        () => details[0]?.ancillaries ?? [],
        [details],
    );

    const estimate = useMemo(() => {
        const multiplier = (p: PassengerInput) =>
            p.passenger_type === 'infant' ? 0.1 : p.passenger_type === 'child' ? 0.75 : 1;
        const passengerFactor = passengers.reduce((sum, p) => sum + multiplier(p), 0);

        let fares = 0;
        details.forEach((detail, i) => {
            const fareId = segments[i]?.fare_id;
            const fare = detail.fares.find((f) => f.id === fareId) ?? detail.fares[0];
            if (fare) fares += Number(fare.total_price) * passengerFactor;
        });

        const seats = seatChoices.reduce((sum, s) => sum + Number(s.price), 0);
        const extrasTotal = ancillaries.reduce(
            (sum, a) => sum + Number(a.price) * (extras[a.id] ?? 0),
            0,
        );
        const subtotal = fares + seats + extrasTotal;
        const code = promo.trim().toUpperCase();
        const promoDiscount =
            code === 'FLY10' ? subtotal * 0.1
                : code === 'WELCOME25' ? Math.min(25, subtotal)
                    : code === 'ENMILES' ? subtotal * 0.05
                        : 0;
        const milesDiscount = Math.min(
            Number(miles) || 0,
            loyalty?.miles_balance ?? 0,
            Math.floor((subtotal - promoDiscount) * 0.5 * 100),
        ) / 100;

        return {
            fares, seats, extras: extrasTotal, subtotal,
            discount: promoDiscount + milesDiscount,
            total: Math.max(0, subtotal - promoDiscount - milesDiscount),
        };
    }, [details, segments, passengers, seatChoices, ancillaries, extras, promo, miles, loyalty]);

    const patchPassenger = (index: number, value: Partial<PassengerInput>) =>
        setPassengers((list) => list.map((p, i) => (i === index ? { ...p, ...value } : p)));

    const chooseSeat = (seat: SeatCell) => {
        setSeatChoices((list) => {
            const without = list.filter(
                (s) => !(s.segment_index === activeSeatSegment && s.passenger_index === activeSeatPassenger)
                    && s.id !== seat.id,
            );
            return [...without, { ...seat, segment_index: activeSeatSegment, passenger_index: activeSeatPassenger }];
        });
    };

    const validateStep = (): string => {
        if (step === 0) {
            if (!contactEmail.includes('@')) return 'Enter a valid contact email for your tickets.';
            if (passengers.some((p) => !p.first_name.trim() || !p.last_name.trim())) {
                return 'Every passenger needs a first and last name exactly as on their passport.';
            }
        }
        return '';
    };

    const next = () => {
        const message = validateStep();
        if (message) {
            setError(message);
            return;
        }
        setError('');
        setStep((s) => Math.min(3, s + 1));
    };

    const submit = async () => {
        setSubmitting(true);
        setError('');
        try {
            const payload = {
                trip_type: tripType,
                contact_email: contactEmail,
                contact_phone: contactPhone,
                segments: segments.map((s) => ({
                    flight_id: s.flight_id,
                    fare_id: s.fare_id,
                    travel_date: s.travel_date,
                })),
                passengers,
                seats: seatChoices.map((s) => ({
                    segment_index: s.segment_index,
                    passenger_index: s.passenger_index,
                    seat_id: s.id,
                })),
                ancillaries: ancillaries
                    .filter((a) => (extras[a.id] ?? 0) > 0)
                    .map((a) => ({ ancillary_id: a.id, passenger_index: 0, quantity: extras[a.id] })),
                promo_code: promo.trim() || undefined,
                miles_to_redeem: Number(miles) || undefined,
                loyalty_account: loyalty?.membership_number,
            };

            const created = await api.post<{ data: FlightOrder }>(`${FS_API}/orders`, payload);
            const pnr = created.data.pnr;
            const paid = await api.post<{ data: FlightOrder }>(
                `${FS_API}/orders/${encodeURIComponent(pnr)}/confirm`,
                { payment_method: 'card' },
            );
            clearSelection();
            setConfirmed({
                order: paid.data ?? created.data,
                mode: paid.data?.status === 'payment_pending' ? 'assisted' : 'issued',
            });
        } catch (e: unknown) {
            setError(errorMessage(e, 'Checkout could not be completed'));
        } finally {
            setSubmitting(false);
        }
    };

    if (confirmed) {
        const confirmedOrder = confirmed.order;
        if (confirmed.mode === 'assisted') {
            return (
                <FlightShell
                    title="Booking request received"
                    description="Your booking request has been recorded with the travel desk."
                    active="/flights/my-trips"
                >
                    <Panel>
                        <div className="flex flex-col items-center py-6 text-center">
                            <span className="flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                                <ShieldCheck className="h-7 w-7" />
                            </span>
                            <h2 className="mt-4 text-xl font-bold">Booking request received</h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Online payment is not yet available for flight bookings. Our travel desk will confirm
                                payment and issue your ticket, then send the confirmation to {confirmedOrder.contact_email}.
                            </p>
                            <div className="mt-5 rounded-xl border border-dashed border-amber-400/40 bg-amber-50/50 px-8 py-4 dark:bg-amber-950/30">
                                <p className="text-xs uppercase tracking-widest text-muted-foreground">Request reference</p>
                                <p className="mt-1 font-mono text-3xl font-bold tracking-[0.3em] text-amber-700 dark:text-amber-300">{confirmedOrder.pnr}</p>
                            </div>
                            <div className="mt-5 grid w-full gap-2 text-left sm:grid-cols-3">
                                <Stat label="Route" value={confirmedOrder.route} />
                                <Stat label="Total due" value={money(confirmedOrder.total_amount, confirmedOrder.currency)} />
                                <Stat label="Passengers" value={confirmedOrder.passenger_count} />
                            </div>
                            <div className="mt-6 flex flex-wrap justify-center gap-2">
                                <Link href="/flights/my-trips" className="rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground">
                                    View my trips
                                </Link>
                                <Link href={`/flights/manage?pnr=${confirmedOrder.pnr}`} className="rounded-lg border border-border px-4 py-2.5 text-sm font-medium">
                                    Manage booking
                                </Link>
                            </div>
                        </div>
                    </Panel>
                </FlightShell>
            );
        }

        return (
            <FlightShell
                title="Your tickets are issued"
                description="Your PNR is the single reference for every part of this trip."
                active="/flights/my-trips"
            >
                <Panel>
                    <div className="flex flex-col items-center py-6 text-center">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Your tickets are issued</h1>
                        <span className="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                            <Check className="h-7 w-7" />
                        </span>
                        <h2 className="mt-4 text-xl font-bold">Booking confirmed</h2>
                        <p className="mt-1 text-sm text-muted-foreground">
                            A confirmation has been sent to {confirmedOrder.contact_email}.
                        </p>
                        <div className="mt-5 rounded-xl border border-dashed border-primary/40 bg-primary/5 px-8 py-4">
                            <p className="text-xs uppercase tracking-widest text-muted-foreground">Booking reference (PNR)</p>
                            <p className="mt-1 font-mono text-3xl font-bold tracking-[0.3em] text-primary">{confirmedOrder.pnr}</p>
                        </div>
                        <div className="mt-5 grid w-full gap-2 text-left sm:grid-cols-3">
                            <Stat label="Route" value={confirmedOrder.route} />
                            <Stat label="Total paid" value={money(confirmedOrder.total_amount, confirmedOrder.currency)} />
                            <Stat label="Passengers" value={confirmedOrder.passenger_count} />
                        </div>
                        <div className="mt-6 flex flex-wrap justify-center gap-2">
                            <Link href="/flights/my-trips" className="rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground">
                                View my trips
                            </Link>
                                                            <Link href={`/flights/manage?pnr=${confirmedOrder.pnr}`} className="rounded-lg border border-border px-4 py-2.5 text-sm font-medium">
                                Manage booking
                            </Link>
                            <Link href="/flights/check-in" className="rounded-lg border border-border px-4 py-2.5 text-sm font-medium">
                                Check in later
                            </Link>
                        </div>
                    </div>
                </Panel>
            </FlightShell>
        );
    }

    return (
        <FlightShell
            title="Complete your booking"
            description="Passenger details, seat selection, extras and secure payment. Your fare is held for 30 minutes."
            active="/flights/results"
        >
            {loadError && <Notice tone="error">{loadError}</Notice>}
            {loading && <Busy />}

            {!loading && !loadError && (
                <>
                    {/* Stepper */}
                    <div className="mb-5 flex gap-1 overflow-x-auto rounded-xl border border-border bg-card p-2">
                        {STEPS.map((s, i) => (
                            <button
                                key={s.label}
                                type="button"
                                onClick={() => i < step && setStep(i)}
                                disabled={i > step}
                                className={cn(
                                    'flex min-w-[7rem] flex-1 items-center justify-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition sm:text-sm',
                                    i === step ? 'bg-primary text-primary-foreground' : i < step ? 'bg-primary/10 text-primary' : 'text-muted-foreground',
                                )}
                            >
                                {i < step ? <Check className="h-4 w-4" /> : <s.icon className="h-4 w-4" />}
                                {s.label}
                            </button>
                        ))}
                    </div>

                    <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                        <div className="min-w-0 space-y-5">
                            {error && <Notice tone="error"><span className="inline-flex items-center gap-1.5"><AlertCircle className="h-4 w-4" />{error}</span></Notice>}

                            {/* Itinerary recap */}
                            <Panel>
                                <PanelTitle title="Your itinerary" hint={`${titleCase(tripType)} · ${segments.length} flight${segments.length === 1 ? '' : 's'}`} />
                                <div className="space-y-2">
                                    {details.map((detail, i) => {
                                        const fare = detail.fares.find((f) => f.id === segments[i]?.fare_id) ?? detail.fares[0];
                                        return (
                                            <div key={detail.id} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-background/60 p-3">
                                                <div className="min-w-0">
                                                    <p className="text-sm font-semibold">
                                                        {detail.origin_code} → {detail.destination_code}{' '}
                                                        <span className="font-normal text-muted-foreground">· {detail.flight_number}</span>
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {shortDate(segments[i]?.travel_date)} · {detail.departure_time}–{detail.arrival_time} ·{' '}
                                                        {detail.airline} · {fare?.name ?? 'Standard'}
                                                    </p>
                                                </div>
                                                <Badge tone="info">{money(fare?.total_price ?? 0, detail.currency)} / adult</Badge>
                                            </div>
                                        );
                                    })}
                                </div>
                            </Panel>

                            {/* Step 0 — passengers */}
                            {step === 0 && (
                                <>
                                    <Panel>
                                        <PanelTitle
                                            title="Passenger details"
                                            hint="Names must match the travel document exactly."
                                            action={
                                                <button
                                                    type="button"
                                                    disabled={passengers.length >= 9}
                                                    onClick={() => setPassengers((list) => [...list, emptyPassenger()])}
                                                    className="rounded-lg border border-border px-3 py-1.5 text-xs font-medium hover:text-primary disabled:opacity-50"
                                                >
                                                    + Add passenger
                                                </button>
                                            }
                                        />
                                        <div className="space-y-4">
                                            {passengers.map((p, i) => (
                                                <div key={i} className="rounded-lg border border-border bg-background/50 p-3 sm:p-4">
                                                    <div className="mb-3 flex items-center justify-between">
                                                        <h3 className="text-sm font-semibold">Passenger {i + 1}</h3>
                                                        {passengers.length > 1 && (
                                                            <button
                                                                type="button"
                                                                onClick={() => setPassengers((list) => list.filter((_, n) => n !== i))}
                                                                className="text-xs text-red-600 hover:underline"
                                                            >
                                                                Remove
                                                            </button>
                                                        )}
                                                    </div>
                                                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                                        <div>
                                                            <label htmlFor={`p-type-${i}`} className={labelClass}>Type</label>
                                                            <select
                                                                id={`p-type-${i}`}
                                                                className={inputClass}
                                                                value={p.passenger_type}
                                                                onChange={(e) => patchPassenger(i, { passenger_type: e.target.value as PassengerInput['passenger_type'] })}
                                                            >
                                                                <option value="adult">Adult</option>
                                                                <option value="child">Child</option>
                                                                <option value="infant">Infant</option>
                                                            </select>
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-title-${i}`} className={labelClass}>Title</label>
                                                            <select
                                                                id={`p-title-${i}`}
                                                                className={inputClass}
                                                                value={p.title}
                                                                onChange={(e) => patchPassenger(i, { title: e.target.value })}
                                                            >
                                                                <option value="">—</option>
                                                                {['Mr', 'Ms', 'Mrs', 'Mx', 'Dr', 'Master'].map((t) => <option key={t}>{t}</option>)}
                                                            </select>
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-gender-${i}`} className={labelClass}>Gender</label>
                                                            <select
                                                                id={`p-gender-${i}`}
                                                                className={inputClass}
                                                                value={p.gender}
                                                                onChange={(e) => patchPassenger(i, { gender: e.target.value })}
                                                            >
                                                                <option value="">Prefer not to say</option>
                                                                <option value="male">Male</option>
                                                                <option value="female">Female</option>
                                                                <option value="other">Other</option>
                                                            </select>
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-first-${i}`} className={labelClass}>First name *</label>
                                                            <input id={`p-first-${i}`} className={inputClass} value={p.first_name} onChange={(e) => patchPassenger(i, { first_name: e.target.value })} />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-last-${i}`} className={labelClass}>Last name *</label>
                                                            <input id={`p-last-${i}`} className={inputClass} value={p.last_name} onChange={(e) => patchPassenger(i, { last_name: e.target.value })} />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-dob-${i}`} className={labelClass}>Date of birth</label>
                                                            <input id={`p-dob-${i}`} type="date" max={isoDate(-1)} className={inputClass} value={p.date_of_birth} onChange={(e) => patchPassenger(i, { date_of_birth: e.target.value })} />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-nat-${i}`} className={labelClass}>Nationality</label>
                                                            <input id={`p-nat-${i}`} className={inputClass} placeholder="e.g. Ghanaian" value={p.nationality} onChange={(e) => patchPassenger(i, { nationality: e.target.value })} />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-passport-${i}`} className={labelClass}>Passport number</label>
                                                            <input id={`p-passport-${i}`} className={inputClass} value={p.passport_number} onChange={(e) => patchPassenger(i, { passport_number: e.target.value })} />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-expiry-${i}`} className={labelClass}>Passport expiry</label>
                                                            <input id={`p-expiry-${i}`} type="date" className={inputClass} value={p.passport_expiry} onChange={(e) => patchPassenger(i, { passport_expiry: e.target.value })} />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-ff-${i}`} className={labelClass}>Frequent flyer number</label>
                                                            <input id={`p-ff-${i}`} className={inputClass} value={p.frequent_flyer_number} onChange={(e) => patchPassenger(i, { frequent_flyer_number: e.target.value })} />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`p-meal-${i}`} className={labelClass}>Meal preference</label>
                                                            <select
                                                                id={`p-meal-${i}`}
                                                                className={inputClass}
                                                                value={p.meal_preference}
                                                                onChange={(e) => patchPassenger(i, { meal_preference: e.target.value })}
                                                            >
                                                                <option value="">No preference</option>
                                                                {['Standard', 'Vegetarian', 'Vegan', 'Halal', 'Kosher', 'Gluten free', 'Child meal'].map((m) => <option key={m}>{m}</option>)}
                                                            </select>
                                                        </div>
                                                        <div className="sm:col-span-2 lg:col-span-3">
                                                            <label htmlFor={`p-assist-${i}`} className={labelClass}>Special assistance</label>
                                                            <input
                                                                id={`p-assist-${i}`}
                                                                className={inputClass}
                                                                placeholder="Wheelchair, service animal, travelling with infants…"
                                                                value={p.special_assistance}
                                                                onChange={(e) => patchPassenger(i, { special_assistance: e.target.value })}
                                                            />
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </Panel>

                                    <Panel>
                                        <PanelTitle title="Contact details" hint="Tickets, schedule changes and refunds go here." />
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div>
                                                <label htmlFor="co-email" className={labelClass}>Email *</label>
                                                <input id="co-email" type="email" className={inputClass} value={contactEmail} onChange={(e) => setContactEmail(e.target.value)} />
                                            </div>
                                            <div>
                                                <label htmlFor="co-phone" className={labelClass}>Phone</label>
                                                <input id="co-phone" className={inputClass} value={contactPhone} onChange={(e) => setContactPhone(e.target.value)} />
                                            </div>
                                        </div>
                                    </Panel>
                                </>
                            )}

                            {/* Step 1 — seats */}
                            {step === 1 && (
                                <Panel>
                                    <PanelTitle title="Choose seats" hint="Seat prices are added to the order. Skip to get an automatic assignment at check-in." />
                                    <div className="mb-4 flex flex-wrap gap-2">
                                        {segments.map((_, i) => (
                                            <button
                                                key={i}
                                                type="button"
                                                onClick={() => setActiveSeatSegment(i)}
                                                className={cn(
                                                    'rounded-full border px-3 py-1.5 text-xs font-medium',
                                                    activeSeatSegment === i ? 'border-primary bg-primary text-primary-foreground' : 'border-border',
                                                )}
                                            >
                                                Flight {i + 1}: {details[i]?.origin_code} → {details[i]?.destination_code}
                                            </button>
                                        ))}
                                    </div>
                                    <div className="mb-4 flex flex-wrap gap-2">
                                        {passengers.map((p, i) => (
                                            <button
                                                key={i}
                                                type="button"
                                                onClick={() => setActiveSeatPassenger(i)}
                                                className={cn(
                                                    'rounded-full border px-3 py-1.5 text-xs',
                                                    activeSeatPassenger === i ? 'border-primary bg-primary/10 font-semibold text-primary' : 'border-border text-muted-foreground',
                                                )}
                                            >
                                                {p.first_name || `Passenger ${i + 1}`}
                                                {seatChoices.find((s) => s.segment_index === activeSeatSegment && s.passenger_index === i)?.number
                                                    ? ` · ${seatChoices.find((s) => s.segment_index === activeSeatSegment && s.passenger_index === i)?.number}`
                                                    : ''}
                                            </button>
                                        ))}
                                    </div>
                                    <SeatMapPicker
                                        seatMap={details[activeSeatSegment]?.seat_map ?? null}
                                        cabinClass={segments[activeSeatSegment]?.fare_id
                                            ? details[activeSeatSegment]?.fares.find((f) => f.id === segments[activeSeatSegment].fare_id)?.cabin_class ?? 'economy'
                                            : 'economy'}
                                        selectedSeatId={seatChoices.find((s) => s.segment_index === activeSeatSegment && s.passenger_index === activeSeatPassenger)?.id}
                                        onSelect={chooseSeat}
                                        passengerLabel={passengers[activeSeatPassenger]?.first_name || `Passenger ${activeSeatPassenger + 1}`}
                                    />
                                    {seatChoices.length > 0 && (
                                        <p className="mt-3 text-xs text-muted-foreground">
                                            {seatChoices.map((s) => `Flight ${s.segment_index + 1}: ${s.number} (${money(s.price)})`).join(' · ')}
                                        </p>
                                    )}
                                </Panel>
                            )}

                            {/* Step 2 — extras */}
                            {step === 2 && (
                                <Panel>
                                    <PanelTitle title="Baggage & extras" hint="Add only what you need — everything is priced per passenger or per bag." />
                                    {ancillaries.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">No ancillaries published for this itinerary yet.</p>
                                    ) : (
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            {ancillaries.map((a) => (
                                                <div key={a.id} className="flex items-start justify-between gap-3 rounded-lg border border-border bg-background/60 p-3">
                                                    <div className="min-w-0">
                                                        <p className="text-sm font-semibold">{a.name}</p>
                                                        <p className="mt-0.5 text-xs text-muted-foreground">{a.description}</p>
                                                        <Badge tone="neutral" className="mt-2">{titleCase(a.type)}</Badge>
                                                    </div>
                                                    <div className="shrink-0 text-right">
                                                        <p className="text-sm font-bold text-primary">{money(a.price, a.currency)}</p>
                                                        <div className="mt-2 flex items-center justify-end gap-2">
                                                            <button
                                                                type="button"
                                                                aria-label={`Remove one ${a.name}`}
                                                                onClick={() => setExtras((e) => ({ ...e, [a.id]: Math.max(0, (e[a.id] ?? 0) - 1) }))}
                                                                className="h-7 w-7 rounded-full border border-border"
                                                            >−</button>
                                                            <span className="w-5 text-center text-sm">{extras[a.id] ?? 0}</span>
                                                            <button
                                                                type="button"
                                                                aria-label={`Add one ${a.name}`}
                                                                onClick={() => setExtras((e) => ({ ...e, [a.id]: Math.min(a.max_quantity, (e[a.id] ?? 0) + 1) }))}
                                                                className="h-7 w-7 rounded-full border border-border"
                                                            >+</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </Panel>
                            )}

                            {/* Step 3 — payment */}
                            {step === 3 && (
                                <>
                                    <Panel>
                                        <PanelTitle title="Discounts & miles" hint="Promo codes FLY10, WELCOME25 and ENMILES are active on this platform." />
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <div>
                                                <label htmlFor="co-promo" className={labelClass}>Promo code</label>
                                                <input id="co-promo" className={inputClass} placeholder="FLY10" value={promo} onChange={(e) => setPromo(e.target.value.toUpperCase())} />
                                            </div>
                                            <div>
                                                <label htmlFor="co-miles" className={labelClass}>
                                                    Redeem miles {loyalty ? `(balance ${loyalty.miles_balance.toLocaleString()})` : ''}
                                                </label>
                                                <input
                                                    id="co-miles"
                                                    type="number"
                                                    min={0}
                                                    className={inputClass}
                                                    placeholder="0"
                                                    value={miles}
                                                    onChange={(e) => setMiles(e.target.value)}
                                                />
                                            </div>
                                        </div>
                                    </Panel>
                                    <Panel>
                                        <PanelTitle title="Payment" hint="In demo environments a booking reference is issued instantly; no card is charged. In production the travel desk confirms payment before issuing tickets." />
                                        <div className="rounded-lg border border-border bg-background/60 p-4">
                                            <div className="flex items-center gap-3">
                                                <CreditCard className="h-5 w-5 text-primary" />
                                                <div>
                                                    <p className="text-sm font-semibold">Secure card payment</p>
                                                    <p className="text-xs text-muted-foreground">
                                                        Payment reference is generated on confirmation. A legacy booking record is also written so /bookings stays in sync.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                        <p className="mt-3 flex items-center gap-1.5 text-xs text-muted-foreground">
                                            <ShieldCheck className="h-3.5 w-3.5" /> Fares, seats and extras are re-validated on the server before ticketing.
                                        </p>
                                    </Panel>
                                    <Panel>
                                        <PanelTitle title="Review" />
                                        <ul className="space-y-2 text-sm">
                                            <li className="flex justify-between gap-3"><span className="text-muted-foreground">Passengers</span><span>{passengers.length} · {contactEmail}</span></li>
                                            <li className="flex justify-between gap-3"><span className="text-muted-foreground">Seats</span><span>{seatChoices.map((s) => s.number).join(', ') || 'Auto-assigned'}</span></li>
                                            <li className="flex justify-between gap-3"><span className="text-muted-foreground">Extras</span><span>{Object.values(extras).reduce((a, b) => a + b, 0)} item(s)</span></li>
                                            <li className="flex justify-between gap-3"><span className="text-muted-foreground">Promo / miles</span><span>{promo || '—'} {miles ? `· ${miles} miles` : ''}</span></li>
                                        </ul>
                                    </Panel>
                                </>
                            )}

                            {/* Navigation */}
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <button
                                    type="button"
                                    onClick={() => (step === 0 ? window.history.back() : setStep((s) => s - 1))}
                                    className="inline-flex items-center gap-1.5 rounded-lg border border-border px-4 py-2.5 text-sm font-medium"
                                >
                                    <ArrowLeft className="h-4 w-4" /> {step === 0 ? 'Back to results' : 'Previous'}
                                </button>
                                {step < 3 ? (
                                    <button
                                        type="button"
                                        onClick={next}
                                        className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground"
                                    >
                                        Continue <ArrowRight className="h-4 w-4" />
                                    </button>
                                ) : (
                                    <button
                                        type="button"
                                        disabled={submitting}
                                        onClick={submit}
                                        className="inline-flex items-center gap-1.5 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                                    >
                                        {submitting ? 'Issuing tickets…' : `Pay ${money(estimate.total)}`}
                                        <Ticket className="h-4 w-4" />
                                    </button>
                                )}
                            </div>
                        </div>

                        {/* Price summary rail */}
                        <aside className="lg:sticky lg:top-4 lg:self-start">
                            <Panel>
                                <PanelTitle title="Price summary" hint="Estimated — the server recalculates at checkout." />
                                <dl className="space-y-2 text-sm">
                                    <div className="flex justify-between"><dt className="text-muted-foreground">Fares & taxes</dt><dd>{money(estimate.fares)}</dd></div>
                                    <div className="flex justify-between"><dt className="text-muted-foreground">Seats</dt><dd>{money(estimate.seats)}</dd></div>
                                    <div className="flex justify-between"><dt className="text-muted-foreground">Extras</dt><dd>{money(estimate.extras)}</dd></div>
                                    {estimate.discount > 0 && (
                                        <div className="flex justify-between text-emerald-600"><dt>Discounts</dt><dd>−{money(estimate.discount)}</dd></div>
                                    )}
                                    <div className="flex justify-between border-t border-border pt-3 text-base font-bold">
                                        <dt>Total</dt><dd className="text-primary">{money(estimate.total)}</dd>
                                    </div>
                                </dl>
                                <div className="mt-4 space-y-2 border-t border-border pt-4 text-xs text-muted-foreground">
                                    <p className="flex items-start gap-1.5"><Plane className="mt-0.5 h-3.5 w-3.5 shrink-0" /> {details.map((d) => d.flight_number).join(' · ')}</p>
                                    <p className="flex items-start gap-1.5"><Sparkles className="mt-0.5 h-3.5 w-3.5 shrink-0" /> Earn miles on this booking</p>
                                    <p className="flex items-start gap-1.5"><ShieldCheck className="mt-0.5 h-3.5 w-3.5 shrink-0" /> Free 30-minute fare hold</p>
                                </div>
                            </Panel>
                        </aside>
                    </div>
                </>
            )}
        </FlightShell>
    );
}
