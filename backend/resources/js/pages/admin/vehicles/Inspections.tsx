import { Head } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { Phone } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

const STATUS_LABELS: Record<string, string> = {
    requested: 'Requested',
    confirmed: 'Confirmed',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

const STATUS_COLORS: Record<string, string> = {
    requested: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    confirmed: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    completed: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200',
    cancelled: 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-200',
};

interface VehicleInspection {
    id: string;
    vehicle_id: string;
    customer_id: string;
    name: string;
    email: string;
    phone: string | null;
    preferred_date: string;
    preferred_time: string | null;
    location: string | null;
    status: string;
    notes: string | null;
    inspection_report: string | null;
    completed_at: string | null;
    created_at: string;
    vehicle: {
        id: string;
        title: string;
        make: string;
        model: string;
        year: number;
    } | null;
}

export default function AdminVehicleInspections() {
    const [inspections, setInspections] = useState<VehicleInspection[]>([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: 15, total: 0 });
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [loading, setLoading] = useState(true);

    const fetchInspections = () => {
        setLoading(true);
        api.get<{ data: VehicleInspection[]; meta: { current_page: number; last_page: number; per_page: number; total: number } }>(`/api/vehicle-inspections?page=${page}&per_page=25`)
            .then((res) => {
                setInspections(Array.isArray(res.data) ? res.data : []);
                setMeta(res.meta ?? { current_page: page, last_page: 1, per_page: 25, total: 0 });
            })
            .catch((e) => toast.error(errorMessage(e, 'Failed to load inspections')))
            .finally(() => setLoading(false));
    };

    useEffect(fetchInspections, [page]);

    const needle = search.toLowerCase();
    const filtered = inspections.filter((i) => {
        const matchesSearch =
            !needle ||
            i.name.toLowerCase().includes(needle) ||
            i.email.toLowerCase().includes(needle) ||
            (i.vehicle?.title?.toLowerCase().includes(needle) ?? false);
        const matchesStatus = statusFilter === 'all' || i.status === statusFilter;
        return matchesSearch && matchesStatus;
    });

    const updateInspection = async (id: string, status: string) => {
        setLoading(true);
        try {
            await api.put(`/api/vehicle-inspections/${id}`, { status });
            toast.success('Inspection updated');
            fetchInspections();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not update inspection'));
        } finally {
            setLoading(false);
        }
    };

    return (
        <ConsoleLayout title="Vehicle Inspections - Admin" kind="admin" nav={[]}>
            <Head title="Vehicle Inspections - Admin" />
            <div className="container mx-auto space-y-8 px-3 py-4">
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-foreground">Vehicle Inspections</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage vehicle inspection appointments.
                        </p>
                    </div>
                </div>

                <div className="rounded-xl border border-border bg-card p-6 shadow-sm">
                    <div className="flex flex-col sm:flex-row gap-4 mb-6">
                        <div className="flex-1 sm:w-48">
                            <label className="block text-xs font-medium text-muted-foreground mb-1">Search</label>
                            <input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Search by name, email, or vehicle…"
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            />
                        </div>
                        <div className="flex-1 sm:w-48">
                            <label className="block text-xs font-medium text-muted-foreground mb-1">Status</label>
                            <select
                                value={statusFilter}
                                onChange={(e) => setStatusFilter(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            >
                                <option value="all">All statuses</option>
                                <option value="requested">Requested</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <span className="text-xs text-muted-foreground">
                        {filtered.length} shown on this page · {meta.total} total
                    </span>
                </div>

                <div className="rounded-xl border border-border bg-card shadow-sm">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-border">
                                    <th className="text-left pb-3 text-muted-foreground">Customer</th>
                                    <th className="text-left pb-3 text-muted-foreground">Vehicle</th>
                                    <th className="text-left pb-3 text-muted-foreground">Date</th>
                                    <th className="text-left pb-3 text-muted-foreground">Time</th>
                                    <th className="text-left pb-3 text-muted-foreground">Location</th>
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
                                            No inspections found.
                                        </td>
                                    </tr>
                                ) : (
                                    filtered.map((i) => (
                                        <tr key={i.id} className="hover:bg-muted/50">
                                            <td className="pb-3">
                                                <div>
                                                    <div className="text-sm font-medium text-foreground">{i.name}</div>
                                                    <div className="text-xs text-muted-foreground">{i.email}</div>
                                                    {i.phone && (
                                                        <div className="text-xs text-muted-foreground">
                                                            <Phone className="h-3 w-3 mr-1" /> {i.phone}
                                                        </div>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="pb-3">
                                                <div>
                                                    <div className="text-sm font-medium text-foreground capitalize">
                                                        {i.vehicle?.title || 'Unknown vehicle'}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {i.vehicle?.year} {i.vehicle?.make} {i.vehicle?.model}
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {i.preferred_date}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {i.preferred_time ?? '—'}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {i.location ?? '—'}
                                            </td>
                                            <td className="pb-3">
                                                <span className={`rounded-md px-2 py-0.5 text-xs font-medium ${STATUS_COLORS[i.status] ?? 'bg-gray-100 text-gray-700'}`}>
                                                    {STATUS_LABELS[i.status] ?? i.status}
                                                </span>
                                            </td>
                                            <td className="pb-3 text-right">
                                                <div className="flex items-center gap-2 justify-end">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => updateInspection(i.id, i.status === 'requested' ? 'confirmed' : i.status === 'confirmed' ? 'completed' : 'requested')}
                                                        loading={loading}
                                                        className="text-xs text-green-600 hover:bg-green-50"
                                                    >
                                                        {i.status === 'requested' ? 'Confirm' : i.status === 'confirmed' ? 'Complete' : 'Reopen'}
                                                    </Button>
                                                    {i.status !== 'cancelled' && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => updateInspection(i.id, 'cancelled')}
                                                            loading={loading}
                                                            className="text-xs text-red-600 hover:bg-red-50"
                                                        >
                                                            Cancel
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
                    {meta.last_page > 1 && (
                        <div className="flex items-center justify-between border-t border-border px-4 py-3 text-sm text-muted-foreground">
                            <span>Page {meta.current_page} of {meta.last_page}</span>
                            <div className="flex gap-2">
                                <button disabled={page <= 1} onClick={() => setPage((p) => Math.max(1, p - 1))}
                                    className="rounded-md border border-input px-3 py-1 disabled:opacity-40 hover:bg-muted">
                                    Previous
                                </button>
                                <button disabled={page >= meta.last_page} onClick={() => setPage((p) => Math.min(meta.last_page, p + 1))}
                                    className="rounded-md border border-input px-3 py-1 disabled:opacity-40 hover:bg-muted">
                                    Next
                                </button>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </ConsoleLayout>
    );
}
