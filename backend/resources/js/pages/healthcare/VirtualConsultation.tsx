import AppLayout from '@/layouts/AppLayout';
import { Head, router } from '@inertiajs/react';
import { api, ApiError, errorMessage } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { toast } from 'sonner';
import { useCallback, useEffect, useState } from 'react';
import { Video, User, ArrowRight, CalendarDays, Clock3, RefreshCw } from 'lucide-react';
import type { AvailabilityCalendar, AvailabilityDay, AvailabilitySlot } from '@/types/healthcare';

interface Doctor {
    id: string;
    full_name: string;
    specialization: string;
    profession?: string;
    virtual_fee: number;
    avatar_url: string;
    rating: number;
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

const EMPTY_CALENDAR: AvailabilityCalendar = {
    doctor_id: '',
    timezone: 'UTC',
    from: '',
    to: '',
    days: [],
    next_available_date: null,
};

export default function VirtualConsultation() {
    const [doctors, setDoctors] = useState<Doctor[]>([]);
    const [loading, setLoading] = useState(true);
    const [selectedDoctor, setSelectedDoctor] = useState<Doctor | null>(null);
    const [professionFilter, setProfessionFilter] = useState('');
    const [calendar, setCalendar] = useState<AvailabilityCalendar>(EMPTY_CALENDAR);
    const [selectedDate, setSelectedDate] = useState('');
    const [selectedTime, setSelectedTime] = useState('');
    const [refreshing, setRefreshing] = useState(false);
    const [form, setForm] = useState({ symptoms: '', description: '' });
    const [submitting, setSubmitting] = useState(false);

    const professions = ['doctor', 'nurse', 'chew', 'dentist', 'pharmacist', 'medical_laboratory_scientist', 'physiotherapist', 'optometrist', 'midwife', 'dietitian', 'psychologist', 'other'];

    useEffect(() => {
        const params = new URLSearchParams();
        params.set('virtual', 'true');
        if (professionFilter) params.set('profession', professionFilter);
        api.get<{ data: Doctor[] }>(`/api/health/doctors?${params.toString()}`)
            .then((res) => setDoctors(res.data))
            .catch(() => setDoctors([]))
            .finally(() => setLoading(false));
    }, [professionFilter]);

    const loadAvailability = useCallback(async (doctorId: string) => {
        setRefreshing(true);
        try {
            const res = await api.get<{ data: AvailabilityCalendar }>(
                `/api/doctors/${doctorId}/availability`,
                {
                    params: {
                        from: daysBetween(0),
                        to: daysBetween(13),
                        consultation_type: 'virtual',
                    },
                },
            );
            setCalendar(res.data);
        } catch (e) {
            toast.error(errorMessage(e, 'Could not load this professional\'s availability'));
            setCalendar(EMPTY_CALENDAR);
        } finally {
            setRefreshing(false);
        }
    }, []);

    useEffect(() => {
        if (selectedDoctor) {
            setSelectedDate('');
            setSelectedTime('');
            loadAvailability(selectedDoctor.id);
        }
    }, [selectedDoctor, loadAvailability]);

    const selectedDay: AvailabilityDay | undefined = calendar.days.find((day) => day.date === selectedDate);
    const slots: AvailabilitySlot[] = selectedDay?.slots ?? [];

    const selectDoctor = (doctor: Doctor) => {
        setSelectedDoctor(doctor);
        setForm({ symptoms: '', description: '' });
    };

    const changeDoctor = () => {
        setSelectedDoctor(null);
        setCalendar(EMPTY_CALENDAR);
        setSelectedDate('');
        setSelectedTime('');
    };

    const handleBook = async (e: React.FormEvent) => {
        e.preventDefault();
        if (!selectedDoctor || !selectedDate || !selectedTime) return;
        setSubmitting(true);
        try {
            const res = await api.post<{ data: { id: string } }>('/api/health/tickets', {
                doctor_id: selectedDoctor.id,
                consultation_type: 'virtual',
                appointment_date: selectedDate,
                appointment_time: selectedTime,
                symptoms: form.symptoms.trim() || 'Virtual consultation request',
                description: form.description.trim() || undefined,
            });
            router.visit(`/healthcare/booking-confirmation?id=${res.data.id}`);
        } catch (err) {
            if (err instanceof ApiError && err.status === 409) {
                toast.error(err.message);
                setSelectedTime('');
                if (selectedDoctor) await loadAvailability(selectedDoctor.id);
            } else {
                toast.error(errorMessage(err, 'Failed to book the consultation'));
            }
            setSubmitting(false);
        }
    };

    if (loading) return <AppLayout title="Virtual Consultation"><p className="p-12 text-center text-gray-500">Loading...</p></AppLayout>;

    return (
        <AppLayout title="Virtual Consultation">
            <Head title="Virtual Consultation" />
            <div className="space-y-6">
                <div className="flex items-center gap-3">
                    <Video className="h-8 w-8 text-blue-600" />
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Virtual Consultation</h1>
                        <p className="text-gray-500">Connect with a healthcare professional from anywhere</p>
                    </div>
                </div>

                <div className="flex flex-wrap gap-2">
                    <Button onClick={() => setProfessionFilter('')} variant={!professionFilter ? 'primary' : 'outline'} size="sm" className="rounded-full px-4 py-1.5">All Professions</Button>
                    {professions.map((p) => (
                        <Button key={p} onClick={() => setProfessionFilter(p)} variant={professionFilter === p ? 'primary' : 'outline'} size="sm" className="rounded-full px-4 py-1.5">{p.charAt(0).toUpperCase() + p.slice(1).replace('_', ' ')}</Button>
                    ))}
                </div>

                {!selectedDoctor ? (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {doctors.map((d) => (
                            <Button
                                key={d.id}
                                onClick={() => selectDoctor(d)}
                                variant="outline"
                                className="rounded-lg p-4 text-left shadow hover:ring-2 hover:ring-blue-500"
                            >
                                <div className="flex items-center gap-3">
                                    <div className="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                        <User className="h-6 w-6 text-blue-600" />
                                    </div>
                                    <div>
                                        <p className="font-semibold text-gray-900 dark:text-white">{d.full_name}</p>
                                        <p className="text-sm text-gray-500">{d.specialization}</p>
                                    </div>
                                </div>
                                <div className="mt-3 flex items-center justify-between text-sm">
                                    <span className="text-yellow-500">★ {d.rating || 'New'}</span>
                                    <span className="font-semibold text-green-600">${d.virtual_fee}</span>
                                </div>
                            </Button>
                        ))}
                        {doctors.length === 0 && (
                            <div className="col-span-full rounded-lg bg-white p-12 text-center shadow dark:bg-gray-800">
                                <Video className="mx-auto h-12 w-12 text-gray-400" />
                                <p className="mt-4 text-gray-500">No virtual consultation doctors available</p>
                            </div>
                        )}
                    </div>
                ) : (
                    <form onSubmit={handleBook} className="mx-auto max-w-2xl space-y-6">
                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                            <div className="flex items-center justify-between mb-4">
                                <h2 className="font-semibold text-gray-900 dark:text-white">Selected Doctor</h2>
                                <Button type="button" variant="ghost" size="sm" className="text-sm underline" onClick={changeDoctor}>Change</Button>
                            </div>
                            <div className="flex items-center gap-3">
                                <div className="h-12 w-12 rounded-full bg-blue-100 flex items-center justify-center">
                                    <User className="h-6 w-6 text-blue-600" />
                                </div>
                                <div>
                                    <p className="font-semibold text-gray-900 dark:text-white">{selectedDoctor.full_name}</p>
                                    <p className="text-sm text-gray-500">{selectedDoctor.specialization} • ${selectedDoctor.virtual_fee}</p>
                                </div>
                            </div>
                        </div>

                        <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800 space-y-4">
                            <div className="flex items-center justify-between">
                                <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                                    <CalendarDays className="h-5 w-5" /> Select date &amp; time
                                </h2>
                                <Button type="button" variant="ghost" size="sm" onClick={() => selectedDoctor && loadAvailability(selectedDoctor.id)} loading={refreshing}>
                                    <RefreshCw className="h-4 w-4" /> Refresh
                                </Button>
                            </div>

                            <p className="text-xs text-gray-500">
                                Times are shown in {calendar.timezone}. Only slots published by this professional are bookable.
                            </p>

                            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                                {calendar.days.map((day) => (
                                    <Button
                                        key={day.date}
                                        type="button"
                                        onClick={() => {
                                            setSelectedDate(day.date);
                                            setSelectedTime('');
                                        }}
                                        variant={selectedDate === day.date ? 'primary' : 'outline'}
                                        size="sm"
                                        disabled={!day.is_available}
                                        className="rounded-lg p-2 text-center text-xs"
                                    >
                                        {dayLabel(day.date)}
                                    </Button>
                                ))}
                            </div>

                            {selectedDate && (
                                <div>
                                    {slots.length === 0 ? (
                                        <p className="rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300">
                                            This professional has no published slots for the selected day.
                                        </p>
                                    ) : (
                                        <div className="grid grid-cols-3 gap-2 sm:grid-cols-4">
                                            {slots.map((slot) => (
                                                <Button
                                                    key={`${slot.time}-${slot.consultation_type}`}
                                                    type="button"
                                                    onClick={() => setSelectedTime(slot.time)}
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
                                                >
                                                    <Clock3 className="h-3 w-3" />
                                                    {slot.time}
                                                </Button>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}

                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Symptoms</label>
                                <input
                                    required
                                    value={form.symptoms}
                                    onChange={(e) => setForm({ ...form, symptoms: e.target.value })}
                                    className="w-full rounded-lg border px-3 py-2 dark:border-gray-600 dark:bg-gray-700"
                                    placeholder="Brief description of symptoms"
                                />
                            </div>
                            <div>
                                <label className="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Additional Details</label>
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
                                disabled={!selectedDate || !selectedTime}
                                fullWidth
                                size="lg"
                                iconRight={<ArrowRight className="h-4 w-4" />}
                            >
                                Book Virtual Consultation
                            </Button>
                        </div>
                    </form>
                )}
            </div>
        </AppLayout>
    );
}
