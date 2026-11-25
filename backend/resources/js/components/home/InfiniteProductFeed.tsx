import { useEffect, useMemo, useRef, useState, type ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import { api, ApiTimeoutError, errorMessage } from '@/lib/api';
import { useLanguage } from '@/lib/use-language';
import { pageSeed, rotate } from '@/lib/session-rotation';
import { toast } from 'sonner';
import ProductGrid from '@/components/home/ProductGrid';
import type { MarketplaceProduct } from '@/components/Marketplace/ProductCard';
import type { ContentTab } from '@/components/Marketplace/SearchTabs';

interface FeedPage {
    data: MarketplaceProduct[];
    meta: { current_page: number; last_page: number; per_page: number; total: number };
}

interface InfiniteProductFeedProps {
    /** First-paint products (page 1, already `perBatch`-sized server-side). */
    initial: MarketplaceProduct[];
    initialPage: number;
    lastPage: number;
    /** Active discovery tab (SearchTabs pills above the feed). */
    tab?: ContentTab;
    /** Section rails in admin order; rendered below the load-more button. */
    sections: ReactNode[];
    perBatch: number;
    loadMoreLabel?: string;
    /** Shown on the same button after a failed/expired request. */
    retryLabel?: string;
    emptyTitle?: string;
    emptyText?: string;
    browseProductsLabel?: string;
    browseCoursesLabel?: string;
    findDoctorsLabel?: string;
}

/**
 * The feed is cartable products ONLY (user directive): doctors, courses,
 * needs and services never mix into product batches — they live in their own
 * rails. `matchesTab` still guards the pills so a stray non-product can never
 * leak into the grid.
 */
function matchesTab(product: MarketplaceProduct, tab: ContentTab): boolean {
    if (tab === 'all') return true;
    return (product.type ?? 'product') === 'product';
}

/**
 * Home feed: the full page-1 product grid renders first; the
 * "See More Products & Services" button sits immediately below the grid and
 * before any rail. Loading appends the next `/api/home/feed` page — same
 * card shape, no adapter — while rails render below the button in admin
 * order. An empty pool renders the honest empty state instead of blank space.
 */
export default function InfiniteProductFeed({
    initial,
    initialPage,
    lastPage,
    tab = 'all',
    sections,
    perBatch,
    loadMoreLabel = 'See More Products & Services',
    retryLabel = 'Retry',
    emptyTitle = 'Nothing here yet',
    emptyText = 'Products, courses and doctors will appear once available.',
    browseProductsLabel = 'Browse products',
    browseCoursesLabel = 'Browse courses',
    findDoctorsLabel = 'Find doctors',
}: InfiniteProductFeedProps) {
    const [items, setItems] = useState<MarketplaceProduct[]>(initial);
    const [page, setPage] = useState(initialPage);
    const [last, setLast] = useState(lastPage);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const abortRef = useRef<AbortController | null>(null);
    const mountedRef = useRef(true);
    const { t } = useLanguage();

    // Cancel an in-flight continuation when the page unmounts. A timeout is
    // NOT an unmount: it is handled as a retryable error below.
    useEffect(() => {
        mountedRef.current = true;
        return () => {
            mountedRef.current = false;
            abortRef.current?.abort();
        };
    }, []);

    const batchSize = Math.max(1, perBatch);

    const visible = useMemo(
        () => items.filter((p) => matchesTab(p, tab)),
        [items, tab],
    );

    // One stable rotation of the loaded pool; the grid grows in place as
    // pages append and never reorders under the shopper.
    const seed = useMemo(() => pageSeed(), []);

    const rotated = useMemo(() => rotate(visible, seed, 1), [visible, seed]);

    // Product pages only extend the products/all pools; static tabs (learning,
    // healthcare) have no further pages to fetch.
    const hasMore = visible.length > 0 && (tab === 'all' || tab === 'products') && page < last;

    const loadMore = async () => {
        if (!hasMore || loading) return;
        const controller = new AbortController();
        abortRef.current = controller;
        setLoading(true);
        setError(null);
        try {
            const res = await api.get<FeedPage>('/api/home/feed', {
                params: { page: page + 1, per_page: batchSize },
                signal: controller.signal,
                timeoutMs: 30000,
            });
            const fresh = Array.isArray(res?.data) ? res.data : [];
            setItems((prev) => {
                const seen = new Set(prev.map((p) => String(p.id)));
                return [...prev, ...fresh.filter((p) => !seen.has(String(p.id)))];
            });
            setPage(res?.meta?.current_page ?? page + 1);
            setLast(res?.meta?.last_page ?? last);
        } catch (e) {
            if (!mountedRef.current) return; // unmount cancellation is not a user-facing failure
            const message = e instanceof ApiTimeoutError
                ? e.message
                : errorMessage(e, 'Could not load more products');
            setError(message);
            toast.error(message);
        } finally {
            if (abortRef.current === controller) abortRef.current = null;
            if (mountedRef.current) setLoading(false);
        }
    };

    if (visible.length === 0) {
        return (
            <div className="py-10 text-center text-sm text-muted-foreground" data-testid="home-feed-empty">
                <p className="font-medium">{emptyTitle}</p>
                <p className="mt-1">{emptyText}</p>
                <div className="mt-3 flex flex-wrap justify-center gap-2">
                    <Link href="/products" className="rounded-md bg-primary px-3 py-1.5 text-xs text-primary-foreground">{browseProductsLabel}</Link>
                    <Link href="/learn/courses" className="rounded-md border px-3 py-1.5 text-xs">{browseCoursesLabel}</Link>
                    <Link href="/healthcare/doctors" className="rounded-md border px-3 py-1.5 text-xs">{findDoctorsLabel}</Link>
                </div>
            </div>
        );
    }

    return (
        <div className="space-y-5">
            <ProductGrid keyPrefix="feed" products={rotated} testId="home-feed-grid" />
            {hasMore && (
                <div className="flex justify-center pt-2">
                    <button
                        type="button"
                        data-testid="home-load-more"
                        onClick={() => void loadMore()}
                        disabled={loading}
                        className="btn-3d px-6 py-2.5 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90 disabled:opacity-50"
                    >
                        {loading ? t('common.loading') : error ? retryLabel : loadMoreLabel}
                    </button>
                </div>
            )}
            {hasMore && error && (
                <p role="alert" data-testid="home-feed-error" className="text-center text-sm text-red-600">
                    {error}
                </p>
            )}
            {sections.map((section, i) => (
                <div key={`section-${i}`}>{section}</div>
            ))}
        </div>
    );
}
