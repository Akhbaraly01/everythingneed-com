import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

interface AdminBooking {
    id: string;
    worker_id?: string | null;
    worker_type: string;
    service_category?: string | null;
    description?: string | null;
    address: string;
    scheduled_date: string;
    scheduled_time?: string | null;
    estimated_cost?: number | null;
    quoted_price?: number | null;
    currency: string;
    status: string;
    created_at: string;
    requester_name?: string | null;
    requester_email?: string | null;
    worker_name?: string | null;
}

const STATUS_LABELS: Record<string, string> = {
    pending: 'Pending',
    confirmed: 'Confirmed',
    assigned: 'Assigned',
    in_progress: 'In Progress',
    completed: 'Completed',
    cancelled: 'Cancelled',
    rejected: 'Rejected',
};

const STATUS_COLORS: Record<string, string> = {
    pending: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    confirmed: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    assigned: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    in_progress: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-200',
    completed: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200',
    cancelled: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200',
    rejected: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200',
};

export default function AdminBookings() {
    const [bookings, setBookings] = useState<AdminBooking[]>([]);
    const [total, setTotal] = useState(0);
    const [page, setPage] = useState(1);
    const [perPage] = useState(15);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [appliedSearch, setAppliedSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [workerTypeFilter, setWorkerTypeFilter] = useState('all');

    useEffect(() => {
        setLoading(true);
        const params = new URLSearchParams({ page: String(page) });
        if (statusFilter !== 'all') params.set('status', statusFilter);
        if (appliedSearch !== '') params.set('search', appliedSearch);
        api.get<{ data: AdminBooking[]; meta: { total: number } }>(`/api/admin/building/bookings?${params}`)
            .then((res) => {
                setBookings(Array.isArray(res.data) ? res.data : []);
                setTotal(res.meta?.total ?? 0);
            })
            .catch((e) => toast.error(errorMessage(e, 'Failed to load bookings')))
            .finally(() => setLoading(false));
    }, [page, statusFilter, appliedSearch]);

    const lastPage = Math.max(1, Math.ceil(total / perPage));

    const workerTypes = [...new Set(bookings.map((b) => b.worker_type).filter(Boolean))];

    const filtered = bookings.filter((b) => workerTypeFilter === 'all' || b.worker_type === workerTypeFilter);

    return (
        <ConsoleLayout title="Building Bookings - Admin" kind="admin" nav={[]}>
            <Head title="Building Bookings - Admin" />
            <div className="container mx-auto space-y-8 px-3 py-4">
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-foreground">Building Bookings</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage building service bookings and assignments.
                        </p>
                    </div>
                    <Link href="/admin/building-services/workers" className="text-sm text-primary hover:underline">
                        View Workers &rarr;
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
                                    placeholder="Search bookings…"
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
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="assigned">Assigned</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                        <div className="flex-1 sm:w-48">
                            <label className="block text-xs font-medium text-muted-foreground mb-1">Trade</label>
                            <select
                                value={workerTypeFilter}
                                onChange={(e) => setWorkerTypeFilter(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            >
                                <option value="all">All trades</option>
                                {workerTypes.map((wt) => (
                                    <option key={wt} value={wt}>
                                        {wt}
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
                                    <th className="text-left pb-3 text-muted-foreground">Booking</th>
                                    <th className="text-left pb-3 text-muted-foreground">Trade</th>
                                    <th className="text-left pb-3 text-muted-foreground">Status</th>
                                    <th className="text-left pb-3 text-muted-foreground">Customer</th>
                                    <th className="text-left pb-3 text-muted-foreground">Worker</th>
                                    <th className="text-left pb-3 text-muted-foreground">Price</th>
                                    <th className="text-left pb-3 text-muted-foreground">Scheduled</th>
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
                                            No bookings found.
                                        </td>
                                    </tr>
                                ) : (
                                    filtered.map((b) => (
                                        <tr key={b.id} className="hover:bg-muted/50">
                                            <td className="pb-3">
                                                <div className="text-sm font-medium text-foreground capitalize">
                                                    {b.service_category || b.worker_type}
                                                </div>
                                                <div className="text-xs text-muted-foreground max-w-56 truncate">
                                                    {b.address}
                                                </div>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground capitalize">
                                                {b.worker_type}
                                            </td>
                                            <td className="pb-3">
                                                <span className={`rounded-md px-2 py-0.5 text-xs font-medium ${STATUS_COLORS[b.status] ?? 'bg-gray-100 text-gray-700'}`}>
                                                    {STATUS_LABELS[b.status] ?? b.status}
                                                </span>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {b.requester_name || b.requester_email || 'Unknown'}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {b.worker_name || 'Unassigned'}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground font-mono">
                                                {formatCurrency(Number(b.quoted_price ?? b.estimated_cost ?? 0), b.currency)}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {b.scheduled_date}
                                                {b.scheduled_time ? ` · ${b.scheduled_time}` : ''}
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
