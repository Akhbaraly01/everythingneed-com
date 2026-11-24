import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api } from '@/lib/api';
import { formatCurrency } from '@/lib/utils';
import { Button } from '@/components/shared/Button';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import {
    Truck, RefreshCcw,
} from 'lucide-react';

const CONDITION_LABELS: Record<string, string> = {
    new: 'New',
    used: 'Used',
    certified_pre_owned: 'Certified Pre-Owned',
    salvage: 'Salvage',
};

const STATUS_COLORS: Record<string, string> = {
    pending: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    approved: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200',
    rejected: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200',
    sold: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
};

interface VehicleListing {
    id: string;
    title: string;
    make: string;
    model: string;
    year: number;
    condition: string;
    price: number;
    currency: string;
    location: string;
    is_active: boolean;
    is_sold: boolean;
    approved_at: string | null;
    vendor: { id: string; store_name: string } | null;
    created_at: string;
}

export default function AdminVehicles() {
    const [vehicles, setVehicles] = useState<VehicleListing[]>([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: 25, total: 0 });
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [appliedSearch, setAppliedSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [loading, setLoading] = useState(true);

    const fetchVehicles = () => {
        setLoading(true);
        const params = new URLSearchParams({ page: String(page), per_page: '25' });
        if (statusFilter !== 'all') params.set('status', statusFilter);
        if (appliedSearch !== '') params.set('search', appliedSearch);
        api.get<{ data: VehicleListing[]; meta: { current_page: number; last_page: number; per_page: number; total: number } }>(`/api/admin/vehicles?${params}`)
            .then((res) => {
                setVehicles(Array.isArray(res.data) ? res.data : []);
                setMeta(res.meta ?? { current_page: page, last_page: 1, per_page: 25, total: 0 });
            })
            .catch((e) => toast.error(e instanceof Error ? e.message : 'Failed to load vehicles'))
            .finally(() => setLoading(false));
    };

    useEffect(fetchVehicles, [page, statusFilter, appliedSearch]);

    const filtered = vehicles;

    const approveVehicle = async (id: string) => {
        setLoading(true);
        try {
            await api.put(`/api/admin/vehicles/${id}/approve`);
            toast.success('Vehicle approved');
            fetchVehicles();
        } catch (e) {
            toast.error(e instanceof Error ? e.message : 'Could not approve vehicle');
        } finally {
            setLoading(false);
        }
    };

    const rejectVehicle = async (id: string) => {
        setLoading(true);
        try {
            await api.put(`/api/admin/vehicles/${id}/reject`);
            toast.success('Vehicle rejected');
            fetchVehicles();
        } catch (e) {
            toast.error(e instanceof Error ? e.message : 'Could not reject vehicle');
        } finally {
            setLoading(false);
        }
    };

    return (
        <ConsoleLayout
            title="Vehicle Sales & Services Administration"
            kind="admin"
            nav={[]}
        >
            <Head title="Vehicle Sales & Services - Admin" />
            <div className="container mx-auto space-y-8 px-3 py-4">
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-foreground">Vehicle Sales & Services</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage vehicle listings, approve new listings, and oversee enquiries.
                        </p>
                    </div>
                    <Link href="/vehicles" className="text-sm text-primary hover:underline">
                        View public marketplace &rarr;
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
                                    placeholder="Search vehicles…"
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
                                <option value="pending">Pending Approval</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                                <option value="sold">Sold</option>
                            </select>
                        </div>
                    </div>
                    <div className="flex justify-between items-end">
                        <span className="text-xs text-muted-foreground">
                            {filtered.length} shown on this page · {meta.total} total
                        </span>
                        <div className="flex gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => fetchVehicles()}
                            >
                                <RefreshCcw className="h-4 w-4 mr-1" /> Refresh
                            </Button>
                        </div>
                    </div>
                </form>

                <div className="rounded-xl border border-border bg-card shadow-sm">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-border">
                                    <th className="text-left pb-3 text-muted-foreground">Vehicle</th>
                                    <th className="text-left pb-3 text-muted-foreground">Price</th>
                                    <th className="text-left pb-3 text-muted-foreground">Condition</th>
                                    <th className="text-left pb-3 text-muted-foreground">Location</th>
                                    <th className="text-left pb-3 text-muted-foreground">Seller</th>
                                    <th className="text-left pb-3 text-muted-foreground">Status</th>
                                    <th className="text-right pb-3 text-muted-foreground">Actions</th>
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
                                            No vehicle listings found.
                                        </td>
                                    </tr>
                                ) : (
                                    filtered.map((v) => (
                                        <tr key={v.id} className="hover:bg-muted/50">
                                            <td className="pb-3">
                                                <div className="flex items-center gap-3">
                                                    <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-muted">
                                                        <Truck className="h-4 w-4 text-muted-foreground" />
                                                    </div>
                                                    <div>
                                                        <div className="text-sm font-medium text-foreground">{v.title}</div>
                                                        <div className="text-xs text-muted-foreground capitalize">
                                                            {v.year} {v.make} {v.model}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="pb-3">
                                                <span className="font-medium text-foreground">
                                                    {formatCurrency(v.price, v.currency)}
                                                </span>
                                            </td>
                                            <td className="pb-3">
                                                <span className="rounded-md px-2 py-0.5 text-xs font-medium bg-muted text-muted-foreground">
                                                    {CONDITION_LABELS[v.condition] ?? v.condition}
                                                </span>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {v.location}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {v.vendor?.store_name || 'Unknown'}
                                            </td>
                                            <td className="pb-3">
                                                <span className={`rounded-md px-2 py-0.5 text-xs font-medium ${STATUS_COLORS[v.is_sold ? 'sold' : v.approved_at ? 'approved' : v.is_active ? 'pending' : 'rejected']}`}>
                                                    {v.is_sold ? 'Sold' : v.approved_at ? 'Approved' : !v.is_active ? 'Rejected' : 'Pending'}
                                                </span>
                                            </td>
                                            <td className="pb-3 text-right">
                                                <div className="flex items-center gap-2 justify-end">
                                                    <Link
                                                        href={`/vehicles/${v.id}`}
                                                        className="text-sm text-primary hover:underline"
                                                    >
                                                        View
                                                    </Link>
                                                    {!v.approved_at && v.is_active && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                onClick={() => approveVehicle(v.id)}
                                loading={loading}
                                className="text-xs text-green-600 hover:bg-green-50"
                            >
                                Approve
                            </Button>
                                                    )}
                                                    {!v.approved_at || !v.is_active ? (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => rejectVehicle(v.id)}
                                                            loading={loading}
                                className="text-xs text-red-600 hover:bg-red-50"
                                >
                                    Reject
                                </Button>
                                                    ) : null}
                                                </div>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    {meta.last_page > 1 && (
                        <div className="mt-6 flex items-center justify-between text-sm text-muted-foreground">
                            <span>
                                Page {meta.current_page} of {meta.last_page}
                            </span>
                            <div className="flex gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={meta.current_page <= 1}
                                    onClick={() => setPage((p) => Math.max(1, p - 1))}
                                >
                                    Previous
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={meta.current_page >= meta.last_page}
                                    onClick={() => setPage((p) => Math.min(meta.last_page, p + 1))}
                                >
                                    Next
                                </Button>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </ConsoleLayout>
    );
}

