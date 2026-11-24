import AppLayout from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { toast } from 'sonner';
import { formatPrice } from '@/lib/currency';
import { Pill, Search, ShoppingCart, Package, Boxes, Building2 } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import Image from '@/components/shared/Image';

interface Medicine {
    id: string;
    name: string;
    description?: string;
    category?: string;
    price: number;
    stock_quantity: number;
    requires_prescription: boolean;
    classification?: 'OTC' | 'Rx' | 'Controlled' | null;
    active_ingredient?: string | null;
    image_url?: string;
    manufacturer?: string | null;
    dosage_form?: string | null;
    strength?: string | null;
}

type BuyerType = 'consumer' | 'retail' | 'wholesale';

interface BuyerTier {
    id: BuyerType;
    label: string;
    icon: typeof Package;
    discount: number; // percentage
    minQty: number;
    unitLabel: string;
    description: string;
}

const BUYER_TIERS: BuyerTier[] = [
    {
        id: 'consumer',
        label: 'Consumer',
        icon: Package,
        discount: 0,
        minQty: 1,
        unitLabel: 'per piece',
        description: 'Buy individual packets or pieces. No minimum quantity.',
    },
    {
        id: 'retail',
        label: 'Retailer',
        icon: Boxes,
        discount: 10,
        minQty: 10,
        unitLabel: 'per pack (10+ pieces)',
        description: 'For pharmacies and shops. 10% off when buying 10+ pieces.',
    },
    {
        id: 'wholesale',
        label: 'Wholesale',
        icon: Building2,
        discount: 20,
        minQty: 50,
        unitLabel: 'per carton (50+ pieces)',
        description: 'For distributors and hospitals. 20% off when buying 50+ pieces.',
    },
];

/** Req 30 — regulatory tiers exposed in the storefront. */
const CLASSIFICATIONS = [
    { value: '', label: 'All products' },
    { value: 'OTC', label: 'Over-the-counter' },
    { value: 'Rx', label: 'Prescription (Rx)' },
    { value: 'Controlled', label: 'Controlled' },
] as const;

function classificationBadge(value?: string | null) {
    if (value === 'Controlled') return 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300';
    if (value === 'Rx') return 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300';
    return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300';
}

export default function PharmacyIndex() {
    const [medicines, setMedicines] = useState<Medicine[]>([]);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [categoryFilter] = useState('');
    const [classificationFilter, setClassificationFilter] = useState('');
    const [buyerType, setBuyerType] = useState<BuyerType>('consumer');
    const [quantities, setQuantities] = useState<Record<string, number>>({});

    useEffect(() => {
        const params = new URLSearchParams();
        if (search) params.set('search', search);
        if (categoryFilter) params.set('category', categoryFilter);
        if (classificationFilter) params.set('classification', classificationFilter);
        const qs = params.toString();

        api.get<{ data: Medicine[] }>(`/api/medicines${qs ? `?${qs}` : ''}`)
            .then((res) => setMedicines(res.data))
            .catch(() => setMedicines([]))
            .finally(() => setLoading(false));
    }, [search, categoryFilter, classificationFilter]);

    const currentTier = useMemo(() => BUYER_TIERS.find(t => t.id === buyerType)!, [buyerType]);

    const getTieredPrice = (basePrice: number, tier: BuyerType): number => {
        const t = BUYER_TIERS.find(t => t.id === tier)!;
        return basePrice * (1 - t.discount / 100);
    };

    const getQuantity = (medId: string): number => {
        return quantities[medId] ?? currentTier.minQty;
    };

    const setQuantity = (medId: string, qty: number) => {
        const minQty = currentTier.minQty;
        setQuantities(prev => ({ ...prev, [medId]: Math.max(minQty, qty) }));
    };

    const addToCart = (med: Medicine) => {
        const qty = getQuantity(med.id);
        const tieredPrice = getTieredPrice(med.price, buyerType);
        try {
            const cart = JSON.parse(localStorage.getItem('pharmacy_cart') ?? '[]') as { medicine_id: string; name: string; price: number; quantity: number; image_url?: string | null; requires_prescription?: boolean; buyer_type?: string }[];
            const existing = cart.find((i) => i.medicine_id === med.id && i.buyer_type === buyerType);
            if (existing) {
                existing.quantity += qty;
                existing.requires_prescription = med.requires_prescription;
            } else {
                cart.push({
                    medicine_id: med.id,
                    name: med.name,
                    price: tieredPrice,
                    quantity: qty,
                    image_url: med.image_url,
                    requires_prescription: med.requires_prescription,
                    buyer_type: buyerType,
                });
            }
            localStorage.setItem('pharmacy_cart', JSON.stringify(cart));
            toast.success(med.requires_prescription
                ? `Added ${qty} to cart — an active prescription is required at checkout.`
                : `Added ${qty} to cart at ${currentTier.label} price.`);
        } catch (e) {
            toast.error(errorMessage(e, 'Could not add to cart'));
        }
    };

    return (
        <AppLayout title="Pharmaceutical Services">
            <Head title="Pharmaceutical Services" />

            <div className="space-y-6">
                <div>
                    <h1 className="text-xl font-bold text-gray-900 dark:text-white">Pharmaceutical Services</h1>
                    <p className="text-sm text-gray-500">Order medicines and healthcare products — for consumers, retailers, and wholesalers</p>
                </div>

                {/* Buyer type selector */}
                <div className="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <label className="text-sm font-semibold text-gray-700 dark:text-gray-300 block mb-3">
                        Select your buyer type
                    </label>
                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        {BUYER_TIERS.map((tier) => {
                            const Icon = tier.icon;
                            return (
                                <button
                                    key={tier.id}
                                    type="button"
                                    onClick={() => {
                                        setBuyerType(tier.id);
                                        setQuantities({}); // Reset quantities when tier changes
                                    }}
                                    className={`flex flex-col items-start gap-1 rounded-lg border p-3 text-left transition ${
                                        buyerType === tier.id
                                            ? 'border-indigo-500 bg-indigo-50 dark:border-indigo-600 dark:bg-indigo-900/20'
                                            : 'border-gray-200 bg-white hover:border-indigo-300 dark:border-gray-600 dark:bg-gray-700 dark:hover:border-indigo-500'
                                    }`}
                                >
                                    <div className="flex items-center gap-2">
                                        <Icon className="h-4 w-4 text-indigo-600 dark:text-indigo-400" />
                                        <span className="font-semibold text-sm text-gray-900 dark:text-white">{tier.label}</span>
                                        {tier.discount > 0 && (
                                            <span className="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-bold text-green-700 dark:bg-green-900/40 dark:text-green-300">
                                                {tier.discount}% OFF
                                            </span>
                                        )}
                                    </div>
                                    <p className="text-xs text-gray-500 dark:text-gray-400">{tier.description}</p>
                                    <p className="text-[10px] font-medium text-gray-400 dark:text-gray-500 mt-0.5">Min: {tier.minQty} pieces · {tier.unitLabel}</p>
                                </button>
                            );
                        })}
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-4">
                    <div className="relative flex-1 min-w-[220px] max-w-md">
                        <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input type="text" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search medicines..."
                            className="w-full rounded-lg border border-gray-300 py-2 pl-10 pr-4 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700" />
                    </div>
                    <Link href="/pharmacy/cart" className="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        <ShoppingCart className="h-4 w-4" /> Cart
                    </Link>
                </div>

                {/* Req 30 — regulatory classification filter */}
                <div className="flex flex-wrap gap-2" role="group" aria-label="Filter by regulatory classification">
                    {CLASSIFICATIONS.map((option) => (
                        <button
                            key={option.value}
                            type="button"
                            onClick={() => setClassificationFilter(option.value)}
                            aria-pressed={classificationFilter === option.value}
                            className={`rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors ${
                                classificationFilter === option.value
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-gray-300 bg-white text-gray-600 hover:border-indigo-400 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-300'
                            }`}
                        >
                            {option.label}
                        </button>
                    ))}
                </div>

                {loading ? (
                    <div className="rounded-lg bg-white p-12 text-center shadow dark:bg-gray-800"><p className="text-gray-500">Loading...</p></div>
                ) : medicines.length === 0 ? (
                    <div className="rounded-lg bg-white p-12 text-center shadow dark:bg-gray-800">
                        <Pill className="mx-auto h-12 w-12 text-gray-400" />
                        <h3 className="mt-4 text-lg font-medium text-gray-900 dark:text-white">No medicines found</h3>
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {medicines.map((med) => {
                            const tieredPrice = getTieredPrice(med.price, buyerType);
                            const qty = getQuantity(med.id);
                            const lineTotal = tieredPrice * qty;
                            return (
                                <div key={med.id} className="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                                    <div className="h-32 bg-gray-100 rounded-lg flex items-center justify-center dark:bg-gray-700">
                                        {med.image_url ? <Image src={med.image_url} alt="" className="h-full w-full object-cover rounded-lg" /> : <Pill className="h-10 w-10 text-gray-400" />}
                                    </div>
                                    <div className="mt-3">
                                        <div className="flex items-start justify-between gap-2">
                                            <h3 className="font-semibold text-gray-900 dark:text-white">{med.name}</h3>
                                            <span className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide ${classificationBadge(med.classification)}`}>
                                                {med.classification ?? 'OTC'}
                                            </span>
                                        </div>
                                        {med.category && <p className="text-xs text-indigo-600">{med.category}</p>}
                                        {med.active_ingredient && <p className="mt-0.5 text-xs text-gray-500">Active ingredient: {med.active_ingredient}</p>}
                                        {med.manufacturer && <p className="mt-0.5 text-xs text-gray-500">Mfr: {med.manufacturer}</p>}
                                        {med.description && <p className="mt-1 text-xs text-gray-500 line-clamp-2">{med.description}</p>}
                                        {med.requires_prescription && (
                                            <p className={`mt-1 text-xs font-medium ${med.classification === 'Controlled' ? 'text-red-600 dark:text-red-400' : 'text-orange-600'}`}>
                                                {med.classification === 'Controlled'
                                                    ? 'Controlled — verified prescription required'
                                                    : 'Prescription required'}
                                            </p>
                                        )}
                                        {/* Price display with tier */}
                                        <div className="mt-2 space-y-1">
                                            <div className="flex items-center gap-2">
                                                <span className="text-lg font-bold text-gray-900 dark:text-white">{formatPrice(tieredPrice)}</span>
                                                {currentTier.discount > 0 && (
                                                    <span className="text-xs text-gray-400 line-through">{formatPrice(med.price)}</span>
                                                )}
                                                <span className="text-[10px] text-gray-400">{currentTier.unitLabel}</span>
                                            </div>
                                            {/* Quantity selector */}
                                            <div className="flex items-center gap-2">
                                                <label className="text-xs text-gray-500">Qty:</label>
                                                <input
                                                    type="number"
                                                    min={currentTier.minQty}
                                                    value={qty}
                                                    onChange={(e) => setQuantity(med.id, parseInt(e.target.value) || currentTier.minQty)}
                                                    className="w-16 rounded border border-gray-300 px-2 py-1 text-xs focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                                />
                                                <span className="text-xs font-medium text-gray-600 dark:text-gray-400">
                                                    Total: {formatPrice(lineTotal)}
                                                </span>
                                            </div>
                                        </div>
                                        <button
                                            onClick={() => addToCart(med)}
                                            disabled={med.stock_quantity <= 0 || med.stock_quantity < qty}
                                            className="mt-2 w-full rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500 disabled:opacity-50"
                                        >
                                            {med.stock_quantity <= 0
                                                ? 'Out of Stock'
                                                : med.stock_quantity < qty
                                                    ? `Only ${med.stock_quantity} in stock`
                                                    : `Add ${qty} to Cart`}
                                        </button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}

                <div className="mt-8 rounded-lg border border-indigo-200 bg-indigo-50 p-6 text-center dark:border-indigo-800 dark:bg-indigo-900/20">
                    <p className="text-sm text-gray-600 dark:text-gray-300">Can't find the medicine you need?</p>
                    <Link href="/needs/request?category=pharmacy" className="mt-2 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                        Request Your Need
                    </Link>
                </div>
            </div>
        </AppLayout>
    );
}
