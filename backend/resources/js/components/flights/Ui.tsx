import { type ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { AlertCircle, Loader2 } from 'lucide-react';

export function Panel({
    children,
    className,
    padded = true,
}: {
    children: ReactNode;
    className?: string;
    padded?: boolean;
}) {
    return (
        <section
            className={cn(
                'rounded-xl border border-border bg-card shadow-sm',
                padded && 'p-4 sm:p-5',
                className,
            )}
        >
            {children}
        </section>
    );
}

export function PanelTitle({
    title,
    hint,
    action,
}: {
    title: string;
    hint?: string;
    action?: ReactNode;
}) {
    return (
        <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 className="text-base font-semibold sm:text-lg">{title}</h2>
                {hint && <p className="mt-0.5 text-xs text-muted-foreground sm:text-sm">{hint}</p>}
            </div>
            {action}
        </div>
    );
}

export function Badge({
    children,
    tone = 'neutral',
    className,
}: {
    children: ReactNode;
    tone?: 'neutral' | 'good' | 'warn' | 'bad' | 'info' | 'custom';
    className?: string;
}) {
    const tones: Record<string, string> = {
        neutral: 'bg-muted text-muted-foreground',
        good: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300',
        warn: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300',
        bad: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-300',
        info: 'bg-sky-100 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300',
        custom: '',
    };
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-medium leading-none sm:text-xs',
                tones[tone],
                className,
            )}
        >
            {children}
        </span>
    );
}

export function Busy({ label = 'Loading live flight data…' }: { label?: string }) {
    return (
        <div className="flex min-h-[8rem] items-center justify-center gap-2 text-sm text-muted-foreground">
            <Loader2 className="h-4 w-4 animate-spin" /> {label}
        </div>
    );
}

export function Notice({
    children,
    tone = 'info',
}: {
    children: ReactNode;
    tone?: 'info' | 'error' | 'success';
}) {
    const tones: Record<string, string> = {
        info: 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200',
        error: 'border-red-200 bg-red-50 text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200',
        success: 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200',
    };
    return (
        <div className={cn('flex items-start gap-2 rounded-lg border p-3 text-sm', tones[tone])}>
            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
            <div>{children}</div>
        </div>
    );
}

export function Empty({
    icon,
    title,
    hint,
    action,
}: {
    icon?: ReactNode;
    title: string;
    hint?: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-border bg-card px-5 py-12 text-center">
            {icon && <div className="mb-3 text-muted-foreground">{icon}</div>}
            <p className="font-medium">{title}</p>
            {hint && <p className="mt-1 max-w-md text-sm text-muted-foreground">{hint}</p>}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}

export const inputClass =
    'w-full rounded-lg border border-border bg-background px-3 py-2.5 text-sm text-foreground shadow-sm outline-none transition placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20';

export const labelClass = 'mb-1.5 block text-xs font-medium text-muted-foreground';

export function Stat({ label, value, hint }: { label: string; value: ReactNode; hint?: string }) {
    return (
        <div className="rounded-xl border border-border bg-card p-4 shadow-sm">
            <p className="text-xs font-medium uppercase tracking-wide text-muted-foreground">{label}</p>
            <p className="mt-1.5 text-xl font-bold sm:text-2xl">{value}</p>
            {hint && <p className="mt-1 text-xs text-muted-foreground">{hint}</p>}
        </div>
    );
}
