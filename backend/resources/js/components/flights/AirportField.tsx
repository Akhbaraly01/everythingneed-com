import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { api } from '@/lib/api';
import { type Airport, FS_API } from '@/lib/flight-services';
import { inputClass, labelClass } from './Ui';
import { MapPin, Plane } from 'lucide-react';
import { cn } from '@/lib/utils';

interface Props {
    id: string;
    label: string;
    value: string;
    onChange: (code: string) => void;
    placeholder?: string;
    /** Preloaded airport list from /reference-data; avoids a request per keystroke. */
    airports?: Airport[];
}

/** IATA/city/airport autocomplete backed by the live airports endpoint. */
export default function AirportField({ id, label, value, onChange, placeholder, airports }: Props) {
    const [query, setQuery] = useState(value);
    const [open, setOpen] = useState(false);
    const [remote, setRemote] = useState<Airport[]>([]);
    const [loading, setLoading] = useState(false);
    const [highlight, setHighlight] = useState(0);
    const boxRef = useRef<HTMLDivElement>(null);

    useEffect(() => setQuery(value), [value]);

    useEffect(() => {
        const onDocClick = (e: MouseEvent) => {
            if (boxRef.current && !boxRef.current.contains(e.target as Node)) setOpen(false);
        };
        document.addEventListener('mousedown', onDocClick);
        return () => document.removeEventListener('mousedown', onDocClick);
    }, []);

    useEffect(() => {
        const term = query.trim();
        if (!open || term.length === 0) return;
        if (airports && airports.length > 0) return;

        const timer = window.setTimeout(async () => {
            setLoading(true);
            try {
                const res = await api.get<{ data: Airport[] }>(
                    `${FS_API}/airports?${new URLSearchParams({ q: term, limit: '12' })}`,
                );
                setRemote(res.data ?? []);
            } catch {
                setRemote([]);
            } finally {
                setLoading(false);
            }
        }, 220);
        return () => window.clearTimeout(timer);
    }, [query, open, airports]);

    const options = useMemo(() => {
        const source = airports && airports.length > 0 ? airports : remote;
        const term = query.trim().toLowerCase();
        if (!term) return source.slice(0, 8);
        return source
            .filter((a) =>
                [a.iata_code, a.city, a.name, a.country, a.icao_code ?? '']
                    .some((v) => v.toLowerCase().includes(term)),
            )
            .slice(0, 10);
    }, [airports, remote, query]);

    const choose = useCallback(
        (airport: Airport) => {
            onChange(airport.iata_code);
            setQuery(airport.iata_code);
            setOpen(false);
        },
        [onChange],
    );

    return (
        <div ref={boxRef} className="relative">
            <label htmlFor={id} className={labelClass}>{label}</label>
            <div className="relative">
                <MapPin className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <input
                    id={id}
                    autoComplete="off"
                    className={cn(inputClass, 'pl-9 pr-9 uppercase')}
                    value={query}
                    placeholder={placeholder ?? 'City or airport code'}
                    onFocus={() => setOpen(true)}
                    onChange={(e) => {
                        setQuery(e.target.value);
                        setOpen(true);
                        setHighlight(0);
                        const normalized = e.target.value.trim().toUpperCase();
                        onChange(normalized.length <= 3 ? normalized : '');
                    }}
                    onBlur={() => {
                        // Keep the typed code even if the user never picks a suggestion.
                        const normalized = query.trim().toUpperCase();
                        onChange(normalized.slice(0, 3));
                    }}
                    onKeyDown={(e) => {
                        if (!open) return;
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            setHighlight((h) => Math.min(h + 1, options.length - 1));
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            setHighlight((h) => Math.max(h - 1, 0));
                        } else if (e.key === 'Enter' && options[highlight]) {
                            e.preventDefault();
                            choose(options[highlight]);
                        } else if (e.key === 'Escape') {
                            setOpen(false);
                        }
                    }}
                />
                <Plane className="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            </div>

            {open && query.trim().length > 0 && (
                <div className="absolute z-30 mt-1 max-h-72 w-full min-w-[16rem] overflow-y-auto rounded-lg border border-border bg-card p-1 shadow-xl">
                    {loading && <p className="px-3 py-2 text-xs text-muted-foreground">Searching airports…</p>}
                    {!loading && options.length === 0 && (
                        <p className="px-3 py-2 text-xs text-muted-foreground">
                            No airport found. You can still use a 3-letter IATA code.
                        </p>
                    )}
                    {options.map((airport, i) => (
                        <button
                            key={airport.id}
                            type="button"
                            onMouseDown={(e) => e.preventDefault()}
                            onClick={() => choose(airport)}
                            className={cn(
                                'flex w-full items-center justify-between gap-3 rounded-md px-3 py-2 text-left text-sm transition',
                                i === highlight ? 'bg-primary/10 text-primary' : 'hover:bg-muted',
                            )}
                        >
                            <span className="min-w-0">
                                <span className="block truncate font-medium">
                                    {airport.city} · {airport.name}
                                </span>
                                <span className="block truncate text-xs text-muted-foreground">
                                    {airport.country} {airport.icao_code ? `· ${airport.icao_code}` : ''}
                                </span>
                            </span>
                            <span className="shrink-0 rounded bg-muted px-2 py-1 font-mono text-xs font-semibold">
                                {airport.iata_code}
                            </span>
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
