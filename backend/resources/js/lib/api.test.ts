import { afterEach, describe, expect, it, vi } from 'vitest';
import { api, ApiError, ApiTimeoutError } from '@/lib/api';

function jsonResponse(body: unknown, status = 200): Response {
    return {
        ok: status >= 200 && status < 300,
        status,
        json: async () => body,
    } as Response;
}

function stalledFetch(): ReturnType<typeof vi.fn> {
    return vi.fn((_url: string, init?: RequestInit) => new Promise<Response>((_resolve, reject) => {
        init?.signal?.addEventListener('abort', () => {
            reject(new DOMException('Aborted', 'AbortError'));
        });
    }));
}

afterEach(() => {
    vi.unstubAllGlobals();
    vi.useRealTimers();
});

describe('api.get', () => {
    it('serializes params and returns parsed JSON', async () => {
        const fetchMock = vi.fn().mockResolvedValue(jsonResponse({ data: [] }));
        vi.stubGlobal('fetch', fetchMock);

        await expect(api.get('/api/home/feed', { params: { page: 2, per_page: 48 } })).resolves.toEqual({ data: [] });
        expect(fetchMock).toHaveBeenCalledWith(
            '/api/home/feed?page=2&per_page=48',
            expect.objectContaining({ method: 'GET', credentials: 'same-origin' }),
        );
    });

    it('surfaces a retryable ApiTimeoutError when the deadline expires', async () => {
        vi.useFakeTimers();
        vi.stubGlobal('fetch', stalledFetch());

        const pending = api.get<{ data: unknown[] }>('/api/home/feed', { timeoutMs: 9000 });
        // Attach the handler before firing the timer so the rejection is
        // never observed as unhandled by Node.
        const rejection = expect(pending).rejects.toBeInstanceOf(ApiTimeoutError);
        await vi.advanceTimersByTimeAsync(9000);
        await rejection;

        await expect(pending).rejects.toMatchObject({ status: 0 });
    });

    it('propagates external cancellation without turning it into a timeout error', async () => {
        vi.stubGlobal('fetch', stalledFetch());
        const controller = new AbortController();

        const pending = api.get('/api/home/feed', { signal: controller.signal, timeoutMs: 9000 });
        const rejection = expect(pending).rejects.toMatchObject({ name: 'AbortError' });
        controller.abort();
        await rejection;

        await expect(pending).rejects.not.toBeInstanceOf(ApiError);
    });
});
