import { statusTone } from '@/lib/lifecycle';
import AdminLayout from '@/layouts/AdminLayout';
import { Head, usePage } from '@inertiajs/react';
import { api, errorMessage, rows } from '@/lib/api';
import { formatCurrency, formatDateTime } from '@/lib/utils';
import DataTable from '@/components/shared/DataTable';
import { useConfirm } from '@/lib/confirm';
import { Download, MapPin, ShieldCheck, UserPlus, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

/** Real admin booking row (AdminDomainController::buildingBookings). */
interface Booking {
    id: string;
    worker_type: string;
    service_category: string;
    description?: string | null;
    address: string;
    scheduled_date: string;
    scheduled_time?: string | null;
    estimated_cost?: number | null;
    quoted_price?: number | string | null;
    currency?: string;
    status: string;
    created_at: string;
    requester_name?: string | null;
    requester_email?: string | null;
    worker_id?: string | null;
    worker_name?: string | null;
}

interface Worker {
    id: string;
    full_name: string;
    worker_type: string;
    rating?: number | string;
}

interface AdminWorker {
    id: string;
    full_name: string;
    phone: string;
    worker_type: string;
    verification_status: string;
    created_at: string;
    verification_document_name?: string | null;
    verification_document_url?: string | null;
    user?: { name: string; email: string } | null;
}

interface Meta {
    page: number;
    per_page: number;
    total: number;
}

interface Stats {
    total: number;
    active: number;
    completed: number;
    cancelled: number;
    accepted: number;
    acceptance_rate: number;
    top_workers: { id: string; full_name: string; worker_type: string; completed_jobs: number; rating?: number | string | null }[];
}

const STATUSES = ['all', 'pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'rejected'];

export default function AdminBuilding() {
    const ask = useConfirm();
    const roles = (usePage().props.auth as { roles?: string[] } | null)?.roles ?? [];
    const canManage = roles.some((r) => ['super_admin', 'administrator', 'building_admin'].includes(r));
    const [bookings, setBookings] = useState<Booking[]>([]);
    const [meta, setMeta] = useState<Meta | null>(null);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState<string | null>(null);
    const [status, setStatus] = useState('all');
    const [page, setPage] = useState(1);
    const [assigning, setAssigning] = useState<Booking | null>(null);
    const [completing, setCompleting] = useState<Booking | null>(null);
    const [completionNote, setCompletionNote] = useState('');
    const [workers, setWorkers] = useState<Worker[]>([]);
    const [workersLoading, setWorkersLoading] = useState(false);
    const [selectedWorker, setSelectedWorker] = useState('');
    const [quote, setQuote] = useState('');
    const [assignBusy, setAssignBusy] = useState(false);
    const [pendingWorkers, setPendingWorkers] = useState<AdminWorker[]>([]);
    const [approvedWorkers, setApprovedWorkers] = useState<AdminWorker[]>([]);
    const [verificationBusy, setVerificationBusy] = useState<string | null>(null);
    const [stats, setStats] = useState<Stats | null>(null);

    useEffect(() => {
        if (!canManage) return;
        api.get<{ data: Stats }>('/api/building-services/admin/stats')
            .then((res) => setStats(res.data))
            .catch(() => setStats(null));
        api.get<{ data: AdminWorker[] }>('/api/building-services/admin/workers?status=pending')
            .then((res) => setPendingWorkers(rows<AdminWorker>(res)))
            .catch(() => setPendingWorkers([]));
        api.get<{ data: AdminWorker[] }>('/api/building-services/admin/workers?status=approved')
            .then((res) => setApprovedWorkers(rows<AdminWorker>(res)))
            .catch(() => setApprovedWorkers([]));
    }, [canManage]);

    useEffect(() => {
        setLoading(true);
        api.get<{ data: Booking[]; meta: Meta }>(`/api/admin/building/bookings?page=${page}&status=${status}`)
            .then((res) => { setBookings(rows<Booking>(res)); setMeta(res.meta); })
            .catch((e) => { setBookings([]); toast.error(errorMessage(e, 'Failed to load bookings')); })
            .finally(() => setLoading(false));
    }, [status, page]);

    const transition = async (
        b: Booking,
        next: 'confirmed' | 'in_progress' | 'completed' | 'cancelled',
        completionNote?: string,
    ) => {
        if (next === 'cancelled') {
            const ok = await ask({
                title: 'Cancel this booking?',
                description: `The ${b.worker_type} booking for ${b.requester_name ?? 'this customer'} is closed and cannot be reopened.`,
                confirmLabel: 'Cancel booking',
                danger: true,
            });
            if (!ok) return;
        }

        setBusy(b.id);
        try {
            await api.post(`/api/building-services/bookings/${b.id}/transition`, {
                status: next,
                ...(completionNote ? { completion_note: completionNote } : {}),
            });
            setBookings((prev) => prev.map((x) => x.id === b.id ? { ...x, status: next } : x));
            toast.success(`Booking ${next.replace('_', ' ')}.`);
        } catch (e) {
            toast.error(errorMessage(e, 'Status update failed'));
        } finally {
            setBusy(null);
        }
    };

    const openAssign = async (booking: Booking) => {
        setAssigning(booking);
        setSelectedWorker(booking.worker_id ?? '');
        setQuote(booking.quoted_price != null ? String(booking.quoted_price) : '');
        setWorkers([]);
        setWorkersLoading(true);
        try {
            const query = booking.worker_type && booking.worker_type !== 'general'
                ? `?type=${encodeURIComponent(booking.worker_type)}`
                : '';
            const res = await api.get<{ data: Worker[] }>(`/api/building-services/workers${query}`);
            setWorkers(rows<Worker>(res));
        } catch (e) {
            toast.error(errorMessage(e, 'Failed to load workers'));
        } finally {
            setWorkersLoading(false);
        }
    };

    const submitAssignment = async () => {
        if (!assigning || !selectedWorker) return;
        setAssignBusy(true);
        try {
            const res = await api.post<{ data: Booking }>(`/api/building-services/bookings/${assigning.id}/assign`, {
                worker_id: selectedWorker,
                quoted_price: quote === '' ? null : Number(quote),
            });
            const worker = workers.find((w) => w.id === selectedWorker);
            setBookings((prev) => prev.map((row) => row.id === assigning.id
                ? { ...row, ...res.data, worker_name: worker?.full_name ?? row.worker_name }
                : row));
            toast.success('Worker assigned and quote saved.');
            setAssigning(null);
        } catch (e) {
            toast.error(errorMessage(e, 'Assignment failed'));
        } finally {
            setAssignBusy(false);
        }
    };

    const verifyProvider = async (worker: AdminWorker, status: 'approved' | 'rejected' | 'suspended') => {
        if (status !== 'approved') {
            const ok = await ask({
                title: status === 'suspended' ? 'Suspend this provider?' : 'Reject this provider?',
                description: status === 'suspended'
                    ? `${worker.full_name} will be removed from the directory and cannot receive new jobs.`
                    : `${worker.full_name} will stay hidden and cannot receive jobs.`,
                confirmLabel: status === 'suspended' ? 'Suspend provider' : 'Reject provider',
                danger: true,
            });
            if (!ok) return;
        }

        setVerificationBusy(worker.id);
        try {
            await api.post(`/api/building-services/admin/workers/${worker.id}/verification`, { status });
            setPendingWorkers((current) => current.filter((row) => row.id !== worker.id));
            if (status === 'approved') {
                setApprovedWorkers((current) => [worker, ...current.filter((row) => row.id !== worker.id)]);
            } else {
                setApprovedWorkers((current) => current.filter((row) => row.id !== worker.id));
            }
            toast.success(status === 'approved' ? 'Provider approved.' : `Provider ${status}.`);
        } catch (e) {
            toast.error(errorMessage(e, 'Verification update failed'));
        } finally {
            setVerificationBusy(null);
        }
    };

    return (
        <AdminLayout title="Building Services">
            <Head title="Building Services" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Building Service Bookings</h1>
                    <div className="flex items-center gap-3">
                        {meta && <span className="text-sm text-gray-500">{meta.total} bookings</span>}
                        {canManage && (
                            <a
                                href={`/api/admin/building/bookings/export?status=${status}`}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-800"
                            >
                                <Download className="h-4 w-4" /> Export CSV
                            </a>
                        )}
                    </div>
                </div>

                {stats && (
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                            <p className="text-xs font-medium uppercase tracking-wide text-gray-500">Total bookings</p>
                            <p className="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{stats.total}</p>
                        </div>
                        <div className="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                            <p className="text-xs font-medium uppercase tracking-wide text-gray-500">Active</p>
                            <p className="mt-1 text-2xl font-bold text-blue-600">{stats.active}</p>
                        </div>
                        <div className="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                            <p className="text-xs font-medium uppercase tracking-wide text-gray-500">Completed</p>
                            <p className="mt-1 text-2xl font-bold text-green-600">{stats.completed}</p>
                        </div>
                        <div className="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                            <p className="text-xs font-medium uppercase tracking-wide text-gray-500">Customer accepted</p>
                            <p className="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                                {stats.accepted}
                                <span className="ml-2 text-sm font-normal text-gray-500">({stats.acceptance_rate}%)</span>
                            </p>
                        </div>
                    </div>
                )}

                {canManage && (
                    <div className="rounded-xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-900 dark:bg-amber-950/20">
                        <div className="mb-3 flex items-center gap-2">
                            <ShieldCheck className="h-5 w-5 text-amber-600" />
                            <h2 className="font-semibold text-gray-900 dark:text-white">Provider verification</h2>
                            <span className="rounded-full bg-amber-200 px-2 py-0.5 text-xs font-medium text-amber-900">{pendingWorkers.length} pending</span>
                        </div>
                        {pendingWorkers.length === 0 ? (
                            <p className="text-sm text-gray-500">No providers are awaiting verification.</p>
                        ) : (
                            <div className="space-y-2">
                                {pendingWorkers.map((worker) => (
                                    <div key={worker.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-white p-3 dark:bg-gray-800">
                                        <div>
                                            <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                {worker.full_name} <span className="font-normal capitalize text-gray-500">· {worker.worker_type}</span>
                                            </p>
                                            <p className="text-xs text-gray-500">
                                                {worker.phone}{worker.user?.email ? ` · ${worker.user.email}` : ''} · {formatDateTime(worker.created_at)}
                                            </p>
                                            {worker.verification_document_url ? (
                                                <a
                                                    href={worker.verification_document_url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="text-xs font-medium text-blue-600 hover:underline"
                                                >
                                                    View {worker.verification_document_name ?? 'verification document'}
                                                </a>
                                            ) : (
                                                <p className="text-xs text-amber-600">No verification document uploaded</p>
                                            )}
                                        </div>
                                        <div className="flex gap-2">
                                            <button
                                                disabled={verificationBusy === worker.id}
                                                onClick={() => void verifyProvider(worker, 'approved')}
                                                className="rounded-lg bg-green-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-green-700 disabled:opacity-40"
                                            >
                                                Approve
                                            </button>
                                            <button
                                                disabled={verificationBusy === worker.id}
                                                onClick={() => void verifyProvider(worker, 'rejected')}
                                                className="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 disabled:opacity-40 dark:border-red-900 dark:hover:bg-red-950/30"
                                            >
                                                Reject
                                            </button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}

                        {approvedWorkers.length > 0 && (
                            <div className="mt-4 border-t border-amber-200 pt-4 dark:border-amber-900">
                                <p className="mb-2 text-xs font-medium uppercase tracking-wide text-gray-500">
                                    Approved providers ({approvedWorkers.length})
                                </p>
                                <div className="space-y-2">
                                    {approvedWorkers.slice(0, 6).map((worker) => (
                                        <div key={worker.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-white px-3 py-2 dark:bg-gray-800">
                                            <div>
                                                <p className="text-sm font-medium text-gray-900 dark:text-white">
                                                    {worker.full_name} <span className="font-normal capitalize text-gray-500">· {worker.worker_type}</span>
                                                </p>
                                                <p className="text-xs text-gray-500">{worker.phone}</p>
                                            </div>
                                            <button
                                                disabled={verificationBusy === worker.id}
                                                onClick={() => void verifyProvider(worker, 'suspended')}
                                                className="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 disabled:opacity-40 dark:border-red-900 dark:hover:bg-red-950/30"
                                            >
                                                Suspend
                                            </button>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                )}

                <div className="flex flex-wrap gap-2">
                    {STATUSES.map((s) => (
                        <button key={s} onClick={() => { setStatus(s); setPage(1); }}
                            className={`rounded-full px-3 py-1 text-sm font-medium ${status === s ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'}`}>
                            {s.replace('_', ' ')}
                        </button>
                    ))}
                </div>

                <DataTable
                    columns={[
                        {
                            key: 'service', header: 'Service', accessor: 'worker_type', sortable: true,
                            render: (b) => (
                                <>
                                    <p className="font-medium text-gray-900 dark:text-white">{b.worker_type}</p>
                                    <p className="text-xs text-gray-500">{b.service_category}</p>
                                    {b.worker_name && <p className="text-xs text-gray-400">Worker: {b.worker_name}</p>}
                                </>
                            ),
                        },
                        {
                            key: 'requester', header: 'Requester', accessor: 'requester_name', sortable: true,
                            render: (b) => (
                                <>
                                    <p className="font-medium text-gray-900 dark:text-white">{b.requester_name}</p>
                                    <p className="text-xs text-gray-500">{b.requester_email}</p>
                                </>
                            ),
                        },
                        {
                            key: 'address', header: 'Address',
                            render: (b) => (
                                <span className="flex items-center gap-1 text-xs text-gray-500"><MapPin className="h-3 w-3 shrink-0" />{b.address}</span>
                            ),
                        },
                        {
                            key: 'scheduled', header: 'Scheduled', accessor: 'scheduled_date', sortable: true,
                            render: (b) => (
                                <span className="text-xs text-gray-500">
                                    {b.scheduled_date}{b.scheduled_time ? ` ${b.scheduled_time}` : ''}
                                </span>
                            ),
                        },
                        {
                            key: 'estimate', header: 'Estimate', accessor: 'estimated_cost', sortable: true,
                            render: (b) => {
                                const amount = b.quoted_price ?? b.estimated_cost;
                                return (
                                    <span className="font-semibold">
                                        {amount != null ? formatCurrency(Number(amount), b.currency || 'USD') : 'Quote pending'}
                                    </span>
                                );
                            },
                        },
                        {
                            key: 'status', header: 'Status', accessor: 'status', sortable: true,
                            render: (b) => (
                                <span className={`rounded-full px-2 py-0.5 text-xs font-medium capitalize ${statusTone(b.status)}`}>
                                    {b.status.replace('_', ' ')}
                                </span>
                            ),
                        },
                        {
                            key: 'requested', header: 'Requested', accessor: 'created_at', sortable: true,
                            render: (b) => <span className="text-xs text-gray-500">{formatDateTime(b.created_at)}</span>,
                        },
                        {
                            key: 'actions', header: 'Actions',
                            render: (b) => {
                                if (!canManage) {
                                    return <span className="text-xs text-gray-400">View only</span>;
                                }
                                if (b.status === 'completed' || b.status === 'cancelled' || b.status === 'rejected') {
                                    return <span className="text-xs text-gray-400">Closed</span>;
                                }
                                return (
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        <button disabled={busy === b.id} onClick={() => void openAssign(b)}
                                            className="inline-flex items-center gap-1 rounded-lg border border-gray-300 px-2 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-40 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                                            <UserPlus className="h-3 w-3" /> Assign
                                        </button>
                                        {b.status === 'pending' && (
                                            <button disabled={busy === b.id} onClick={() => void transition(b, 'confirmed')}
                                                className="rounded-lg bg-indigo-600 px-2 py-1 text-xs font-medium text-white hover:bg-indigo-700 disabled:opacity-40">
                                                Confirm
                                            </button>
                                        )}
                                        {b.status === 'confirmed' && (
                                            <button disabled={busy === b.id} onClick={() => void transition(b, 'in_progress')}
                                                className="rounded-lg bg-blue-600 px-2 py-1 text-xs font-medium text-white hover:bg-blue-700 disabled:opacity-40">
                                                Start
                                            </button>
                                        )}
                                        {b.status === 'in_progress' && (
                                            <button disabled={busy === b.id} onClick={() => { setCompleting(b); setCompletionNote(''); }}
                                                className="rounded-lg bg-green-600 px-2 py-1 text-xs font-medium text-white hover:bg-green-700 disabled:opacity-40">
                                                Complete
                                            </button>
                                        )}
                                        <button disabled={busy === b.id} onClick={() => void transition(b, 'cancelled')}
                                            className="rounded-lg border border-red-200 px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 disabled:opacity-40 dark:border-red-900 dark:hover:bg-red-950/30">
                                            Cancel
                                        </button>
                                    </div>
                                );
                            },
                        },
                    ]}
                    data={bookings}
                    loading={loading}
                    emptyTitle="No bookings found"
                />

                {meta && meta.total > meta.per_page && (
                    <div className="flex items-center justify-between text-sm text-gray-500">
                        <span>Page {meta.page} · {meta.total} bookings</span>
                        <div className="flex gap-2">
                            <button disabled={meta.page <= 1} onClick={() => setPage(page - 1)}
                                className="rounded-lg border border-gray-300 px-3 py-1 disabled:opacity-40 dark:border-gray-600">Previous</button>
                            <button disabled={meta.page * meta.per_page >= meta.total} onClick={() => setPage(page + 1)}
                                className="rounded-lg border border-gray-300 px-3 py-1 disabled:opacity-40 dark:border-gray-600">Next</button>
                        </div>
                    </div>
                )}
            </div>

            {assigning && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-md rounded-xl bg-white p-5 shadow-xl dark:bg-gray-800">
                        <div className="mb-4 flex items-start justify-between gap-3">
                            <div>
                                <h2 className="font-bold text-gray-900 dark:text-white">Assign worker</h2>
                                <p className="text-xs text-gray-500">
                                    {assigning.worker_type} · {assigning.address}
                                </p>
                            </div>
                            <button onClick={() => setAssigning(null)} className="rounded p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700">
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Worker</label>
                        <select
                            value={selectedWorker}
                            onChange={(e) => setSelectedWorker(e.target.value)}
                            disabled={workersLoading}
                            className="mb-4 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900"
                        >
                            <option value="">{workersLoading ? 'Loading workers...' : 'Select a worker'}</option>
                            {workers.map((w) => (
                                <option key={w.id} value={w.id}>
                                    {w.full_name} ({w.worker_type}{w.rating ? ` · ${Number(w.rating).toFixed(1)}★` : ''})
                                </option>
                            ))}
                        </select>

                        <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Quote ({assigning.currency || 'USD'})
                        </label>
                        <input
                            type="number"
                            min="0"
                            step="0.01"
                            value={quote}
                            onChange={(e) => setQuote(e.target.value)}
                            placeholder="Leave blank to keep the estimate"
                            className="mb-4 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900"
                        />

                        <div className="flex justify-end gap-2">
                            <button onClick={() => setAssigning(null)} className="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600">Cancel</button>
                            <button
                                disabled={!selectedWorker || assignBusy}
                                onClick={() => void submitAssignment()}
                                className="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-40"
                            >
                                {assignBusy ? 'Saving...' : 'Assign & quote'}
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {completing && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-md rounded-xl bg-white p-5 shadow-xl dark:bg-gray-800">
                        <div className="mb-4 flex items-start justify-between gap-3">
                            <div>
                                <h2 className="font-bold text-gray-900 dark:text-white">Complete booking</h2>
                                <p className="text-xs text-gray-500">
                                    {completing.worker_type} · {completing.address}
                                </p>
                            </div>
                            <button onClick={() => setCompleting(null)} className="rounded p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700">
                                <X className="h-4 w-4" />
                            </button>
                        </div>

                        <label htmlFor="admin-completion-note" className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Completion note (required, at least 10 characters)
                        </label>
                        <textarea
                            id="admin-completion-note"
                            rows={3}
                            required
                            minLength={10}
                            value={completionNote}
                            onChange={(e) => setCompletionNote(e.target.value)}
                            placeholder="What work was completed?"
                            className="mb-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900"
                        />
                        <p className="mb-4 text-xs text-gray-400">This note is shown to the customer in their booking history.</p>

                        <div className="flex justify-end gap-2">
                            <button onClick={() => setCompleting(null)} className="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600">Cancel</button>
                            <button
                                disabled={completionNote.trim().length < 10 || busy === completing.id}
                                onClick={() => {
                                    const booking = completing;
                                    const note = completionNote.trim();
                                    setCompleting(null);
                                    setCompletionNote('');
                                    void transition(booking, 'completed', note);
                                }}
                                className="rounded-lg bg-green-600 px-3 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:opacity-40"
                            >
                                Mark completed
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
