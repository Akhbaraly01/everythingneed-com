import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { EmptyState } from '@/components/shared/Ui';
import { api, errorMessage, rows } from '@/lib/api';
import { toast } from 'sonner';
import { Plus, AlertCircle } from 'lucide-react';

interface ProcurementRequest {
    id: string;
    reference: string;
    status: string;
    required_by: string | null;
    matches: { match_status: string }[];
    created_at: string;
}

export default function MerchantProcurement() {
    const [list, setList] = useState<ProcurementRequest[]>([]);
    const [submitting, setSubmitting] = useState(false);
    const [items, setItems] = useState<{ product_id: string; quantity: number }[]>([{ product_id: '', quantity: 1 }]);
    const [notes, setNotes] = useState('');
    const [requiredBy, setRequiredBy] = useState('');
    const [open, setOpen] = useState(false);

    useEffect(() => {
        api.get<{ data: ProcurementRequest[] }>('/api/merchant/procurement')
            .then((r) => setList(r.data ?? []))
            .catch((e) => toast.error(errorMessage(e, 'Could not load procurement requests')));
    }, []);

    const addItem = () => setItems([...items, { product_id: '', quantity: 1 }]);
    const removeItem = (i: number) => setItems(items.filter((_, idx) => idx !== i));

    const statusTone = (status: string) => {
        switch (status) {
            case 'matched': return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
            case 'submitted': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
            case 'quoted': return 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300';
            case 'ordered': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'cancelled': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            default: return 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
        }
    };
    const matchTone = (status: string) => {
        switch (status) {
            case 'available': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'partially_available': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
            case 'requires_confirmation': return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
            case 'alternative': return 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300';
            default: return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
        }
    };

    const submit = async (e: React.FormEvent) => {
        e.preventDefault();
        setSubmitting(true);
        try {
            await api.post('/api/merchant/procurement', {
                items: items.filter((it) => it.product_id),
                notes: notes || undefined,
                required_by: requiredBy || undefined,
            });
            toast.success('Procurement request submitted');
            setOpen(false);
            setItems([{ product_id: '', quantity: 1 }]);
            setNotes('');
            setRequiredBy('');
            api.get<{ data: ProcurementRequest[] }>('/api/merchant/procurement')
                .then((r) => setList(r.data ?? []));
        } catch (err) {
            toast.error(errorMessage(err, 'Could not submit procurement list'));
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <AppLayout title="Procurement Lists">
            <Head title="Procurement" />

            <div className="space-y-6">
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Procurement Lists</h1>
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            Submit a list of items; we match each one to available products and suppliers.
                        </p>
                    </div>
                    <button
                        onClick={() => setOpen(true)}
                        className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600"
                    >
                        <Plus className="h-4 w-4" />
                        Submit List
                    </button>
                </div>

                {list.length === 0 ? (
                    <EmptyState
                        icon={<AlertCircle className="h-10 w-10 text-gray-300" />}
                        title="No procurement requests yet"
                        description="Submit a procurement list to match items against the catalogue and suppliers."
                        action={
                            <button
                                onClick={() => setOpen(true)}
                                className="inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600"
                            >
                                <Plus className="h-4 w-4 mr-1.5" />
                                Submit List
                            </button>
                        }
                    />
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-sm border-collapse border border-gray-200 dark:border-gray-700">
                            <thead>
                                <tr className="bg-gray-50 dark:bg-gray-800">
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Reference</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Status</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Matches</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Required by</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Created</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {list.map((r) => (
                                    <tr key={r.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            <span className="font-medium text-gray-900 dark:text-white">{r.reference}</span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            <span className={`rounded-full px-3 py-1 text-xs font-medium ${statusTone(r.status)}`}>
                                                {r.status.replace(/_/g, ' ')}
                                            </span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            {Array.isArray(r.matches)
                                                ? r.matches.map((m, mi) => (
                                                      <span key={mi} className={`mr-2 inline-block rounded-full px-2.5 py-0.5 text-xs font-medium ${matchTone(m.match_status)}`}>
                                                          {m.match_status.replace(/_/g, ' ')}
                                                      </span>
                                                  ))
                                                : '—'}
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-500 dark:text-gray-400">
                                            {r.required_by ?? '—'}
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                            {r.created_at}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {open && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center">
                        <div className="fixed inset-0 bg-black/40 backdrop-blur-sm" onClick={() => setOpen(false)} />
                        <div className="relative bg-white dark:bg-gray-800 rounded-xl p-6 max-w-lg w-full mx-4 shadow-2xl">
                            <h3 className="text-lg font-bold text-gray-900 dark:text-white mb-4">Submit Procurement List</h3>
                            <form onSubmit={submit} className="space-y-4">
                                <div className="space-y-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Items to source</label>
                                    {items.map((item, i) => (
                                        <div key={i} className="flex gap-2">
                                            <input
                                                placeholder="Product ID or SKU"
                                                value={item.product_id}
                                                onChange={(e) => {
                                                    const next = [...items];
                                                    next[i].product_id = e.target.value;
                                                    setItems(next);
                                                }}
                                                className="flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                            />
                                            <input
                                                type="number"
                                                min="1"
                                                value={item.quantity}
                                                onChange={(e) => {
                                                    const next = [...items];
                                                    next[i].quantity = Math.max(1, parseInt(e.target.value, 10) || 1);
                                                    setItems(next);
                                                }}
                                                className="w-20 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                            />
                                            {items.length > 1 && (
                                                <button
                                                    type="button"
                                                    onClick={() => removeItem(i)}
                                                    className="rounded-lg p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-400"
                                                >
                                                    <AlertCircle className="h-4 w-4" />
                                                </button>
                                            )}
                                        </div>
                                    ))}
                                    <button type="button" onClick={addItem} className="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">
                                        <Plus className="h-3 w-3 mr-1" /> Add item
                                    </button>
                                </div>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-2">
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Required by</label>
                                        <input
                                            type="date"
                                            value={requiredBy}
                                            onChange={(e) => setRequiredBy(e.target.value)}
                                            className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                        />
                                    </div>
                                    <div className="space-y-2 sm:col-span-2">
                                        <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Notes / budget</label>
                                        <textarea
                                            value={notes}
                                            onChange={(e) => setNotes(e.target.value)}
                                            rows={2}
                                            className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                        />
                                    </div>
                                </div>
                                <div className="flex justify-end gap-3 pt-4">
                                    <button
                                        type="button"
                                        onClick={() => setOpen(false)}
                                        className="rounded-lg px-4 py-2 text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700"
                                    >
                                        Cancel
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={submitting}
                                        className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600 disabled:opacity-60"
                                    >
                                        {submitting ? 'Submitting…' : 'Submit List'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
