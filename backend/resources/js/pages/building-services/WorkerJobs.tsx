import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AppLayout from '@/layouts/AppLayout';
import { api, errorMessage, rows } from '@/lib/api';
import { statusTone } from '@/lib/lifecycle';
import { formatCurrency, formatDate } from '@/lib/utils';
import { toast } from 'sonner';
import { Button } from '@/components/shared/Button';
import { BadgeCheck, CalendarClock, ChevronRight, ClipboardList, HardHat, MapPin, Power } from 'lucide-react';

interface Profile {
    id: string;
    full_name: string;
    worker_type: string;
    is_available: boolean;
    is_verified: boolean;
    verification_status: string;
    verification_note?: string | null;
    availability_days?: number[] | null;
    availability_start?: string | null;
    availability_end?: string | null;
    has_verification_document?: boolean;
}

interface Job {
    id: string;
    worker_type: string;
    service_category?: string | null;
    description?: string | null;
    address: string;
    scheduled_date: string;
    scheduled_time?: string | null;
    estimated_cost?: number | string | null;
    quoted_price?: number | string | null;
    currency?: string;
    status: string;
}

const ACTIONS: Record<string, { status: string; label: string }[]> = {
    pending: [{ status: 'confirmed', label: 'Accept job' }],
    confirmed: [{ status: 'in_progress', label: 'Start work' }],
    in_progress: [{ status: 'completed', label: 'Mark completed' }],
};

const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

export default function WorkerJobs() {
    const [jobs, setJobs] = useState<Job[]>([]);
    const [profile, setProfile] = useState<Profile | null>(null);
    const [profileLoading, setProfileLoading] = useState(true);
    const [toggleBusy, setToggleBusy] = useState(false);
    const [scheduleDays, setScheduleDays] = useState<number[]>([]);
    const [scheduleStart, setScheduleStart] = useState('');
    const [scheduleEnd, setScheduleEnd] = useState('');
    const [scheduleBusy, setScheduleBusy] = useState(false);
    const [documentFile, setDocumentFile] = useState<File | null>(null);
    const [documentBusy, setDocumentBusy] = useState(false);
    const [loading, setLoading] = useState(true);
    const [busyId, setBusyId] = useState<string | null>(null);
    const [completeJob, setCompleteJob] = useState<Job | null>(null);
    const [completionNote, setCompletionNote] = useState('');
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        api.get<{ data: Job[] }>('/api/building-services/worker/jobs')
            .then((res) => setJobs(rows<Job>(res)))
            .catch((e) => setError(errorMessage(e, 'Could not load your jobs')))
            .finally(() => setLoading(false));

        api.get<{ data: Profile }>('/api/building-services/worker/profile')
            .then((res) => {
                setProfile(res.data);
                setScheduleDays(res.data.availability_days ?? []);
                setScheduleStart(res.data.availability_start?.slice(0, 5) ?? '');
                setScheduleEnd(res.data.availability_end?.slice(0, 5) ?? '');
            })
            .catch(() => setProfile(null))
            .finally(() => setProfileLoading(false));
    }, []);

    const toggleAvailability = async () => {
        if (!profile) return;
        setToggleBusy(true);
        try {
            const res = await api.patch<{ data: Profile }>('/api/building-services/worker/availability', {
                is_available: !profile.is_available,
            });
            setProfile(res.data);
            toast.success(res.data.is_available ? 'You are available for new jobs.' : 'New job offers are paused.');
        } catch (e) {
            setError(errorMessage(e, 'Could not update availability'));
        } finally {
            setToggleBusy(false);
        }
    };

    const saveSchedule = async () => {
        if (!profile) return;
        setScheduleBusy(true);
        setError(null);
        try {
            const res = await api.patch<{ data: Profile }>('/api/building-services/worker/availability', {
                is_available: profile.is_available,
                availability_days: scheduleDays,
                availability_start: scheduleStart || null,
                availability_end: scheduleEnd || null,
            });
            setProfile(res.data);
            toast.success('Weekly availability saved.');
        } catch (e) {
            setError(errorMessage(e, 'Could not update your schedule'));
        } finally {
            setScheduleBusy(false);
        }
    };

    const scheduleValid = (!scheduleStart && !scheduleEnd)
        || (!!scheduleStart && !!scheduleEnd && scheduleEnd > scheduleStart);

    const uploadDocument = async () => {
        if (!documentFile) return;
        setDocumentBusy(true);
        setError(null);
        try {
            const form = new FormData();
            form.append('document', documentFile);
            const res = await api.post<{ data: Profile }>('/api/building-services/worker/document', form);
            setProfile(res.data);
            setDocumentFile(null);
            toast.success('Verification document uploaded.');
        } catch (e) {
            setError(errorMessage(e, 'Could not upload the document'));
        } finally {
            setDocumentBusy(false);
        }
    };

    const transition = async (job: Job, status: string, note?: string) => {
        setBusyId(job.id);
        setError(null);
        try {
            const res = await api.post<{ data: Job }>(`/api/building-services/bookings/${job.id}/transition`, {
                status,
                ...(note ? { completion_note: note } : {}),
            });
            setJobs((current) => current.map((row) => (row.id === job.id ? res.data : row)));
            toast.success('Job updated');
        } catch (e) {
            setError(errorMessage(e, 'Could not update the job'));
        } finally {
            setBusyId(null);
        }
    };

    return (
        <AppLayout title="My building jobs">
            <Head title="My building jobs" />
            <div className="mx-auto max-w-4xl px-4 py-8">
                <div className="mb-6 flex items-center gap-3">
                    <span className="flex h-12 w-12 items-center justify-center rounded-xl bg-orange-100">
                        <HardHat className="h-6 w-6 text-orange-600" />
                    </span>
                    <div>
                        <h1 className="text-xl font-bold text-gray-900 dark:text-white">My building jobs</h1>
                        <p className="text-sm text-gray-500">Accept assigned work and update its progress.</p>
                    </div>
                </div>

                {!profileLoading && !profile && (
                    <div className="mb-5 rounded-xl border border-gray-200 bg-white p-4 text-sm dark:border-gray-700 dark:bg-gray-800">
                        You do not have a provider profile yet.{' '}
                        <Link href="/building-services/worker/register" className="font-medium text-orange-600 hover:underline">
                            Register as a provider
                        </Link>
                        .
                    </div>
                )}

                {profile && (
                    <div className="mb-5 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p className="flex items-center gap-1.5 text-sm font-medium text-gray-900 dark:text-white">
                                    {profile.full_name}
                                    {profile.is_verified && <BadgeCheck className="h-4 w-4 text-green-600" />}
                                </p>
                                <p className="text-xs capitalize text-gray-500">
                                    {profile.worker_type} · {profile.verification_status}
                                </p>
                            </div>
                            <button
                                type="button"
                                disabled={toggleBusy || !profile.is_verified}
                                onClick={() => void toggleAvailability()}
                                className={`inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium disabled:opacity-50 ${
                                    profile.is_available
                                        ? 'bg-green-100 text-green-800 hover:bg-green-200'
                                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200'
                                }`}
                            >
                                <Power className="h-4 w-4" />
                                {toggleBusy ? 'Saving...' : profile.is_available ? 'Available for jobs' : 'Paused'}
                            </button>
                        </div>
                        {!profile.is_verified && (
                            <p className="mt-2 text-xs text-amber-700 dark:text-amber-400">
                                Your profile stays private until an operator approves it. You cannot receive job offers yet.
                            </p>
                        )}
                        {profile.verification_note && (
                            <p className="mt-2 text-xs text-gray-500">Reviewer note: {profile.verification_note}</p>
                        )}

                        <div className="mt-4 border-t border-gray-100 pt-3 dark:border-gray-700">
                            <p className="text-xs font-medium uppercase tracking-wide text-gray-500">Weekly availability</p>
                            <p className="mb-2 mt-1 text-xs text-gray-400">
                                Leave every day unchecked to accept jobs on any day.
                            </p>
                            <div className="flex flex-wrap gap-1.5">
                                {DAYS.map((day, index) => {
                                    const selected = scheduleDays.includes(index);
                                    return (
                                        <button
                                            key={day}
                                            type="button"
                                            aria-pressed={selected}
                                            onClick={() => setScheduleDays((current) => (
                                                current.includes(index)
                                                    ? current.filter((d) => d !== index)
                                                    : [...current, index].sort((a, b) => a - b)
                                            ))}
                                            className={`rounded-full px-2.5 py-1 text-xs font-medium ${
                                                selected
                                                    ? 'bg-orange-100 text-orange-800'
                                                    : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300'
                                            }`}
                                        >
                                            {day}
                                        </button>
                                    );
                                })}
                            </div>
                            <div className="mt-3 flex flex-wrap items-end gap-2">
                                <label className="text-xs text-gray-500">
                                    From
                                    <input
                                        type="time"
                                        value={scheduleStart}
                                        onChange={(e) => setScheduleStart(e.target.value)}
                                        className="mt-1 block rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                    />
                                </label>
                                <label className="text-xs text-gray-500">
                                    Until
                                    <input
                                        type="time"
                                        value={scheduleEnd}
                                        onChange={(e) => setScheduleEnd(e.target.value)}
                                        className="mt-1 block rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                    />
                                </label>
                                <Button
                                    size="sm"
                                    disabled={scheduleBusy || !profile.is_verified || !scheduleValid}
                                    onClick={() => void saveSchedule()}
                                >
                                    {scheduleBusy ? 'Saving...' : 'Save schedule'}
                                </Button>
                            </div>
                            {!scheduleValid && (
                                <p className="mt-1 text-xs text-red-600">End time must be after the start time.</p>
                            )}
                        </div>

                        <div className="mt-4 border-t border-gray-100 pt-3 dark:border-gray-700">
                            <p className="text-xs font-medium uppercase tracking-wide text-gray-500">Verification document</p>
                            <p className="mb-2 mt-1 text-xs text-gray-400">
                                {profile.has_verification_document
                                    ? 'A verification document is on file.'
                                    : 'Upload a government ID or trade certification (PDF or image, max 10 MB).'}
                            </p>
                            <div className="flex flex-wrap items-center gap-2">
                                <input
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png,.webp"
                                    onChange={(e) => setDocumentFile(e.target.files?.[0] ?? null)}
                                    className="max-w-full text-xs text-gray-500 file:mr-2 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-gray-700 dark:file:bg-gray-700 dark:file:text-gray-200"
                                />
                                <Button
                                    size="sm"
                                    disabled={!documentFile || documentBusy}
                                    onClick={() => void uploadDocument()}
                                >
                                    {documentBusy ? 'Uploading...' : 'Upload document'}
                                </Button>
                            </div>
                        </div>
                    </div>
                )}

                {error && <div className="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{error}</div>}

                {loading ? (
                    <p className="p-12 text-center text-gray-500">Loading...</p>
                ) : jobs.length === 0 ? (
                    <div className="rounded-xl border border-dashed border-gray-300 p-12 text-center dark:border-gray-600">
                        <ClipboardList className="mx-auto mb-3 h-9 w-9 text-gray-300" />
                        <p className="text-sm text-gray-500">No jobs are assigned to you yet.</p>
                    </div>
                ) : (
                    <div className="space-y-4">
                        {jobs.map((job) => {
                            const amount = job.quoted_price ?? job.estimated_cost;
                            return (
                                <div key={job.id} className="rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                                    <div className="mb-3 flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p className="font-semibold capitalize text-gray-900 dark:text-white">
                                                {job.service_category || job.worker_type}
                                            </p>
                                            <p className="text-sm text-gray-500">{job.description || 'Building service visit'}</p>
                                        </div>
                                        <span className={`rounded-full px-2.5 py-1 text-xs font-medium capitalize ${statusTone(job.status)}`}>
                                            {job.status.replace(/_/g, ' ')}
                                        </span>
                                    </div>

                                    <div className="mb-4 grid gap-2 text-sm text-gray-600 dark:text-gray-300 sm:grid-cols-2">
                                        <span className="flex items-center gap-2">
                                            <CalendarClock className="h-4 w-4 text-gray-400" />
                                            {formatDate(job.scheduled_date)}
                                            {job.scheduled_time ? ` at ${job.scheduled_time.slice(0, 5)}` : ''}
                                        </span>
                                        <span className="flex items-center gap-2">
                                            <MapPin className="h-4 w-4 text-gray-400" />
                                            {job.address}
                                        </span>
                                    </div>

                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <p className="font-semibold text-gray-900 dark:text-white">
                                            {amount != null ? formatCurrency(Number(amount), job.currency || 'USD') : 'Quote pending'}
                                        </p>
                                        <div className="flex items-center gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() => { window.location.href = `/building-services/bookings/${job.id}`; }}
                                            >
                                                Details <ChevronRight className="ml-1 h-4 w-4" />
                                            </Button>
                                            {(ACTIONS[job.status] || []).map((action) => (
                                                <Button
                                                    key={action.status}
                                                    size="sm"
                                                    disabled={busyId === job.id}
                                                    onClick={() => {
                                                        if (action.status === 'completed') {
                                                            setCompletionNote('');
                                                            setCompleteJob(job);
                                                            return;
                                                        }
                                                        void transition(job, action.status);
                                                    }}
                                                >
                                                    {busyId === job.id ? 'Saving...' : action.label}
                                                </Button>
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>

            {completeJob && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
                    <div className="w-full max-w-md rounded-xl bg-white p-5 shadow-xl dark:bg-gray-800">
                        <h2 className="mb-2 text-lg font-semibold text-gray-900 dark:text-white">Complete this job?</h2>
                        <p className="mb-3 text-sm text-gray-500">Add a short note about the work carried out (required, at least 10 characters).</p>
                        <textarea
                            rows={3}
                            required
                            minLength={10}
                            value={completionNote}
                            onChange={(e) => setCompletionNote(e.target.value)}
                            placeholder="What was completed?"
                            className="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                        />
                        <div className="mt-4 flex justify-end gap-2">
                            <Button variant="outline" size="sm" disabled={busyId === completeJob.id} onClick={() => setCompleteJob(null)}>
                                Cancel
                            </Button>
                            <Button
                                size="sm"
                                disabled={busyId === completeJob.id || completionNote.trim().length < 10}
                                onClick={() => {
                                    void transition(completeJob, 'completed', completionNote.trim());
                                    setCompleteJob(null);
                                }}
                            >
                                {busyId === completeJob.id ? 'Completing...' : 'Complete job'}
                            </Button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
