import AppLayout from '@/layouts/AppLayout';
import { Head, Link, router } from '@inertiajs/react';
import { api, ApiError, errorMessage } from '@/lib/api';
import { toast } from 'sonner';
import { formatPrice } from '@/lib/currency';
import { Button } from '@/components/shared/Button';
import ImageUploadField from '@/components/shared/ImageUploadField';
import ConsultationIntake, { EMPTY_INTAKE, type IntakeValue } from '@/components/healthcare/ConsultationIntake';
import { questionsFor } from '@/lib/healthcareIntake';
import { LocationPicker, LocationValue } from '@/components/shared/LocationPicker';
import { ArrowLeft, CalendarDays, Clock3, RefreshCw } from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import Image from '@/components/shared/Image';
import PaySheet from '@/components/shared/PaySheet';
import { useTranslation } from '@/lib/use-translation';
import type {
    AvailabilityCalendar,
    AvailabilityDay,
    AvailabilitySlot,
    ConsultationType,
} from '@/types/healthcare';

interface Doctor {
    id: string;
    name: string;
    specialty: string;
    bio?: string;
    image_url?: string;
    rating?: number;
    consultation_fee?: number;
    virtual_fee?: number;
    virtual_center_fee?: number | null;
    home_visit_fee?: number;
    years_experience?: number;
}

interface DoctorBookingProps {
    doctor: Doctor;
    availability: AvailabilityCalendar;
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

export default function DoctorBooking({ doctor, availability }: DoctorBookingProps) {
    const { t } = useTranslation();
    const [calendar, setCalendar] = useState<AvailabilityCalendar>(availability);
    const [selectedDate, setSelectedDate] = useState('');
    const [selectedTime, setSelectedTime] = useState('');
    const [consultationType, setConsultationType] = useState<ConsultationType>('in_person');
    const [intake, setIntake] = useState<IntakeValue>(EMPTY_INTAKE);
    const [images, setImages] = useState<string[]>([]);
    const [location, setLocation] = useState<LocationValue>({
        country: '',
        state: '',
        city: '',
        address: '',
    });
    const [submitting, setSubmitting] = useState(false);
    const [refreshing, setRefreshing] = useState(false);
    const [booked, setBooked] = useState<{ id: string } | null>(null);

    const fee = useMemo(() => {
        if (consultationType === 'virtual') {
            return doctor.virtual_fee ?? doctor.consultation_fee;
        }
        if (consultationType === 'virtual_at_center') {
            return doctor.virtual_center_fee != null
                ? Number(doctor.virtual_center_fee)
                : doctor.virtual_fee ?? doctor.consultation_fee;
        }
        if (consultationType === 'home_visit') {
            return doctor.home_visit_fee ?? doctor.consultation_fee;
        }
        if (consultationType === 'self_service') {
            return doctor.virtual_fee ?? doctor.consultation_fee;
        }

        return doctor.consultation_fee;
    }, [consultationType, doctor]);

    const selectedDay: AvailabilityDay | undefined = calendar.days.find(
        (day) => day.date === selectedDate,
    );
    const slots: AvailabilitySlot[] = selectedDay?.slots ?? [];

    const reloadAvailability = useCallback(
        async (type: ConsultationType = consultationType) => {
            setRefreshing(true);
            try {
                const res = await api.get<{ data: AvailabilityCalendar }>(
                    `/api/doctors/${doctor.id}/availability`,
                    {
                        params: {
                            from: daysBetween(0),
                            to: daysBetween(13),
                            consultation_type: type,
                        },
                    },
                );
                setCalendar(res.data);
            } catch (e) {
                toast.error(
                    errorMessage(
                        e,
                        t('healthcareBooking.refreshFailed', {
                            defaultValue: 'Could not refresh availability',
                        }),
                    ),
                );
            } finally {
                setRefreshing(false);
            }
        },
        [consultationType, doctor.id, t],
    );

    useEffect(() => {
        reloadAvailability(consultationType);
        setSelectedTime('');
    }, [consultationType, reloadAvailability]);

    const handleBook = async () => {
        if (!selectedDate || !selectedTime) return;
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
                doctor_id: doctor.id,
                appointment_date: selectedDate,
                appointment_time: selectedTime,
                symptoms: intake.condition,
                description: intake.notes.trim() || undefined,
                intake,
                consultation_type: consultationType,
                images: images.length > 0 ? images : undefined,
                country: location.country || undefined,
                state: location.state || undefined,
                city: location.city || undefined,
                address: location.address || undefined,
            });
            setBooked(res.data);
        } catch (e) {
            if (e instanceof ApiError && e.status === 409) {
                toast.error(e.message);
                setSelectedTime('');
                await reloadAvailability();
            } else {
                toast.error(
                    errorMessage(
                        e,
                        t('healthcareBooking.bookFailed', { defaultValue: 'Failed to book' }),
                    ),
                );
            }
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <AppLayout>
            <Head title={`Book ${doctor.name}`} />
            <div className="max-w-3xl space-y-6">
                <Link
                    href="/healthcare/doctors"
                    className="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-700"
                >
                    <ArrowLeft className="h-4 w-4" /> {t('healthcareBooking.backToDoctors', { defaultValue: 'Back to doctors' })}
                </Link>

                <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <div className="flex items-center gap-4">
                        <div className="h-20 w-20 shrink-0 overflow-hidden rounded-full bg-gray-100">
                            {doctor.image_url ? (
                                <Image src={doctor.image_url} alt="" className="h-full w-full object-cover" />
                            ) : null}
                        </div>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{doctor.name}</h1>
                            <p className="text-indigo-600">{doctor.specialty}</p>
                            {doctor.years_experience && (
                                <p className="text-sm text-gray-500">
                                    {t('healthcareBooking.yearsExperience', {
                                        years: doctor.years_experience,
                                        defaultValue: '{{years}} years experience',
                                    })}
                                </p>
                            )}
                        </div>
                    </div>

                    {doctor.bio && (
                        <p className="mt-4 text-sm text-gray-600 dark:text-gray-400">{doctor.bio}</p>
                    )}
                </div>

                {booked ? (
                    <>
                        <PaySheet
                            endpoint={`/api/appointments/${booked.id}/pay`}
                            amount={fee ?? null}
                            title={t('healthcareBooking.payTitle', { defaultValue: 'Pay consultation fee' })}
                            onPaid={() => router.visit(`/healthcare/appointments/${booked.id}`)}
                        />

                    </>
                ) : (
                    <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="flex items-center gap-2 text-lg font-semibold text-gray-900 dark:text-white">
                                <CalendarDays className="h-5 w-5" />{' '}
                                {t('healthcareBooking.selectDateTime', { defaultValue: 'Select date & time' })}
                            </h2>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => reloadAvailability()}
                                loading={refreshing}
                            >
                                <RefreshCw className="h-4 w-4" />{' '}
                                {t('healthcareBooking.refresh', { defaultValue: 'Refresh' })}
                            </Button>
                        </div>

                        <div className="mt-4">
                            <label className="text-sm font-medium text-gray-700 dark:text-gray-300">
                                {t('healthcareBooking.consultationType', { defaultValue: 'Consultation type' })}
                            </label>
                            <div className="mt-2 flex flex-wrap gap-2">
                                {([
                                    ['in_person', t('healthcareBooking.inPerson', { defaultValue: 'In person' }), doctor.consultation_fee],
                                    ['virtual', t('healthcareBooking.virtual', { defaultValue: 'Virtual' }), doctor.virtual_fee ?? doctor.consultation_fee],
                                    ['virtual_at_center', t('healthcareBooking.virtualAtCenter', { defaultValue: 'Virtual at Center' }), doctor.virtual_center_fee != null ? Number(doctor.virtual_center_fee) : doctor.virtual_fee ?? doctor.consultation_fee],
                                    ['home_visit', t('healthcareBooking.homeVisit', { defaultValue: 'Home visit' }), doctor.home_visit_fee ?? doctor.consultation_fee],
                                    ['self_service', t('healthcareBooking.selfService', { defaultValue: 'Self Service (Video Call)' }), doctor.virtual_fee ?? doctor.consultation_fee],
                                ] as const).map(([value, label, amount]) => (
                                    <Button
                                        key={value}
                                        type="button"
                                        variant={consultationType === value ? 'primary' : 'outline'}
                                        size="sm"
                                        onClick={() => setConsultationType(value)}
                                    >
                                        {label}
                                        {amount != null ? ` - ${formatPrice(amount)}` : ''}
                                    </Button>
                                ))}
                            </div>
                        </div>

                        <p className="mt-3 text-xs text-gray-500">
                            {t('healthcareBooking.timezoneNote', {
                                timezone: calendar.timezone,
                                defaultValue:
                                    'Times are shown in {{timezone}}. Only slots published by the professional are selectable.',
                            })}
                        </p>

                        <div className="mt-4">
                            <ConsultationIntake
                                value={intake}
                                onChange={setIntake}
                                title={t('healthcareBooking.reason', { defaultValue: 'Reason for visit' })}
                            />
                        </div>

                        <div className="mt-4">
                            <ImageUploadField
                                value={images}
                                onChange={setImages}
                                folder="appointments"
                                label={t('healthcareBooking.imageLabel', {
                                    defaultValue: 'Injury photos / prescription screenshots (optional)',
                                })}
                                hint={t('healthcareBooking.imageHint', {
                                    defaultValue:
                                        'Attach photos of the affected area or a previous prescription to help the doctor prepare.',
                                })}
                            />
                        </div>

                        <div className="mt-4">
                            <LocationPicker
                                value={location}
                                onChange={setLocation}
                                label="Consultation location"
                                required
                            />
                        </div>

                        <div className="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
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
                            <div className="mt-4">
                                {slots.length === 0 ? (
                                    <p className="rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300">
                                        {t('healthcareBooking.noSlots', {
                                            defaultValue:
                                                'This professional has no published slots for the selected day.',
                                        })}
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
                                                        ? t('healthcareBooking.booked', {
                                                              defaultValue: 'Already booked',
                                                          })
                                                        : slot.status === 'past'
                                                          ? t('healthcareBooking.past', {
                                                                defaultValue: 'Past',
                                                            })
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

                        <Button
                            onClick={handleBook}
                            loading={submitting}
                            disabled={!selectedDate || !selectedTime}
                            size="lg"
                            className="mt-6"
                            fullWidth
                        >
                            {t('healthcareBooking.book', { defaultValue: 'Book Appointment' })}
                        </Button>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
