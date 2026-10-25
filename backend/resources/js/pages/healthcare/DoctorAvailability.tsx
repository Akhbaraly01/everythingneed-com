import AppLayout from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { CalendarDays, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { api, errorMessage } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { useTranslation } from '@/lib/use-translation';
import type {
    AvailabilityCalendar,
    AvailabilityException,
    AvailabilityRule,
    DoctorSchedule,
} from '@/types/healthcare';
import { WEEKDAYS } from '@/types/healthcare';

interface Doctor {
    id: string;
    name: string;
    specialty: string;
    is_available?: boolean;
}

interface DoctorAvailabilityProps {
    doctor: Doctor;
    calendar: AvailabilityCalendar;
    schedule: DoctorSchedule | null;
    can_manage: boolean;
}

interface DraftRule {
    day_of_week: number;
    start_time: string;
    end_time: string;
    break_start: string;
    break_end: string;
    slot_duration_minutes: number;
    buffer_minutes: number;
    capacity: number;
    consultation_type: string;
}

const emptyRule = (day = 1): DraftRule => ({
    day_of_week: day,
    start_time: '09:00',
    end_time: '12:00',
    break_start: '',
    break_end: '',
    slot_duration_minutes: 30,
    buffer_minutes: 0,
    capacity: 1,
    consultation_type: 'all',
});

function toDraft(rule: AvailabilityRule): DraftRule {
    return {
        day_of_week: rule.day_of_week,
        start_time: rule.start_time.slice(0, 5),
        end_time: rule.end_time.slice(0, 5),
        break_start: rule.break_start?.slice(0, 5) ?? '',
        break_end: rule.break_end?.slice(0, 5) ?? '',
        slot_duration_minutes: rule.slot_duration_minutes,
        buffer_minutes: rule.buffer_minutes,
        capacity: rule.capacity,
        consultation_type: rule.consultation_type,
    };
}

export default function DoctorAvailability({
    doctor,
    calendar: initialCalendar,
    schedule,
    can_manage,
}: DoctorAvailabilityProps) {
    const { t } = useTranslation();
    const [calendar, setCalendar] = useState(initialCalendar);
    const [rules, setRules] = useState<DraftRule[]>(() =>
        (schedule?.rules ?? []).map(toDraft),
    );
    const [exceptions, setExceptions] = useState<AvailabilityException[]>(
        schedule?.exceptions ?? [],
    );
    const [timezone, setTimezone] = useState(schedule?.timezone ?? initialCalendar.timezone);
    const [saving, setSaving] = useState(false);

    const updateRule = (index: number, patch: Partial<DraftRule>) => {
        setRules((current) =>
            current.map((rule, i) => (i === index ? { ...rule, ...patch } : rule)),
        );
    };

    const addRule = () => {
        setRules((current) => [...current, emptyRule(current.length ? current[current.length - 1].day_of_week : 1)]);
    };

    const save = async () => {
        setSaving(true);
        try {
            const res = await api.put<{
                data: { rules: AvailabilityRule[]; exceptions: AvailabilityException[]; calendar: AvailabilityCalendar };
            }>(`/api/doctors/${doctor.id}/availability`, {
                timezone,
                slots: rules.map((rule) => ({
                    ...rule,
                    break_start: rule.break_start || null,
                    break_end: rule.break_end || null,
                })),
                exceptions: exceptions.map((exception) => ({
                    date: exception.date,
                    start_time: exception.start_time || null,
                    end_time: exception.end_time || null,
                    type: exception.type,
                    reason: exception.reason || null,
                })),
            });
            setCalendar(res.data.calendar);
            setRules(res.data.rules.map(toDraft));
            setExceptions(res.data.exceptions);
            toast.success('Availability published');
        } catch (e) {
            toast.error(errorMessage(e, 'Could not save availability'));
        } finally {
            setSaving(false);
        }
    };

    const addDayOff = () => {
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        setExceptions((current) => [
            ...current,
            {
                id: `draft-${Date.now()}`,
                doctor_id: doctor.id,
                date: tomorrow.toISOString().slice(0, 10),
                start_time: null,
                end_time: null,
                type: 'unavailable',
                reason: '',
                is_active: true,
            },
        ]);
    };

    return (
        <AppLayout title="Doctor Availability">
            <Head title="Doctor Availability" />
            <div className="mx-auto max-w-3xl space-y-6">
                <Link
                    href={`/healthcare/doctors/${doctor.id}`}
                    className="text-sm font-medium text-indigo-600 hover:text-indigo-500"
                >
                    {t('healthcareBooking.backToDoctor', {
                        name: doctor.name,
                        defaultValue: 'Back to {{name}}',
                    })}
                </Link>

                <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <h1 className="flex items-center gap-2 text-xl font-bold text-gray-900 dark:text-white">
                        <CalendarDays className="h-5 w-5" />{' '}
                        {t('healthcareBooking.weeklyAvailability', { defaultValue: 'Weekly availability' })}
                    </h1>
                    <p className="mt-1 text-sm text-gray-500">
                        {doctor.name} - {doctor.specialty} -{' '}
                        {doctor.is_available
                            ? t('healthcareBooking.accepting', { defaultValue: 'Accepting bookings' })
                            : t('healthcareBooking.notAccepting', { defaultValue: 'Not accepting bookings' })}
                    </p>
                    <p className="mt-1 text-xs text-gray-500">
                        {t('healthcareBooking.timezoneNote', {
                            timezone: calendar.timezone,
                            defaultValue:
                                'Times are shown in {{timezone}}. Only slots published by the professional are selectable.',
                        })}
                    </p>

                    <div className="mt-4 space-y-3">
                        {calendar.days.map((day) => (
                            <div key={day.date} className="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                <p className="text-sm font-medium text-gray-900 dark:text-white">
                                    {new Date(`${day.date}T00:00:00`).toLocaleDateString(undefined, {
                                        weekday: 'long',
                                        month: 'short',
                                        day: 'numeric',
                                    })}
                                </p>
                                {day.slots.length === 0 ? (
                                    <p className="mt-1 text-xs text-gray-500">
                                        {t('healthcareBooking.noSlotsShort', { defaultValue: 'No slots' })}
                                    </p>
                                ) : (
                                    <div className="mt-2 flex flex-wrap gap-1">
                                        {day.slots.map((slot) => (
                                            <span
                                                key={`${slot.time}-${slot.consultation_type}`}
                                                className={
                                                    slot.available
                                                        ? 'rounded bg-green-50 px-2 py-0.5 text-xs text-green-700 dark:bg-green-900/20 dark:text-green-400'
                                                        : 'rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-400 line-through dark:bg-gray-700'
                                                }
                                                title={slot.status}
                                            >
                                                {slot.time}
                                            </span>
                                        ))}
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>

                    <Link
                        href={`/healthcare/doctors/${doctor.id}/book`}
                        className="mt-6 inline-flex rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500"
                    >
                        {t('healthcareBooking.book', { defaultValue: 'Book Appointment' })}
                    </Link>
                </div>

                {can_manage && (
                    <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <h2 className="text-lg font-semibold text-gray-900 dark:text-white">
                                {t('healthcareBooking.manageSchedule', { defaultValue: 'Manage schedule' })}
                            </h2>
                            <div className="flex gap-2">
                                <Button type="button" variant="outline" size="sm" onClick={addRule}>
                                    <Plus className="h-4 w-4" />{' '}
                                    {t('healthcareBooking.addWindow', { defaultValue: 'Add window' })}
                                </Button>
                                <Button type="button" variant="outline" size="sm" onClick={addDayOff}>
                                    <Plus className="h-4 w-4" />{' '}
                                    {t('healthcareBooking.addDayOff', { defaultValue: 'Add day off' })}
                                </Button>
                            </div>
                        </div>

                        <div className="mt-4">
                            <label className="text-xs font-medium text-gray-600 dark:text-gray-300">
                                {t('healthcareBooking.timezone', { defaultValue: 'Timezone' })}
                            </label>
                            <input
                                value={timezone}
                                onChange={(e) => setTimezone(e.target.value)}
                                className="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700"
                            />
                        </div>

                        <div className="mt-4 space-y-3">
                            {rules.map((rule, index) => (
                                <div
                                    key={index}
                                    className="grid grid-cols-2 gap-2 rounded-lg border border-gray-200 p-3 sm:grid-cols-4 dark:border-gray-700"
                                >
                                    <select
                                        value={rule.day_of_week}
                                        onChange={(e) => updateRule(index, { day_of_week: Number(e.target.value) })}
                                        className="rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                    >
                                        {WEEKDAYS.map((day, value) => (
                                            <option key={day} value={value}>
                                                {day}
                                            </option>
                                        ))}
                                    </select>
                                    <input
                                        type="time"
                                        value={rule.start_time}
                                        onChange={(e) => updateRule(index, { start_time: e.target.value })}
                                        className="rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                    />
                                    <input
                                        type="time"
                                        value={rule.end_time}
                                        onChange={(e) => updateRule(index, { end_time: e.target.value })}
                                        className="rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                    />
                                    <select
                                        value={rule.consultation_type}
                                        onChange={(e) => updateRule(index, { consultation_type: e.target.value })}
                                        className="rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                    >
                                        <option value="all">
                                            {t('healthcareBooking.allTypes', { defaultValue: 'All types' })}
                                        </option>
                                        <option value="in_person">
                                            {t('healthcareBooking.inPerson', { defaultValue: 'In person' })}
                                        </option>
                                        <option value="virtual">
                                            {t('healthcareBooking.virtual', { defaultValue: 'Virtual' })}
                                        </option>
                                        <option value="home_visit">
                                            {t('healthcareBooking.homeVisit', { defaultValue: 'Home visit' })}
                                        </option>
                                    </select>
                                    <label className="text-[11px] text-gray-500">
                                        {t('healthcareBooking.slotMinutes', { defaultValue: 'Slot minutes' })}
                                        <input
                                            type="number"
                                            min={5}
                                            max={240}
                                            value={rule.slot_duration_minutes}
                                            onChange={(e) =>
                                                updateRule(index, {
                                                    slot_duration_minutes: Number(e.target.value),
                                                })
                                            }
                                            className="mt-0.5 block w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        />
                                    </label>
                                    <label className="text-[11px] text-gray-500">
                                        {t('healthcareBooking.bufferMinutes', { defaultValue: 'Buffer minutes' })}
                                        <input
                                            type="number"
                                            min={0}
                                            max={120}
                                            value={rule.buffer_minutes}
                                            onChange={(e) =>
                                                updateRule(index, { buffer_minutes: Number(e.target.value) })
                                            }
                                            className="mt-0.5 block w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        />
                                    </label>
                                    <label className="text-[11px] text-gray-500">
                                        {t('healthcareBooking.capacity', { defaultValue: 'Capacity' })}
                                        <input
                                            type="number"
                                            min={1}
                                            max={50}
                                            value={rule.capacity}
                                            onChange={(e) =>
                                                updateRule(index, { capacity: Number(e.target.value) })
                                            }
                                            className="mt-0.5 block w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        />
                                    </label>
                                    <label className="text-[11px] text-gray-500">
                                        {t('healthcareBooking.breakStart', { defaultValue: 'Break start' })}
                                        <input
                                            type="time"
                                            value={rule.break_start}
                                            onChange={(e) => updateRule(index, { break_start: e.target.value })}
                                            className="mt-0.5 block w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        />
                                    </label>
                                    <label className="text-[11px] text-gray-500">
                                        {t('healthcareBooking.breakEnd', { defaultValue: 'Break end' })}
                                        <input
                                            type="time"
                                            value={rule.break_end}
                                            onChange={(e) => updateRule(index, { break_end: e.target.value })}
                                            className="mt-0.5 block w-full rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        />
                                    </label>
                                    <div className="flex items-end justify-end">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() =>
                                                setRules((current) => current.filter((_, i) => i !== index))
                                            }
                                        >
                                            <Trash2 className="h-4 w-4" /> {t('healthcareBooking.remove', { defaultValue: 'Remove' })}
                                        </Button>
                                    </div>
                                </div>
                            ))}
                            {rules.length === 0 && (
                                <p className="text-sm text-gray-500">
                                    {t('healthcareBooking.noWindows', { defaultValue: 'No working windows. Add one to start publishing slots.' })}
                                </p>
                            )}
                        </div>

                        {exceptions.length > 0 && (
                            <div className="mt-5 space-y-2">
                                <h3 className="text-sm font-semibold text-gray-900 dark:text-white">
                                    {t('healthcareBooking.dateExceptions', { defaultValue: 'Date exceptions' })}
                                </h3>
                                {exceptions.map((exception, index) => (
                                    <div key={exception.id} className="flex flex-wrap items-center gap-2">
                                        <input
                                            type="date"
                                            value={exception.date}
                                            onChange={(e) =>
                                                setExceptions((current) =>
                                                    current.map((item, i) =>
                                                        i === index ? { ...item, date: e.target.value } : item,
                                                    ),
                                                )
                                            }
                                            className="rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        />
                                        <select
                                            value={exception.type}
                                            onChange={(e) =>
                                                setExceptions((current) =>
                                                    current.map((item, i) =>
                                                        i === index
                                                            ? {
                                                                  ...item,
                                                                  type: e.target.value as AvailabilityException['type'],
                                                              }
                                                            : item,
                                                    ),
                                                )
                                            }
                                            className="rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        >
                                            <option value="unavailable">{t('healthcareBooking.dayOff', { defaultValue: 'Day off / closed' })}</option>
                                            <option value="extra_session">{t('healthcareBooking.extraSession', { defaultValue: 'Extra session' })}</option>
                                        </select>
                                        <input
                                            type="time"
                                            value={exception.start_time?.slice(0, 5) ?? ''}
                                            onChange={(e) =>
                                                setExceptions((current) =>
                                                    current.map((item, i) =>
                                                        i === index
                                                            ? { ...item, start_time: e.target.value || null }
                                                            : item,
                                                    ),
                                                )
                                            }
                                            className="rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        />
                                        <input
                                            type="time"
                                            value={exception.end_time?.slice(0, 5) ?? ''}
                                            onChange={(e) =>
                                                setExceptions((current) =>
                                                    current.map((item, i) =>
                                                        i === index
                                                            ? { ...item, end_time: e.target.value || null }
                                                            : item,
                                                    ),
                                                )
                                            }
                                            className="rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        />
                                        <input
                                            placeholder={t('healthcareBooking.reasonOptional', { defaultValue: 'Reason (optional)' })}
                                            value={exception.reason ?? ''}
                                            onChange={(e) =>
                                                setExceptions((current) =>
                                                    current.map((item, i) =>
                                                        i === index ? { ...item, reason: e.target.value } : item,
                                                    ),
                                                )
                                            }
                                            className="min-w-40 flex-1 rounded-lg border border-gray-300 px-2 py-1.5 text-sm dark:border-gray-600 dark:bg-gray-700"
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() =>
                                                setExceptions((current) =>
                                                    current.filter((_, i) => i !== index),
                                                )
                                            }
                                        >
                                            <Trash2 className="h-4 w-4" />
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}

                        <Button onClick={save} loading={saving} size="lg" className="mt-5" fullWidth>
                            {t('healthcareBooking.publishSchedule', { defaultValue: 'Publish schedule' })}
                        </Button>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
