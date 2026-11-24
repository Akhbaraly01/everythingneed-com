import { useMemo, useState } from 'react';
import { Link } from '@inertiajs/react';
import { Briefcase, MapPin, ChevronLeft, ChevronRight } from 'lucide-react';
import LinearOverlay from '@/components/jobs/LinearOverlay';
import type { JobPost } from '@/types';

const fmtDate = (d: Date) => d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });

interface JobsDatesProps {
    jobs: JobPost[];
}

/**
 * Jobs Date Slider — a horizontally scrollable date-row slider above the
 * main job list. Each date is a row; clicking a date opens a LinearOverlay
 * listing the jobs for that date, each addressed to its relevant audience
 * (role, location, company, posting time).
 */
export default function JobsDates({ jobs }: JobsDatesProps) {
    const byDay = useMemo(() => {
        const map = new Map<string, JobPost[]>();
        for (const job of jobs) {
            const d = job.created_at ? new Date(job.created_at) : null;
            const day = d && !Number.isNaN(d.getTime()) ? d.toISOString().slice(0, 10) : null;
            if (!day) continue;
            if (!map.has(day)) map.set(day, []);
            map.get(day)!.push(job);
        }
        return Array.from(map.entries()).sort((a, b) => (a[0] < b[0] ? 1 : -1)); // newest first
    }, [jobs]);

    const [openOverlay, setOpenOverlay] = useState<string | null>(null);

    if (byDay.length === 0) return null;

    const overlayJobs = openOverlay ? byDay.find(([d]) => d === openOverlay)?.[1] ?? [] : [];

    return (
        <section data-testid="jobs-dates" className="space-y-3">
            <h2 className="text-sm font-bold text-foreground uppercase tracking-wider text-gray-500">
                Recent job dates
            </h2>
            <div className="scrollbar-hide flex gap-2 overflow-x-auto pb-3" data-testid="jobs-date-slider">
                {byDay.map(([day, dayJobs]) => (
                    <div
                        key={day}
                        className="flex shrink-0 cursor-pointer flex-col gap-2 rounded-xl border border-border bg-card p-3 text-center transition-shadow hover:shadow-md"
                        onClick={() => setOpenOverlay(openOverlay === day ? null : day)}
                        role="button"
                        tabIndex={0}
                        data-testid={`jobs-date-row-${day}`}
                    >
                        <span className="text-[11px] font-medium text-muted-foreground">{fmtDate(new Date(day))}</span>
                        <span className="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-indigo-600 font-bold text-xs text-white">
                            {dayJobs.length}
                        </span>
                        <span className="text-[11px] text-muted-foreground">
                            {dayJobs.length} job{dayJobs.length > 1 ? 's' : ''}
                        </span>
                    </div>
                ))}
            </div>
            <LinearOverlay
                open={!!openOverlay}
                onClose={() => setOpenOverlay(null)}
                title={openOverlay ? `Jobs on ${fmtDate(new Date(openOverlay))}` : ''}
            >
                {openOverlay ? (
                    <>
                        <h4 className="font-semibold text-foreground">{overlayJobs.length} job{overlayJobs.length > 1 ? 's' : ''} on this date</h4>
                        <div className="space-y-2">
                            {overlayJobs.map((job) => (
                                <Link
                                    key={job.id}
                                    href={`/jobs/${job.id}`}
                                    className="block rounded-lg bg-background p-4 shadow hover:shadow-md"
                                >
                                    <div className="font-semibold text-foreground">{job.title}</div>
                                    <div className="mt-1 text-sm text-indigo-600">{job.company}</div>
                                    <div className="mt-2 flex items-center gap-3 text-xs text-gray-500">
                                        <span className="flex items-center gap-1">
                                            <MapPin className="h-3 w-3" /> {job.location}
                                        </span>
                                        <span className="flex items-center gap-1">
                                            <Briefcase className="h-3 w-3" /> {job.job_type}
                                        </span>
                                    </div>
                                </Link>
                            ))}
                            {overlayJobs.length === 0 && (
                                <p className="text-sm text-muted-foreground">No jobs on this date.</p>
                            )}
                        </div>
                    </>
                ) : null}
            </LinearOverlay>
            <div className="flex items-center justify-between gap-3 rounded-xl border border-border bg-card p-2">
                <button
                    type="button"
                    className="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                >
                    <ChevronLeft className="h-4 w-4" /> Previous day
                </button>
                <span className="text-[11px] text-muted-foreground">
                    {byDay.length} date(s) shown — scroll for more
                </span>
                <button
                    type="button"
                    className="inline-flex items-center gap-1 rounded-lg px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                >
                    Next day <ChevronRight className="h-4 w-4" />
                </button>
            </div>
        </section>
    );
}
