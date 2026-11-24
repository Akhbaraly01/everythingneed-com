/**
 * Flight Services front-end contract.
 *
 * Every field here mirrors the JSON emitted by the modern retailing API
 * (Modules/Rides/Http/Controllers/FlightSearchController.php and
 * FlightOrderController.php). Keeping the contract in one place stops the
 * eleven Flight Services pages from drifting apart.
 */

export const FS_API = '/api/flight-services';

export type TripType = 'one_way' | 'return' | 'multi_city';
export type SortMode = 'best' | 'cheapest' | 'fastest' | 'earliest' | 'latest';

export interface Airport {
    id: string;
    iata_code: string;
    icao_code: string | null;
    name: string;
    city: string;
    country: string;
    country_code: string;
    timezone: string | null;
    latitude: number | null;
    longitude: number | null;
    nearby_group: string | null;
    terminals: string[] | null;
    is_active: boolean;
}

export interface Airline {
    id: string;
    iata_code: string;
    icao_code: string | null;
    name: string;
    country: string | null;
    alliance: string | null;
    logo_url: string | null;
    website: string | null;
    loyalty_programme: string | null;
    baggage_policy: Record<string, number> | null;
    rating: number | null;
    is_low_cost: boolean;
    is_active: boolean;
}

export interface ReferenceData {
    airports: Airport[];
    airlines: Airline[];
    cabin_classes: { code: string; label: string }[];
    ancillary_types: { code: string; label: string }[];
    trip_types: TripType[];
    sort_options: SortMode[];
    passenger_types: string[];
}

export interface FlightStatus {
    code: string;
    delay_minutes: number;
    gate: string | null;
    baggage_belt: string | null;
    estimated_departure: string | null;
    estimated_arrival: string | null;
    message: string | null;
}

export interface FareFamily {
    id: string;
    flight_id: string;
    code: string;
    name: string;
    cabin_class: string;
    description: string | null;
    base_price: number;
    taxes: number;
    total_price: number;
    currency: string;
    checked_baggage_kg: number;
    carry_on_kg: number;
    seat_selection_included: boolean;
    meal_included: boolean;
    priority_boarding: boolean;
    lounge_access: boolean;
    refundable: boolean;
    changeable: boolean;
    change_fee: number;
    cancellation_fee: number;
    miles_multiplier: number;
    seats_left: number;
    amenities: string[] | null;
    is_active: boolean;
    conditions?: Record<string, string>;
}

export interface FareSummary {
    id: string;
    code: string;
    name: string;
    base_price: number;
    taxes: number;
    total_price: number;
    conditions: Record<string, string> | string[] | null;
    seats_left: number;
}

/** Compact fare-family row returned by the search endpoint (not the full entity). */
export interface OfferFareFamily {
    id: string;
    code: string;
    name: string;
    cabin_class: string;
    total_price: number;
    conditions: Record<string, string>;
}

export interface AirportPoint {
    code: string;
    city: string;
    name: string;
    terminal: string | null;
    timezone: string | null;
}

export interface FlightOffer {
    id: string;
    flight_number: string;
    airline: string;
    airline_code: string | null;
    airline_logo: string | null;
    alliance: string | null;
    operated_by: string | null;
    aircraft_type: string | null;
    origin: AirportPoint;
    destination: AirportPoint;
    departure_time: string;
    arrival_time: string;
    duration_minutes: number;
    duration_label: string;
    stops: number;
    via_airports: string[];
    terminals: { origin: string | null; destination: string | null };
    travel_date: string;
    cabin_class: string;
    fare: FareSummary;
    fare_families: OfferFareFamily[];
    per_adult: number;
    total_price: number;
    currency: string;
    baggage: { checked_kg: number; carry_on_kg: number };
    amenities: {
        wifi: boolean;
        meal: boolean;
        entertainment: boolean;
        power: boolean;
        list: string[];
    };
    carbon_kg: number;
    on_time_percentage: number;
    seats_available: number;
    status: FlightStatus;
    emissions_vs_average_pct: number;
    score: number;
}

export interface SearchLegResult {
    sequence: number;
    origin: string;
    destination: string;
    date: string;
    flights: FlightOffer[];
}

export interface SearchResponse {
    trip_type: TripType;
    passengers: { adults: number; children: number; infants: number };
    seat_count: number;
    cabin_class: string;
    currency: string;
    legs: SearchLegResult[];
    cheapest_total: number | null;
}

export interface SearchMeta {
    leg_count: number;
    nearby_airports: boolean;
    flexible_days: number;
    sort: SortMode;
}

export interface CalendarDay {
    date: string;
    weekday: string;
    price: number | null;
    currency: string;
    available: boolean;
    is_lowest: boolean;
    is_high: boolean;
}

export interface FareCalendar {
    origin: string;
    destination: string;
    from: string;
    to: string;
    days: CalendarDay[];
    lowest: number | null;
    cheapest_dates: CalendarDay[];
}

export interface InsightPoint {
    recorded_on: string;
    travel_date: string;
    price: number;
}

export interface PriceInsights {
    route: string;
    travel_date: string;
    current_price: number | null;
    typical_price: number | null;
    lowest_observed: number | null;
    delta_percent: number | null;
    recommendation: string;
    confidence: string;
    history: InsightPoint[];
    cheapest_weekday: string | null;
    message: string;
}

export interface SeatCell {
    id: string;
    number: string;
    column: string;
    type: string;
    price: number;
    status: string;
    characteristics: string[];
}

export interface SeatRow {
    row: number;
    cabins: Record<string, SeatCell[]>;
}

export interface SeatMap {
    flight_id: string;
    aircraft_type: string | null;
    cabins: SeatRow[];
    legend: { status: string; label: string }[];
}

export interface Ancillary {
    id: string;
    flight_id: string | null;
    type: string;
    code: string;
    name: string;
    description: string | null;
    price: number;
    currency: string;
    unit: string;
    max_quantity: number;
    metadata: Record<string, unknown> | null;
    is_active: boolean;
}

export interface FlightDetail {
    id: string;
    flight_number: string;
    airline: string;
    airline_code: string | null;
    origin_city: string;
    origin_code: string;
    destination_city: string;
    destination_code: string;
    departure_time: string;
    arrival_time: string;
    duration_minutes: number;
    duration_label?: string;
    route_label?: string;
    price: string;
    seats_available: number;
    days_of_week?: number[] | null;
    stops?: number;
    aircraft_type: string | null;
    gate: string | null;
    origin_terminal: string | null;
    destination_terminal: string | null;
    cabin_classes: string[];
    amenities: string[];
    carrier_alliance: string | null;
    operated_by: string | null;
    codeshare: string[];
    checked_baggage_kg: number;
    carry_on_kg: number;
    meals_included: boolean;
    wifi_available: boolean;
    entertainment: boolean;
    power_outlets: boolean;
    carbon_kg: number;
    on_time_percentage: number;
    taxes: string;
    currency: string;
    refundable: boolean;
    changeable: boolean;
    change_fee: string;
    status: FlightStatus;
    check_in_opens_hours: number;
    fares: FareFamily[];
    fare_families: FareFamily[];
    seats: {
        id: string;
        seat_number: string;
        seat_row: number;
        seat_column: string;
        cabin_class: string;
        seat_type: string;
        price: number;
        status: string;
        characteristics: string[];
    }[];
    ancillaries: Ancillary[];
    seat_map: SeatMap;
    origin_airport: Airport | null;
    destination_airport: Airport | null;
    airline_profile: Airline | null;
}

export interface StatusRecord {
    id: string;
    flight_number: string;
    airline: string;
    route: string;
    date: string;
    scheduled_departure: string;
    scheduled_arrival: string;
    status: FlightStatus;
    history: { status: string; message: string | null; created_at?: string }[];
}

export interface OrderSegment {
    id: string;
    order_id: string;
    flight_id: string;
    fare_id: string;
    sequence: number;
    travel_date: string;
    cabin_class: string;
    fare_code: string;
    base_price: number;
    taxes: number;
    total_price: number;
    status: string;
    origin: string;
    destination: string;
    departure_time: string | null;
    arrival_time: string | null;
    flight_number: string;
    snapshot: Record<string, unknown> | null;
}

export interface OrderPassenger {
    id: string;
    order_id: string;
    passenger_type: string;
    title: string | null;
    first_name: string;
    last_name: string;
    date_of_birth: string | null;
    nationality: string | null;
    passport_number: string | null;
    frequent_flyer_number: string | null;
    meal_preference: string | null;
    special_assistance: string | null;
    ticket_number: string | null;
    seat_number: string | null;
    boarding_group: string | null;
    checked_in_at: string | null;
    boarding_pass_code: string | null;
    full_name?: string;
    checked_in?: boolean;
}

export interface OrderAncillary {
    id: string;
    order_id: string;
    passenger_id: string | null;
    ancillary_id: string | null;
    name: string;
    quantity: number;
    total_price: number;
}

export interface OrderRefund {
    id: string;
    order_id: string;
    amount: number;
    currency: string;
    status: string;
    reason: string | null;
    created_at: string;
}

export interface FlightOrder {
    id: string;
    pnr: string;
    user_id: string;
    trip_type: TripType;
    status: string;
    payment_status: string;
    contact_email: string;
    contact_phone: string | null;
    origin: string;
    destination: string;
    departure_date: string;
    return_date: string | null;
    cabin_class: string;
    passenger_count: number;
    currency: string;
    fare_total: number;
    tax_total: number;
    ancillary_total: number;
    seat_total: number;
    discount_total: number;
    total_amount: number;
    miles_used: number;
    miles_earned: number;
    promo_code: string | null;
    loyalty_account: string | null;
    expires_at: string | null;
    confirmed_at: string | null;
    ticketed_at: string | null;
    cancelled_at: string | null;
    created_at: string;
    route: string;
    can_cancel: boolean;
    can_check_in: boolean;
    check_in_opens_at: string | null;
    boarding_pass_available: boolean;
    segments: OrderSegment[];
    passengers: OrderPassenger[];
    ancillaries: OrderAncillary[];
    refunds: OrderRefund[];
}

export interface BoardingPass {
    passenger: string;
    ticket_number: string | null;
    pnr: string;
    flight_number: string | null;
    airline: string | null;
    aircraft: string | null;
    route: string;
    date: string | null;
    departure_time: string | null;
    arrival_time: string | null;
    gate: string | null;
    terminal: string | null;
    seat: string | null;
    cabin: string | null;
    boarding_group: string | null;
    boarding_time: string | null;
    barcode: string | null;
}

export interface PriceAlert {
    id: string;
    user_id: string;
    origin: string | null;
    destination: string | null;
    depart_from: string | null;
    depart_to: string | null;
    return_date: string | null;
    trip_type: string | null;
    cabin_class: string | null;
    passengers: number | null;
    target_price: number | null;
    include_nearby_airports: boolean;
    notify_email: boolean;
    notify_in_app: boolean;
    is_active: boolean;
    last_triggered_at: string | null;
    created_at: string;
}

export interface WaitlistEntry {
    id: string;
    flight_id: string;
    travel_date: string;
    cabin_class: string | null;
    seats: number;
    status: string;
    created_at: string;
    flight?: {
        id: string;
        flight_number: string;
        airline: string;
        origin_code: string;
        destination_code: string;
    } | null;
}

export interface LoyaltyTransaction {
    id: string;
    type: string;
    miles: number;
    description: string | null;
    created_at: string;
}

export interface LoyaltyAccount {
    id: string;
    user_id: string;
    membership_number: string;
    airline_code: string | null;
    miles_balance: number;
    lifetime_miles: number;
    status_credits: number;
    tier: string;
    tier_label: string;
    next_tier: { tier: string; label: string; miles_needed: number } | null;
    miles_value: number;
    transactions: LoyaltyTransaction[];
}

// ── Search state shared by Search → Results → Checkout ───────────────────

export interface SearchLeg {
    origin: string;
    destination: string;
    date: string;
}

export interface SearchState {
    trip_type: TripType;
    origin: string;
    destination: string;
    depart_date: string;
    return_date: string;
    legs: SearchLeg[];
    adults: number;
    children: number;
    infants: number;
    cabin_class: string;
    stops: string;
    max_price: string;
    max_duration: string;
    airlines: string[];
    departure_window: string;
    nearby_airports: boolean;
    flexible_days: number;
    sort: SortMode;
}

export interface SelectedSegment {
    flight_id: string;
    fare_id: string;
    travel_date: string;
}

export const CABINS = [
    { code: 'economy', label: 'Economy' },
    { code: 'premium_economy', label: 'Premium Economy' },
    { code: 'business', label: 'Business' },
    { code: 'first', label: 'First' },
];

export const SORTS: { code: SortMode; label: string }[] = [
    { code: 'best', label: 'Best value' },
    { code: 'cheapest', label: 'Cheapest' },
    { code: 'fastest', label: 'Fastest' },
    { code: 'earliest', label: 'Earliest departure' },
    { code: 'latest', label: 'Latest departure' },
];

export const DEPARTURE_WINDOWS = [
    { code: 'early_morning', label: '00:00 – 06:00' },
    { code: 'morning', label: '06:00 – 12:00' },
    { code: 'afternoon', label: '12:00 – 18:00' },
    { code: 'evening', label: '18:00 – 21:00' },
    { code: 'night', label: '21:00 – 24:00' },
];

export const FLIGHT_NAV = [
    { href: '/flights', label: 'Search', icon: 'search' },
    { href: '/flights/results', label: 'Results', icon: 'list' },
    { href: '/flights/calendar', label: 'Fare calendar', icon: 'calendar' },
    { href: '/flights/status', label: 'Flight status', icon: 'activity' },
    { href: '/flights/manage', label: 'Manage booking', icon: 'ticket' },
    { href: '/flights/check-in', label: 'Check-in', icon: 'check' },
    { href: '/flights/my-trips', label: 'My trips', icon: 'briefcase' },
    { href: '/flights/alerts', label: 'Price alerts', icon: 'bell' },
    { href: '/flights/loyalty', label: 'Miles & rewards', icon: 'award' },
];

export function isoDate(offsetDays = 0): string {
    const d = new Date();
    d.setDate(d.getDate() + offsetDays);
    return d.toISOString().slice(0, 10);
}

export function defaultSearchState(): SearchState {
    return {
        trip_type: 'one_way',
        origin: '',
        destination: '',
        depart_date: isoDate(7),
        return_date: isoDate(14),
        legs: [
            { origin: '', destination: '', date: isoDate(7) },
            { origin: '', destination: '', date: isoDate(12) },
        ],
        adults: 1,
        children: 0,
        infants: 0,
        cabin_class: 'economy',
        stops: '',
        max_price: '',
        max_duration: '',
        airlines: [],
        departure_window: '',
        nearby_airports: false,
        flexible_days: 0,
        sort: 'best',
    };
}

/** Serialise the search state into the query string the retailing API expects. */
export function searchToQuery(state: SearchState): string {
    const p = new URLSearchParams();
    p.set('trip_type', state.trip_type);

    if (state.trip_type === 'multi_city') {
        state.legs.slice(0, 6).forEach((leg, i) => {
            if (!leg.origin && !leg.destination && !leg.date) return;
            p.set(`legs[${i}][origin]`, leg.origin.toUpperCase());
            p.set(`legs[${i}][destination]`, leg.destination.toUpperCase());
            p.set(`legs[${i}][date]`, leg.date);
        });
    } else {
        if (state.origin) p.set('origin', state.origin.toUpperCase());
        if (state.destination) p.set('destination', state.destination.toUpperCase());
        if (state.depart_date) p.set('depart_date', state.depart_date);
        if (state.trip_type === 'return' && state.return_date) {
            p.set('return_date', state.return_date);
        }
    }

    p.set('adults', String(state.adults));
    if (state.children) p.set('children', String(state.children));
    if (state.infants) p.set('infants', String(state.infants));
    p.set('cabin_class', state.cabin_class);
    if (state.stops) p.set('stops', state.stops);
    if (state.max_price) p.set('max_price', state.max_price);
    if (state.max_duration) p.set('max_duration', state.max_duration);
    state.airlines.forEach((a) => p.append('airlines[]', a));
    if (state.departure_window) p.set('departure_window', state.departure_window);
    if (state.nearby_airports) p.set('nearby_airports', '1');
    if (state.flexible_days) p.set('flexible_days', String(state.flexible_days));
    p.set('sort', state.sort);
    return p.toString();
}

/** Rebuild a search state from the browser URL so Results is linkable. */
export function searchFromQuery(query: string): SearchState {
    const p = new URLSearchParams(query);
    const base = defaultSearchState();
    const tripType = (p.get('trip_type') as TripType) || 'one_way';
    const legs = base.legs.map((leg, i) => ({
        origin: p.get(`legs[${i}][origin]`) ?? leg.origin,
        destination: p.get(`legs[${i}][destination]`) ?? leg.destination,
        date: p.get(`legs[${i}][date]`) ?? leg.date,
    }));

    return {
        ...base,
        trip_type: ['one_way', 'return', 'multi_city'].includes(tripType) ? tripType : 'one_way',
        origin: p.get('origin') ?? '',
        destination: p.get('destination') ?? '',
        depart_date: p.get('depart_date') ?? base.depart_date,
        return_date: p.get('return_date') ?? base.return_date,
        legs,
        adults: Number(p.get('adults')) || 1,
        children: Number(p.get('children')) || 0,
        infants: Number(p.get('infants')) || 0,
        cabin_class: p.get('cabin_class') ?? 'economy',
        stops: p.get('stops') ?? '',
        max_price: p.get('max_price') ?? '',
        max_duration: p.get('max_duration') ?? '',
        airlines: p.getAll('airlines[]'),
        departure_window: p.get('departure_window') ?? '',
        nearby_airports: p.get('nearby_airports') === '1',
        flexible_days: Number(p.get('flexible_days')) || 0,
        sort: (p.get('sort') as SortMode) || 'best',
    };
}

export function money(amount: number | string | null | undefined, currency = 'USD'): string {
    const n = Number(amount ?? 0);
    if (!Number.isFinite(n)) return '—';
    try {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency,
            maximumFractionDigits: 2,
        }).format(n);
    } catch {
        return `${currency} ${n.toFixed(2)}`;
    }
}

export function shortDate(value: string | null | undefined): string {
    if (!value) return '—';
    const d = new Date(value.length === 10 ? `${value}T00:00:00` : value);
    if (Number.isNaN(d.getTime())) return value;
    return d.toLocaleDateString('en-US', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
}

export function duration(minutes: number): string {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    return h ? `${h}h ${m ? `${m}m` : ''}`.trim() : `${m}m`;
}

export function statusTone(code: string): string {
    switch (code) {
        case 'scheduled':
        case 'on_time':
            return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300';
        case 'delayed':
            return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
        case 'cancelled':
            return 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300';
        case 'landed':
        case 'arrived':
            return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
        case 'boarding':
        case 'departed':
        case 'diverted':
            return 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300';
        default:
            return 'bg-muted text-muted-foreground';
    }
}

export function orderTone(status: string): string {
    if (['ticketed', 'confirmed', 'completed', 'checked_in'].includes(status)) {
        return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300';
    }
    if (['cancelled', 'refunded', 'expired'].includes(status)) {
        return 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300';
    }
    return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
}

export function titleCase(value: string | null | undefined): string {
    if (!value) return '—';
    return value.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
}

/** Selections travel from Results → Checkout in sessionStorage, not in a URL. */
const SELECTION_KEY = 'flight-services:selection';

export function saveSelection(segments: SelectedSegment[]): void {
    try {
        sessionStorage.setItem(SELECTION_KEY, JSON.stringify(segments));
    } catch {
        // Storage may be blocked in private mode; Checkout falls back to query params.
    }
}

export function loadSelection(): SelectedSegment[] {
    try {
        const raw = sessionStorage.getItem(SELECTION_KEY);
        if (!raw) return [];
        const parsed: unknown = JSON.parse(raw);
        return Array.isArray(parsed) ? (parsed as SelectedSegment[]) : [];
    } catch {
        return [];
    }
}

export function clearSelection(): void {
    try {
        sessionStorage.removeItem(SELECTION_KEY);
    } catch {
        // no-op
    }
}
