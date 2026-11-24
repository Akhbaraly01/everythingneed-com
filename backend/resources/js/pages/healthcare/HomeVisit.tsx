import AppLayout from '@/layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { LocationPicker, type LocationValue } from '@/components/shared/LocationPicker';
import ConsultationIntake, { EMPTY_INTAKE, type IntakeValue } from '@/components/healthcare/ConsultationIntake';
import { questionsFor } from '@/lib/healthcareIntake';
import { api, errorMessage } from '@/lib/api';
import { formatPrice } from '@/lib/currency';
import { Button } from '@/components/shared/Button';
import { toast } from 'sonner';
import { useCallback, useEffect, useRef, useState } from 'react';
import { ArrowLeft, CalendarDays, Clock3, Home, RefreshCw, User, ArrowRight } from 'lucide-react';
import type { AvailabilityCalendar, AvailabilitySlot } from '@/types/healthcare';

interface Professional {
    id: string;
    full_name: string;
    specialization: string;
    profession?: string;
    consultation_fee: number | string;
    home_visit_fee?: number | string | null;
    avatar_url?: string | null;
    rating?: number | null;
}

function isoDate(date: Date): string {
    const year = date.getFullYear();
    const month = `${date.getMonth() + 1}`.padStart(2, '0');
    const day = `${date.getDate()}`.padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function daysBetween(days: number): string {
    const date = new Date();
    date.setDate(date.getDate() + days);

    return isoDate(date);
}

function dayLabel(date: string): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });
}

export default function HomeVisit() {
    const [professionals, setProfessionals] = useState<Professional[]>([]);
    const [loading, setLoading] = useState(true);
    const [selected, setSelected] = useState<Professional | null>(null);
    const [professionFilter, setProfessionFilter] = useState('');
    const [form, setForm] = useState({ symptoms: '', description: '', home_address: '' });
    const [intake, setIntake] = useState<IntakeValue>(EMPTY_INTAKE);
    const [location, setLocation] = useState<LocationValue>({});
    const [calendar, setCalendar] = useState<AvailabilityCalendar | null>(null);
    const [selectedDate, setSelectedDate] = useState('');
    const [selectedTime, setSelectedTime] = useState('');
    const [availabilityLoading, setAvailabilityLoading] = useState(false);
    const [refreshing, setRefreshing] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    // Monotonic id so a slow response for a previously selected
    // professional can never overwrite the current calendar.
    const availabilityRequest = useRef(0);

    const professions = ['doctor', 'nurse', 'chew', 'dentist', 'pharmacist', 'medical_laboratory_scientist', 'physiotherapist', 'optometrist', 'midwife', 'dietitian', 'psychologist', 'other'];

    useEffect(() => {
        const params = new URLSearchParams();
        if (professionFilter) params.set('profession', professionFilter);
        const query = params.toString() ? `?${params.toString()}` : '';
        api.get<{ data: Professional[] }>(`/api/health/doctors${query}`)
            .then((res) => setProfessionals(Array.isArray(res.data) ? res.data : []))
            .catch(() => setProfessionals([]))
            .finally(() => setLoading(false));
    }, [professionFilter]);

    const feeOf = (p: Professional): number => {
        const home = Number(p.home_visit_fee);
        if (Number.isFinite(home) && home > 0) return home;
        return Number(p.consultation_fee) || 0;
    };

    const selectedDay = calendar?.days.find((day) => day.date === selectedDate);
    const slots: AvailabilitySlot[] = selectedDay?.slots ?? [];

    const loadAvailability = useCallback(async (professionalId: string, refresh = false) => {
        const requestId = ++availabilityRequest.current;
        if (refresh) {
            setRefreshing(true);
        } else {
            setAvailabilityLoading(true);
        }
        try {
            const res = await api.get<{ data: AvailabilityCalendar }>(
                `/api/doctors/${professionalId}/availability`,
                {
                    params: {
                        from: daysBetween(0),
                        to: daysBetween(13),
                        consultation_type: 'home_visit',
                    },
                },
            );
            if (requestId !== availabilityRequest.current) return;
            setCalendar(res.data);
        } catch (err) {
            if (requestId !== availabilityRequest.current) return;
            setCalendar(null);
            toast.error(errorMessage(err, 'Failed to load home-visit availability'));
        } finally {
            if (requestId === availabilityRequest.current) {
                setRefreshing(false);
                setAvailabilityLoading(false);
            }
        }
    }, []);

    useEffect(() => {
        // Invalidate any in-flight request for the previous professional.
        availabilityRequest.current += 1;
        setSelectedDate('');
        setSelectedTime('');
        setCalendar(null);

        if (selected) {
            void loadAvailability(selected.id);
        }
    }, [selected, loadAvailability]);

    const handleBook = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!selected) return;
        if (!form.home_address.trim()) {
            toast.error('Home address is required for a home visit');
            return;
        }
        if (!selectedDate || !selectedTime) {
            toast.error('Please choose an available visit date and time');
            return;
        }
        if (!intake.condition) {
            toast.error('Select the main reason for this visit.');
            return;
        }
        const missing = questionsFor(intake.condition)
            .filter((question) => question.required && !intake.answers[question.key]);
        if (missing.length > 0) {
            toast.error(`Answer: ${missing[0].label}`);
            return;
        }
        setSubmitting(true);
        try {
            const res = await api.post<{ data: { id: string } }>('/api/appointments', {
                doctor_id: selected.id,
                consultation_type: 'home_visit',
                symptoms: intake.condition,
                description: intake.notes.trim() || form.description.trim() || undefined,
                intake,
                home_address: form.home_address.trim(),
                country: location.country,
                state: location.state,
                city: location.city,
                address: location.address,
                appointment_date: selectedDate,
                appointment_time: selectedTime,
            });
            router.visit(`/healthcare/appointments/${res.data.id}`);
        } catch (err) {
            toast.error(errorMessage(err, 'Failed to book the home visit'));
            setSelectedTime('');
            await loadAvailability(selected.id, true);
            setSubmitting(false);
        }
    };

    if (loading) return <AppLayout title="Home Visit"><p className="p-12 text-center text-gray-500">Loading...</p></AppLayout>;

    return (
        <AppLayout title="Home Visit">
            <Head title="Home Visit" />
            <div className="mx-auto max-w-4xl space-y-6">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Home Visit</h1>
                <Link href="/healthcare/bookings" className="inline-flex items-center gap-1 text-sm text-indigo-600 hover:underline">
                    <ArrowLeft className="h-4 w-4" /> Back to Health Bookings
                </Link>
                <div className="flex items-center gap-3">
                    <Home className="h-8 w-8 text-rose-600" />
                    <div>
                        
                        <p className="text-gray-500">A healthcare professional comes to your home — priced per professional</p>
                    </div>
                </div>

                {!selected ? (
                    <>
                        <div className="flex flex-wrap gap-2">
                            <Button onClick={() => setProfessionFilter('')} variant={!professionFilter ? 'primary' : 'outline'} size="sm" className="rounded-full px-4 py-1.5">All Professions</Button>
                            {professions.map((p) => (
                                <Button key={p} onClick={() => setProfessionFilter(p)} variant={professionFilter === p ? 'primary' : 'outline'} size="sm" className="rounded-full px-4 py-1.5">{p.charAt(0).toUpperCase() + p.slice(1).replace('_', ' ')}</Button>
                            ))}
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {professionals.map((p) => (
                                <Button
                                    key={p.id}
                                    onClick={() => setSelected(p)}
                                    variant="outline"
                                    className="rounded-lg p-4 text-left"
                                >
                                    <div className="flex items-center gap-3">
                                        <div className="flex h-12 w-12 items-center justify-center rounded-full bg-rose-100">
                                            <User className="h-6 w-6 text-rose-600" />
                                        </div>
                                        <div>
                                            <p className="font-semibold text-gray-900 dark:text-white">{p.full_name}</p>
                                            <p className="text-sm capitalize text-gray-500">{(p.profession ?? 'doctor').replace('_', ' ')} • {p.specialization}</p>
                                        </div>
                                    </div>
                                    <div className="mt-3 flex items-center justify-between text-sm">
                                        <span className="text-yellow-500">★ {p.rating || 'New'}</span>
                                        <span className="font-semibold text-green-600">{formatPrice(feeOf(p))} <span className="font-normal text-gray-400">/ visit</span></span>
                                    </div>
                                </Button>
                            ))}
                            {professionals.length === 0 && (
                                <div className="col-span-full rounded-lg bg-white p-12 text-center shadow dark:bg-gray-800">
                                    <Home className="mx-auto h-12 w-12 text-gray-400" />
                                    <p className="mt-4 text-gray-500">No professionals available for home visits</p>
                                </div>
                            )}
                        </div>
                    </>
                ) : (
                    <form onSubmit={handleBook} className="mx-auto max-w-2xl space-y-6">
                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <div className="mb-4 flex items-center justify-between">
                                <h2 className="font-semibold text-gray-900 dark:text-white">Selected Professional</h2>
                                <Button type="button" onClick={() => setSelected(null)} variant="ghost" size="sm" className="text-sm underline">Change</Button>
                            </div>
                            <div className="flex items-center justify-between gap-3">
                                <div className="flex items-center gap-3">
                                    <div className="flex h-12 w-12 items-center justify-center rounded-full bg-rose-100">
                                        <User className="h-6 w-6 text-rose-600" />
                                    </div>
                                    <div>
                                        <p className="font-semibold text-gray-900 dark:text-white">{selected.full_name}</p>
                                        <p className="text-sm capitalize text-gray-500">{(selected.profession ?? 'doctor').replace('_', ' ')} • {selected.specialization}</p>
                                    </div>
                                </div>
                                <p className="font-semibold text-green-600">{formatPrice(feeOf(selected))}</p>
                            </div>
                        </div>

                        <div className="space-y-4 rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <h2 className="font-semibold text-gray-900 dark:text-white">Visit Details</h2>
                            <ConsultationIntake value={intake} onChange={setIntake} />
                            <LocationPicker
                                value={location}
                                onChange={(next) => {
                                    setLocation(next);
                                    setForm((current) => ({
                                        ...current,
                                        home_address: [next.address, next.city, next.state, next.country].filter(Boolean).join(', '),
                                    }));
                                }}
                                label="Home address *"
                                required
                            />
                            <div>
                                <div className="mb-2 flex items-center justify-between gap-3">
                                    <label className="flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                        <CalendarDays className="h-4 w-4" /> Visit date & time *
                                    </label>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        loading={refreshing}
                                        onClick={() => loadAvailability(selected.id, true)}
                                    >
                                        <RefreshCw className="h-4 w-4" /> Refresh
                                    </Button>
                                </div>

                                {availabilityLoading ? (
                                    <p className="rounded-lg bg-gray-50 p-3 text-sm text-gray-500 dark:bg-gray-700/50 dark:text-gray-300">
                                        Loading availability...
                                    </p>
                                ) : !calendar || !calendar.days.some((day) => day.is_available) ? (
                                    <p className="rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300">
                                        This professional has no home-visit slots in the next 14 days. Choose another professional.
                                    </p>
                                ) : (
                                    <>
                                        <p className="mb-2 text-xs text-gray-500">
                                            Times are shown in {calendar.timezone}. Only slots published by the professional are selectable.
                                        </p>
                                        <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                                            {calendar.days.map((day) => (
                                                <Button
                                                    key={day.date}
                                                    type="button"
                                                    variant={selectedDate === day.date ? 'primary' : 'outline'}
                                                    size="sm"
                                                    disabled={!day.is_available}
                                                    className="rounded-lg p-2 text-center text-xs"
                                                    onClick={() => {
                                                        setSelectedDate(day.date);
                                                        setSelectedTime('');
                                                    }}
                                                >
                                                    {dayLabel(day.date)}
                                                </Button>
                                            ))}
                                        </div>

                                        {selectedDate && (
                                            slots.length === 0 ? (
                                                <p className="mt-3 rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300">
                                                    This professional has no published home-visit slots for the selected day.
                                                </p>
                                            ) : (
                                                <div className="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4">
                                                    {slots.map((slot) => (
                                                        <Button
                                                            key={`${slot.time}-${slot.consultation_type}`}
                                                            type="button"
                                                            variant={selectedTime === slot.time ? 'primary' : 'outline'}
                                                            size="sm"
                                                            disabled={!slot.available}
                                                            title={
                                                                slot.status === 'booked'
                                                                    ? 'Already booked'
                                                                    : slot.status === 'past'
                                                                      ? 'Past'
                                                                      : `${slot.end_time} (${slot.timezone})`
                                                            }
                                                            className="rounded-lg px-3 py-2 text-sm"
                                                            onClick={() => setSelectedTime(slot.time)}
                                                        >
                                                            <Clock3 className="h-3 w-3" />
                                                            {slot.time}
                                                        </Button>
                                                    ))}
                                                </div>
                                            )
                                        )}
                                    </>
                                )}
                            </div>
                            <div>
                                <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Additional details</label>
                                <textarea
                                    value={form.description}
                                    onChange={(e) => setForm({ ...form, description: e.target.value })}
                                    rows={3}
                                    className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                                />
                            </div>
                            <Button
                                type="submit"
                                loading={submitting}
                                disabled={!selectedDate || !selectedTime || availabilityLoading}
                                fullWidth
                                iconRight={<ArrowRight className="h-4 w-4" />}
                            >
                                {`Book Home Visit — ${formatPrice(feeOf(selected))}`}
                            </Button>
                        </div>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
