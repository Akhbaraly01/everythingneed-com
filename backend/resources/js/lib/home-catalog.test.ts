import { describe, expect, it } from 'vitest';
import { DEFAULT_HOME_QUICK_LINKS, resolveHomeQuickLinks } from '@/lib/home-catalog';

describe('home catalog', () => {
    it('uses the same service tiles for the empty-configuration fallback', () => {
        expect(DEFAULT_HOME_QUICK_LINKS.map((link) => link.title)).toEqual([
            'Learn',
            'Healthcare',
            'Pharmacy',
            'Request Your Need',
            'Hotels',
            'Jobs',
            'Services',
        ]);
        expect(DEFAULT_HOME_QUICK_LINKS.find((link) => link.slug === 'hotels')?.gradient).toBe(
            'from-violet-500 to-purple-600',
        );
    });

    it('keeps admin-configured links and only falls back when there are none', () => {
        const configured = [{ slug: 'custom', title: 'Custom', href: '/custom' }];

        expect(resolveHomeQuickLinks(configured)).toBe(configured);
        expect(resolveHomeQuickLinks([])).toBe(DEFAULT_HOME_QUICK_LINKS);
    });
});
