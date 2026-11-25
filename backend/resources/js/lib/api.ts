/**
 * Same-origin JSON client for Inertia pages.
 * Laravel Sanctum treats same-origin requests as stateful; the XSRF cookie
 * is echoed back in the X-XSRF-TOKEN header for CSRF verification.
 */
function readCookie(name: string): string {
    const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));
    return match ? decodeURIComponent(match[1]) : '';
}

export class ApiError extends Error {
    constructor(
        message: string,
        public status: number,
        public errors?: Record<string, string[]>,
    ) {
        super(message);
    }
}

/** A stalled request, distinct from a server error: safe to retry as-is. */
export class ApiTimeoutError extends ApiError {
    constructor(message = 'Request timed out. Please try again.') {
        super(message, 0);
    }
}

export interface ApiRequestOptions {
    /** External cancellation (e.g. component unmount). */
    signal?: AbortSignal;
    /** Abort a request that has not settled within this many milliseconds. */
    timeoutMs?: number;
}

/**
 * Extract a human-readable message from any thrown value.
 * All client errors surface as ApiError - never read axios-style
 * `error.response.data.message`, which would silently drop the reason.
 */
export function errorMessage(e: unknown, fallback = 'Something went wrong'): string {
    if (e instanceof ApiError && e.message) return e.message;
    if (e instanceof Error && e.message) return e.message;
    return fallback;
}

/**
 * Normalize list payloads: some endpoints return `{ data: T[] }`, paginated
 * ones return `{ data: { data: T[] } }`. Use after `api.get(...)`.
 */
export function rows<T>(payload: { data?: T[] | { data?: T[] } | null }): T[] {
    const d = payload?.data;
    if (Array.isArray(d)) return d;
    if (d && Array.isArray(d.data)) return d.data;
    return [];
}

async function request<T>(
    method: string,
    url: string,
    body?: unknown,
    options: ApiRequestOptions = {},
): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json' };
    const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;

    if (body !== undefined) {
        // FormData sets its own multipart boundary — never force JSON there.
        if (!isFormData) {
            headers['Content-Type'] = 'application/json';
        }
        headers['X-XSRF-TOKEN'] = readCookie('XSRF-TOKEN');
    }

    // One controller owns the fetch: an external signal (unmount) and the
    // deadline both abort it, but only the deadline produces a retryable
    // ApiTimeoutError. External cancellation stays a plain AbortError so
    // callers can ignore it instead of showing a false failure to the user.
    const controller = new AbortController();
    const external = options.signal;
    const relayAbort = () => controller.abort();

    if (external) {
        if (external.aborted) controller.abort();
        else external.addEventListener('abort', relayAbort, { once: true });
    }

    const timeoutMs = options.timeoutMs ?? 0;
    let timedOut = false;
    const timer = timeoutMs > 0
        ? setTimeout(() => {
            timedOut = true;
            controller.abort();
        }, timeoutMs)
        : null;

    try {
        const response = await fetch(url, {
            method,
            headers,
            credentials: 'same-origin',
            body: body === undefined ? undefined : isFormData ? (body as FormData) : JSON.stringify(body),
            signal: controller.signal,
        });

        const payload = await response.json().catch(() => null);

        if (!response.ok) {
            throw new ApiError(
                payload?.message ?? payload?.error ?? `Request failed (${response.status})`,
                response.status,
                payload?.errors,
            );
        }

        return payload as T;
    } catch (error) {
        if (timedOut) throw new ApiTimeoutError();
        throw error;
    } finally {
        if (timer !== null) clearTimeout(timer);
        external?.removeEventListener('abort', relayAbort);
    }
}

export const api = {
    get: <T>(
        url: string,
        opts?: { params?: Record<string, string | number | boolean> } & ApiRequestOptions,
    ) => {
        if (opts?.params) {
            const qs = new URLSearchParams(
                Object.entries(opts.params).map(([k, v]) => [k, String(v)]),
            ).toString();
            url += (url.includes('?') ? '&' : '?') + qs;
        }
        return request<T>('GET', url, undefined, opts);
    },
    post: <T>(url: string, body?: unknown) => request<T>('POST', url, body ?? {}),
    put: <T>(url: string, body?: unknown) => request<T>('PUT', url, body ?? {}),
    patch: <T>(url: string, body?: unknown) => request<T>('PATCH', url, body ?? {}),
    del: <T>(url: string, body?: unknown) => request<T>('DELETE', url, body),
    /**
     * Fetch a binary/text file (CSV export) and trigger a browser download.
     * The generic request() path parses JSON, so downloads need their own
     * fetch. Server errors still surface as ApiError with the JSON message.
     */
    download: async (url: string, filename: string): Promise<void> => {
        const response = await fetch(url, {
            headers: { Accept: 'text/csv' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            const payload = (await response.json().catch(() => null)) as
                | { message?: string }
                | null;
            throw new ApiError(
                payload?.message ?? `Download failed (${response.status})`,
                response.status,
            );
        }

        const blob = await response.blob();
        const href = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = href;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        URL.revokeObjectURL(href);
    },
};
