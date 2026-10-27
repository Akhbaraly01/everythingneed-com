import AppLayout from '@/layouts/AppLayout';
import { Head, router } from '@inertiajs/react';
import { api, ApiError, errorMessage } from '@/lib/api';
import { toast } from 'sonner';
import { formatPrice } from '@/lib/currency';
import { Button } from '@/components/shared/Button';
import Image from '@/components/shared/Image';
import {
    Video, Home, Stethoscope, MapPin,
    User, CheckCircle2,
} from 'lucide-react';
import type { ComponentType } from 'react';
import { useCallback, useEffect, useMemo, useState } from 'react';

interface Center {
    id: string;
    name: string;
    slug: string;
    address?: string | null;
    city?: string | null;
    phone?: string | null;
    description?: string | null;
    is_active: boolean;
    doctor_count: number;
}

interface Doctor {
    id: string;
    name: string;
    specialty: string;
    profession?: string | null;
    qualification?: string | null;
    experience_years?: number | null;
    consultation_fee?: number | null;
    virtual_fee?: number | null;
    home_visit_fee?: number | null;
    avatar_url?: string | null;
    is_available: boolean;
    rating?: number | null;
}

interface AvailabilityCalendar {
    timezone: string;
    days: AvailabilityDay[];
}

interface AvailabilityDay {
    date: string;
    is_available: boolean;
    slots: AvailabilitySlot[];
}

interface AvailabilitySlot {
    time: string;
    end_time: string;
    available: boolean;
    status: string;
    timezone: string;
}

type Mode = 'physical' | 'virtual_center' | 'virtual_home' | 'home_service';

const MODES: { id: Mode; title: string; blurb: string; icon: ComponentType; color: string }[] = [
    {
        id: 'physical',
        title: 'Physical at Center',
        blurb: 'Visit a healthcare center and see a doctor in person.',
        icon: MapPin,
        color: 'blue',
    },
    {
        id: 'virtual_center',
        title: 'Virtual at Center',
        blurb: 'Attend the center and connect with a remote expert over video.',
        icon: Video,
        color: 'indigo',
    },
    {
        id: 'virtual_home',
        title: 'Virtual at Home',
        blurb: 'Choose a doctor and consult from home over video.',
        icon: Home,
        color: 'green',
    },
    {
        id: 'home_service',
        title: 'Home Services',
        blurb: 'A qualified healthcare professional comes to your home.',
        icon: Stethoscope,
        color: 'rose',
    },
];

function isoDate(date: Date): string {
    const year = date.getFullYear();
    const month = `${date.getMonth() + 1}`.padStart(2, '0');
    const day = `${date.getDate() + 1}`.padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function daysBetween(days: number): string {
    const d = new Date();
    d.setDate(d.getDate() + days);
    return isoDate(d);
}

function dayLabel(date: string): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        weekday: 'short', month: 'short', day: 'numeric',
    });
}

export default function Consultations() {
    const [centers, setCenters] = useState<Center[]>([]);
    const [centersLoading, setCentersLoading] = useState(true);
    const [mode, setMode] = useState<Mode>('physical');
    const [selectedCenter, setSelectedCenter] = useState<Center | null>(null);
    const [doctors, setDoctors] = useState<Doctor[]>([]);
    const [doctorsLoading, setDoctorsLoading] = useState(false);
    const [selectedDoctor, setSelectedDoctor] = useState<Doctor | null>(null);
    const [calendar, setCalendar] = useState<AvailabilityCalendar | null>(null);
    const [calendarLoading, setCalendarLoading] = useState(false);
    const [selectedDate, setSelectedDate] = useState('');
    const [selectedTime, setSelectedTime] = useState('');
    const [reason, setReason] = useState('');
    const [submitting, setSubmitting] = useState(false);
    const [booked, setBooked] = useState<{ id: string; ticket_number: string } | null>(null);
    const [pageError, setPageError] = useState<string | null>(null);

    const m = mode as string;

    const fee = useMemo(() => {
        if (mode === 'virtual_center' || mode === 'virtual_home') {
            return selectedDoctor?.virtual_fee ?? selectedDoctor?.consultation_fee;
        }
        if (mode === 'home_service') {
            return selectedDoctor?.home_visit_fee ?? selectedDoctor?.consultation_fee;
        }
        return selectedDoctor?.consultation_fee;
    }, [mode, selectedDoctor]);

    const loadCenters = useCallback(() => {
        setCentersLoading(true);
        api.get<{ data: Center[]; meta: Record<string, unknown> }>('/api/health/centers')
            .then((res) => setCenters(res.data))
            .catch((e) => {
                setPageError(errorMessage(e, 'Could not load healthcare centers.'));
                setCenters([]);
            })
            .finally(() => setCentersLoading(false));
    }, []);

    const loadDoctors = useCallback(() => {
        if (!selectedCenter) return;
        setDoctorsLoading(true);
        const m = mode as string;
        const params: Record<string, string | number | boolean> = {};
        if (m === 'virtual_center' || m === 'virtual_home') {
            params.consultation_type = 'virtual';
        }
        api.get<{ data: Doctor[]; meta: Record<string, unknown> }>(
            `/api/health/centers/${selectedCenter.id}/doctors`,
            { params }
        )
            .then((res) => setDoctors(res.data))
            .catch((e) => toast.error(errorMessage(e, 'Could not load doctors.')))
            .finally(() => setDoctorsLoading(false));
    }, [selectedCenter, mode]);

    const reloadAvailability = useCallback(async () => {
        if (!selectedDoctor) return;
        setCalendarLoading(true);
        try {
            const m = mode as string;
            const consultationType = m === 'virtual_center' || m === 'virtual_home'
                ? 'virtual'
                : m === 'home_service' ? 'home_visit' : 'in_person';
            const res = await api.get<{ data: AvailabilityCalendar }>(
                `/api/doctors/${selectedDoctor.id}/availability`,
                {
                    params: {
                        from: daysBetween(0),
                        to: daysBetween(14),
                        consultation_type: consultationType,
                    },
                }
            );
            setCalendar(res.data);
        } catch (e) {
            toast.error(errorMessage(e, 'Could not load availability.'));
        } finally {
            setCalendarLoading(false);
        }
    }, [selectedDoctor, mode]);

    useEffect(() => {
        loadCenters();
    }, [loadCenters]);

    useEffect(() => {
        setSelectedDoctor(null);
        setSelectedDate('');
        setSelectedTime('');
        setCalendar(null);
        if (selectedCenter) loadDoctors();
    }, [selectedCenter, loadDoctors]);

    useEffect(() => {
        if (selectedDoctor) reloadAvailability();
    }, [selectedDoctor, reloadAvailability]);

    const handleBook = async () => {
        if (!selectedDoctor || !selectedDate || !selectedTime) return;
        setSubmitting(true);
        try {
            const m = mode as string;
            const consultationType = m === 'virtual_center' || m === 'virtual_home'
                ? 'virtual'
                : m === 'home_service' ? 'home_visit' : 'in_person';
            const res = await api.post<{ data: { id: string; ticket_number: string } }>(
                '/api/appointments',
                {
                    doctor_id: selectedDoctor.id,
                    appointment_date: selectedDate,
                    appointment_time: selectedTime,
                    symptoms: reason.trim() || 'Consultation request',
                    description: reason.trim() || undefined,
                    consultation_type: consultationType,
                }
            );
            setBooked(res.data);
        } catch (e) {
            if (e instanceof ApiError && e.status === 409) {
                toast.error(e.message);
                setSelectedTime('');
                await reloadAvailability();
            } else {
                toast.error(errorMessage(e, 'Failed to book appointment.'));
            }
        } finally {
            setSubmitting(false);
        }
    };

    const currentMode = MODES.find((m) => m.id === mode)!;
    const isCenterMode = mode === 'physical' || mode === 'virtual_center';

    return (
        <AppLayout title="Consultations">
            <Head title="Consultations" />
            <div className="mx-auto max-w-5xl px-3 py-6 space-y-6">
                <div className="rounded-xl bg-gradient-to-r from-rose-500 via-pink-500 to-fuchsia-500 p-6 text-white">
                    <div className="flex items-center gap-3">
                        <Stethoscope className="h-6 w-6" />
                        <h1 className="text-xl md:text-2xl font-bold">Consultations</h1>
                    </div>
                    <p className="mt-1 text-sm text-white/90">
                        Choose how you would like to consult a healthcare professional.
                    </p>
                </div>

                {pageError && (
                    <div className="rounded-lg bg-red-50 p-4 text-red-700 dark:bg-red-900/30 dark:text-red-300">
                        {pageError}
                    </div>
                )}

                {/* Mode selector */}
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    {MODES.map((m) => {
                        const Icon = (m.icon as unknown) as ComponentType<{ className?: string }>;
                        return (
                            <button
                                key={m.id}
                                type="button"
                                onClick={() => {
                                    setMode(m.id);
                                    setSelectedCenter(null);
                                    setSelectedDoctor(null);
                                }}
                                className={`flex flex-col items-center gap-2 rounded-xl border p-4 text-sm font-medium transition ${
                                    mode === m.id
                                        ? `border-${m.color} bg-${m.color}/10 text-${m.color}-700`
                                        : 'border-border bg-card text-muted-foreground hover:bg-muted'
                                }`}
                            >
                                <Icon className="h-5 w-5" />
                                <span>{m.title}</span>
                                <span className="text-xs opacity-70">{m.blurb}</span>
                            </button>
                        );
                    })}
                </div>

                {!booked && (
                    <>
                        {/* Center selection (for center-based modes) */}
                        {isCenterMode && (
                            <div className="rounded-lg border border-border bg-card p-6 shadow-sm">
                                <h2 className="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white mb-4">
                                    <MapPin className="h-4 w-4" /> Select a healthcare center
                                </h2>
                                {centersLoading ? (
                                    <p className="text-sm text-gray-500">Loading centers...</p>
                                ) : centers.length === 0 ? (
                                    <p className="text-sm text-gray-500">No healthcare centers are available right now.</p>
                                ) : (
                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        {centers.map((c) => (
                                            <button
                                                key={c.id}
                                                type="button"
                                                onClick={() => setSelectedCenter(c)}
                                                className={`flex items-center gap-3 rounded-lg border p-3 text-left transition ${
                                                    selectedCenter?.id === c.id
                                                        ? 'border-primary bg-primary/5 text-primary'
                                                        : 'border-border bg-white hover:bg-muted dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700'
                                                }`}
                                            >
                                                <div>
                                                    <div className="font-semibold text-gray-900 dark:text-white">{c.name}</div>
                                                    <div className="text-xs text-gray-500">
                                                        {c.city ?? ''} · {c.doctor_count} doctor{c.doctor_count === 1 ? '' : 's'} available
                                                    </div>
                                                </div>
                                                <User className="h-4 w-4 text-primary" />
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}

                        {/* Doctor / professional selection */}
                        {(isCenterMode ? selectedCenter : true) && (
                            <div className="rounded-lg border border-border bg-card p-6 shadow-sm">
                                <h2 className="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white mb-4">
                                    {isCenterMode
                                        ? <><User className="h-4 w-4" /> {selectedCenter?.name}</>
                                        : <><User className="h-4 w-4" /> Available professionals</>}
                                </h2>
                                {isCenterMode && doctorsLoading ? (
                                    <p className="text-sm text-gray-500">Loading doctors...</p>
                                ) : isCenterMode && doctors.length === 0 ? (
                                    <p className="text-sm text-gray-500">
                                        No available doctors at {selectedCenter?.name} right now.
                                    </p>
                                ) : !isCenterMode ? (
                                    <>
                                        <p className="text-sm text-gray-500 mb-3">
                                            Choose a qualified professional for {currentMode.title.toLowerCase()}.
                                        </p>
                                        <div className="space-y-3">
                                            {centers.map((c) => (
                                                <div key={c.id} className="mb-4">
                                                    <h3 className="text-xs font-semibold text-gray-500 uppercase mb-2">{c.name}</h3>
                                                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                                        {doctors.map((d) => (
                                                            <button
                                                                key={d.id}
                                                                type="button"
                                                                onClick={() => setSelectedDoctor(d)}
                                                                className={`flex flex-col items-start gap-2 rounded-lg border p-3 text-left transition ${
                                                                    selectedDoctor?.id === d.id
                                                                        ? 'border-primary bg-primary/5'
                                                                        : 'border-border bg-white hover:bg-muted dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700'
                                                                }`}
                                                            >
                                                                <div className="flex items-center gap-2 w-full">
                                                                    <div className="h-10 w-10 shrink-0 rounded-full bg-gray-100 dark:bg-gray-700">
                                                                        {d.avatar_url ? (
                                                                            <Image src={d.avatar_url} alt="" className="h-full w-full object-cover" />
                                                                        ) : (
                                                                            <User className="h-5 w-5 text-gray-400" />
                                                                        )}
                                                                    </div>
                                                                    <div>
                                                                        <div className="font-medium text-gray-900 dark:text-white">{d.name}</div>
                                                                        <div className="text-xs text-gray-500">{d.specialty}</div>
                                                                    </div>
                                                                    <div className="text-xs font-medium text-primary">
                                                                        {formatPrice(Number(
                                                                            m === 'virtual_center' || m === 'virtual_home'
                                                                                ? d.virtual_fee ?? d.consultation_fee
                                                                                : m === 'home_service' ? d.home_visit_fee ?? d.consultation_fee : d.consultation_fee
                                                                        ))}
                                                                    </div>
                                                                </div>
                                                                <div className="text-xs text-gray-500 w-full mt-1">
                                                                    {d.experience_years} yrs exp · {d.rating ?? 'N/A'} ★
                                                                </div>
                                                            </button>
                                                        ))}
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </>
                                ) : (
                                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                        {doctors.map((d) => (
                                            <button
                                                key={d.id}
                                                type="button"
                                                onClick={() => setSelectedDoctor(d)}
                                                className={`flex flex-col items-start gap-2 rounded-lg border p-3 text-left transition ${
                                                    selectedDoctor?.id === d.id
                                                        ? 'border-primary bg-primary/5'
                                                        : 'border-border bg-white hover:bg-muted dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700'
                                                }`}
                                            >
                                                <div className="flex items-center gap-2 w-full">
                                                    <div className="h-10 w-10 shrink-0 rounded-full bg-gray-100 dark:bg-gray-700">
                                                        {d.avatar_url ? (
                                                            <Image src={d.avatar_url} alt="" className="h-full w-full object-cover" />
                                                        ) : (
                                                            <User className="h-5 w-5 text-gray-400" />
                                                        )}
                                                    </div>
                                                    <div>
                                                        <div className="font-medium text-gray-900 dark:text-white">{d.name}</div>
                                                        <div className="text-xs text-gray-500">{d.specialty}</div>
                                                    </div>
                                                    <div className="text-xs font-medium text-primary">
                                                        {formatPrice(Number(
                                                            m === 'virtual_center' || m === 'virtual_home'
                                                                ? d.virtual_fee ?? d.consultation_fee
                                                                : m === 'home_service' ? d.home_visit_fee ?? d.consultation_fee : d.consultation_fee
                                                        ))}
                                                    </div>
                                                </div>
                                                <div className="text-xs text-gray-500 w-full mt-1">
                                                    {d.experience_years} yrs exp · {d.rating ?? 'N/A'} ★
                                                </div>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}

                        {/* Date/time + booking form */}
                        {selectedDoctor && (
                            <div className="rounded-lg border border-border bg-card p-6 shadow-sm">
                                <h2 className="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white mb-4">
                                    <User className="h-4 w-4" /> {selectedDoctor.name}
                                </h2>
                                <p className="text-sm text-gray-500 mb-4">
                                    {selectedDoctor.specialty}
                                    {selectedDoctor.experience_years ? ` · ${selectedDoctor.experience_years} yrs` : ''}
                                    {selectedDoctor.rating ? ` · ${selectedDoctor.rating}★` : ''}
                                    {fee != null ? ` · ${formatPrice(fee)}` : ''}
                                </p>

                                {calendarLoading ? (
                                    <p className="text-sm text-gray-500">Loading availability...</p>
                                ) : calendar?.days.length === 0 ? (
                                    <p className="text-sm text-gray-500">No published slots available right now.</p>
                                ) : (
                                    <>
                                        <div className="mb-4">
                                            <label className="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-2">
                                                Select date & time
                                            </label>
                                            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                                                {calendar?.days.map((day) => (
                                                    <button
                                                        key={day.date}
                                                        type="button"
                                                        onClick={() => {
                                                            setSelectedDate(day.date);
                                                            setSelectedTime('');
                                                        }}
                                                        disabled={!day.is_available}
                                                        className={`rounded-lg p-2 text-center text-xs ${selectedDate === day.date ? 'bg-primary text-primary-foreground border-primary' : 'border-border text-muted-foreground dark:border-gray-700'}`}
                                                    >
                                                        {dayLabel(day.date)}
                                                    </button>
                                                ))}
                                            </div>
                                            {selectedDate && (
                                                <div className="mt-4">
                                                    {calendar?.days.find((d) => d.date === selectedDate)?.slots.length === 0 ? (
                                                        <p className="rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300">
                                                            No published slots for the selected day.
                                                        </p>
                                                    ) : (
                                                        <div className="grid grid-cols-3 gap-2 sm:grid-cols-4">
                                                            {calendar?.days.find((d) => d.date === selectedDate)?.slots.map((slot) => (
                                                                <button
                                                                    key={`${slot.time}`}
                                                                    type="button"
                                                                    onClick={() => setSelectedTime(slot.time)}
                                                                    disabled={!slot.available || slot.status === 'booked'}
                                                                    className={`rounded-lg px-3 py-2 text-sm ${selectedTime === slot.time ? 'bg-primary text-primary-foreground border-primary' : 'border-border text-muted-foreground dark:border-gray-700'}`}
                                                                >
                                                                    {slot.time}
                                                                </button>
                                                            ))}
                                                        </div>
                                                    )}
                                                </div>
                                            )}
                                        </div>

                                        <div className="mt-4">
                                            <label className="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-2">
                                                Reason for visit
                                            </label>
                                            <textarea
                                                value={reason}
                                                onChange={(e) => setReason(e.target.value)}
                                                rows={2}
                                                placeholder="Describe your health concern..."
                                                className="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700"
                                            />
                                        </div>

                                        <Button
                                            onClick={handleBook}
                                            loading={submitting}
                                            disabled={!selectedDate || !selectedTime}
                                            size="lg"
                                            className="mt-6 fullWidth"
                                        >
                                            Book Appointment
                                        </Button>
                                    </>
                                )}
                            </div>
                        )}
                    </>
                )}

                {/* Booking confirmation */}
                {booked && (
                    <div className="rounded-xl border border-green-200 bg-green-50 p-6 text-green-900 dark:border-green-900/30 dark:bg-green-900/20 dark:text-green-100 shadow-sm">
                        <div className="flex items-center gap-3">
                            <CheckCircle2 className="h-6 w-6 text-green-600" />
                            <div>
                                <h2 className="text-lg font-bold">Appointment booked</h2>
                                <p className="text-sm text-green-700 dark:text-green-400">
                                    Reference: <span className="font-mono font-semibold">{booked.ticket_number}</span>
                                </p>
                            </div>
                        </div>
                        <p className="mt-3 text-sm">
                            Your {currentMode.title.toLowerCase()} appointment with {selectedDoctor?.name} has been
                            created for {selectedDate} at {selectedTime}. A confirmation and payment details have been
                            saved to your appointments.
                        </p>
                        <div className="mt-4 flex gap-3">
                            <Button
                                onClick={() => router.visit(`/healthcare/appointments/${booked.id}`)}
                                variant="outline"
                                size="sm"
                            >
                                View appointment
                            </Button>
                            <Button
                                onClick={() => {
                                    setBooked(null);
                                    setSelectedDoctor(null);
                                    setSelectedDate('');
                                    setSelectedTime('');
                                }}
                                variant="ghost"
                                size="sm"
                            >
                                Book another
                            </Button>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
