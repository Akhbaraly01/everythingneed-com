import AppLayout from '@/layouts/AppLayout';
import { Head, Link, usePage } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { toast } from 'sonner';
import { Calendar, Search, Truck } from 'lucide-react';
import { useState } from 'react';

interface Equipment {
    id: string;
    name: string;
    category: string;
    description?: string | null;
    price_per_day: number | string;
    deposit: number | string;
    stock_quantity: number;
    is_available: boolean;
    status: string;
    image_url?: string | null;
}

interface EquipmentRentalPageProps {
    equipment: Equipment[];
}

export default function EquipmentRentalPage({ equipment = [] }: EquipmentRentalPageProps) {
    const { auth } = usePage().props as { auth?: { user?: { id: string } } | null };
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState<string>('all');
    const [renting, setRenting] = useState<string | null>(null);
    const [rentalStart, setRentalStart] = useState<string>('');
    const [rentalEnd, setRentalEnd] = useState<string>('');
    const [selectedEquipment, setSelectedEquipment] = useState<Equipment | null>(null);
    const [cartMessage, setCartMessage] = useState<string | null>(null);

    const categories = [...new Set(equipment.map((e) => e.category))].sort();

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        // Filter is client-side; the API endpoint supports server-side filtering too.
    };

    const handleRent = async (eq: Equipment) => {
        if (!auth?.user) {
            window.location.href = '/login';
            return;
        }
        if (!rentalStart || !rentalEnd) {
            toast.error('Please select both start and end dates.');
            return;
        }
        if (new Date(rentalEnd) < new Date(rentalStart)) {
            toast.error('End date must be after start date.');
            return;
        }

        setRenting(eq.id);
        try {
            await api.post('/api/building-services/equipment/rent', {
                equipment_id: eq.id,
                rental_start_date: rentalStart,
                rental_end_date: rentalEnd,
                quantity: 1,
            });
            setSelectedEquipment(null);
            setRenting(null);
            setCartMessage(`Reserved "${eq.name}" from ${rentalStart} to ${rentalEnd}.`);
            setTimeout(() => setCartMessage(null), 3000);
        } catch (err) {
            setRenting(null);
            toast.error(errorMessage(err, 'Could not reserve equipment. Please try again.'));
        }
    };

    const filtered = equipment.filter((eq) => {
        const matchesSearch = eq.name.toLowerCase().includes(search.toLowerCase())
            || (eq.description ?? '').toLowerCase().includes(search.toLowerCase());
        const matchesCat = categoryFilter === 'all' || eq.category === categoryFilter;
        return matchesSearch && matchesCat;
    });

    const daysBetween = (start: string, end: string) => {
        const s = new Date(start);
        const e = new Date(end);
        return Math.max(1, Math.ceil((e.getTime() - s.getTime()) / (1000 * 60 * 60 * 24)) + 1);
    };

    return (
        <AppLayout title="Construction Equipment Rental">
            <Head title="Equipment Rental" />

            <div className="space-y-6">
                {/* Cart toast */}
                {cartMessage && (
                    <div className="fixed bottom-4 right-4 z-50 rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white shadow-lg">
                        {cartMessage}
                    </div>
                )}

                {/* Header */}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                            <Truck className="mr-2 h-5 w-5 text-blue-600" /> Equipment Rental
                        </h1>
                        <p className="text-sm text-gray-500">
                            Rent construction equipment by the day. Select dates, reserve, and we will
                            confirm availability before your project starts.
                        </p>
                    </div>
                </div>

                {/* Date selector */}
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-3">
                        <Calendar className="h-4 w-4 text-gray-400" />
                        <label className="text-sm font-medium text-gray-700 dark:text-gray-300">From</label>
                        <input
                            type="date"
                            value={rentalStart}
                            onChange={(e) => setRentalStart(e.target.value)}
                            className="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        />
                        <label className="text-sm font-medium text-gray-700 dark:text-gray-300">To</label>
                        <input
                            type="date"
                            value={rentalEnd}
                            onChange={(e) => setRentalEnd(e.target.value)}
                            className="rounded-lg border border-gray-300 px-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        />
                        {rentalStart && rentalEnd && (
                            <span className="text-xs font-medium text-gray-600 dark:text-gray-400">
                                {daysBetween(rentalStart, rentalEnd)} day{daysBetween(rentalStart, rentalEnd) !== 1 ? 's' : ''}
                            </span>
                        )}
                    </div>
                </div>

                {/* Filters */}
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <form onSubmit={handleSearch} className="flex gap-2 w-full sm:w-auto">
                        <div className="relative flex-1">
                            <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                            <input
                                type="text"
                                placeholder="Search equipment..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="rounded-lg border border-gray-300 py-2 pl-10 pr-4 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                        </div>
                        <button type="submit" className="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500">
                            Search
                        </button>
                    </form>
                    <div className="flex gap-2 overflow-x-auto pb-1 max-w-full" style={{ scrollbarWidth: 'none' }}>
                        <button
                            type="button"
                            onClick={() => setCategoryFilter('all')}
                            className={`flex-shrink-0 rounded-lg px-4 py-2 text-sm font-medium ${
                                categoryFilter === 'all'
                                    ? 'bg-indigo-600 text-white'
                                    : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'
                            }`}
                        >
                            All
                        </button>
                        {categories.map((cat) => (
                        <button
                            key={cat}
                            type="button"
                            onClick={() => setCategoryFilter(cat)}
                            className={`flex-shrink-0 rounded-lg px-4 py-2 text-sm font-medium ${
                                categoryFilter === cat
                                    ? 'bg-indigo-600 text-white'
                                    : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'
                            }`}
                        >
                            {cat.replace('-', ' ').replace(/\b\w/g, (c) => c.toUpperCase())}
                        </button>
                        ))}
                    </div>
                </div>

                <div className="flex items-center gap-2">
                    <p className="text-sm text-gray-500">
                        {filtered.length} equipment{filtered.length !== 1 ? 's' : ''} available
                    </p>
                    {!auth?.user && (
                        <span className="text-xs text-amber-600 bg-amber-50 px-2 py-1 rounded">
                            Sign in to reserve
                        </span>
                    )}
                </div>

                {/* Equipment Grid */}
                <div className="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    {filtered.length === 0 ? (
                        <div className="col-span-full rounded-xl border border-dashed border-gray-300 p-12 text-center dark:border-gray-600 dark:bg-gray-800">
                            <p className="text-sm text-gray-500">No equipment matches your filters.</p>
                        </div>
                    ) : (
                        filtered.map((eq) => {
                            const days = rentalStart && rentalEnd ? daysBetween(rentalStart, rentalEnd) : 1;
                            const dailyPrice = Number(eq.price_per_day || 0);
                            const totalPrice = days * dailyPrice;
                            const deposit = Number(eq.deposit || 0);
                            const isBusy = renting === eq.id;

                            return (
                                <Link
                                    key={eq.id}
                                    href={`/building-services/bookings/${eq.id}`}
                                    className="group rounded-xl bg-white shadow transition hover:shadow-md dark:bg-gray-800"
                                >
                                    <div className="relative aspect-square overflow-hidden rounded-t-lg bg-gray-100">
                                        {eq.image_url ? (
                                            <img src={eq.image_url} alt={eq.name} className="h-full w-full object-cover" />
                                        ) : (
                                            <div className="flex h-full items-center justify-center text-gray-400">
                                                No image
                                            </div>
                                        )}
                                        <span className="absolute right-2 top-2 rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">
                                            Available
                                        </span>
                                    </div>
                                    <div className="p-4">
                                        <h3 className="text-sm font-semibold text-gray-900 dark:text-white">{eq.name}</h3>
                                        <p className="mt-1 text-xs text-gray-500 capitalize">{eq.category}</p>
                                        <div className="mt-3 space-y-2">
                                            <div className="flex items-center justify-between">
                                                <span className="text-xs text-gray-500">Per day</span>
                                                <span className="font-bold text-gray-900 dark:text-white">
                                                    {formatPrice(dailyPrice)}
                                                </span>
                                            </div>
                                            <div className="flex items-center justify-between">
                                                <span className="text-xs text-gray-500">Deposit</span>
                                                <span className="font-medium text-gray-600 dark:text-gray-300">
                                                    {formatPrice(deposit)}
                                                </span>
                                            </div>
                                            {rentalStart && rentalEnd && (
                                                <div className="flex items-center justify-between">
                                                    <span className="text-xs text-gray-500">
                                                        Est. total ({days} day{days !== 1 ? 's' : ''})
                                                    </span>
                                                    <span className="font-bold text-indigo-600 dark:text-indigo-400">
                                                        {formatPrice(totalPrice)}
                                                    </span>
                                                </div>
                                            )}
                                        </div>
                                        <div className="mt-4">
                                            {!auth?.user ? (
                                                <button
                                                    className="w-full rounded-lg bg-gray-400 px-3 py-2 text-sm font-medium text-white opacity-50 cursor-not-allowed disabled"
                                                >
                                                    Sign in to rent
                                                </button>
                                            ) : (
                                                <button
                                                    onClick={(e) => {
                                                        e.preventDefault();
                                                        e.stopPropagation();
                                                        setSelectedEquipment(eq);
                                                        setRenting(null);
                                                    }}
                                                    className={`w-full rounded-lg ${isBusy ? 'bg-gray-400 opacity-50 cursor-not-allowed' : 'bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-500'} disabled`}
                                                    disabled={isBusy || !(rentalStart && rentalEnd)}
                                                >
                                                    {isBusy ? 'Reserving...' : 'Reserve equipment'}
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                </Link>
                            );
                        })
                    )}
                </div>
            </div>

            {/* Rental confirmation modal */}
            {selectedEquipment && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                    <div className="w-full max-w-md rounded-xl bg-white p-5 shadow-xl dark:bg-gray-800">
                        <div className="mb-4 flex items-start justify-between gap-3">
                            <div>
                                <h2 className="font-bold text-gray-900 dark:text-white">Reserve equipment</h2>
                                <p className="text-xs text-gray-500">
                                    {selectedEquipment.category}
                                </p>
                            </div>
                            <button
                                onClick={() => setSelectedEquipment(null)}
                                className="rounded p-1 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700"
                            >
                                <span className="h-4 w-4" aria-label="Close">✕</span>
                            </button>
                        </div>

                        <p className="text-sm text-gray-600 dark:text-gray-300 mb-3">
                            {selectedEquipment.name}
                        </p>

                        <p className="text-sm text-gray-600 dark:text-gray-300 mb-3">
                            {selectedEquipment.name}
                        </p>

                        <div className="space-y-3 mb-4">
                            <label className="text-xs font-medium text-gray-700 dark:text-gray-300">Rental start date</label>
                            <input
                                type="date"
                                value={rentalStart}
                                onChange={(e) => setRentalStart(e.target.value)}
                                className="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                            <label className="text-xs font-medium text-gray-700 dark:text-gray-300">Rental end date</label>
                            <input
                                type="date"
                                value={rentalEnd}
                                onChange={(e) => setRentalEnd(e.target.value)}
                                className="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                            {rentalStart && rentalEnd && (
                                <div className="flex items-center justify-between">
                                    <span className="text-xs text-gray-500">Estimated total</span>
                                    <span className="font-bold text-indigo-600 dark:text-indigo-400">
                                        {formatPrice(daysBetween(rentalStart, rentalEnd) * Number(selectedEquipment.price_per_day || 0))}
                                    </span>
                                </div>
                            )}
                        </div>

                        <div className="flex justify-end gap-2">
                            <button
                                onClick={() => setSelectedEquipment(null)}
                                className="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600"
                            >
                                Cancel
                            </button>
                            <button
                                onClick={() => handleRent(selectedEquipment)}
                                className={`rounded-lg bg-indigo-600 px-3 py-2 text-sm font-medium text-white hover:bg-indigo-500 disabled:opacity-50 ${
                                    !rentalStart || !rentalEnd ? 'disabled' : ''
                                }`}
                            >
                                {renting === selectedEquipment.id ? 'Reserving...' : 'Confirm reservation'}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
