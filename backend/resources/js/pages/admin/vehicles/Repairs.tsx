import { Head } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { Wrench } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

const STATUS_LABELS: Record<string, string> = {
    requested: 'Requested',
    quoted: 'Quoted',
    accepted: 'Accepted',
    in_progress: 'In Progress',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

const TYPE_LABELS: Record<string, string> = {
    oil_change: 'Oil Change',
    brake_service: 'Brake Service',
    engine_repair: 'Engine Repair',
    transmission_repair: 'Transmission Repair',
    electrical_repair: 'Electrical Repair',
    bodywork: 'Bodywork',
    painting: 'Painting',
    tyre_replacement: 'Tyre Replacement',
    battery_service: 'Battery Service',
    air_conditioning: 'Air Conditioning',
    general_servicing: 'General Servicing',
    other: 'Other',
};

const STATUS_COLORS: Record<string, string> = {
    requested: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    quoted: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    accepted: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-200',
    in_progress: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-200',
    completed: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200',
    cancelled: 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-200',
};

interface VehicleRepair {
    id: string;
    customer_id: string;
    provider_id: string | null;
    vehicle_make: string;
    vehicle_model: string;
    vehicle_year: number;
    service_type: string;
    issue_description: string;
    location: string;
    preferred_date: string | null;
    preferred_time: string | null;
    quoted_price: number | null;
    currency: string;
    status: string;
    work_authorization_notes: string | null;
    completed_at: string | null;
    created_at: string;
}

export default function AdminVehicleRepairs() {
    const [repairs, setRepairs] = useState<VehicleRepair[]>([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: 15, total: 0 });
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [loading, setLoading] = useState(true);

    const fetchRepairs = () => {
        setLoading(true);
        const params = new URLSearchParams({ page: String(page), per_page: '25' });
        if (statusFilter !== 'all') params.set('status', statusFilter);
        api.get<{ data: VehicleRepair[]; meta: { current_page: number; last_page: number; per_page: number; total: number } }>(`/api/vehicle-repairs?${params}`)
            .then((res) => {
                setRepairs(Array.isArray(res.data) ? res.data : []);
                setMeta(res.meta ?? { current_page: page, last_page: 1, per_page: 25, total: 0 });
            })
            .catch((e) => toast.error(errorMessage(e, 'Failed to load repairs')))
            .finally(() => setLoading(false));
    };

    useEffect(fetchRepairs, [page, statusFilter]);

    const needle = search.toLowerCase();
    const filtered = repairs.filter((r) => {
        const matchesSearch =
            !needle ||
            r.vehicle_make.toLowerCase().includes(needle) ||
            r.vehicle_model.toLowerCase().includes(needle) ||
            r.issue_description.toLowerCase().includes(needle) ||
            r.location.toLowerCase().includes(needle);
        const matchesStatus = statusFilter === 'all' || r.status === statusFilter;
        return matchesSearch && matchesStatus;
    });

    const updateRepair = async (id: string, status: string) => {
        setLoading(true);
        try {
            await api.put(`/api/vehicle-repairs/${id}`, { status });
            toast.success('Repair updated');
            fetchRepairs();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not update repair'));
        } finally {
            setLoading(false);
        }
    };

    return (
        <ConsoleLayout title="Vehicle Repairs - Admin" kind="admin" nav={[]}>
            <Head title="Vehicle Repairs - Admin" />
            <div className="container mx-auto space-y-8 px-3 py-4">
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-foreground">Vehicle Repairs</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage vehicle repair and maintenance requests.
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
                                placeholder="Search by make, model, or issue…"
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
                                <option value="quoted">Quoted</option>
                                <option value="accepted">Accepted</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <span className="text-xs text-muted-foreground">
                        {filtered.length} shown on this page � {meta.total} total
                    </span>
                </div>

                <div className="rounded-xl border border-border bg-card shadow-sm">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-border">
                                    <th className="text-left pb-3 text-muted-foreground">Vehicle</th>
                                    <th className="text-left pb-3 text-muted-foreground">Service</th>
                                    <th className="text-left pb-3 text-muted-foreground">Issue</th>
                                    <th className="text-left pb-3 text-muted-foreground">Location</th>
                                    <th className="text-left pb-3 text-muted-foreground">Status</th>
                                    <th className="text-right pb-3 text-muted-foreground">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {loading ? (
                                    <tr>
                                        <td colSpan={7} className="p-4 text-center text-muted-foreground">
                                            Loading�
                                        </td>
                                    </tr>
                                ) : filtered.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="p-4 text-center text-muted-foreground">
                                            No repairs found.
                                        </td>
                                    </tr>
                                ) : (
                                    filtered.map((r) => (
                                        <tr key={r.id} className="hover:bg-muted/50">
                                            <td className="pb-3">
                                                <div className="flex items-center gap-3">
                                                    <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-muted">
                                                        <Wrench className="h-4 w-4 text-muted-foreground" />
                                                    </div>
                                                    <div>
                                                        <div className="text-sm font-medium text-foreground capitalize">
                                                            {r.vehicle_year} {r.vehicle_make} {r.vehicle_model}
                                                        </div>
                                                        <div className="text-xs text-muted-foreground">
                                                            {r.location}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="pb-3">
                                                <div className="text-sm font-medium text-foreground capitalize">
                                                    {TYPE_LABELS[r.service_type] ?? r.service_type}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {r.issue_description}
                                                </div>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground capitalize">
                                                {TYPE_LABELS[r.service_type] ?? r.service_type}
                                            </td>
                                            <td className="pb-3">
                                                <span className={`rounded-md px-2 py-0.5 text-xs font-medium ${STATUS_COLORS[r.status] ?? 'bg-gray-100 text-gray-700'}`}>
                                                    {STATUS_LABELS[r.status] ?? r.status}
                                                </span>
                                            </td>
                                            <td className="pb-3 text-right">
                                                <div className="flex items-center gap-2 justify-end">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => {
                                                            const next =
                                                                r.status === 'requested' ? 'accepted' :
                                                                r.status === 'accepted' ? 'in_progress' :
                                                                r.status === 'in_progress' ? 'completed' :
                                                                'requested';
                                                            updateRepair(r.id, next);
                                                        }}
                                                        loading={loading}
                                                        className="text-xs text-green-600 hover:bg-green-50"
                                                    >
                                                        {r.status === 'requested' ? 'Accept' : r.status === 'accepted' ? 'Start' : r.status === 'in_progress' ? 'Complete' : 'Reopen'}
                                                    </Button>
                                                    {r.status !== 'cancelled' && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => updateRepair(r.id, 'cancelled')}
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
