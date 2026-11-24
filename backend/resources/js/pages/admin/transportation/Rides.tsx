import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

interface AdminRide {
    id: string;
    service_type: string | null;
    service_name: string | null;
    status: string;
    pickup_address: string;
    dropoff_address: string;
    fare: number | null;
    currency: string | null;
    quoted_price: number | null;
    cargo_weight_kg: number | null;
    quantity: number | null;
    scheduled_date: string | null;
    scheduled_for: string | null;
    created_at: string;
    rider_name: string | null;
    rider_email: string | null;
}

const STATUS_LABELS: Record<string, string> = {
    requested: 'Requested',
    quoted: 'Quoted',
    accepted: 'Accepted',
    in_progress: 'In Progress',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

const STATUS_COLORS: Record<string, string> = {
    requested: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    quoted: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    accepted: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-200',
    in_progress: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-200',
    completed: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200',
};

export default function AdminRides() {
    const [rides, setRides] = useState<AdminRide[]>([]);
    const [total, setTotal] = useState(0);
    const [page, setPage] = useState(1);
    const [perPage] = useState(25);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [appliedSearch, setAppliedSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [serviceTypeFilter, setServiceTypeFilter] = useState('all');

    const serviceTypes = [
        ...new Set(rides.map((r) => r.service_type).filter((st): st is string => Boolean(st))),
    ];

    useEffect(() => {
        setLoading(true);
        const params = new URLSearchParams({ page: String(page) });
        if (statusFilter !== 'all') params.set('status', statusFilter);
        if (appliedSearch !== '') params.set('search', appliedSearch);
        api.get<{ data: AdminRide[]; meta: { total: number } }>(`/api/admin/transport/rides?${params}`)
            .then((res) => {
                setRides(Array.isArray(res.data) ? res.data : []);
                setTotal(res.meta?.total ?? 0);
            })
            .catch((e) => toast.error(errorMessage(e, 'Failed to load transport bookings')))
            .finally(() => setLoading(false));
    }, [page, statusFilter, appliedSearch]);

    const lastPage = Math.max(1, Math.ceil(total / perPage));

    const filtered = rides.filter(
        (r) => serviceTypeFilter === 'all' || r.service_type === serviceTypeFilter,
    );

    return (
        <ConsoleLayout title="Transport Bookings - Admin" kind="admin" nav={[]}>
            <Head title="Transport Bookings - Admin" />
            <div className="container mx-auto space-y-8 px-3 py-4">
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-foreground">Transport Bookings</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage transport bookings, approve assignments, and oversee fleet.
                        </p>
                    </div>
                    <Link href="/admin/transport/drivers" className="text-sm text-primary hover:underline">
                        View Drivers &rarr;
                    </Link>
                </div>

                <form
                    className="rounded-xl border border-border bg-card p-6 shadow-sm"
                    onSubmit={(e) => {
                        e.preventDefault();
                        setAppliedSearch(search.trim());
                        setPage(1);
                    }}
                >
                    <div className="flex flex-col sm:flex-row gap-4 mb-6">
                        <div className="flex-1 sm:w-48">
                            <label className="block text-xs font-medium text-muted-foreground mb-1">Search</label>
                            <div className="flex gap-2">
                                <input
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Search pickups, dropoffs, customer…"
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                                />
                                <button
                                    type="submit"
                                    className="rounded-md border border-input bg-background px-3 py-2 text-sm hover:bg-muted"
                                >
                                    Search
                                </button>
                            </div>
                        </div>
                        <div className="flex-1 sm:w-48">
                            <label className="block text-xs font-medium text-muted-foreground mb-1">Status</label>
                            <select
                                value={statusFilter}
                                onChange={(e) => {
                                    setStatusFilter(e.target.value);
                                    setPage(1);
                                }}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            >
                                <option value="all">All statuses</option>
                                <option value="requested">Requested</option>
                                <option value="quoted">Quoted</option>
                                <option value="accepted">Accepted</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div className="flex-1 sm:w-48">
                            <label className="block text-xs font-medium text-muted-foreground mb-1">Service Type</label>
                            <select
                                value={serviceTypeFilter}
                                onChange={(e) => setServiceTypeFilter(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            >
                                <option value="all">All types</option>
                                {serviceTypes.map((st) => (
                                    <option key={st} value={st}>
                                        {st.replace(/-/g, ' ')}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>
                    <span className="text-xs text-muted-foreground">
                        {filtered.length} shown on this page · {total} total
                    </span>
                </form>

                <div className="rounded-xl border border-border bg-card shadow-sm">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-border">
                                    <th className="text-left pb-3 text-muted-foreground">Route</th>
                                    <th className="text-left pb-3 text-muted-foreground">Service Type</th>
                                    <th className="text-left pb-3 text-muted-foreground">Status</th>
                                    <th className="text-left pb-3 text-muted-foreground">Customer</th>
                                    <th className="text-left pb-3 text-muted-foreground">Price</th>
                                    <th className="text-left pb-3 text-muted-foreground">Cargo</th>
                                    <th className="text-left pb-3 text-muted-foreground">Date</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {loading ? (
                                    <tr>
                                        <td colSpan={7} className="p-4 text-center text-muted-foreground">
                                            Loading…
                                        </td>
                                    </tr>
                                ) : filtered.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="p-4 text-center text-muted-foreground">
                                            No transport bookings found.
                                        </td>
                                    </tr>
                                ) : (
                                    filtered.map((r) => (
                                        <tr key={r.id} className="hover:bg-muted/50">
                                            <td className="pb-3">
                                                <div>
                                                    <div className="text-sm font-medium text-foreground capitalize">
                                                        {r.service_name || r.service_type || 'Transport Booking'}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {r.pickup_address} &rarr; {r.dropoff_address}
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground capitalize">
                                                {r.service_type?.replace(/-/g, ' ')}
                                            </td>
                                            <td className="pb-3">
                                                <span className={`rounded-md px-2 py-0.5 text-xs font-medium ${STATUS_COLORS[r.status] ?? 'bg-gray-100 text-gray-700'}`}>
                                                    {STATUS_LABELS[r.status] ?? r.status}
                                                </span>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {r.rider_name || r.rider_email || 'Unknown customer'}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground font-mono">
                                                {formatCurrency(Number(r.quoted_price ?? r.fare ?? 0), r.currency ?? 'USD')}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {r.cargo_weight_kg ? `${r.cargo_weight_kg} kg` : '—'}
                                                {r.quantity && r.quantity > 1 ? ` · ${r.quantity} items` : ''}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {r.scheduled_date || r.scheduled_for || r.created_at}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                    <div className="flex items-center justify-between px-4 py-3 text-sm text-muted-foreground">
                        <span>
                            Page {page} of {lastPage}
                        </span>
                        <div className="flex gap-2">
                            <button
                                disabled={page <= 1}
                                onClick={() => setPage((p) => Math.max(1, p - 1))}
                                className="rounded-md border border-input px-3 py-1 disabled:opacity-40 hover:bg-muted"
                            >
                                Previous
                            </button>
                            <button
                                disabled={page >= lastPage}
                                onClick={() => setPage((p) => Math.min(lastPage, p + 1))}
                                className="rounded-md border border-input px-3 py-1 disabled:opacity-40 hover:bg-muted"
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </ConsoleLayout>
    );
}
