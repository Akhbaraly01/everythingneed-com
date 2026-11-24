import { Head, Link, router } from '@inertiajs/react';
import { ChangeEvent, FormEvent, useEffect, useMemo, useState } from 'react';
import AppLayout from '@/layouts/AppLayout';
import { formatDate } from '@/lib/utils';
import { api, errorMessage, rows } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { Button } from '@/components/shared/Button';
import {
    CalendarClock,
    CheckCircle2,
    ClipboardList,
    FileText,
    Minus,
    Pill,
    Plus,
    Search,
    Send,
    ShoppingCart,
    Stethoscope,
    Trash2,
    Upload,
} from 'lucide-react';

interface PrescriptionItem {
    name: string;
    dosage?: string;
    frequency?: string;
    duration?: string;
}

interface PrescriptionView {
    id: string;
    code: string;
    status: 'active' | 'filled' | 'expired';
    is_expired: boolean;
    expires_at?: string | null;
    created_at?: string | null;
    notes?: string | null;
    items: PrescriptionItem[];
    diagnosis?: string | null;
    follow_up_date?: string | null;
    doctor?: { full_name: string; specialization?: string } | null;
}

interface Medicine {
    id: string;
    name: string;
    description?: string | null;
    category?: string | null;
    price: number;
    stock_quantity: number;
    requires_prescription: boolean;
    classification?: 'OTC' | 'Rx' | 'Controlled' | null;
    image_url?: string | null;
    manufacturer?: string | null;
    dosage_form?: string | null;
    strength?: string | null;
}

interface CartLine {
    medicine_id: string;
    name: string;
    price: number;
    quantity: number;
    image_url?: string | null;
    requires_prescription?: boolean;
    buyer_type?: string;
}

type Tab = 'shop' | 'request' | 'upload' | 'prescriptions';

interface Props {
    prescriptions: PrescriptionView[];
}

const TABS: { id: Tab; label: string; icon: typeof Pill }[] = [
    { id: 'shop', label: 'Shop medicines', icon: ShoppingCart },
    { id: 'request', label: 'Request a list', icon: ClipboardList },
    { id: 'upload', label: 'Upload prescription', icon: Upload },
    { id: 'prescriptions', label: 'Prescriptions on file', icon: FileText },
];

const CLASSIFICATIONS = [
    { value: '', label: 'All products' },
    { value: 'OTC', label: 'Over-the-counter' },
    { value: 'Rx', label: 'Prescription (Rx)' },
    { value: 'Controlled', label: 'Controlled' },
];

function readCart(): CartLine[] {
    if (typeof window === 'undefined') return [];
    try {
        const raw = localStorage.getItem('pharmacy_cart');
        return raw ? (JSON.parse(raw) as CartLine[]) : [];
    } catch {
        return [];
    }
}

function classificationBadge(value?: string | null) {
    if (value === 'Controlled') return 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300';
    if (value === 'Rx') return 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300';
    return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300';
}

function statusChip(p: PrescriptionView) {
    if (p.status === 'filled') {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                <CheckCircle2 className="h-3.5 w-3.5" /> Filled
            </span>
        );
    }
    if (p.status === 'expired' || p.is_expired) {
        return (
            <span className="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                Expired
            </span>
        );
    }
    return (
        <span className="inline-flex items-center gap-1 rounded-full bg-blue-100 px-2.5 py-1 text-xs font-medium text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
            Active
        </span>
    );
}

export default function HealthcarePrescriptions({ prescriptions }: Props) {
    const [tab, setTab] = useState<Tab>('shop');
    const [ordering, setOrdering] = useState<string | null>(null);

    const [medicines, setMedicines] = useState<Medicine[]>([]);
    const [medicinesLoading, setMedicinesLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [classification, setClassification] = useState('');
    const [cartCount, setCartCount] = useState(0);

    const [requestText, setRequestText] = useState('');
    const [requestNotes, setRequestNotes] = useState('');
    const [requestAddress, setRequestAddress] = useState('');
    const [requestFile, setRequestFile] = useState<File | null>(null);
    const [requesting, setRequesting] = useState(false);

    const [uploadFile, setUploadFile] = useState<File | null>(null);
    const [uploadNotes, setUploadNotes] = useState('');
    const [uploadAddress, setUploadAddress] = useState('');
    const [uploading, setUploading] = useState(false);

    useEffect(() => {
        setCartCount(readCart().reduce((sum, line) => sum + Number(line.quantity || 0), 0));
    }, []);

    useEffect(() => {
        let active = true;
        const timer = setTimeout(() => {
            setMedicinesLoading(true);
            const params = new URLSearchParams({ per_page: '60' });
            if (search.trim()) params.set('search', search.trim());
            if (classification) params.set('classification', classification);

            api.get<{ data: Medicine[] }>(`/api/medicines?${params.toString()}`)
                .then((res) => {
                    if (active) setMedicines(rows(res));
                })
                .catch(() => {
                    if (active) setMedicines([]);
                })
                .finally(() => {
                    if (active) setMedicinesLoading(false);
                });
        }, 300);

        return () => {
            active = false;
            clearTimeout(timer);
        };
    }, [search, classification]);

    const parsedItems = useMemo(
        () =>
            requestText
                .split('\n')
                .map((line) => line.trim())
                .filter(Boolean)
                .map((line) => {
                    const match = line.match(/^(.*?)(?:\s*[x\u00d7]\s*(\d+))$/i);
                    const quantity = match ? Number.parseInt(match[2], 10) : 1;
                    return {
                        name: (match ? match[1] : line).trim(),
                        quantity: Number.isFinite(quantity) ? Math.min(100, Math.max(1, quantity)) : 1,
                    };
                })
                .filter((item) => item.name !== ''),
        [requestText],
    );

    const addToCart = (med: Medicine) => {
        const cart = readCart();
        const existing = cart.find((line) => line.medicine_id === med.id);
        if (existing) {
            existing.quantity += 1;
            existing.requires_prescription = med.requires_prescription;
        } else {
            cart.push({
                medicine_id: med.id,
                name: med.name,
                price: Number(med.price),
                quantity: 1,
                image_url: med.image_url ?? null,
                requires_prescription: med.requires_prescription,
                buyer_type: 'consumer',
            });
        }
        localStorage.setItem('pharmacy_cart', JSON.stringify(cart));
        setCartCount(cart.reduce((sum, line) => sum + Number(line.quantity || 0), 0));
        toast.success(
            med.requires_prescription
                ? `${med.name} added - an active prescription is required at checkout.`
                : `${med.name} added to your cart.`,
        );
    };

    const changeQuantity = (medicineId: string, delta: number) => {
        const cart = readCart();
        const line = cart.find((entry) => entry.medicine_id === medicineId);
        if (!line) return;
        line.quantity = Math.max(1, Number(line.quantity) + delta);
        localStorage.setItem('pharmacy_cart', JSON.stringify(cart));
        setCartCount(cart.reduce((sum, entry) => sum + Number(entry.quantity || 0), 0));
    };

    const removeFromCart = (medicineId: string) => {
        const cart = readCart().filter((entry) => entry.medicine_id !== medicineId);
        if (cart.length === 0) localStorage.removeItem('pharmacy_cart');
        else localStorage.setItem('pharmacy_cart', JSON.stringify(cart));
        setCartCount(cart.reduce((sum, entry) => sum + Number(entry.quantity || 0), 0));
        toast.success('Removed from cart');
    };

    const cartLines = readCart();

    const handleRequest = async (event: FormEvent) => {
        event.preventDefault();
        if (parsedItems.length === 0) {
            toast.error('Add at least one medicine to your list.');
            return;
        }
        if (requesting) return;

        setRequesting(true);
        try {
            const form = new FormData();
            parsedItems.forEach((item, index) => {
                form.append(`items[${index}][name]`, item.name);
                form.append(`items[${index}][quantity]`, String(item.quantity));
            });
            if (requestNotes.trim()) form.append('notes', requestNotes.trim());
            if (requestAddress.trim()) form.append('delivery_address', requestAddress.trim());
            if (requestFile) form.append('prescription', requestFile);

            const res = await api.post<{ data: { id: string } }>('/api/pharmacy/medicine-requests', form);
            toast.success('Request sent - the pharmacy will confirm availability and pricing.');
            router.visit(`/pharmacy/orders/${res.data.id}`);
        } catch (e) {
            toast.error(errorMessage(e, 'Could not send your request'));
        } finally {
            setRequesting(false);
        }
    };

    const handleUpload = async (event: FormEvent) => {
        event.preventDefault();
        if (!uploadFile) {
            toast.error('Choose a prescription photo or PDF first.');
            return;
        }
        if (uploading) return;

        setUploading(true);
        try {
            const form = new FormData();
            form.append('prescription', uploadFile);
            if (uploadNotes.trim()) form.append('notes', uploadNotes.trim());
            if (uploadAddress.trim()) form.append('delivery_address', uploadAddress.trim());

            const res = await api.post<{ data: { id: string } }>('/api/pharmacy/prescriptions', form);
            toast.success('Prescription uploaded - the pharmacy will review it.');
            router.visit(`/pharmacy/orders/${res.data.id}`);
        } catch (e) {
            toast.error(errorMessage(e, 'Could not upload your prescription'));
        } finally {
            setUploading(false);
        }
    };

    const sendToPharmacy = async (p: PrescriptionView) => {
        setOrdering(p.id);
        try {
            await api.post(`/api/prescriptions/${p.id}/order`, {
                items: p.items.map((it) => ({ name: it.name, quantity: 1 })),
            });
            toast.success('Sent to pharmacy');
            router.reload({ only: ['prescriptions'] });
        } catch (e) {
            toast.error(errorMessage(e, 'Failed to send to pharmacy'));
        } finally {
            setOrdering(null);
        }
    };

    return (
        <AppLayout title="Pharmaceutical Services">
            <Head title="Pharmaceutical Services" />
            <div className="mx-auto max-w-5xl px-4 py-8">
                <div className="mb-4 flex flex-wrap gap-2 text-sm">
                    <Link href="/healthcare/bookings" className="font-medium text-indigo-600 hover:underline">
                        Health Bookings
                    </Link>
                    <Link href="/healthcare/records" className="font-medium text-indigo-600 hover:underline">
                        Health Records
                    </Link>
                    <Link href="/pharmacy" className="font-medium text-indigo-600 hover:underline">
                        Full pharmacy storefront
                    </Link>
                </div>

                <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-teal-100">
                            <Pill className="h-6 w-6 text-teal-600" />
                        </span>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Pharmaceutical Services</h1>
                            <p className="text-sm text-gray-500">
                                Affordable medicines delivered - shop the catalogue, send a request list, or upload a prescription.
                            </p>
                        </div>
                    </div>
                    <Link
                        href="/pharmacy/cart"
                        className="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                    >
                        <ShoppingCart className="h-4 w-4" />
                        Cart{cartCount > 0 ? ` (${cartCount})` : ''}
                    </Link>
                </div>

                <div className="mb-6 grid gap-3 sm:grid-cols-3">
                    {TABS.slice(0, 3).map((entry) => {
                        const Icon = entry.icon;
                        return (
                            <button
                                key={entry.id}
                                type="button"
                                onClick={() => setTab(entry.id)}
                                className={`flex flex-col items-start gap-1 rounded-xl border p-4 text-left transition ${
                                    tab === entry.id
                                        ? 'border-teal-500 bg-teal-50 dark:border-teal-400 dark:bg-teal-900/20'
                                        : 'border-gray-200 bg-white hover:border-teal-300 dark:border-gray-700 dark:bg-gray-800'
                                }`}
                            >
                                <Icon className={`h-5 w-5 ${tab === entry.id ? 'text-teal-600' : 'text-gray-400'}`} />
                                <span className="font-semibold text-gray-900 dark:text-white">{entry.label}</span>
                                <span className="text-xs text-gray-500">
                                    {entry.id === 'shop' && 'Browse and add medicines to your cart.'}
                                    {entry.id === 'request' && 'Type what you need; the pharmacy prices it.'}
                                    {entry.id === 'upload' && 'Send a photo or PDF of your prescription.'}
                                </span>
                            </button>
                        );
                    })}
                </div>

                <div className="mb-6 flex flex-wrap gap-2 border-b border-gray-200 dark:border-gray-700">
                    {TABS.map((entry) => (
                        <button
                            key={entry.id}
                            type="button"
                            onClick={() => setTab(entry.id)}
                            className={`-mb-px border-b-2 px-4 py-2 text-sm font-medium ${
                                tab === entry.id
                                    ? 'border-teal-600 text-teal-700 dark:text-teal-300'
                                    : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'
                            }`}
                        >
                            {entry.label}
                        </button>
                    ))}
                </div>

                {tab === 'shop' && (
                    <div className="space-y-4">
                        <div className="flex flex-wrap items-center gap-3">
                            <div className="relative min-w-[220px] max-w-md flex-1">
                                <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                <input
                                    type="text"
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    placeholder="Search medicines by name..."
                                    className="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm focus:border-teal-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700"
                                />
                            </div>
                            <select
                                value={classification}
                                onChange={(e) => setClassification(e.target.value)}
                                className="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700"
                            >
                                {CLASSIFICATIONS.map((option) => (
                                    <option key={option.value} value={option.value}>
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                            <Link href="/pharmacy" className="text-sm font-medium text-indigo-600 hover:underline">
                                Bulk / wholesale pricing
                            </Link>
                        </div>

                        {cartLines.length > 0 && (
                            <div className="space-y-2 rounded-xl border border-indigo-200 bg-indigo-50 p-4 dark:border-indigo-800 dark:bg-indigo-900/20">
                                <div className="flex items-center justify-between">
                                    <p className="flex items-center gap-2 text-sm font-semibold text-indigo-900 dark:text-indigo-200">
                                        <ShoppingCart className="h-4 w-4" /> In your cart
                                    </p>
                                    <Link href="/pharmacy/cart" className="text-sm font-semibold text-indigo-700 hover:underline dark:text-indigo-300">
                                        Checkout
                                    </Link>
                                </div>
                                {cartLines.map((line) => (
                                    <div key={line.medicine_id} className="flex items-center justify-between gap-3 text-sm">
                                        <span className="text-indigo-900 dark:text-indigo-200">
                                            {line.name}
                                            {line.requires_prescription && (
                                                <span className="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-amber-800">
                                                    Rx required
                                                </span>
                                            )}
                                        </span>
                                        <span className="flex items-center gap-2">
                                            <button
                                                type="button"
                                                onClick={() => changeQuantity(line.medicine_id, -1)}
                                                className="rounded border border-indigo-300 p-1 dark:border-indigo-700"
                                                aria-label={`Decrease ${line.name}`}
                                            >
                                                <Minus className="h-3 w-3" />
                                            </button>
                                            <span className="w-6 text-center">{line.quantity}</span>
                                            <button
                                                type="button"
                                                onClick={() => changeQuantity(line.medicine_id, 1)}
                                                className="rounded border border-indigo-300 p-1 dark:border-indigo-700"
                                                aria-label={`Increase ${line.name}`}
                                            >
                                                <Plus className="h-3 w-3" />
                                            </button>
                                            <span className="w-16 text-right font-semibold">
                                                {formatPrice(Number(line.price) * Number(line.quantity))}
                                            </span>
                                            <button
                                                type="button"
                                                onClick={() => removeFromCart(line.medicine_id)}
                                                className="text-red-600 hover:text-red-700"
                                                aria-label={`Remove ${line.name}`}
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </button>
                                        </span>
                                    </div>
                                ))}
                            </div>
                        )}

                        {medicinesLoading ? (
                            <div className="rounded-xl border border-dashed border-gray-300 p-16 text-center dark:border-gray-600">
                                <p className="text-gray-500">Loading medicines...</p>
                            </div>
                        ) : medicines.length === 0 ? (
                            <div className="rounded-xl border border-dashed border-gray-300 p-16 text-center dark:border-gray-600">
                                <Pill className="mx-auto mb-3 h-10 w-10 text-gray-300" />
                                <p className="font-medium text-gray-900 dark:text-white">No medicines match your search</p>
                                <button
                                    type="button"
                                    onClick={() => setTab('request')}
                                    className="mt-3 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700"
                                >
                                    Send us your list instead
                                </button>
                            </div>
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {medicines.map((med) => {
                                    const outOfStock = Number(med.stock_quantity) <= 0;
                                    return (
                                        <div
                                            key={med.id}
                                            className="flex flex-col rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800"
                                        >
                                            <div className="mb-2 flex items-start justify-between gap-2">
                                                <div>
                                                    <p className="font-semibold text-gray-900 dark:text-white">{med.name}</p>
                                                    <p className="text-xs text-gray-500">
                                                        {[med.strength, med.dosage_form].filter(Boolean).join(' - ') || med.category || 'Medicine'}
                                                    </p>
                                                </div>
                                                <span
                                                    className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase ${classificationBadge(med.classification)}`}
                                                >
                                                    {med.classification ?? 'OTC'}
                                                </span>
                                            </div>
                                            {med.manufacturer && <p className="text-xs text-gray-400">{med.manufacturer}</p>}
                                            <div className="mt-3 flex items-center justify-between">
                                                <span className="text-lg font-bold text-gray-900 dark:text-white">
                                                    {formatPrice(Number(med.price))}
                                                </span>
                                                <span className={`text-xs ${outOfStock ? 'text-red-500' : 'text-gray-500'}`}>
                                                    {outOfStock ? 'Out of stock' : `${med.stock_quantity} in stock`}
                                                </span>
                                            </div>
                                            <button
                                                type="button"
                                                onClick={() => addToCart(med)}
                                                disabled={outOfStock}
                                                className="mt-3 inline-flex items-center justify-center gap-2 rounded-lg bg-teal-600 px-3 py-2 text-sm font-semibold text-white hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-50"
                                            >
                                                <Plus className="h-4 w-4" /> Add to cart
                                            </button>
                                        </div>
                                    );
                                })}
                            </div>
                        )}

                        <p className="text-xs text-gray-500">
                            Prescription-only and controlled medicines require an active prescription at checkout. You can upload one on
                            the next tab.
                        </p>
                    </div>
                )}

                {tab === 'request' && (
                    <form onSubmit={handleRequest} className="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div>
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Request medicines by list</h2>
                            <p className="mt-1 text-sm text-gray-500">
                                Type one medicine per line. Add a quantity with <code className="rounded bg-gray-100 px-1 dark:bg-gray-700">x2</code>{' '}
                                (for example, <code className="rounded bg-gray-100 px-1 dark:bg-gray-700">Paracetamol 500mg x2</code>).
                                The pharmacy confirms availability and price, then sends your order for payment.
                            </p>
                        </div>

                        <label className="block">
                            <span className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Medicines needed</span>
                            <textarea
                                value={requestText}
                                onChange={(e) => setRequestText(e.target.value)}
                                rows={6}
                                required
                                placeholder={'Paracetamol 500mg x2\nAmoxicillin 250mg\nVitamin C'}
                                className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700"
                            />
                        </label>
                        {parsedItems.length > 0 && (
                            <p className="text-xs text-gray-500">
                                {parsedItems.length} item{parsedItems.length === 1 ? '' : 's'} detected.
                            </p>
                        )}

                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="block">
                                <span className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Delivery address
                                </span>
                                <input
                                    type="text"
                                    value={requestAddress}
                                    onChange={(e) => setRequestAddress(e.target.value)}
                                    placeholder="Street, city, region, country"
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700"
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Photo or PDF (optional)
                                </span>
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,application/pdf"
                                    onChange={(e: ChangeEvent<HTMLInputElement>) => setRequestFile(e.target.files?.[0] ?? null)}
                                    className="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-teal-700 dark:text-gray-300 dark:file:bg-teal-900/30 dark:file:text-teal-300"
                                />
                            </label>
                        </div>

                        <label className="block">
                            <span className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Notes (optional)</span>
                            <textarea
                                value={requestNotes}
                                onChange={(e) => setRequestNotes(e.target.value)}
                                rows={3}
                                placeholder="Anything the pharmacist should know"
                                className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700"
                            />
                        </label>

                        <button
                            type="submit"
                            disabled={requesting || parsedItems.length === 0}
                            className="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <Send className="h-4 w-4" /> {requesting ? 'Sending request...' : 'Send request to pharmacy'}
                        </button>
                    </form>
                )}

                {tab === 'upload' && (
                    <form onSubmit={handleUpload} className="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div>
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Upload a prescription</h2>
                            <p className="mt-1 text-sm text-gray-500">
                                Send a clear photo or PDF from your doctor. The pharmacy reviews it and prepares your medicine order.
                            </p>
                        </div>

                        <label className="block">
                            <span className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                Prescription file (JPG, PNG or PDF, max 5 MB)
                            </span>
                            <input
                                type="file"
                                accept="image/jpeg,image/png,application/pdf"
                                required
                                onChange={(e: ChangeEvent<HTMLInputElement>) => setUploadFile(e.target.files?.[0] ?? null)}
                                className="block w-full text-sm text-gray-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-teal-700 dark:text-gray-300 dark:file:bg-teal-900/30 dark:file:text-teal-300"
                            />
                        </label>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="block">
                                <span className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Delivery address
                                </span>
                                <input
                                    type="text"
                                    value={uploadAddress}
                                    onChange={(e) => setUploadAddress(e.target.value)}
                                    placeholder="Street, city, region, country"
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700"
                                />
                            </label>
                            <label className="block">
                                <span className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Notes (optional)</span>
                                <input
                                    type="text"
                                    value={uploadNotes}
                                    onChange={(e) => setUploadNotes(e.target.value)}
                                    placeholder="Pharmacy instructions"
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700"
                                />
                            </label>
                        </div>

                        <button
                            type="submit"
                            disabled={uploading || !uploadFile}
                            className="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <Upload className="h-4 w-4" /> {uploading ? 'Uploading...' : 'Upload prescription'}
                        </button>
                    </form>
                )}

                {tab === 'prescriptions' && (
                    <div className="space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <p className="text-sm text-gray-500">{prescriptions.length} prescription{prescriptions.length === 1 ? '' : 's'} on file</p>
                            <Link href="/pharmacy/prescription-upload" className="text-sm font-medium text-indigo-600 hover:underline">
                                Upload another prescription
                            </Link>
                        </div>

                        {prescriptions.length === 0 ? (
                            <div className="rounded-xl border border-dashed border-gray-300 p-16 text-center dark:border-gray-600">
                                <FileText className="mx-auto mb-3 h-10 w-10 text-gray-300" />
                                <p className="font-medium text-gray-900 dark:text-white">No prescriptions yet</p>
                                <button
                                    type="button"
                                    onClick={() => setTab('upload')}
                                    className="mt-3 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700"
                                >
                                    Upload a prescription
                                </button>
                            </div>
                        ) : (
                            prescriptions.map((p) => (
                                <div
                                    key={p.id}
                                    className="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-dashed border-gray-200 bg-gray-50 px-5 py-3 dark:border-gray-600 dark:bg-gray-700/40">
                                        <div>
                                            <p className="font-mono text-xs uppercase tracking-wide text-gray-400">{p.code}</p>
                                            <p className="flex items-center gap-1.5 text-sm font-semibold text-gray-900 dark:text-white">
                                                <Stethoscope className="h-4 w-4 text-teal-500" />
                                                {p.doctor?.full_name ?? 'Healthcare provider'}
                                                {p.doctor?.specialization && (
                                                    <span className="font-normal text-gray-500"> - {p.doctor.specialization}</span>
                                                )}
                                            </p>
                                        </div>
                                        {statusChip(p)}
                                    </div>

                                    <div className="px-5 py-4">
                                        {p.diagnosis && (
                                            <p className="mb-3 text-sm text-gray-600 dark:text-gray-300">
                                                <strong>Diagnosis:</strong> {p.diagnosis}
                                            </p>
                                        )}
                                        <ul className="divide-y divide-gray-100 dark:divide-gray-700">
                                            {p.items.map((item, i) => (
                                                <li key={i} className="flex items-start justify-between py-2.5 first:pt-0 last:pb-0">
                                                    <span className="text-sm font-medium text-gray-900 dark:text-white">{item.name}</span>
                                                    <span className="ml-4 text-right text-xs text-gray-500">
                                                        {[item.dosage, item.frequency, item.duration].filter(Boolean).join(' - ') ||
                                                            'As directed'}
                                                    </span>
                                                </li>
                                            ))}
                                        </ul>

                                        {(p.expires_at || p.follow_up_date) && (
                                            <div className="mt-3 flex flex-wrap gap-2">
                                                {p.expires_at && (
                                                    <span className="flex items-center gap-1.5 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                                                        <CalendarClock className="h-3.5 w-3.5" /> Expires: {formatDate(p.expires_at)}
                                                    </span>
                                                )}
                                                {p.follow_up_date && (
                                                    <span className="flex items-center gap-1.5 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800 dark:bg-blue-950/40 dark:text-blue-300">
                                                        <CalendarClock className="h-3.5 w-3.5" /> Follow-up: {formatDate(p.follow_up_date)}
                                                    </span>
                                                )}
                                            </div>
                                        )}

                                        {p.status === 'active' && !p.is_expired && (
                                            <Button
                                                onClick={() => sendToPharmacy(p)}
                                                loading={ordering === p.id}
                                                variant="success"
                                                size="sm"
                                                className="mt-4 gap-1.5"
                                                iconLeft={<Send className="h-4 w-4" />}
                                            >
                                                Send to pharmacy
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
