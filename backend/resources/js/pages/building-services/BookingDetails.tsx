import AppLayout from '@/layouts/AppLayout';
import { Head } from '@inertiajs/react';
import { errorMessage, api } from '@/lib/api';
import { statusTone } from '@/lib/lifecycle';
import { formatCurrency, formatDateTime } from '@/lib/utils';
import { useEffect, useState } from 'react';
import {HardHat, Calendar, MapPin, DollarSign, Star} from 'lucide-react';

interface BookingEvent {
    id: string;
    action: string;
    from_status?: string | null;
    to_status?: string | null;
    actor?: { id: string; name: string } | null;
    created_at: string;
}

interface Booking {
    id: string;
    worker_type: string;
    service_category: string;
    description: string;
    address: string;
    scheduled_date: string;
    scheduled_time: string;
    estimated_cost: number | string | null;
    quoted_price: number | string | null;
    currency: string;
    notes: string;
    completion_note?: string | null;
    completed_at?: string | null;
    customer_accepted_at?: string | null;
    is_customer_accepted?: boolean;
    can_accept_completion?: boolean;
    status: string;
    worker_id?: string | null;
    can_review?: boolean;
    events?: BookingEvent[];
}

const NEXT_STEPS: Record<string, { status: string; label: string; primary: boolean }[]> = {
    pending: [
        { status: 'confirmed', label: 'Confirm booking', primary: true },
        { status: 'cancelled', label: 'Cancel', primary: false },
    ],
    confirmed: [
        { status: 'in_progress', label: 'Start work', primary: true },
        { status: 'cancelled', label: 'Cancel', primary: false },
    ],
    in_progress: [
        { status: 'completed', label: 'Mark completed', primary: true },
        { status: 'cancelled', label: 'Cancel', primary: false },
    ],
};

export default function BuildingServiceBookingDetails({ booking_id }: { booking_id?: string }) {
    const [booking, setBooking] = useState<Booking | null>(null);
    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [reviewRating, setReviewRating] = useState(5);
    const [reviewComment, setReviewComment] = useState('');
    const [reviewed, setReviewed] = useState(false);
    const [reviewBusy, setReviewBusy] = useState(false);
    const [reviewError, setReviewError] = useState<string | null>(null);
    const [completionNote, setCompletionNote] = useState('');
    const [acceptBusy, setAcceptBusy] = useState(false);

    useEffect(() => {
        const id = booking_id || new URLSearchParams(window.location.search).get('id') || window.location.pathname.split('/').pop();
        if (id) {
            api.get<{ data: Booking }>(`/api/building-services/bookings/${id}`)
                .then((res) => setBooking(res.data))
                .catch(() => {})
                .finally(() => setLoading(false));
        } else setLoading(false);
    }, [booking_id]);

    const transition = async (status: string) => {
        if (!booking) return;
        setBusy(true);
        setError(null);
        try {
            const res = await api.post<{ data: Booking }>(`/api/building-services/bookings/${booking.id}/transition`, {
                status,
                ...(status === 'completed' && completionNote.trim() ? { completion_note: completionNote.trim() } : {}),
            });
            setBooking(res.data);
            setCompletionNote('');
        } catch (e) {
            setError(errorMessage(e, 'Could not update the booking'));
        } finally {
            setBusy(false);
        }
    };

    const acceptCompletion = async () => {
        if (!booking) return;
        setAcceptBusy(true);
        setError(null);
        try {
            const res = await api.post<{ data: Booking }>(`/api/building-services/bookings/${booking.id}/accept`);
            setBooking(res.data);
        } catch (e) {
            setError(errorMessage(e, 'Could not accept the completed work'));
        } finally {
            setAcceptBusy(false);
        }
    };

    const submitReview = async () => {
        if (!booking?.worker_id) return;
        setReviewBusy(true);
        setReviewError(null);
        try {
            await api.post('/api/reviews', {
                reviewable_type: 'worker',
                reviewable_id: booking.worker_id,
                booking_id: booking.id,
                rating: reviewRating,
                comment: reviewComment.trim() || undefined,
            });
            setReviewed(true);
            setReviewComment('');
        } catch (e) {
            setReviewError(errorMessage(e, 'Could not submit your review'));
        } finally {
            setReviewBusy(false);
        }
    };

    if (loading) return <AppLayout title="Booking Details"><p className="p-12 text-center text-gray-500">Loading...</p></AppLayout>;
    if (!booking) return <AppLayout title="Booking Details"><p className="p-12 text-center text-red-500">Booking not found</p></AppLayout>;

    const steps = NEXT_STEPS[booking.status] ?? [];
    const amount = booking.quoted_price ?? booking.estimated_cost;
    const amountLabel = booking.quoted_price != null ? 'Quoted price' : 'Budget';

    return (
        <AppLayout title="Booking Details">
            <Head title="Booking Details" />
            <div className="mx-auto max-w-2xl space-y-6">
                <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <div className="mb-4 flex items-center gap-3">
                        <HardHat className="h-6 w-6 text-blue-600" />
                        <h1 className="text-xl font-bold text-gray-900 dark:text-white">Booking details</h1>
                    </div>
                    <span className={`rounded-full px-3 py-1 text-xs font-medium ${statusTone(booking.status)}`}>{booking.status}</span>

                    {steps.length > 0 && (
                        <div className="mt-4 flex flex-wrap gap-3">
                            {steps.map((step) => (
                                <button
                                    key={step.status}
                                    type="button"
                                    disabled={busy || (step.status === 'completed' && completionNote.trim().length < 10)}
                                    onClick={() => transition(step.status)}
                                    className={
                                        step.primary
                                            ? 'rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50'
                                            : 'rounded-lg border border-red-300 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 disabled:opacity-50 dark:border-red-700 dark:text-red-400'
                                    }
                                >
                                    {step.label}
                                </button>
                            ))}
                        </div>
                    )}
                    {booking.status === 'in_progress' && (
                        <div className="mt-4">
                            <label htmlFor="completion-note" className="mb-1 block text-xs font-medium text-gray-500">
                                Completion note (required, at least 10 characters)
                            </label>
                            <textarea
                                id="completion-note"
                                rows={2}
                                required
                                minLength={10}
                                value={completionNote}
                                onChange={(e) => setCompletionNote(e.target.value)}
                                placeholder="Summarise the completed work…"
                                className="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                            <p className="mt-1 text-xs text-gray-400">
                                Describe what was done so the customer has a record of the completed visit.
                            </p>
                        </div>
                    )}
                    {booking.status === 'completed' && booking.can_accept_completion && (
                        <button
                            type="button"
                            disabled={acceptBusy}
                            onClick={() => void acceptCompletion()}
                            className="mt-4 rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:opacity-50"
                        >
                            {acceptBusy ? 'Accepting...' : 'Accept completed work'}
                        </button>
                    )}
                    {booking.is_customer_accepted && (
                        <p className="mt-4 rounded-lg bg-green-50 p-3 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-300">
                            Customer accepted the completed work
                            {booking.customer_accepted_at ? ` on ${formatDateTime(booking.customer_accepted_at)}` : ''}.
                        </p>
                    )}
                    {error && <p className="mt-3 text-sm text-red-600 dark:text-red-400">{error}</p>}
                </div>
                <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800 space-y-3">
                    <p className="text-gray-700 dark:text-gray-300">{booking.description}</p>
                    <div className="divide-y dark:divide-gray-700">
                        <div className="flex justify-between py-2"><span className="text-gray-500 flex items-center gap-1"><MapPin className="h-4 w-4" /> Address</span><span className="font-medium dark:text-white">{booking.address}</span></div>
                        <div className="flex justify-between py-2"><span className="text-gray-500 flex items-center gap-1"><Calendar className="h-4 w-4" /> Date</span><span className="font-medium dark:text-white">{booking.scheduled_date} {booking.scheduled_time}</span></div>
                        <div className="flex justify-between py-2"><span className="text-gray-500 flex items-center gap-1"><DollarSign className="h-4 w-4" /> {amountLabel}</span><span className="font-medium dark:text-white">{amount != null ? formatCurrency(Number(amount), booking.currency || 'USD') : 'TBD'}</span></div>
                    </div>
                    {booking.notes && <p className="text-sm text-gray-500 bg-gray-50 p-3 rounded dark:bg-gray-700">{booking.notes}</p>}
                    {booking.completion_note && (
                        <p className="rounded bg-green-50 p-3 text-sm text-green-800 dark:bg-green-900/30 dark:text-green-300">
                            Completion: {booking.completion_note}
                        </p>
                    )}
                </div>

                {booking.events && booking.events.length > 0 && (
                    <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <h2 className="mb-3 font-semibold text-gray-900 dark:text-white">Activity</h2>
                        <div className="space-y-3">
                            {booking.events.map((event) => (
                                <div key={event.id} className="flex items-start justify-between gap-3 border-b border-gray-100 pb-3 last:border-0 last:pb-0 dark:border-gray-700">
                                    <div>
                                        <p className="text-sm font-medium capitalize text-gray-800 dark:text-gray-200">
                                            {event.action.replace(/_/g, ' ')}
                                        </p>
                                        <p className="text-xs text-gray-500">
                                            {event.actor?.name ?? 'System'}
                                            {event.to_status ? ` · ${event.to_status.replace(/_/g, ' ')}` : ''}
                                        </p>
                                    </div>
                                    <span className="shrink-0 text-xs text-gray-400">{formatDateTime(event.created_at)}</span>
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {reviewed ? (
                    <div className="rounded-lg bg-green-50 p-5 text-sm text-green-800 dark:bg-green-950/30 dark:text-green-300">
                        Thanks — your verified review has been posted.
                    </div>
                ) : booking.can_review && (
                    <div className="rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                        <h2 className="font-semibold text-gray-900 dark:text-white">Rate this service</h2>
                        <p className="mb-3 text-xs text-gray-500">Only the booking owner can review, once the visit is completed.</p>
                        <div className="flex items-center gap-1">
                            {[1, 2, 3, 4, 5].map((star) => (
                                <button key={star} type="button" onClick={() => setReviewRating(star)} className="p-0.5" aria-label={`${star} star`}>
                                    <Star
                                        className={`h-6 w-6 ${star <= reviewRating ? 'text-amber-500' : 'text-gray-300'}`}
                                        fill={star <= reviewRating ? 'currentColor' : 'none'}
                                    />
                                </button>
                            ))}
                        </div>
                        <textarea
                            value={reviewComment}
                            onChange={(e) => setReviewComment(e.target.value)}
                            rows={3}
                            placeholder="How did the visit go? (optional)"
                            className="mt-3 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700"
                        />
                        {reviewError && <p className="mt-2 text-sm text-red-600">{reviewError}</p>}
                        <button
                            type="button"
                            disabled={reviewBusy}
                            onClick={() => void submitReview()}
                            className="mt-3 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                        >
                            {reviewBusy ? 'Posting...' : 'Post review'}
                        </button>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
