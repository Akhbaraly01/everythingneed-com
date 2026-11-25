import { beforeEach, describe, expect, it, vi } from 'vitest';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import InfiniteProductFeed from '@/components/home/InfiniteProductFeed';
import { ApiTimeoutError } from '@/lib/api';
import type { MarketplaceProduct } from '@/components/Marketplace/ProductCard';

const getMock = vi.hoisted(() => vi.fn());

vi.mock('@/lib/api', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@/lib/api')>();
    return { ...actual, api: { get: getMock } };
});
vi.mock('sonner', () => ({ toast: { error: vi.fn() } }));
vi.mock('@/lib/use-language', () => ({ useLanguage: () => ({ t: (key: string) => key }) }));
vi.mock('@/lib/session-rotation', () => ({
    pageSeed: () => 1,
    rotate: <T,>(items: T[]): T[] => items,
}));
vi.mock('@/components/home/ProductGrid', () => ({
    default: ({ products, testId }: { products: MarketplaceProduct[]; testId?: string }) => (
        <div data-testid={testId}>
            {products.map((product) => <span key={product.id}>{product.id}</span>)}
        </div>
    ),
}));

function product(id: string): MarketplaceProduct {
    return { id, name: `Product ${id}`, price: 10, type: 'product', link: `/products/${id}` };
}

function renderFeed() {
    return render(
        <InfiniteProductFeed
            initial={[product('a')]}
            initialPage={1}
            lastPage={3}
            sections={[]}
            perBatch={1}
        />,
    );
}

describe('InfiniteProductFeed', () => {
    beforeEach(() => {
        getMock.mockReset();
    });

    it('shows a retryable error after a timeout and keeps the button usable', async () => {
        getMock.mockRejectedValueOnce(new ApiTimeoutError());
        renderFeed();

        const button = screen.getByTestId('home-load-more');
        await userEvent.click(button);

        expect(await screen.findByTestId('home-feed-error')).toHaveTextContent('Request timed out');
        await waitFor(() => expect(button).toBeEnabled());
        expect(button).toHaveTextContent('Retry');

        getMock.mockResolvedValueOnce({
            data: [product('b')],
            meta: { current_page: 2, last_page: 3, per_page: 1, total: 3 },
        });
        await userEvent.click(button);

        await waitFor(() => expect(screen.getByTestId('home-feed-grid')).toHaveTextContent('b'));
        expect(screen.queryByTestId('home-feed-error')).not.toBeInTheDocument();
        expect(getMock).toHaveBeenLastCalledWith(
            '/api/home/feed',
            expect.objectContaining({
                params: { page: 2, per_page: 1 },
                timeoutMs: 30000,
                signal: expect.any(AbortSignal),
            }),
        );
    });

    it('aborts an in-flight continuation on unmount', async () => {
        getMock.mockImplementation(() => new Promise(() => undefined));
        const { unmount } = renderFeed();

        await userEvent.click(screen.getByTestId('home-load-more'));
        const signal = getMock.mock.calls[0]?.[1]?.signal as AbortSignal;
        expect(signal.aborted).toBe(false);

        unmount();
        expect(signal.aborted).toBe(true);
    });
});
