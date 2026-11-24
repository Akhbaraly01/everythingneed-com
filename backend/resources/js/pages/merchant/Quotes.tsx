import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { EmptyState } from '@/components/shared/Ui';
import { api, errorMessage, rows } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { FileText, Plus } from 'lucide-react';

interface Quote {
    id: string;
    reference: string;
    status: string;
    total: number;
    currency: string;
    valid_until: string | null;
    created_at: string;
    items: { product_id: string; product_name: string; quantity: number; unit_price: number; line_total: number }[];
}

export default function MerchantQuotes() {
    const [list, setList] = useState<Quote[]>([]);
    const [creating, setCreating] = useState(false);
    const [open, setOpen] = useState(false);
    const [items, setItems] = useState<{ product_id: string; quantity: number }[]>([{ product_id: '', quantity: 1 }]);
    const [notes, setNotes] = useState('');

    useEffect(() => {
        api.get<{ data: Quote[] }>('/api/merchant/quotes')
            .then((r) => setList(r.data ?? []))
            .catch((e) => toast.error(errorMessage(e, 'Could not load quotations')));
    }, []);

    const addItem = () => setItems([...items, { product_id: '', quantity: 1 }]);
    const removeItem = (i: number) => setItems(items.filter((_, idx) => idx !== i));

    const statusTone = (status: string) => {
        switch (status) {
            case 'accepted': return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-300';
            case 'quoted': return 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300';
            case 'open': return 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300';
            case 'rejected': case 'expired': return 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-300';
            default: return 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400';
        }
    };

    const submitQuote = async (e: React.FormEvent) => {
        e.preventDefault();
        setCreating(true);
        try {
            await api.post('/api/merchant/quotes', { items, notes: notes || undefined });
            toast.success('Quotation request submitted');
            setOpen(false);
            setItems([{ product_id: '', quantity: 1 }]);
            setNotes('');
            api.get<{ data: Quote[] }>('/api/merchant/quotes').then((r) => setList(r.data ?? []));
        } catch (err) {
            toast.error(errorMessage(err, 'Could not submit quotation'));
        } finally {
            setCreating(false);
        }
    };

    return (
        <AppLayout title="Supplier Quotations">
            <Head title="Quotations" />

            <div className="space-y-6">
                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Supplier Quotations</h1>
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            Request quotes from suppliers and negotiate bulk pricing.
                        </p>
                    </div>
                    <button
                        onClick={() => setOpen(true)}
                        className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600"
                    >
                        <Plus className="h-4 w-4" />
                        Request Quote
                    </button>
                </div>

                {list.length === 0 ? (
                    <EmptyState
                        icon={<FileText className="h-10 w-10 text-gray-300" />}
                        title="No quotations yet"
                        description="Submit a request for quotation to receive supplier offers."
                        action={
                            <button
                                onClick={() => setOpen(true)}
                                className="inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600"
                            >
                                <Plus className="h-4 w-4 mr-1.5" />
                                Request Quote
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
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-600 dark:text-gray-300">Valid until</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-left text-gray-600 dark:text-gray-300">Created</th>
                                    <th className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right">Items</th>
                                </tr>
                            </thead>
                            <tbody className="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                {list.map((q) => (
                                    <tr key={q.id} className="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            <span className="font-medium text-gray-900 dark:text-white">{q.reference}</span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3">
                                            <span className={`rounded-full px-3 py-1 text-xs font-medium ${statusTone(q.status)}`}>
                                                {q.status.replace(/_/g, ' ')}
                                            </span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                            <span className="font-medium text-gray-900 dark:text-white">{formatPrice(q.total)} {q.currency}</span>
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right text-gray-500 dark:text-gray-400">
                                            {q.valid_until ?? '—'}
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-gray-500 dark:text-gray-400">
                                            {q.created_at}
                                        </td>
                                        <td className="border border-gray-200 dark:border-gray-600 px-4 py-3 text-right">
                                            {Array.isArray(q.items) ? q.items.length : 0}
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
                            <h3 className="text-lg font-bold text-gray-900 dark:text-white mb-4">Request Quotation</h3>
                            <form onSubmit={submitQuote} className="space-y-4">
                                <div className="space-y-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Items to quote</label>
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
                                                    onClick={() => setItems(items.filter((_, idx) => idx !== i))}
                                                    className="rounded-lg p-2 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-400"
                                                >
                                                    <Plus className="h-3 w-3" />
                                                </button>
                                            )}
                                        </div>
                                    ))}
                                    <button type="button" onClick={() => setItems([...items, { product_id: '', quantity: 1 }])} className="text-xs text-indigo-600 dark:text-indigo-400 hover:underline">
                                        <Plus className="h-3 w-3 mr-1" /> Add item
                                    </button>
                                </div>
                                <div className="space-y-2">
                                    <label className="block text-sm font-medium text-gray-700 dark:text-gray-300">Notes</label>
                                    <textarea
                                        value={notes}
                                        onChange={(e) => setNotes(e.target.value)}
                                        rows={3}
                                        className="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                    />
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
                                        disabled={creating}
                                        className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 dark:bg-indigo-600 disabled:opacity-60"
                                    >
                                        {creating ? 'Submitting…' : 'Request Quote'}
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
