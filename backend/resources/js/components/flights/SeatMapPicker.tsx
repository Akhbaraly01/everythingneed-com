import { useMemo } from 'react';
import { Badge, Empty } from './Ui';
import { money, titleCase, type SeatCell, type SeatMap } from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import { Armchair } from 'lucide-react';

interface Props {
    seatMap: SeatMap | null;
    cabinClass: string;
    /** seat_id of the seat already chosen for this passenger on this segment. */
    selectedSeatId?: string;
    onSelect: (seat: SeatCell) => void;
    passengerLabel: string;
}

/**
 * Interactive cabin map. The API returns rows keyed by cabin, so a single row
 * can contain seats from different cabins (mixed-class aircraft).
 */
export default function SeatMapPicker({ seatMap, cabinClass, selectedSeatId, onSelect, passengerLabel }: Props) {
    const rows = useMemo(() => seatMap?.cabins ?? [], [seatMap]);

    if (!seatMap || rows.length === 0) {
        return (
            <Empty
                icon={<Armchair className="h-8 w-8" />}
                title="No seat map published for this aircraft"
                hint="Seats will be assigned automatically at check-in."
            />
        );
    }

    return (
        <div>
            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                <p className="text-xs text-muted-foreground">
                    Choosing a seat for <span className="font-medium text-foreground">{passengerLabel}</span> ·{' '}
                    {seatMap.aircraft_type ?? 'Aircraft'} · {titleCase(cabinClass)} cabin
                </p>
                <div className="flex flex-wrap gap-1.5">
                    {seatMap.legend.map((l) => (
                        <Badge key={l.status} tone={l.status === 'available' ? 'good' : 'neutral'}>
                            <span className={cn(
                                'h-2 w-2 rounded-full',
                                l.status === 'available' ? 'bg-emerald-500' : l.status === 'selected' ? 'bg-sky-500' : 'bg-gray-400',
                            )} />
                            {l.label}
                        </Badge>
                    ))}
                </div>
            </div>

            <div className="max-h-[26rem] overflow-y-auto rounded-xl border border-border bg-background/60 p-3 sm:p-4">
                <div className="mx-auto w-fit">
                    <p className="mb-2 text-center text-[11px] font-semibold uppercase tracking-widest text-muted-foreground">
                        Front of aircraft
                    </p>
                    {rows.map((row) => {
                        const seats = Object.values(row.cabins)
                            .flat()
                            .sort((a, b) => a.column.localeCompare(b.column));
                        return (
                            <div key={row.row} className="mb-1.5 flex items-center gap-1">
                                <span className="w-6 shrink-0 text-center text-[11px] text-muted-foreground">{row.row}</span>
                                {seats.map((seat, index) => {
                                    const available = seat.status === 'available';
                                    const isSelected = seat.id === selectedSeatId;
                                    const premiumSeat = seat.price > 0 || seat.type !== 'standard';
                                    return (
                                        <span key={seat.id} className="inline-flex items-center">
                                            <button
                                                type="button"
                                                disabled={!available}
                                                title={`${seat.number} · ${seat.type.replace('_', ' ')} · ${money(seat.price)}`}
                                                onClick={() => onSelect(seat)}
                                                className={cn(
                                                    'flex h-8 w-8 items-center justify-center rounded-md border text-[10px] font-semibold transition sm:h-9 sm:w-9 sm:text-xs',
                                                    isSelected
                                                        ? 'border-primary bg-primary text-primary-foreground'
                                                        : available
                                                            ? premiumSeat
                                                                ? 'border-amber-300 bg-amber-50 text-amber-700 hover:border-primary dark:border-amber-800 dark:bg-amber-950/30'
                                                                : 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:border-primary dark:border-emerald-800 dark:bg-emerald-950/30'
                                                            : 'cursor-not-allowed border-border bg-muted text-muted-foreground opacity-60',
                                                )}
                                            >
                                                {seat.column}
                                            </button>
                                            {index === 2 && <span className="w-4 shrink-0" aria-hidden="true" />}
                                        </span>
                                    );
                                })}
                                <span className="w-6 shrink-0 text-center text-[11px] text-muted-foreground">{row.row}</span>
                            </div>
                        );
                    })}
                    <p className="mt-2 text-center text-[11px] uppercase tracking-widest text-muted-foreground">
                        Rear of aircraft
                    </p>
                </div>
            </div>
            {selectedSeatId && (
                <p className="mt-2 text-xs text-muted-foreground">
                    Selected: <span className="font-semibold text-foreground">
                        {rows.flatMap((r) => Object.values(r.cabins).flat()).find((s) => s.id === selectedSeatId)?.number}
                    </span>
                </p>
            )}
        </div>
    );
}
