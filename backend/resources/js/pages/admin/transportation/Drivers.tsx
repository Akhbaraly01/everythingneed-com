import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { formatCurrency } from '@/lib/utils';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

interface AdminDriver {
    id: string;
    full_name: string;
    phone: string;
    license_number: string;
    vehicle_type: string;
    is_available: boolean;
    rating: number | null;
    total_rides: number;
    bio?: string | null;
    home_city?: string | null;
    service_types?: string[] | null;
    verification_status: string;
    verified_at: string | null;
    total_earnings?: number | null;
    completed_transports?: number | null;
    user_name?: string | null;
    user_email?: string | null;
    vehicles?: Array<{
        id: string;
        license_plate: string;
        make: string;
        model: string;
        vehicle_type: string;
        is_active: boolean;
        verification_status: string;
        capacity_passengers?: number | null;
        capacity_kg?: number | null;
    }>;
}

const VERIFICATION_LABELS: Record<string, { label: string; color: string }> = {
    pending: { label: 'Pending', color: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200' },
    approved: { label: 'Approved', color: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200' },
    rejected: { label: 'Rejected', color: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200' },
};

export default function AdminDrivers() {
    const [drivers, setDrivers] = useState<AdminDriver[]>([]);
    const [total, setTotal] = useState(0);
    const [page, setPage] = useState(1);
    const [perPage] = useState(25);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [appliedSearch, setAppliedSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [actingId, setActingId] = useState<string | null>(null);

    const fetchDrivers = () => {
        setLoading(true);
        const params = new URLSearchParams({ page: String(page) });
        if (statusFilter !== 'all') params.set('status', statusFilter);
        if (appliedSearch !== '') params.set('search', appliedSearch);
        api.get<{ data: AdminDriver[]; meta: { total: number } }>(`/api/admin/transport/drivers?${params}`)
            .then((res) => {
                setDrivers(Array.isArray(res.data) ? res.data : []);
                setTotal(res.meta?.total ?? 0);
            })
            .catch((e) => toast.error(errorMessage(e, 'Failed to load drivers')))
            .finally(() => setLoading(false));
    };

    useEffect(fetchDrivers, [page, statusFilter, appliedSearch]);

    const lastPage = Math.max(1, Math.ceil(total / perPage));

    const setVerification = async (id: string, status: 'approved' | 'rejected') => {
        setActingId(id);
        try {
            await api.put(`/api/admin/transport/drivers/${id}/verification`, {
                verification_status: status,
                note: status === 'approved' ? 'Approved via admin console' : 'Rejected via admin console',
            });
            toast.success(status === 'approved' ? 'Driver approved' : 'Driver rejected');
            fetchDrivers();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not update driver'));
        } finally {
            setActingId(null);
        }
    };

    return (
        <ConsoleLayout title="Driver Management - Admin" kind="admin" nav={[]}>
            <Head title="Driver Management - Admin" />
            <div className="container mx-auto space-y-8 px-3 py-4">
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-foreground">Driver Management</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage transport drivers, approve applications, and oversee fleet.
                        </p>
                    </div>
                    <Link href="/admin/transport/rides" className="text-sm text-primary hover:underline">
                        View Transport Bookings &rarr;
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
                                    placeholder="Search drivers…"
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
                            <label className="block text-xs font-medium text-muted-foreground mb-1">Verification Status</label>
                            <select
                                value={statusFilter}
                                onChange={(e) => {
                                    setStatusFilter(e.target.value);
                                    setPage(1);
                                }}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            >
                                <option value="all">All Drivers</option>
                                <option value="pending">Pending Approval</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                            </select>
                        </div>
                    </div>
                    <span className="text-xs text-muted-foreground">
                        {drivers.length} shown on this page · {total} total
                    </span>
                </form>

                <div className="rounded-xl border border-border bg-card shadow-sm">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-border">
                                    <th className="text-left pb-3 text-muted-foreground">Driver</th>
                                    <th className="text-left pb-3 text-muted-foreground">Vehicle Type</th>
                                    <th className="text-left pb-3 text-muted-foreground">License</th>
                                    <th className="text-left pb-3 text-muted-foreground">Services</th>
                                    <th className="text-left pb-3 text-muted-foreground">Verification</th>
                                    <th className="text-left pb-3 text-muted-foreground">Earnings</th>
                                    <th className="text-left pb-3 text-muted-foreground">Rides</th>
                                    <th className="text-right pb-3 text-muted-foreground">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {loading ? (
                                    <tr>
                                        <td colSpan={8} className="p-4 text-center text-muted-foreground">
                                            Loading…
                                        </td>
                                    </tr>
                                ) : drivers.length === 0 ? (
                                    <tr>
                                        <td colSpan={8} className="p-4 text-center text-muted-foreground">
                                            No drivers found.
                                        </td>
                                    </tr>
                                ) : (
                                    drivers.map((d) => (
                                        <tr key={d.id} className="hover:bg-muted/50">
                                            <td className="pb-3">
                                                <div className="flex items-center gap-3">
                                                    <div className="flex h-8 w-8 items-center justify-center rounded-full bg-muted">
                                                        <div className="text-xs font-medium">{d.full_name.charAt(0).toUpperCase()}</div>
                                                    </div>
                                                    <div>
                                                        <div className="text-sm font-medium text-foreground">{d.full_name}</div>
                                                        <div className="text-xs text-muted-foreground">{d.user_email || 'No email'}</div>
                                                        <div className="text-xs text-muted-foreground">{d.home_city || 'No city set'}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground capitalize">
                                                {d.vehicle_type}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground font-mono">
                                                {d.license_number}
                                            </td>
                                            <td className="pb-3">
                                                <div className="flex flex-wrap gap-1">
                                                    {(d.service_types ?? []).map((st) => (
                                                        <span key={st} className="rounded-md px-2 py-0.5 text-xs font-medium bg-muted text-muted-foreground capitalize">
                                                            {st.replace(/-/g, ' ')}
                                                        </span>
                                                    ))}
                                                </div>
                                            </td>
                                            <td className="pb-3">
                                                <span className={`rounded-md px-2 py-0.5 text-xs font-medium ${VERIFICATION_LABELS[d.verification_status]?.color ?? 'bg-gray-100 text-gray-700'}`}>
                                                    {VERIFICATION_LABELS[d.verification_status]?.label ?? d.verification_status}
                                                </span>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground font-mono">
                                                {formatCurrency(Number(d.total_earnings ?? 0), 'USD')}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {d.total_rides}
                                            </td>
                                            <td className="pb-3 text-right">
                                                <div className="flex items-center gap-2 justify-end">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => setVerification(d.id, 'approved')}
                                                        loading={actingId === d.id}
                                                        className="text-xs text-green-600 hover:bg-green-50"
                                                        disabled={d.verification_status === 'approved'}
                                                    >
                                                        Approve
                                                    </Button>
                                                    {d.verification_status !== 'rejected' && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => setVerification(d.id, 'rejected')}
                                                            loading={actingId === d.id}
                                                            className="text-xs text-red-600 hover:bg-red-50"
                                                        >
                                                            Reject
                                                        </Button>
                                                    )}
                                                </div>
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
