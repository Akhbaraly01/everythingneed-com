import { Head } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Eye, Phone } from 'lucide-react';

const STATUS_LABELS: Record<string, string> = {
    new: 'New',
    contacted: 'Contacted',
    quoted: 'Quoted',
    viewed: 'Viewed',
    purchased: 'Purchased',
    closed: 'Closed',
};

const TYPE_LABELS: Record<string, string> = {
    general: 'General',
    price: 'Price',
    inspection: 'Inspection',
    purchase: 'Purchase',
};

const STATUS_COLORS: Record<string, string> = {
    new: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200',
    contacted: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200',
    quoted: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-200',
    viewed: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-200',
    purchased: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200',
    closed: 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-200',
};

interface VehicleEnquiry {
    id: string;
    vehicle_id: string;
    customer_id: string;
    name: string;
    email: string;
    phone: string | null;
    message: string | null;
    enquiry_type: string;
    status: string;
    admin_response: string | null;
    responded_at: string | null;
    created_at: string;
    vehicle: {
        id: string;
        title: string;
        make: string;
        model: string;
        year: number;
    } | null;
}

export default function AdminVehicleEnquiries() {
    const [enquiries, setEnquiries] = useState<VehicleEnquiry[]>([]);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1, per_page: 15, total: 0 });
    const [page, setPage] = useState(1);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('all');
    const [loading, setLoading] = useState(true);
    const [selected, setSelected] = useState<VehicleEnquiry | null>(null);
    const [responseText, setResponseText] = useState('');

    const fetchEnquiries = () => {
        setLoading(true);
        api.get<{ data: VehicleEnquiry[]; meta: { current_page: number; last_page: number; per_page: number; total: number } }>(`/api/vehicle-enquiries?page=${page}&per_page=25`)
            .then((res) => {
                setEnquiries(Array.isArray(res.data) ? res.data : []);
                setMeta(res.meta ?? { current_page: page, last_page: 1, per_page: 25, total: 0 });
            })
            .catch((e) => toast.error(e instanceof Error ? e.message : 'Failed to load enquiries'))
            .finally(() => setLoading(false));
    };

    useEffect(fetchEnquiries, [page]);

    // Server returns one page; search/status filter is applied client-side on that page.
    const needle = search.toLowerCase();
    const filtered = enquiries.filter((e) => {
        const matchesSearch =
            !needle ||
            e.name.toLowerCase().includes(needle) ||
            e.email.toLowerCase().includes(needle) ||
            (e.vehicle?.title?.toLowerCase().includes(needle) ?? false);
        const matchesStatus = statusFilter === 'all' || e.status === statusFilter;
        return matchesSearch && matchesStatus;
    });

    const updateEnquiry = async (id: string, status: string, response: string) => {
        setLoading(true);
        try {
            await api.put(`/api/vehicle-enquiries/${id}`, { status, admin_response: response });
            toast.success('Enquiry updated');
            fetchEnquiries();
        } catch (e) {
            toast.error(e instanceof Error ? e.message : 'Could not update enquiry');
        } finally {
            setLoading(false);
        }
    };

    return (
        <ConsoleLayout title="Vehicle Enquiries - Admin" kind="admin" nav={[]}>
            <Head title="Vehicle Enquiries - Admin" />
            <div className="container mx-auto space-y-8 px-3 py-4">
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-foreground">Vehicle Enquiries</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage customer enquiries for vehicle listings.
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
                                <option value="new">New</option>
                                <option value="contacted">Contacted</option>
                                <option value="quoted">Quoted</option>
                                <option value="viewed">Viewed</option>
                                <option value="purchased">Purchased</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                    </div>
                    <span className="text-xs text-muted-foreground">
                        {filtered.length} of {meta.total} enquiries
                    </span>
                </div>

                <div className="rounded-xl border border-border bg-card shadow-sm">
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead>
                                <tr className="border-b border-border">
                                    <th className="text-left pb-3 text-muted-foreground">Customer</th>
                                    <th className="text-left pb-3 text-muted-foreground">Vehicle</th>
                                    <th className="text-left pb-3 text-muted-foreground">Type</th>
                                    <th className="text-left pb-3 text-muted-foreground">Status</th>
                                    <th className="text-left pb-3 text-muted-foreground">Created</th>
                                    <th className="text-right pb-3 text-muted-foreground">Actions</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-border">
                                {loading ? (
                                    <tr>
                                        <td colSpan={6} className="p-4 text-center text-muted-foreground">
                                            Loading…
                                        </td>
                                    </tr>
                                ) : filtered.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="p-4 text-center text-muted-foreground">
                                            No enquiries found.
                                        </td>
                                    </tr>
                                ) : (
                                    filtered.map((e) => (
                                        <tr key={e.id} className="hover:bg-muted/50">
                                            <td className="pb-3">
                                                <div>
                                                    <div className="text-sm font-medium text-foreground">{e.name}</div>
                                                    <div className="text-xs text-muted-foreground">{e.email}</div>
                                                    {e.phone && (
                                                        <div className="text-xs text-muted-foreground">
                                                            <Phone className="h-3 w-3 mr-1" /> {e.phone}
                                                        </div>
                                                    )}
                                                </div>
                                            </td>
                                            <td className="pb-3">
                                                <div>
                                                    <div className="text-sm font-medium text-foreground capitalize">
                                                        {e.vehicle?.title || 'Unknown vehicle'}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {e.vehicle?.year} {e.vehicle?.make} {e.vehicle?.model}
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="pb-3">
                                                <span className="rounded-md px-2 py-0.5 text-xs font-medium bg-muted text-muted-foreground">
                                                    {TYPE_LABELS[e.enquiry_type] ?? e.enquiry_type}
                                                </span>
                                            </td>
                                            <td className="pb-3">
                                                <span className={`rounded-md px-2 py-0.5 text-xs font-medium ${STATUS_COLORS[e.status] ?? 'bg-gray-100 text-gray-700'}`}>
                                                    {STATUS_LABELS[e.status] ?? e.status}
                                                </span>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">
                                                {new Date(e.created_at).toLocaleDateString()}
                                            </td>
                                            <td className="pb-3 text-right">
                                                <div className="flex items-center gap-2 justify-end">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => {
                                                            setSelected(e);
                                                            setResponseText(e.admin_response ?? '');
                                                        }}
                                                    >
                                                        <Eye className="h-4 w-4" /> View
                                                    </Button>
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

            {selected && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-label="Enquiry details">
                    <div className="w-full max-w-lg rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                        <h2 className="text-lg font-bold text-foreground">Enquiry from {selected.name}</h2>
                        <div className="mt-2 space-y-1 text-sm text-muted-foreground">
                            <p>{selected.email}{selected.phone ? ` · ${selected.phone}` : ''}</p>
                            <p>{TYPE_LABELS[selected.enquiry_type] ?? selected.enquiry_type} · {STATUS_LABELS[selected.status] ?? selected.status}</p>
                            <p>Vehicle: {selected.vehicle?.title ?? 'Unknown'}</p>
                            {selected.message && <p className="mt-2 whitespace-pre-wrap text-foreground">{selected.message}</p>}
                        </div>
                        <label className="mt-4 block text-xs font-medium text-muted-foreground">
                            Admin response
                            <textarea
                                value={responseText}
                                onChange={(e) => setResponseText(e.target.value)}
                                rows={4}
                                maxLength={2000}
                                className="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            />
                        </label>
                        <div className="mt-4 flex justify-end gap-2">
                            <button onClick={() => setSelected(null)}
                                className="rounded-md border border-input px-4 py-2 text-sm hover:bg-muted">
                                Close
                            </button>
                            <button
                                onClick={() => {
                                    updateEnquiry(selected.id, 'contacted', responseText);
                                    setSelected(null);
                                }}
                                className="rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground hover:opacity-90"
                            >
                                Save & mark contacted
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </ConsoleLayout>
    );
}
