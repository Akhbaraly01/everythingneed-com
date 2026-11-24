/**
 * EverythingNeed brand mark — code-based SVG.
 *
 * The mark is the "E" swirl that the official logo wraps around a globe.
 * Drawing it as vector geometry (instead of embedding the raster artwork)
 * means it stays crisp from a 16px favicon up to a full-bleed hero, scales
 * with `currentColor`-driven gradients, and can be recoloured per theme.
 *
 * Two variants ship:
 *  - `mark`   — the emblem alone (used in the header badge, favicon, avatars).
 *  - `lockup` — emblem + "EverythingNeed" wordmark + tagline.
 *
 * Theme behaviour: the swirl keeps its brand colours in both themes (it is a
 * saturated gradient on a transparent ground), while the wordmark text
 * switches between a deep navy (light mode) and a bright white (dark mode)
 * so it always clears WCAG AA contrast against the page background.
 */

import { cn } from '@/lib/utils';

interface BrandMarkProps {
    /** Rendered pixel size of the square emblem. */
    size?: number;
    /** Extra classes for the <svg> element. */
    className?: string;
    /**
     * `solid`  — full-colour swirl (default; the brand look).
     * `mono`   — single currentColor silhouette, for tiny sizes and print.
     */
    variant?: 'solid' | 'mono';
    /** Accessible name. Pass `null` for a purely decorative mark. */
    title?: string | null;
}

/**
 * The swirl geometry, expressed in a 64x64 viewBox.
 *
 * Three nested strokes form the "e": an outer orbit, the letterform itself,
 * and the inner counter. `pathLength` normalises the dash animation used by
 * the loading state, and every stroke uses `round` caps so the mark reads
 * cleanly at 16px.
 */
export function BrandMark({
    size = 32,
    className,
    variant = 'solid',
    title = 'EverythingNeed',
}: BrandMarkProps) {
    const decorative = title === null;

    return (
        <svg
            width={size}
            height={size}
            viewBox="0 0 64 64"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            role={decorative ? undefined : 'img'}
            aria-hidden={decorative ? true : undefined}
            aria-label={decorative ? undefined : title}
            className={cn('shrink-0', className)}
        >
            {!decorative && <title>{title}</title>}

            <defs>
                {/*
                 * The outer orbit sweeps red -> orange -> green -> blue and
                 * back, mirroring the ring of service icons in the artwork.
                 */}
                <linearGradient id="en-orbit" x1="6" y1="14" x2="58" y2="50" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stopColor="#ff3d3d" />
                    <stop offset="22%" stopColor="#ff8a00" />
                    <stop offset="44%" stopColor="#25c02f" />
                    <stop offset="66%" stopColor="#00b7f0" />
                    <stop offset="86%" stopColor="#1b3fd6" />
                    <stop offset="100%" stopColor="#ff3d3d" />
                </linearGradient>

                {/* The "e" bowl: orange over deep blue, matching the artwork. */}
                <linearGradient id="en-letter" x1="18" y1="16" x2="48" y2="48" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stopColor="#ffd200" />
                    <stop offset="38%" stopColor="#ff8a00" />
                    <stop offset="70%" stopColor="#ff3d00" />
                    <stop offset="100%" stopColor="#0a56c9" />
                </linearGradient>

                {/* Globe body: deep ocean blue with a lighter polar highlight. */}
                <linearGradient id="en-globe" x1="22" y1="10" x2="46" y2="44" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stopColor="#2ea3f5" />
                    <stop offset="55%" stopColor="#0b4fc4" />
                    <stop offset="100%" stopColor="#062a86" />
                </linearGradient>

                {/* Star accent (top-right) and orbiting sphere. */}
                <linearGradient id="en-star" x1="48" y1="6" x2="58" y2="16" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stopColor="#ffd200" />
                    <stop offset="100%" stopColor="#ff6a00" />
                </linearGradient>
                <radialGradient id="en-sphere" cx="0.35" cy="0.3" r="0.8">
                    <stop offset="0%" stopColor="#7fd4ff" />
                    <stop offset="55%" stopColor="#1189e8" />
                    <stop offset="100%" stopColor="#0a3f9e" />
                </radialGradient>
            </defs>

            {variant === 'mono' ? (
                <g fill="currentColor">
                    <path d="M32 6c11.6 0 21 9.4 21 21S43.6 48 32 48 11 38.6 11 27 20.4 6 32 6Zm0 6.2A14.8 14.8 0 1 0 32 41.8 14.8 14.8 0 0 0 32 12.2Z" />
                    <path d="M32 17.5c6.3 0 11.6 3.4 14.4 8.4h-4.3A13 13 0 0 0 32 20.6c-4 0-7.5 2.1-9.7 5.3h19.4v4.4H15.9a14.8 14.8 0 0 0 1.2 3.4h5.9a13 13 0 0 0 9 3.6c4 0 7.5-2.1 9.7-5.3h4.3A14.9 14.9 0 0 1 32 36.4a14.8 14.8 0 0 1-14.7-12.8h-4.4A19 19 0 0 1 32 17.5Z" />
                </g>
            ) : (
                <g>
                    {/* Globe with latitude/longitude grid. */}
                    <circle cx="32" cy="27" r="16.5" fill="url(#en-globe)" />
                    <g
                        stroke="#8fd8ff"
                        strokeWidth="0.9"
                        strokeLinecap="round"
                        opacity="0.55"
                        fill="none"
                    >
                        <ellipse cx="32" cy="27" rx="16.5" ry="6.6" />
                        <ellipse cx="32" cy="27" rx="16.5" ry="11.6" />
                        <ellipse cx="32" cy="27" rx="7" ry="16.5" />
                        <ellipse cx="32" cy="27" rx="12.6" ry="16.5" />
                        <path d="M15.5 27h33" />
                    </g>

                    {/* Landmass highlights. */}
                    <g fill="#3fbf4f" opacity="0.9">
                        <path d="M24 15.5c2.6-1.4 5.6-1.2 7.6.6 1.6 1.5 1.4 3.4-.4 4.3-2.1 1-4.7.2-6.2-1.3-1.2-1.2-1.9-2.7-1-3.6Z" />
                        <path d="M35 30c2.4-1.6 5.6-1.4 7.4.6 1.5 1.7.8 3.8-1.4 4.6-2.4.9-5.2-.3-6.4-2.1-1-1.5-.8-2.4.4-3.1Z" />
                    </g>

                    {/* Star accent. */}
                    <path
                        d="M53 5.5l1.9 5.1 5.1 1.9-5.1 1.9L53 19.5l-1.9-5.1L46 12.5l5.1-1.9L53 5.5Z"
                        fill="url(#en-star)"
                    />

                    {/* Orbiting sphere. */}
                    <circle cx="45.5" cy="17.5" r="5.2" fill="url(#en-sphere)" />

                    {/* The "e" swirl — a thick open bowl crossing the globe. */}
                    <path
                        d="M20.5 27.2c0-6.7 5.2-11.8 11.8-11.8 6.2 0 10.6 4 10.6 9.3 0 4.4-3 7.4-7.6 7.4H24.6c.9 4.4 4.4 7.6 9.3 7.6 3.2 0 6-1.3 8-3.6l4.2 3.4c-3 3.5-7.3 5.4-12.4 5.4-8 0-13.2-5.4-13.2-17.7Z"
                        fill="url(#en-letter)"
                    />
                    <path
                        d="M24.3 27.6h9.9c2.4 0 3.9-1.2 3.9-3.1 0-2-1.7-3.4-4.2-3.4-3 0-5.6 1.6-6.8 4.2-.6 1.4-2.3 1.4-2.8.2Z"
                        fill="#0b4fc4"
                        opacity="0.92"
                    />

                    {/* Outer orbit ring (the service-icon ribbon). */}
                    <path
                        d="M7.5 30.5c0-10.8 11-19.5 24.6-19.5 12.6 0 22.4 7.6 24.2 17.4"
                        stroke="url(#en-orbit)"
                        strokeWidth="5"
                        strokeLinecap="round"
                        fill="none"
                    />
                    <path
                        d="M56.3 33.5c0 10.8-11 19.5-24.6 19.5-12.6 0-22.4-7.6-24.2-17.4"
                        stroke="url(#en-orbit)"
                        strokeWidth="5"
                        strokeLinecap="round"
                        fill="none"
                        opacity="0.92"
                    />
                </g>
            )}
        </svg>
    );
}

interface BrandLockupProps {
    /** Height of the emblem in pixels; the wordmark scales with it. */
    size?: number;
    /** Hide the wordmark (emblem only). */
    markOnly?: boolean;
    /** Hide the tagline line. */
    hideTagline?: boolean;
    className?: string;
    /** Accessible label for the whole lockup. */
    title?: string;
    /** Use the CMS site name instead of the static "EverythingNeed". */
    siteName?: string;
}

/**
 * Emblem + wordmark. The wordmark uses `currentColor` so the surrounding
 * text colour (light/dark aware) drives it automatically.
 */
export function BrandLockup({
    size = 36,
    markOnly = false,
    hideTagline = false,
    className,
    title = 'EverythingNeed',
    siteName,
}: BrandLockupProps) {
    if (markOnly) {
        return <BrandMark size={size} className={className} title={title} />;
    }

    const label = siteName?.trim() || 'EverythingNeed';
    // "EverythingNeed" renders as one word with a capital N; when the CMS
    // supplies a different name we split on the capital boundary so the
    // two-tone treatment still reads correctly.
    const [head, tail] = label.includes('Need')
        ? [label.slice(0, label.indexOf('Need')), label.slice(label.indexOf('Need'))]
        : [label, ''];

    return (
        <span
            className={cn('inline-flex items-center gap-2', className)}
            role="img"
            aria-label={title}
        >
            <BrandMark size={size} title={null} />
            <span className="flex min-w-0 flex-col leading-none">
                <span className="truncate text-base font-extrabold tracking-tight text-foreground sm:text-lg">
                    {head}
                    {tail && (
                        <span className="bg-gradient-to-r from-orange-500 via-amber-500 to-red-500 bg-clip-text text-transparent">
                            {tail}
                        </span>
                    )}
                </span>
                {!hideTagline && (
                    <span className="mt-0.5 hidden text-[10px] font-medium tracking-wide text-muted-foreground sm:block">
                        Live &middot; Work &middot; Learn &middot; Grow &middot; Enjoy
                    </span>
                )}
            </span>
        </span>
    );
}

export default BrandMark;
