import { useCallback, useEffect, useState } from 'react';
import { api } from '../lib/api';

const STORAGE_KEY = 'recently_viewed_products';
const MAX_ITEMS = 10;

export interface RecentlyViewedItem {
    id: string;
    slug?: string;
    name: string;
    image: string;
    price: number;
    category?: string;
    viewedAt: number;
}

/**
 * G2: server-backed recently viewed with localStorage fallback.
 *
 * Authed users get a server trail from the Inertia props (passed in via
 * `serverItems`). Guests use localStorage only. When both exist, the
 * server trail takes priority once the user is logged in.
 *
 * The `addItem` call still writes to localStorage for instant UI feedback
 * and also fires a fire-and-forget POST to `/api/products/{id}/view` so
 * the server records the view for trending + recently-viewed aggregation.
 */
export function useRecentlyViewed(serverItems?: RecentlyViewedItem[]) {
    const [items, setItems] = useState<RecentlyViewedItem[]>(() => {
        if (serverItems && serverItems.length > 0) {
            return serverItems;
        }
        try {
            const stored = localStorage.getItem(STORAGE_KEY);
            return stored ? (JSON.parse(stored) as RecentlyViewedItem[]) : [];
        } catch {
            return [];
        }
    });

    useEffect(() => {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
        } catch {
            // storage unavailable — keep in-memory only
        }
    }, [items]);

    const addItem = useCallback((item: Omit<RecentlyViewedItem, 'viewedAt'>) => {
        setItems((prev) => {
            const filtered = prev.filter((i) => i.id !== item.id);
            return [{ ...item, viewedAt: Date.now() }, ...filtered].slice(0, MAX_ITEMS);
        });

        // G2+G3: fire-and-forget server view recording. 204 response, no body.
        api.post(`/api/products/${item.id}/view`).catch(() => {
            // Network errors are non-critical — localStorage still works.
        });
    }, []);

    const clear = useCallback(() => setItems([]), []);

    return { recentlyViewed: items, addItem, clear };
}
