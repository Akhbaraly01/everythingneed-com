export type ConsultationType = 'in_person' | 'virtual' | 'home_visit' | 'virtual_at_center' | 'self_service';

export type SlotStatus = 'available' | 'booked' | 'past';

export interface AvailabilitySlot {
    time: string;
    end_time: string;
    start_at: string;
    end_at: string;
    timezone: string;
    consultation_type: string;
    duration_minutes: number;
    buffer_minutes: number;
    capacity: number;
    source: 'rule' | 'exception';
    available: boolean;
    booked: number;
    remaining: number;
    status: SlotStatus;
}

export interface AvailabilityDay {
    date: string;
    weekday: number;
    is_available: boolean;
    slots: AvailabilitySlot[];
}

export interface AvailabilityCalendar {
    doctor_id: string;
    timezone: string;
    from: string;
    to: string;
    days: AvailabilityDay[];
    next_available_date: string | null;
}

export interface AvailabilityRule {
    id: string;
    doctor_id: string;
    day_of_week: number;
    start_time: string;
    end_time: string;
    break_start?: string | null;
    break_end?: string | null;
    slot_duration_minutes: number;
    buffer_minutes: number;
    capacity: number;
    consultation_type: string;
    timezone: string;
    effective_from?: string | null;
    effective_until?: string | null;
    is_active: boolean;
    label?: string | null;
}

export interface AvailabilityException {
    id: string;
    doctor_id: string;
    date: string;
    start_time?: string | null;
    end_time?: string | null;
    type: 'unavailable' | 'extra_session';
    reason?: string | null;
    is_active: boolean;
}

export interface DoctorSchedule {
    timezone: string;
    rules: AvailabilityRule[];
    exceptions: AvailabilityException[];
}

export const WEEKDAYS = [
    'Sunday',
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday',
];
