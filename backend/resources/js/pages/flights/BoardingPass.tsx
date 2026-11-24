import { useEffect, useMemo, useState } from 'react';
import { Link } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import { Busy, Empty, Notice, Panel } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import { FS_API, shortDate, type BoardingPass as Pass } from '@/lib/flight-services';
import { Plane, QrCode, Printer, ArrowRight, Luggage } from 'lucide-react';

/** Deterministic Code-128-ish visual for an IATA BCBP string. */
function Barcode({ value }: { value: string }) {
    const bars = useMemo(() => {
        const source = value || 'M1';
        const out: { width: number; gap: number }[] = [];
        for (let i = 0; i < source.length * 4; i += 1) {
            const code = source.charCodeAt(i % source.length) + i * 7;
            out.push({ width: 1 + (code % 3), gap: 1 + ((code >> 2) % 3) });
        }
        return out;
    }, [value]);

    return (
        <div>
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Boarding passes</h1>
            <div className="flex h-16 items-end gap-[1px] overflow-hidden rounded bg-white px-2 py-1">
                {bars.map((bar, i) => (
                    <span
                        key={i}
                        className="h-full bg-slate-900"
                        style={{ width: `${bar.width}px`, marginRight: `${bar.gap}px` }}
                    />
                ))}
            </div>
            <p className="mt-1 break-all text-center font-mono text-[10px] text-muted-foreground">{value || '—'}</p>
        </div>
    );
}

function PassCard({ pass }: { pass: Pass }) {
    return (
        <div className="overflow-hidden rounded-2xl border border-border bg-card shadow-md">
            {/* Stub + main */}
            <div className="grid gap-0 sm:grid-cols-[minmax(0,1fr)_11rem]">
                <div className="p-5 sm:p-6">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                            <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <Plane className="h-5 w-5" />
                            </span>
                            <div>
                                <p className="text-sm font-bold">{pass.airline ?? 'Airline'}</p>
                                <p className="text-xs text-muted-foreground">{pass.flight_number} · {pass.aircraft ?? 'Aircraft'}</p>
                            </div>
                        </div>
                        <span className="rounded-full bg-primary/10 px-3 py-1 text-xs font-semibold text-primary">
                            BOARDING PASS
                        </span>
                    </div>

                    <div className="mt-6 flex items-center gap-4">
                        <div>
                            <p className="font-mono text-3xl font-bold">{pass.route.split('→')[0]?.trim() ?? '—'}</p>
                            <p className="text-xs text-muted-foreground">{pass.departure_time ?? '—'}</p>
                        </div>
                        <div className="flex flex-1 items-center gap-2">
                            <span className="h-px flex-1 bg-border" />
                            <Plane className="h-4 w-4 text-primary" />
                            <span className="h-px flex-1 bg-border" />
                        </div>
                        <div className="text-right">
                            <p className="font-mono text-3xl font-bold">{pass.route.split('→')[1]?.trim() ?? '—'}</p>
                            <p className="text-xs text-muted-foreground">{pass.arrival_time ?? '—'}</p>
                        </div>
                    </div>

                    <div className="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        {[
                            ['Passenger', pass.passenger],
                            ['Date', shortDate(pass.date)],
                            ['Boarding', pass.boarding_time ?? '—'],
                            ['Gate', pass.gate ?? '—'],
                            ['Seat', pass.seat ?? 'Auto'],
                            ['Terminal', pass.terminal ?? '—'],
                            ['Group', pass.boarding_group ?? '—'],
                            ['Cabin', pass.cabin ?? 'Economy'],
                        ].map(([label, value]) => (
                            <div key={label}>
                                <p className="text-[10px] uppercase tracking-wider text-muted-foreground">{label}</p>
                                <p className="mt-0.5 truncate text-sm font-semibold">{value}</p>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Tear-off stub */}
                <div className="relative border-t border-dashed border-border bg-muted/40 p-5 sm:border-l sm:border-t-0">
                    <p className="text-[10px] uppercase tracking-wider text-muted-foreground">PNR</p>
                    <p className="font-mono text-xl font-bold tracking-widest text-primary">{pass.pnr}</p>
                    <p className="mt-3 text-[10px] uppercase tracking-wider text-muted-foreground">Ticket</p>
                    <p className="font-mono text-xs">{pass.ticket_number ?? '—'}</p>
                    <p className="mt-3 text-[10px] uppercase tracking-wider text-muted-foreground">Flight</p>
                    <p className="text-sm font-semibold">{pass.flight_number}</p>
                    <div className="mt-4 flex items-center justify-center rounded-lg bg-white p-2">
                        <QrCode className="h-12 w-12 text-slate-900" />
                    </div>
                </div>
            </div>

            <div className="border-t border-dashed border-border p-5">
                <Barcode value={pass.barcode ?? ''} />
                <p className="mt-2 text-center text-[11px] text-muted-foreground">
                    IATA-style BCBP · Present this code and your travel document at the gate
                </p>
            </div>
        </div>
    );
}

export default function BoardingPasses({ pnr }: { pnr?: string }) {
    const [passes, setPasses] = useState<Pass[]>([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        if (!pnr) {
            setLoading(false);
            setError('No booking reference supplied.');
            return;
        }
        let active = true;
        api.get<{ data: Pass[] }>(`${FS_API}/orders/${encodeURIComponent(pnr)}/boarding-passes`)
            .then((res) => {
                if (active) setPasses(res.data ?? []);
            })
            .catch((e: unknown) => {
                if (active) setError(errorMessage(e, 'Could not load boarding passes'));
            })
            .finally(() => {
                if (active) setLoading(false);
            });
        return () => {
            active = false;
        };
    }, [pnr]);

    return (
        <FlightShell
            title="Boarding passes"
            description="Mobile passes for every checked-in passenger on this PNR. Print or save them for offline use."
            active="/flights/check-in"
            heroAside={pnr && (
                <div className="rounded-xl bg-white/15 px-4 py-3 font-mono text-sm tracking-widest backdrop-blur">
                    {pnr}
                </div>
            )}
        >
            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}
            {loading && <Busy label="Loading boarding passes…" />}

            {!loading && passes.length === 0 && !error && (
                <Empty
                    icon={<Luggage className="h-10 w-10" />}
                    title="No boarding passes yet"
                    hint="Check in first — passes are generated as soon as check-in completes."
                    action={
                        <Link href={`/flights/check-in?pnr=${pnr ?? ''}`} className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground">
                            Go to check-in <ArrowRight className="h-4 w-4" />
                        </Link>
                    }
                />
            )}

            {!loading && passes.length > 0 && (
                <div className="space-y-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <p className="text-sm text-muted-foreground">
                            {passes.length} pass{passes.length === 1 ? '' : 'es'} · arrive at the gate 40 minutes before departure
                        </p>
                        <button
                            type="button"
                            onClick={() => window.print()}
                            className="inline-flex items-center gap-2 rounded-lg border border-border bg-card px-4 py-2 text-sm font-medium hover:text-primary"
                        >
                            <Printer className="h-4 w-4" /> Print all
                        </button>
                    </div>
                    {passes.map((pass, i) => (
                        <PassCard key={`${pass.ticket_number}-${i}`} pass={pass} />
                    ))}
                    <Panel>
                        <p className="text-sm text-muted-foreground">
                            Need to change something?{' '}
                            <Link href={`/flights/manage?pnr=${pnr}`} className="font-medium text-primary underline">
                                Manage this booking
                            </Link>{' '}
                            or{' '}
                            <Link href="/flights/status" className="font-medium text-primary underline">
                                check live flight status
                            </Link>.
                        </p>
                    </Panel>
                </div>
            )}
        </FlightShell>
    );
}
