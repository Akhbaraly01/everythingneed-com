import { Head, Link } from '@inertiajs/react';
import ConsoleLayout from '@/layouts/ConsoleLayout';
import { api, errorMessage } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

interface AdminWorker {
    id: string;
    full_name: string;
    phone: string;
    worker_type: string;
    verification_status: string;
    verification_note?: string | null;
    is_available: boolean;
    verified_at?: string | null;
    created_at?: string | null;
    verification_document_name?: string | null;
    verification_document_url?: string | null;
    user?: { id: string; name: string; email: string } | null;
}

const WORKER_TYPE_LABELS: Record<string, string> = {
    plumber: 'Plumber',
    electrician: 'Electrician',
    carpenter: 'Carpenter',
    mason: 'Mason',
    painter: 'Painter',
    welder: 'Welder',
    general: 'General',
    construction: 'Construction',
    architect: 'Architect',
    contractor: 'Contractor',
    roofer: 'Roofer',
    tiler: 'Tiler',
    hvac: 'HVAC',
    landscaper: 'Landscaper',
    inspector: 'Inspector',
};

const VERIFICATION_LABELS: Record<string, { label: string; color: string }> = {
    pending: { label: 'Pending', color: 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-200' },
    approved: { label: 'Approved', color: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-200' },
    rejected: { label: 'Rejected', color: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-200' },
    suspended: { label: 'Suspended', color: 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-200' },
};

export default function AdminWorkers() {
    const [workers, setWorkers] = useState<AdminWorker[]>([]);
    const [total, setTotal] = useState(0);
    const [meta, setMeta] = useState({ current_page: 1, last_page: 1 });
    const [page, setPage] = useState(1);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [appliedSearch, setAppliedSearch] = useState('');
    const [typeFilter, setTypeFilter] = useState('all');
    const [statusFilter, setStatusFilter] = useState('all');
    const [actingId, setActingId] = useState<string | null>(null);

    const fetchWorkers = () => {
        setLoading(true);
        const params = new URLSearchParams({ page: String(page) });
        if (statusFilter !== 'all') params.set('status', statusFilter);
        if (appliedSearch !== '') params.set('search', appliedSearch);
        api.get<{ data: AdminWorker[]; meta: { current_page: number; last_page: number; total: number } }>(`/api/building-services/admin/workers?${params}`)
            .then((res) => {
                setWorkers(Array.isArray(res.data) ? res.data : []);
                setMeta({
                    current_page: res.meta?.current_page ?? page,
                    last_page: res.meta?.last_page ?? 1,
                });
                setTotal(res.meta?.total ?? 0);
            })
            .catch((e) => toast.error(errorMessage(e, 'Failed to load workers')))
            .finally(() => setLoading(false));
    };

    useEffect(fetchWorkers, [page, statusFilter, appliedSearch]);

    const workerTypes = [...new Set(workers.map((w) => w.worker_type).filter(Boolean))];

    const filtered = workers.filter((w) => typeFilter === 'all' || w.worker_type === typeFilter);

    const setVerification = async (id: string, status: 'approved' | 'rejected' | 'suspended') => {
        setActingId(id);
        try {
            await api.post(`/api/building-services/admin/workers/${id}/verification`, { status });
            toast.success(`Worker ${status}`);
            fetchWorkers();
        } catch (e) {
            toast.error(errorMessage(e, 'Could not update worker'));
        } finally {
            setActingId(null);
        }
    };

    return (
        <ConsoleLayout title="Worker Management - Admin" kind="admin" nav={[]}>
            <Head title="Worker Management - Admin" />
            <div className="container mx-auto space-y-8 px-3 py-4">
                <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-foreground">Building Workers</h1>
                        <p className="text-sm text-muted-foreground">
                            Manage building service workers, approve applications, and oversee fleet.
                        </p>
                    </div>
                    <Link href="/admin/building-services/bookings" className="text-sm text-primary hover:underline">
                        View Bookings &rarr;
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
                                    placeholder="Search workers…"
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
                            <label className="block text-xs font-medium text-muted-foreground mb-1">Trade</label>
                            <select
                                value={typeFilter}
                                onChange={(e) => setTypeFilter(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus:ring-2 focus:ring-ring"
                            >
                                <option value="all">All trades</option>
                                {workerTypes.map((wt) => (
                                    <option key={wt} value={wt}>
                                        {WORKER_TYPE_LABELS[wt] ?? wt}
                                    </option>
                                ))}
                            </select>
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
                                <option value="all">All Workers</option>
                                <option value="pending">Pending Approval</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                                <option value="suspended">Suspended</option>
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
                                    <th className="text-left pb-3 text-muted-foreground">Worker</th>
                                    <th className="text-left pb-3 text-muted-foreground">Trade</th>
                                    <th className="text-left pb-3 text-muted-foreground">Phone</th>
                                    <th className="text-left pb-3 text-muted-foreground">Document</th>
                                    <th className="text-left pb-3 text-muted-foreground">Verification</th>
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
                                            No workers found.
                                        </td>
                                    </tr>
                                ) : (
                                    filtered.map((w) => (
                                        <tr key={w.id} className="hover:bg-muted/50">
                                            <td className="pb-3">
                                                <div className="flex items-center gap-3">
                                                    <div className="flex h-8 w-8 items-center justify-center rounded-full bg-muted">
                                                        <div className="text-xs font-medium">{w.full_name.charAt(0).toUpperCase()}</div>
                                                    </div>
                                                    <div>
                                                        <div className="text-sm font-medium text-foreground">{w.full_name}</div>
                                                        <div className="text-xs text-muted-foreground">{w.user?.email || 'No email'}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground capitalize">
                                                {WORKER_TYPE_LABELS[w.worker_type] ?? w.worker_type}
                                            </td>
                                            <td className="pb-3 text-sm text-muted-foreground">{w.phone}</td>
                                            <td className="pb-3 text-sm">
                                                {w.verification_document_url ? (
                                                    <a
                                                        href={w.verification_document_url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="text-primary underline hover:no-underline"
                                                    >
                                                        {w.verification_document_name ?? 'View document'}
                                                    </a>
                                                ) : (
                                                    <span className="text-muted-foreground">None</span>
                                                )}
                                            </td>
                                            <td className="pb-3">
                                                <span className={`rounded-md px-2 py-0.5 text-xs font-medium ${VERIFICATION_LABELS[w.verification_status]?.color ?? 'bg-gray-100 text-gray-700'}`}>
                                                    {VERIFICATION_LABELS[w.verification_status]?.label ?? w.verification_status}
                                                </span>
                                            </td>
                                            <td className="pb-3 text-right">
                                                <div className="flex items-center gap-2 justify-end">
                                                    {w.verification_status !== 'approved' && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => setVerification(w.id, 'approved')}
                                                            loading={actingId === w.id}
                                                            className="text-xs text-green-600 hover:bg-green-50"
                                                        >
                                                            Approve
                                                        </Button>
                                                    )}
                                                    {w.verification_status !== 'rejected' && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => setVerification(w.id, 'rejected')}
                                                            loading={actingId === w.id}
                                                            className="text-xs text-red-600 hover:bg-red-50"
                                                        >
                                                            Reject
                                                        </Button>
                                                    )}
                                                    {w.verification_status === 'approved' && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() => setVerification(w.id, 'suspended')}
                                                            loading={actingId === w.id}
                                                            className="text-xs text-orange-600 hover:bg-orange-50"
                                                        >
                                                            Suspend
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
                            Page {meta.current_page} of {meta.last_page}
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
                                disabled={page >= meta.last_page}
                                onClick={() => setPage((p) => Math.min(meta.last_page, p + 1))}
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
