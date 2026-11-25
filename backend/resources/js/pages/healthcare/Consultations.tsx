import AppLayout from '@/layouts/AppLayout';
import { Head, router } from '@inertiajs/react';
import { LocationPicker, type LocationValue } from '@/components/shared/LocationPicker';
import ConsultationIntake, { EMPTY_INTAKE, type IntakeValue } from '@/components/healthcare/ConsultationIntake';
import { questionsFor } from '@/lib/healthcareIntake';
import PaySheet from '@/components/shared/PaySheet';
import { api, ApiError, errorMessage } from '@/lib/api';
import { toast } from 'sonner';
import { formatPrice } from '@/lib/currency';
import { Button } from '@/components/shared/Button';
import Image from '@/components/shared/Image';
import {
    Video, Home, Stethoscope, MapPin,
    User, CheckCircle2, Smartphone, Shuffle, Search, RotateCcw,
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
    virtual_center_fee?: number | string | null;
    home_visit_fee?: number | null;
    avatar_url?: string | null;
    is_available: boolean;
    rating?: number | null;
    calendar?: AvailabilityCalendar | null;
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

type Mode = 'physical' | 'virtual_center' | 'virtual_home' | 'home_service' | 'self_service';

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
        title: 'Physical at Home',
        blurb: 'A qualified healthcare professional comes to your home at your chosen address.',
        icon: Stethoscope,
        color: 'rose',
    },
    {
        id: 'self_service',
        title: 'Self Service',
        blurb: 'Select any available professional, pay and connect via video call instantly.',
        icon: Smartphone,
        color: 'purple',
    },
];

function isoDate(date: Date): string {
    const year = date.getFullYear();
    const month = `${date.getMonth() + 1}`.padStart(2, '0');
    const day = `${date.getDate()}`.padStart(2, '0');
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

function modeToConsultationType(mode: Mode): string {
    switch (mode) {
        case 'virtual_center': return 'virtual_at_center';
        case 'virtual_home': return 'virtual';
        case 'home_service': return 'home_visit';
        case 'self_service': return 'self_service';
        default: return 'in_person';
    }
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
    const [intake, setIntake] = useState<IntakeValue>(EMPTY_INTAKE);
    const [submitting, setSubmitting] = useState(false);
    type BookingReceipt = { id: string; ticket_number: string; date: string; time: string; modeTitle: string; random: boolean };
    const [pendingPayment, setPendingPayment] = useState<BookingReceipt | null>(null);
    const [booked, setBooked] = useState<BookingReceipt | null>(null);
    const [pageError, setPageError] = useState<string | null>(null);
    const [searchQuery, setSearchQuery] = useState('');
    const [specialtyFilter, setSpecialtyFilter] = useState('');
    const [location, setLocation] = useState<LocationValue>({});
    const [randomAssignment, setRandomAssignment] = useState(false);
    const [centerSearchQuery, setCenterSearchQuery] = useState('');

    const isCenterMode = mode === 'physical' || mode === 'virtual_center';

    const fee = useMemo(() => {
        if (!selectedDoctor) return null;
        if (mode === 'virtual_center') {
            return selectedDoctor.virtual_center_fee != null
                ? Number(selectedDoctor.virtual_center_fee)
                : selectedDoctor.virtual_fee ?? selectedDoctor.consultation_fee;
        }
        if (mode === 'virtual_home' || mode === 'self_service') {
            return selectedDoctor.virtual_fee ?? selectedDoctor.consultation_fee;
        }
        if (mode === 'home_service') {
            return selectedDoctor.home_visit_fee ?? selectedDoctor.consultation_fee;
        }
        return selectedDoctor.consultation_fee;
    }, [mode, selectedDoctor]);

    const loadCenters = useCallback(() => {
        setCentersLoading(true);
        api.get<{ data: Center[]; meta: Record<string, unknown> }>('/api/health/centers?per_page=100')
            .then((res) => setCenters(res.data))
            .catch((e) => {
                setPageError(errorMessage(e, 'Could not load healthcare centers.'));
                setCenters([]);
            })
            .finally(() => setCentersLoading(false));
    }, []);

    const loadDoctors = useCallback(() => {
        if ((mode === 'physical' || mode === 'virtual_center') && !selectedCenter) return;
        setDoctorsLoading(true);
        const params: Record<string, string> = {
            from: daysBetween(0),
            to: daysBetween(14),
            consultation_type: modeToConsultationType(mode),
        };
        if (isCenterMode && selectedCenter) params.center_id = selectedCenter.id;
        if (specialtyFilter) params.specialty = specialtyFilter;

        api.get<{ data: Doctor[]; meta: Record<string, unknown> }>(
            '/api/doctors/availability/bulk',
            { params }
        )
            .then((res) => setDoctors(res.data ?? []))
            .catch((e) => toast.error(errorMessage(e, 'Could not load availability.')))
            .finally(() => setDoctorsLoading(false));
    }, [mode, selectedCenter, specialtyFilter]);

    const reloadAvailability = useCallback(async () => {
        if (!selectedDoctor) return;
        setCalendarLoading(true);
        try {
            const consultationType = modeToConsultationType(mode);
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

    // Load doctors when mode or center changes
    useEffect(() => {
        setSelectedDoctor(null);
        setSelectedDate('');
        setSelectedTime('');
        setCalendar(null);
        if (mode === 'physical' || mode === 'virtual_center') {
            if (selectedCenter) loadDoctors();
        } else {
            // Non-center modes: load all doctors immediately
            loadDoctors();
        }
    }, [selectedCenter, mode, loadDoctors]);

    const handleBook = async () => {
        if (randomAssignment && (!selectedDate || !selectedTime)) return;
        if (!randomAssignment && (!selectedDoctor || !selectedDate || !selectedTime)) return;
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
        if (mode === 'home_service' && !location.country && !location.address) {
            toast.error('Choose the country and address for the visit.');
            return;
        }
        setSubmitting(true);
        try {
            const consultationType = modeToConsultationType(mode);
            const payload: Record<string, unknown> = {
                appointment_date: selectedDate,
                appointment_time: selectedTime,
                symptoms: intake.condition,
                description: intake.notes.trim() || undefined,
                intake,
                consultation_type: consultationType,
                is_random_assignment: randomAssignment,
            };
            if (!randomAssignment && selectedDoctor) {
                payload.doctor_id = selectedDoctor.id;
            }
            if ((mode === 'physical' || mode === 'virtual_center') && selectedCenter) {
                payload.center_id = selectedCenter.id;
            }
            if (mode === 'self_service') {
                payload.flow_type = 'self_service';
            }
            if (location.country || location.address) {
                payload.home_address = [location.address, location.city, location.state, location.country].filter(Boolean).join(', ');
                payload.country = location.country;
                payload.state = location.state;
                payload.city = location.city;
                payload.address = location.address;
            }
            const res = await api.post<{ data: { id: string; ticket_number: string } }>(
                '/api/appointments',
                payload
            );
            setPendingPayment({
                ...res.data,
                date: selectedDate,
                time: selectedTime,
                modeTitle: currentMode.title,
                random: randomAssignment,
            });
            loadDoctors();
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

    const specialtyOptions = useMemo(
        () => Array.from(new Set(doctors.map((d) => d.specialty).filter(Boolean))).sort(),
        [doctors],
    );

    const filteredDoctors = useMemo(() => {
        const q = searchQuery.trim().toLowerCase();
        return doctors.filter((d) => {
            const matchesSpecialty = !specialtyFilter || d.specialty === specialtyFilter;
            const matchesSearch = !q
                || d.name.toLowerCase().includes(q)
                || d.specialty.toLowerCase().includes(q)
                || (d.profession ?? '').toLowerCase().includes(q);
            return matchesSpecialty && matchesSearch;
        });
    }, [doctors, searchQuery, specialtyFilter]);

    const randomAvailability = useMemo(() => {
        const slotsByDate = new Map<string, Set<string>>();
        filteredDoctors.forEach((doctor) => {
            doctor.calendar?.days.forEach((day) => {
                if (!day.is_available) return;
                day.slots.forEach((slot) => {
                    if (!slot.available || slot.status === 'booked') return;
                    const set = slotsByDate.get(day.date) ?? new Set<string>();
                    set.add(slot.time);
                    slotsByDate.set(day.date, set);
                });
            });
        });
        return Array.from(slotsByDate.entries())
            .map(([date, times]) => ({ date, times: Array.from(times).sort() }))
            .sort((a, b) => a.date.localeCompare(b.date));
    }, [filteredDoctors]);

    // Filter centers by search query
    const filteredCenters = useMemo(() => {
        if (!centerSearchQuery.trim()) return centers;
        const q = centerSearchQuery.toLowerCase();
        return centers.filter(c =>
            c.name.toLowerCase().includes(q) ||
            (c.city ?? '').toLowerCase().includes(q) ||
            (c.address ?? '').toLowerCase().includes(q)
        );
    }, [centers, centerSearchQuery]);
    const currentMode = MODES.find((m) => m.id === mode)!;
    const showDoctorList = isCenterMode ? selectedCenter : true;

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
                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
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
                                    setRandomAssignment(false);
                                    setSearchQuery('');
                                    setSpecialtyFilter('');
                                    setIntake(EMPTY_INTAKE);
                                    setBooked(null);
                                    setPendingPayment(null);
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
                                <div className="flex items-center justify-between gap-3 mb-4">
                                    <h2 className="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                                        <MapPin className="h-4 w-4" /> Select a healthcare center
                                    </h2>
                                    {/* Center search bar */}
                                    <div className="relative w-64">
                                        <Search className="absolute left-2 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                        <input
                                            type="text"
                                            placeholder="Search centers..."
                                            value={centerSearchQuery}
                                            onChange={(e) => setCenterSearchQuery(e.target.value)}
                                            className="w-full rounded-lg border border-gray-300 pl-8 pr-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                        />
                                    </div>
                                </div>
                                {centersLoading ? (
                                    <p className="text-sm text-gray-500">Loading centers...</p>
                                ) : filteredCenters.length === 0 ? (
                                    <p className="text-sm text-gray-500">
                                        {centerSearchQuery ? 'No centers match your search.' : 'No healthcare centers are available right now.'}
                                    </p>
                                ) : (
                                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        {filteredCenters.map((c) => (
                                            <button
                                                key={c.id}
                                                type="button"
                                                onClick={() => {
                                                    setSelectedCenter(c);
                                                    setLocation({ address: c.address ?? '', city: c.city ?? '' });
                                                }}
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
                        {showDoctorList && (
                            <div className="rounded-lg border border-border bg-card p-6 shadow-sm">
                                <div className="flex items-center justify-between gap-3 mb-4">
                                    <h2 className="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                                        {isCenterMode
                                            ? <><User className="h-4 w-4" /> {selectedCenter?.name}</>
                                            : <><User className="h-4 w-4" /> Available professionals</>}
                                    </h2>
                                    <div className="flex items-center gap-2">
                                        {/* Random assignment toggle */}
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setRandomAssignment(!randomAssignment);
                                                setSelectedDoctor(null);
                                                setSelectedDate('');
                                                setSelectedTime('');
                                            }}
                                            className={`flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-medium transition ${
                                                randomAssignment
                                                    ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300'
                                                    : 'border-gray-300 text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700'
                                            }`}
                                        >
                                            <Shuffle className="h-3.5 w-3.5" />
                                            Assign any available doctor
                                        </button>
                                        <select
                                            value={specialtyFilter}
                                            onChange={(e) => setSpecialtyFilter(e.target.value)}
                                            className="rounded-lg border border-gray-300 px-3 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                            aria-label="Filter by service"
                                        >
                                            <option value="">All services</option>
                                            {specialtyOptions.map((name) => (
                                                <option key={name} value={name}>{name}</option>
                                            ))}
                                        </select>
                                        {/* Doctor search bar */}
                                        <div className="relative w-56">
                                            <Search className="absolute left-2 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                            <input
                                                type="text"
                                                placeholder="Search by name or specialty..."
                                                value={searchQuery}
                                                onChange={(e) => setSearchQuery(e.target.value)}
                                                className="w-full rounded-lg border border-gray-300 pl-8 pr-3 py-1.5 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                            />
                                        </div>
                                    </div>
                                </div>

                                {doctorsLoading ? (
                                    <p className="text-sm text-gray-500">Loading doctors...</p>
                                ) : filteredDoctors.length === 0 ? (
                                    <p className="text-sm text-gray-500">
                                        {searchQuery
                                            ? 'No professionals match your search.'
                                            : isCenterMode
                                                ? `No available doctors at ${selectedCenter?.name} right now.`
                                                : 'No available professionals right now.'}
                                    </p>
                                ) : randomAssignment ? (
                                    <div className="rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-700 dark:border-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-300">
                                        <div className="flex items-center gap-2 mb-1">
                                            <Shuffle className="h-4 w-4" />
                                            <span className="font-semibold">Random Assignment</span>
                                        </div>
                                        <p>
                                            The system will automatically assign you to the first available professional
                                            who has an open slot at your selected time. You'll see the doctor's name
                                            after booking is confirmed.
                                        </p>
                                    </div>
                                ) : (
                                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                        {filteredDoctors.map((d) => (
                                            <button
                                                key={d.id}
                                                type="button"
                                                onClick={() => {
                                                    setSelectedDoctor(d);
                                                    setCalendar(d.calendar ?? null);
                                                }}
                                                className={`flex flex-col items-start gap-2 rounded-lg border p-3 text-left transition ${
                                                    selectedDoctor?.id === d.id
                                                        ? 'border-primary bg-primary/5'
                                                        : 'border-border bg-white hover:bg-muted dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700'
                                                }`}
                                            >
                                                <div className="flex items-center gap-2 w-full">
                                                    <div className="h-10 w-10 shrink-0 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                                                        {d.avatar_url ? (
                                                            <Image src={d.avatar_url} alt="" className="h-full w-full object-cover" />
                                                        ) : (
                                                            <div className="flex h-full w-full items-center justify-center">
                                                                <User className="h-5 w-5 text-gray-400" />
                                                            </div>
                                                        )}
                                                    </div>
                                                    <div className="flex-1 min-w-0">
                                                        <div className="font-medium text-gray-900 dark:text-white truncate">{d.name}</div>
                                                        <div className="text-xs text-gray-500 truncate">{d.specialty}</div>
                                                    </div>
                                                    <div className="text-xs font-medium text-primary shrink-0">
                                                        {formatPrice(Number(
                                                            mode === 'virtual_center'
                                                                ? (d.virtual_center_fee != null ? d.virtual_center_fee : d.virtual_fee ?? d.consultation_fee)
                                                                : mode === 'virtual_home' || mode === 'self_service'
                                                                    ? d.virtual_fee ?? d.consultation_fee
                                                                    : mode === 'home_service' ? d.home_visit_fee ?? d.consultation_fee : d.consultation_fee
                                                        ))}
                                                    </div>
                                                </div>
                                                <div className="text-xs text-gray-500 w-full mt-1">
                                                    {d.experience_years ?? 0} yrs exp · {d.rating ?? 'N/A'} ★
                                                </div>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        )}

                        {/* Date/time + booking form */}
                        {(selectedDoctor || randomAssignment) && (
                            <div className="rounded-lg border border-border bg-card p-6 shadow-sm">
                                <h2 className="flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white mb-4">
                                    {randomAssignment ? (
                                        <><Shuffle className="h-4 w-4" /> Select preferred date & time</>
                                    ) : (
                                        <><User className="h-4 w-4" /> {selectedDoctor?.name}</>
                                    )}
                                </h2>
                                {!randomAssignment && (
                                    <p className="text-sm text-gray-500 mb-4">
                                        {selectedDoctor?.specialty}
                                        {selectedDoctor?.experience_years ? ` · ${selectedDoctor.experience_years} yrs` : ''}
                                        {selectedDoctor?.rating ? ` · ${selectedDoctor.rating}★` : ''}
                                        {fee != null ? ` · ${formatPrice(fee)}` : ''}
                                    </p>
                                )}

                                {/* For self_service mode, show video call info */}
                                {mode === 'self_service' && (
                                    <div className="mb-4 rounded-lg border border-purple-200 bg-purple-50 p-3 text-sm text-purple-700 dark:border-purple-800 dark:bg-purple-900/20 dark:text-purple-300">
                                        <div className="flex items-center gap-2">
                                            <Smartphone className="h-4 w-4" />
                                            <span className="font-semibold">Self-Service Video Consultation</span>
                                        </div>
                                        <p className="mt-1">
                                            After booking and payment, you'll be connected to the next available
                                            healthcare professional via instant video call. No waiting room — just
                                            connect and get served.
                                        </p>
                                    </div>
                                )}

                                {randomAssignment ? (
                                    <div className="mb-4 space-y-3">
                                        <label className="text-sm font-medium text-gray-700 dark:text-gray-300 block">
                                            Choose an open date
                                            <select
                                                value={selectedDate}
                                                onChange={(e) => {
                                                    setSelectedDate(e.target.value);
                                                    setSelectedTime('');
                                                }}
                                                className="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                            >
                                                <option value="">Select a date…</option>
                                                {randomAvailability.map((day) => (
                                                    <option key={day.date} value={day.date}>
                                                        {dayLabel(day.date)} · {day.times.length} open slot{day.times.length === 1 ? '' : 's'}
                                                    </option>
                                                ))}
                                            </select>
                                        </label>
                                        {randomAvailability.length === 0 && (
                                            <p className="text-sm text-gray-500">No open slots right now. Try another service or later.</p>
                                        )}
                                        {selectedDate && (
                                            <label className="text-sm font-medium text-gray-700 dark:text-gray-300 block">
                                                Choose an open time
                                                <select
                                                    value={selectedTime}
                                                    onChange={(e) => setSelectedTime(e.target.value)}
                                                    className="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                                >
                                                    <option value="">Select a time…</option>
                                                    {(randomAvailability.find((d) => d.date === selectedDate)?.times ?? []).map((time) => (
                                                        <option key={time} value={time}>{time} — available</option>
                                                    ))}
                                                </select>
                                            </label>
                                        )}
                                    </div>
                                ) : calendarLoading ? (
                                    <p className="text-sm text-gray-500">Loading availability...</p>
                                ) : calendar?.days.length === 0 ? (
                                    <p className="text-sm text-gray-500">No published slots available right now.</p>
                                ) : (
                                    <>
                                        <div className="mb-4">
                                            <label className="text-sm font-medium text-gray-700 dark:text-gray-300 block">
                                                Select date
                                                <span className="mt-0.5 block text-xs font-normal text-gray-500">
                                                    Dates come from the professional&apos;s published availability. Unavailable days are greyed out.
                                                </span>
                                                <select
                                                    value={selectedDate}
                                                    onChange={(e) => {
                                                        setSelectedDate(e.target.value);
                                                        setSelectedTime('');
                                                    }}
                                                    className="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                                >
                                                    <option value="">Choose a date…</option>
                                                    {calendar?.days.map((day) => {
                                                        const open = day.slots.filter((s) => s.available && s.status !== 'booked').length;
                                                        const disabled = !day.is_available || open === 0;
                                                        return (
                                                            <option key={day.date} value={day.date} disabled={disabled}>
                                                                {dayLabel(day.date)}{disabled ? ' — unavailable' : ` · ${open} open`}
                                                            </option>
                                                        );
                                                    })}
                                                </select>
                                            </label>
                                            {selectedDate && (
                                                <label className="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300 block">
                                                    Select time
                                                    <span className="mt-0.5 block text-xs font-normal text-gray-500">
                                                        Booked slots are removed automatically. Once a slot is taken it cannot be chosen by anyone else.
                                                    </span>
                                                    <select
                                                        value={selectedTime}
                                                        onChange={(e) => setSelectedTime(e.target.value)}
                                                        className="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                                    >
                                                        <option value="">Choose a time…</option>
                                                        {(calendar?.days.find((d) => d.date === selectedDate)?.slots ?? []).map((slot) => (
                                                            <option
                                                                key={slot.time}
                                                                value={slot.time}
                                                                disabled={!slot.available || slot.status === 'booked'}
                                                            >
                                                                {slot.time}{!slot.available || slot.status === 'booked' ? ' — booked' : ' — available'}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </label>
                                            )}
                                            {selectedDate && (calendar?.days.find((d) => d.date === selectedDate)?.slots ?? []).filter((s) => s.available && s.status !== 'booked').length === 0 && (
                                                <p className="mt-2 rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300">
                                                    All slots for this day are booked. Choose another date or another professional.
                                                </p>
                                            )}
                                        </div>
                                    </>
                                )}

                                <div className="mt-4">
                                    <LocationPicker
                                        value={location}
                                        onChange={setLocation}
                                        label={mode === 'home_service'
                                            ? 'Where should the professional come?'
                                            : isCenterMode
                                                ? 'Center location (prefilled — edit if needed)'
                                                : 'Your location (helps us match the right professional)'}
                                        required={mode === 'home_service'}
                                    />
                                </div>

                                <div className="mt-4">
                                    <ConsultationIntake value={intake} onChange={setIntake} />
                                </div>

                                <Button
                                    onClick={handleBook}
                                    loading={submitting}
                                    disabled={randomAssignment ? (!selectedDate || !selectedTime) : (!selectedDate || !selectedTime)}
                                    size="lg"
                                    className="mt-6 w-full"
                                >
                                    {mode === 'self_service' ? 'Book & Connect' : 'Book Appointment'}
                                </Button>
                            </div>
                        )}
                    </>
                )}

                {pendingPayment && (
                    <PaySheet
                        endpoint={`/api/appointments/${pendingPayment.id}/pay`}
                        amount={fee ?? null}
                        title="Pay to confirm your appointment"
                        onPaid={() => {
                            setBooked(pendingPayment);
                            setPendingPayment(null);
                        }}
                    />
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
                            Your {booked.modeTitle.toLowerCase()} appointment has been
                            created for {booked.date} at {booked.time}.
                            {booked.modeTitle === 'Self Service' && ' A video call link will be available in your appointments page once payment is confirmed.'}
                            {booked.random && ' Your doctor will be assigned automatically based on availability.'}
                            {' '}A confirmation and payment details have been saved to your appointments.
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
                                    setRandomAssignment(false);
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
