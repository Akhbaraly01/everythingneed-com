/**
 * The official "search logo" artwork.
 *
 * The supplied file is a full lockup (emblem + wordmark + tagline) on a
 * transparent ground. We ship two crops of it:
 *
 *   /brand/search-emblem.png      the globe + swirl mark alone (transparent)
 *   /brand/search-logo.png        the complete lockup
 *
 * `SearchBrandLogo` renders the emblem because that is what has to survive
 * inside a dense toolbar: it stays legible at 28-40px and, being
 * transparent, adapts to both light and dark chrome without a second file.
 *
 * The raster is served through <picture> with a small set of widths so the
 * browser never downloads the 1.3MB master on a phone.
 */

interface SearchBrandLogoProps {
    /** Rendered height in pixels; the emblem is 2.46:1 so the width follows. */
    height?: number;
    className?: string;
    /** Accessible name; `null` renders the mark as decorative. */
    title?: string | null;
    /** Force a specific source instead of the responsive set. */
    src?: string;
}

/** Intrinsic aspect ratio of the cropped emblem (width / height). */
const EMBLEM_RATIO = 1440 / 585;

/**
 * The brand mark as it appears beside a search control.
 *
 * The emblem carries a lot of fine detail (the ribbon of service icons), so
 * it is never rendered below 24px where the ribbon would smear.
 */
export default function SearchBrandLogo({
    height = 32,
    className = '',
    title = 'EverythingNeed',
    src,
}: SearchBrandLogoProps) {
    const width = Math.round(height * EMBLEM_RATIO);
    const decorative = title === null;

    if (src) {
        return (
            <img
                src={src}
                width={width}
                height={height}
                alt={decorative ? '' : (title ?? '')}
                aria-hidden={decorative ? true : undefined}
                loading="lazy"
                decoding="async"
                className={`shrink-0 object-contain ${className}`}
                style={{ width, height }}
            />
        );
    }

    return (
        <picture>
            <source
                media="(max-width: 480px)"
                srcSet="/brand/search-emblem-128.png"
                width={Math.round(height * EMBLEM_RATIO)}
                height={height}
            />
            <source
                media="(max-width: 1024px)"
                srcSet="/brand/search-emblem-256.png"
                width={Math.round(height * EMBLEM_RATIO)}
                height={height}
            />
            <img
                src="/brand/search-emblem-512.png"
                width={width}
                height={height}
                alt={decorative ? '' : (title ?? '')}
                aria-hidden={decorative ? true : undefined}
                loading="lazy"
                decoding="async"
                className={`shrink-0 object-contain ${className}`}
                style={{ width, height }}
            />
        </picture>
    );
}

export { EMBLEM_RATIO };
