import { useEffect, useRef, type ReactNode } from 'react';
import { X } from 'lucide-react';

/**
 * LinearOverlay — a right-side slide-in panel (Google Maps overlay pattern):
 * renders over the current view, full height, comes in from the end,
 * with an escape hatch to close it. Used for date-specific job panels.
 */
export default function LinearOverlay({
    open,
    onClose,
    title,
    children,
    actions,
}: {
    open: boolean;
    onClose: () => void;
    title: string;
    children: ReactNode;
    actions?: ReactNode;
}) {
    const panelRef = useRef<HTMLDivElement>(null);
    const bodyRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) return;
        const onPointerDown = (e: PointerEvent) => {
            const el = bodyRef.current;
            if (el && !el.contains(e.target as Node)) onClose();
        };
        const onKeyDown = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        document.addEventListener('pointerdown', onPointerDown);
        document.addEventListener('keydown', onKeyDown);
        return () => {
            document.removeEventListener('pointerdown', onPointerDown);
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [open, onClose]);

    if (!open) return null;

    return (
        <div className="fixed inset-0 z-[60] flex justify-end" data-testid="linear-overlay">
            <div
                ref={panelRef}
                className="pointer-events-auto flex h-full w-full max-w-xl flex-col overflow-y-auto border-l border-border bg-white shadow-2xl dark:bg-gray-900"
            >
                <div className="flex items-center justify-between gap-3 border-b border-border px-4 py-3">
                    <h3 className="font-semibold text-foreground">{title}</h3>
                    <button
                        type="button"
                        onClick={onClose}
                        className="rounded-lg p-1.5 text-muted-foreground hover:bg-muted"
                        aria-label="Close overlay"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>
                <div ref={bodyRef} className="min-h-0 flex-1 space-y-2 p-4">{children}</div>
                {actions && (
                    <div className="flex justify-end border-t border-border px-4 py-3">{actions}</div>
                )}
            </div>
            <div className="fixed inset-0 bg-black/40" aria-hidden="true" />
        </div>
    );
}
