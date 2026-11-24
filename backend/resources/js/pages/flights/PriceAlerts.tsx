import { useCallback, useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import AirportField from '@/components/flights/AirportField';
import { Badge, Busy, Empty, Notice, Panel, PanelTitle, Stat, inputClass, labelClass } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import {
    CABINS, FS_API, isoDate, money, shortDate,
    type PriceAlert, type ReferenceData, type SearchResponse, type WaitlistEntry,
} from '@/lib/flight-services';
import { toast } from 'sonner';
import { Bell, Trash2, Plus, Search, Clock3, ArrowRight } from 'lucide-react';

export default function PriceAlerts() {
    const query = typeof window !== 'undefined' ? new URLSearchParams(window.location.search) : new URLSearchParams();
    const [alerts, setAlerts] = useState<PriceAlert[]>([]);
    const [waitlists, setWaitlists] = useState<WaitlistEntry[]>([]);
    const [reference, setReference] = useState<ReferenceData | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [saving, setSaving] = useState(false);

    const [form, setForm] = useState({
        origin: query.get('origin') ?? '',
        destination: query.get('destination') ?? '',
        depart_from: isoDate(1),
        depart_to: isoDate(45),
        target_price: '',
        cabin_class: 'economy',
        trip_type: 'one_way',
        passengers: '1',
        notify_email: true,
        notify_in_app: true,
        include_nearby_airports: false,
    });

    const [waitOrigin, setWaitOrigin] = useState('');
    const [waitDestination, setWaitDestination] = useState('');
    const [waitDate, setWaitDate] = useState(isoDate(7));
    const [waitOptions, setWaitOptions] = useState<{ id: string; label: string }[]>([]);
    const [waitFlightId, setWaitFlightId] = useState('');

    const load = useCallback(() => {
        setLoading(true);
        Promise.all([
            api.get<{ data: PriceAlert[] }>(`${FS_API}/price-alerts`),
            api.get<{ data: WaitlistEntry[] }>(`${FS_API}/waitlists`),
            api.get<{ data: ReferenceData }>(`${FS_API}/reference-data`).catch(() => null),
        ])
            .then(([a, w, r]) => {
                setAlerts(a.data ?? []);
                setWaitlists(w.data ?? []);
                setReference(r?.data ?? null);
            })
            .catch((e: unknown) => setError(errorMessage(e, 'Could not load your alerts')))
            .finally(() => setLoading(false));
    }, []);

    useEffect(() => {
        load();
    }, [load]);

    const createAlert = async () => {
        setSaving(true);
        setError('');
        try {
            await api.post(`${FS_API}/price-alerts`, {
                origin: form.origin || undefined,
                destination: form.destination || undefined,
                depart_from: form.depart_from || undefined,
                depart_to: form.depart_to || undefined,
                target_price: form.target_price ? Number(form.target_price) : undefined,
                cabin_class: form.cabin_class,
                trip_type: form.trip_type,
                passengers: Number(form.passengers) || 1,
                notify_email: form.notify_email,
                notify_in_app: form.notify_in_app,
                include_nearby_airports: form.include_nearby_airports,
            });
            toast.success('Price alert created');
            setForm((f) => ({ ...f, target_price: '' }));
            load();
        } catch (e: unknown) {
            setError(errorMessage(e, 'Could not create the alert'));
        } finally {
            setSaving(false);
        }
    };

    const toggleAlert = async (alert: PriceAlert) => {
        try {
            await api.put(`${FS_API}/price-alerts/${alert.id}`, { is_active: !alert.is_active });
            toast.success(alert.is_active ? 'Alert paused' : 'Alert resumed');
            load();
        } catch (e: unknown) {
            toast.error(errorMessage(e, 'Could not update the alert'));
        }
    };

    const removeAlert = async (id: string) => {
        try {
            await api.del(`${FS_API}/price-alerts/${id}`);
            toast.success('Alert removed');
            load();
        } catch (e: unknown) {
            toast.error(errorMessage(e, 'Could not remove the alert'));
        }
    };

    const findWaitlistFlights = async () => {
        if (!waitOrigin || !waitDestination || !waitDate) {
            setError('Enter a route and date to find flights for the waitlist.');
            return;
        }
        setError('');
        try {
            const params = new URLSearchParams({
                origin: waitOrigin,
                destination: waitDestination,
                depart_date: waitDate,
                sort: 'cheapest',
            });
            const res = await api.get<{ data: SearchResponse }>(`${FS_API}/search?${params}`);
            const flights = res.data?.legs?.[0]?.flights ?? [];
            setWaitOptions(
                flights.map((f) => ({
                    id: f.id,
                    label: `${f.flight_number} · ${f.origin.code} → ${f.destination.code} · ${f.departure_time} · ${money(f.total_price, f.currency)}`,
                })),
            );
            setWaitFlightId(flights[0]?.id ?? '');
            if (flights.length === 0) setError('No schedules on that route and date.');
        } catch (e: unknown) {
            setError(errorMessage(e, 'Could not search flights'));
        }
    };

    const joinWaitlist = async () => {
        if (!waitFlightId) return;
        setSaving(true);
        try {
            await api.post(`${FS_API}/waitlists`, {
                flight_id: waitFlightId,
                travel_date: waitDate,
                cabin_class: 'economy',
                seats: 1,
            });
            toast.success('Added to the waitlist');
            setWaitFlightId('');
            setWaitOptions([]);
            load();
        } catch (e: unknown) {
            setError(errorMessage(e, 'Could not join the waitlist'));
        } finally {
            setSaving(false);
        }
    };

    const leaveWaitlist = async (id: string) => {
        try {
            await api.del(`${FS_API}/waitlists/${id}`);
            toast.success('Removed from the waitlist');
            load();
        } catch (e: unknown) {
            toast.error(errorMessage(e, 'Could not leave the waitlist'));
        }
    };

    return (
        <FlightShell
            title="Price alerts & waitlists"
            description="Track fares on any route, set a target price, and join a waitlist when a flight sells out."
            active="/flights/alerts"
            heroAside={
                <div className="flex gap-2">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Price alerts &amp; waitlists</h1>
                    <Badge tone="custom" className="bg-white/15 text-white">{alerts.length} alerts</Badge>
                    <Badge tone="custom" className="bg-white/15 text-white">{waitlists.length} waitlists</Badge>
                </div>
            }
        >
            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}
            {loading && <Busy />}

            {!loading && (
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <div className="space-y-6">
                        <Panel>
                            <PanelTitle title="Your price alerts" hint="Alerts are evaluated against live lowest fares by the operations console." />
                            {alerts.length === 0 ? (
                                <Empty
                                    icon={<Bell className="h-8 w-8" />}
                                    title="No alerts yet"
                                    hint="Create one below and we will watch the route for you."
                                />
                            ) : (
                                <div className="space-y-2">
                                    {alerts.map((alert) => (
                                        <div key={alert.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-background/60 p-3">
                                            <div className="min-w-0">
                                                <p className="text-sm font-semibold">
                                                    {alert.origin ?? 'Any'} → {alert.destination ?? 'Any'}
                                                    {alert.target_price !== null && (
                                                        <span className="ml-2 text-primary">under {money(alert.target_price)}</span>
                                                    )}
                                                </p>
                                                <p className="mt-0.5 text-xs text-muted-foreground">
                                                    {shortDate(alert.depart_from)} – {shortDate(alert.depart_to)} ·{' '}
                                                    {alert.cabin_class ?? 'Any cabin'} · {alert.passengers ?? 1} pax ·{' '}
                                                    {alert.notify_email ? 'email' : ''}{alert.notify_email && alert.notify_in_app ? ' + ' : ''}{alert.notify_in_app ? 'in-app' : ''}
                                                </p>
                                                {alert.last_triggered_at && (
                                                    <p className="mt-0.5 text-xs text-emerald-600">Last triggered {shortDate(alert.last_triggered_at)}</p>
                                                )}
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Badge tone={alert.is_active ? 'good' : 'neutral'}>{alert.is_active ? 'Active' : 'Paused'}</Badge>
                                                <button
                                                    type="button"
                                                    onClick={() => void toggleAlert(alert)}
                                                    className="rounded-lg border border-border px-2.5 py-1.5 text-xs hover:text-primary"
                                                >
                                                    {alert.is_active ? 'Pause' : 'Resume'}
                                                </button>
                                                <button
                                                    type="button"
                                                    aria-label="Delete alert"
                                                    onClick={() => void removeAlert(alert.id)}
                                                    className="rounded-lg border border-border p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30"
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </Panel>

                        <Panel>
                            <PanelTitle title="Sold-out flight waitlists" hint="We notify you when a seat is released on one of these flights." />
                            {waitlists.length === 0 ? (
                                <p className="text-sm text-muted-foreground">You are not on any waitlist.</p>
                            ) : (
                                <div className="space-y-2">
                                    {waitlists.map((w) => (
                                        <div key={w.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-background/60 p-3">
                                            <div>
                                                <p className="text-sm font-semibold">
                                                    {w.flight?.flight_number ?? 'Flight'} · {w.flight?.origin_code ?? '—'} → {w.flight?.destination_code ?? '—'}
                                                </p>
                                                <p className="text-xs text-muted-foreground">
                                                    {shortDate(w.travel_date)} · {w.seats} seat(s) · {w.cabin_class ?? 'Any cabin'}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Badge tone={w.status === 'waiting' ? 'warn' : 'neutral'}>{w.status}</Badge>
                                                <button
                                                    type="button"
                                                    aria-label="Leave waitlist"
                                                    onClick={() => void leaveWaitlist(w.id)}
                                                    className="rounded-lg border border-border p-1.5 text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30"
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </Panel>
                    </div>

                    <aside className="space-y-6">
                        <Panel>
                            <PanelTitle title="New price alert" />
                            <div className="space-y-3">
                                <AirportField id="al-origin" label="From" value={form.origin} onChange={(v) => setForm((f) => ({ ...f, origin: v }))} airports={reference?.airports} />
                                <AirportField id="al-destination" label="To" value={form.destination} onChange={(v) => setForm((f) => ({ ...f, destination: v }))} airports={reference?.airports} />
                                <div className="grid grid-cols-2 gap-2">
                                    <div>
                                        <label htmlFor="al-from" className={labelClass}>From date</label>
                                        <input id="al-from" type="date" min={isoDate()} className={inputClass} value={form.depart_from} onChange={(e) => setForm((f) => ({ ...f, depart_from: e.target.value }))} />
                                    </div>
                                    <div>
                                        <label htmlFor="al-to" className={labelClass}>To date</label>
                                        <input id="al-to" type="date" min={form.depart_from} className={inputClass} value={form.depart_to} onChange={(e) => setForm((f) => ({ ...f, depart_to: e.target.value }))} />
                                    </div>
                                </div>
                                <div>
                                    <label htmlFor="al-target" className={labelClass}>Target price (USD)</label>
                                    <input id="al-target" type="number" min={0} className={inputClass} placeholder="e.g. 450" value={form.target_price} onChange={(e) => setForm((f) => ({ ...f, target_price: e.target.value }))} />
                                </div>
                                <div className="grid grid-cols-2 gap-2">
                                    <div>
                                        <label htmlFor="al-cabin" className={labelClass}>Cabin</label>
                                        <select id="al-cabin" className={inputClass} value={form.cabin_class} onChange={(e) => setForm((f) => ({ ...f, cabin_class: e.target.value }))}>
                                            {CABINS.map((c) => <option key={c.code} value={c.code}>{c.label}</option>)}
                                        </select>
                                    </div>
                                    <div>
                                        <label htmlFor="al-pax" className={labelClass}>Passengers</label>
                                        <input id="al-pax" type="number" min={1} max={9} className={inputClass} value={form.passengers} onChange={(e) => setForm((f) => ({ ...f, passengers: e.target.value }))} />
                                    </div>
                                </div>
                                <label className="flex items-center gap-2 text-xs text-muted-foreground">
                                    <input type="checkbox" className="h-4 w-4 accent-primary" checked={form.include_nearby_airports} onChange={(e) => setForm((f) => ({ ...f, include_nearby_airports: e.target.checked }))} />
                                    Include nearby airports
                                </label>
                                <button
                                    type="button"
                                    disabled={saving}
                                    onClick={createAlert}
                                    className="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                                >
                                    <Plus className="h-4 w-4" /> Create alert
                                </button>
                            </div>
                        </Panel>

                        <Panel>
                            <PanelTitle title="Join a waitlist" hint="Find the flight, then join the waitlist for that date." />
                            <div className="space-y-3">
                                <AirportField id="wl-origin" label="From" value={waitOrigin} onChange={setWaitOrigin} airports={reference?.airports} />
                                <AirportField id="wl-destination" label="To" value={waitDestination} onChange={setWaitDestination} airports={reference?.airports} />
                                <div>
                                    <label htmlFor="wl-date" className={labelClass}>Travel date</label>
                                    <input id="wl-date" type="date" min={isoDate()} className={inputClass} value={waitDate} onChange={(e) => setWaitDate(e.target.value)} />
                                </div>
                                <button
                                    type="button"
                                    onClick={() => void findWaitlistFlights()}
                                    className="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-border py-2 text-sm font-medium hover:text-primary"
                                >
                                    <Search className="h-4 w-4" /> Find flights
                                </button>
                                {waitOptions.length > 0 && (
                                    <>
                                        <select
                                            aria-label="Flight to waitlist"
                                            className={inputClass}
                                            value={waitFlightId}
                                            onChange={(e) => setWaitFlightId(e.target.value)}
                                        >
                                            {waitOptions.map((o) => <option key={o.id} value={o.id}>{o.label}</option>)}
                                        </select>
                                        <button
                                            type="button"
                                            disabled={saving || !waitFlightId}
                                            onClick={() => void joinWaitlist()}
                                            className="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary py-2.5 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                                        >
                                            <Clock3 className="h-4 w-4" /> Join waitlist
                                        </button>
                                    </>
                                )}
                            </div>
                        </Panel>

                        <Panel>
                            <Stat label="Tip" value={<span className="text-sm font-medium">Use the fare calendar</span>} hint="It shows the cheapest dates at a glance." />
                            <Link href="/flights/calendar" className="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-primary">
                                Open fare calendar <ArrowRight className="h-4 w-4" />
                            </Link>
                        </Panel>
                    </aside>
                </div>
            )}
        </FlightShell>
    );
}
