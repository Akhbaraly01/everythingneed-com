import { type ReactNode } from 'react';
import { Badge, Panel } from './Ui';
import { money, orderTone, shortDate, titleCase, type FlightOrder } from '@/lib/flight-services';
import { Plane, Users, Luggage, Receipt, Armchair, Ticket } from 'lucide-react';

/** Read-only, reusable PNR presentation used by My Trips, Manage and Check-in. */
export default function OrderView({
    order,
    actions,
}: {
    order: FlightOrder;
    actions?: ReactNode;
}) {
    const currency = order.currency || 'USD';

    return (
        <div className="space-y-4">
            <Panel>
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p className="text-xs uppercase tracking-widest text-muted-foreground">Booking reference</p>
                        <p className="mt-1 font-mono text-2xl font-bold tracking-[0.25em] text-primary">{order.pnr}</p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            {order.route} · {shortDate(order.departure_date)}
                            {order.return_date ? ` → ${shortDate(order.return_date)}` : ''} · {titleCase(order.trip_type)}
                        </p>
                    </div>
                    <div className="text-right">
                        <Badge tone="custom" className={orderTone(order.status)}>
                            {titleCase(order.status)}
                        </Badge>
                        <p className="mt-2 text-sm font-semibold">{money(order.total_amount, currency)}</p>
                        <p className="text-xs text-muted-foreground">{titleCase(order.payment_status)}</p>
                    </div>
                </div>
                {actions && <div className="mt-4 flex flex-wrap gap-2 border-t border-border pt-4">{actions}</div>}
            </Panel>

            <div className="grid gap-4 lg:grid-cols-2">
                <Panel>
                    <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
                        <Plane className="h-4 w-4 text-primary" /> Flight segments
                    </h3>
                    <div className="space-y-2">
                        {order.segments.map((s) => (
                            <div key={s.id} className="rounded-lg border border-border bg-background/60 p-3">
                                <div className="flex items-center justify-between gap-2">
                                    <p className="text-sm font-semibold">{s.origin} → {s.destination}</p>
                                    <Badge tone={s.status === 'cancelled' ? 'bad' : 'good'}>{titleCase(s.status)}</Badge>
                                </div>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {s.flight_number} · {shortDate(s.travel_date)} · {s.departure_time ?? '—'}–{s.arrival_time ?? '—'} ·{' '}
                                    {titleCase(s.cabin_class)} · {s.fare_code}
                                </p>
                                <p className="mt-1 text-xs font-medium">{money(s.total_price, currency)}</p>
                            </div>
                        ))}
                    </div>
                </Panel>

                <Panel>
                    <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
                        <Users className="h-4 w-4 text-primary" /> Passengers & tickets
                    </h3>
                    <div className="space-y-2">
                        {order.passengers.map((p) => (
                            <div key={p.id} className="flex items-start justify-between gap-2 rounded-lg border border-border bg-background/60 p-3">
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium">{p.full_name ?? `${p.first_name} ${p.last_name}`}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {titleCase(p.passenger_type)} · {p.ticket_number ?? 'Ticket pending'}
                                    </p>
                                </div>
                                <div className="shrink-0 text-right">
                                    <Badge tone={p.checked_in ? 'good' : 'neutral'}>
                                        <Armchair className="h-3 w-3" /> {p.seat_number ?? 'Auto seat'}
                                    </Badge>
                                    {p.checked_in && (
                                        <p className="mt-1 flex items-center justify-end gap-1 text-[11px] text-emerald-600">
                                            <Ticket className="h-3 w-3" /> Checked in · Group {p.boarding_group ?? '—'}
                                        </p>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                </Panel>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                <Panel>
                    <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
                        <Receipt className="h-4 w-4 text-primary" /> Price breakdown
                    </h3>
                    <dl className="space-y-1.5 text-sm">
                        <div className="flex justify-between"><dt className="text-muted-foreground">Fares</dt><dd>{money(order.fare_total, currency)}</dd></div>
                        <div className="flex justify-between"><dt className="text-muted-foreground">Taxes</dt><dd>{money(order.tax_total, currency)}</dd></div>
                        <div className="flex justify-between"><dt className="text-muted-foreground">Seats</dt><dd>{money(order.seat_total, currency)}</dd></div>
                        <div className="flex justify-between"><dt className="text-muted-foreground">Extras</dt><dd>{money(order.ancillary_total, currency)}</dd></div>
                        {order.discount_total > 0 && (
                            <div className="flex justify-between text-emerald-600"><dt>Discounts / miles</dt><dd>−{money(order.discount_total, currency)}</dd></div>
                        )}
                        <div className="flex justify-between border-t border-border pt-2 font-semibold"><dt>Total</dt><dd>{money(order.total_amount, currency)}</dd></div>
                    </dl>
                    <p className="mt-3 text-xs text-muted-foreground">
                        Miles used {order.miles_used.toLocaleString()} · earned {order.miles_earned.toLocaleString()}
                        {order.promo_code ? ` · promo ${order.promo_code}` : ''}
                    </p>
                </Panel>

                <Panel>
                    <h3 className="mb-3 flex items-center gap-2 text-sm font-semibold">
                        <Luggage className="h-4 w-4 text-primary" /> Extras & refunds
                    </h3>
                    {order.ancillaries.length === 0 && order.refunds.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No extras or refund requests on this booking.</p>
                    ) : (
                        <div className="space-y-2">
                            {order.ancillaries.map((a) => (
                                <div key={a.id} className="flex justify-between gap-2 text-sm">
                                    <span className="text-muted-foreground">{a.name} × {a.quantity}</span>
                                    <span>{money(a.total_price, currency)}</span>
                                </div>
                            ))}
                            {order.refunds.map((r) => (
                                <div key={r.id} className="flex items-center justify-between gap-2 rounded-lg border border-border bg-background/60 p-2.5 text-sm">
                                    <span>
                                        Refund · {titleCase(r.status)}
                                        <span className="ml-1 text-xs text-muted-foreground">{r.reason ?? ''}</span>
                                    </span>
                                    <span className="font-medium">{money(r.amount, r.currency)}</span>
                                </div>
                            ))}
                        </div>
                    )}
                    {order.check_in_opens_at && (
                        <p className="mt-3 text-xs text-muted-foreground">
                            Online check-in opens {new Date(order.check_in_opens_at).toLocaleString()}.
                        </p>
                    )}
                </Panel>
            </div>
        </div>
    );
}
