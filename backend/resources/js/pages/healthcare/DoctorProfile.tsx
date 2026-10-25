import AppLayout from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { Stethoscope, Star, ArrowLeft, Clock } from 'lucide-react';
import Image from '@/components/shared/Image';
import { useTranslation } from '@/lib/use-translation';
import type { AvailabilityCalendar } from '@/types/healthcare';

interface DoctorProfileProps {
    doctor: {
        id: string;
        name: string;
        specialty: string;
        bio?: string;
        image_url?: string;
        rating?: number;
        years_experience?: number;
        consultation_fee?: number;
    };
    availability: AvailabilityCalendar;
}

export default function DoctorProfile({ doctor, availability }: DoctorProfileProps) {
    const { t } = useTranslation();
    const days = availability.days.filter((day) => day.is_available).slice(0, 14);

    return (
        <AppLayout>
            <Head title={`Dr. ${doctor.name}`} />
            <div className="mx-auto max-w-3xl space-y-6">
                <Link
                    href="/healthcare/doctors"
                    className="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-700"
                >
                    <ArrowLeft className="h-4 w-4" />{' '}
                    {t('healthcareBooking.backToDoctors', { defaultValue: 'Back to doctors' })}
                </Link>

                <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <div className="flex items-center gap-6">
                        <div className="h-24 w-24 shrink-0 overflow-hidden rounded-full bg-gray-100">
                            {doctor.image_url ? (
                                <Image src={doctor.image_url} alt="" className="h-full w-full object-cover" />
                            ) : (
                                <div className="flex h-full items-center justify-center text-gray-400">
                                    <Stethoscope className="h-12 w-12" />
                                </div>
                            )}
                        </div>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                                Dr. {doctor.name}
                            </h1>
                            <p className="font-medium text-indigo-600">{doctor.specialty}</p>
                            {doctor.years_experience && (
                                <p className="text-sm text-gray-500">
                                    {t('healthcareBooking.yearsExperience', {
                                        years: doctor.years_experience,
                                        defaultValue: '{{years}} years experience',
                                    })}
                                </p>
                            )}
                            {doctor.rating && (
                                <p className="flex items-center gap-1 text-sm text-yellow-600">
                                    <Star className="h-4 w-4 fill-yellow-400" />{' '}
                                    {t('healthcareBooking.rating', {
                                        rating: doctor.rating,
                                        defaultValue: '{{rating}} rating',
                                    })}
                                </p>
                            )}
                        </div>
                    </div>
                    {doctor.bio && (
                        <p className="mt-4 text-sm text-gray-600 dark:text-gray-400">{doctor.bio}</p>
                    )}
                    <Link
                        href={`/healthcare/doctors/${doctor.id}/book`}
                        className="mt-4 inline-flex rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500"
                    >
                        {t('healthcareBooking.book', { defaultValue: 'Book Appointment' })}
                    </Link>
                    <div className="mt-3 flex flex-wrap gap-3 text-sm">
                        <Link
                            href={`/healthcare/doctors/${doctor.id}/reviews`}
                            className="font-medium text-indigo-600 hover:text-indigo-500"
                        >
                            {t('healthcareBooking.readReviews', { defaultValue: 'Read reviews' })}
                        </Link>
                        <Link
                            href={`/healthcare/doctors/${doctor.id}/availability`}
                            className="font-medium text-indigo-600 hover:text-indigo-500"
                        >
                            {t('healthcareBooking.fullAvailability', { defaultValue: 'Full availability' })}
                        </Link>
                    </div>
                </div>

                <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                        <Clock className="h-5 w-5" />{' '}
                        {t('healthcareBooking.availableSlots', { defaultValue: 'Available Time Slots' })}
                    </h2>
                    {days.length === 0 ? (
                        <p className="mt-4 rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300">
                            {t('healthcareBooking.noSchedule', {
                                defaultValue: 'This professional has not published availability yet.',
                            })}
                        </p>
                    ) : (
                        <>
                            <p className="mt-1 text-xs text-gray-500">
                                {t('healthcareBooking.slotTimezoneNote', {
                                    timezone: availability.timezone,
                                    defaultValue:
                                        'Times shown in {{timezone}}. Booked slots are never offered.',
                                })}
                            </p>
                            <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
                                {days.map((day) => {
                                    const slots = day.slots.filter((slot) => slot.available).slice(0, 3);
                                    return (
                                        <div key={day.date}>
                                            <p className="mb-1 text-center text-[10px] text-gray-500">
                                                {new Date(`${day.date}T00:00:00`).toLocaleDateString(
                                                    undefined,
                                                    { weekday: 'short', month: 'short', day: 'numeric' },
                                                )}
                                            </p>
                                            <div className="space-y-1">
                                                {slots.map((slot) => (
                                                    <p
                                                        key={slot.time}
                                                        className="rounded bg-green-50 py-0.5 text-center text-[10px] text-green-700 dark:bg-green-900/20 dark:text-green-400"
                                                    >
                                                        {slot.time}
                                                    </p>
                                                ))}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
