import { Link } from '@inertiajs/react';

type Breadcrumb = { label: string; href?: string };

type TaxonomyLeafProps = {
    group: string;
    category: string;
    name: string;
    slug: string;
    breadcrumbs: Breadcrumb[];
};

/**
 * Per-type leaf page for one taxonomy (master prompt: each of ~180 taxa
 * has its own nav route + leaf UI + per-type request form navigation).
 *
 * The primary CTA is derived from the taxonomy slug so Needs, Healthcare,
 * Learn, Home and Account taxa each open the right kind of request form:
 * - needs/*       -> /needs/request?type=<name>
 * - healthcare/*  -> /healthcare/doctors/directory
 * - learn/*       -> /learn/certificate/new
 * - home          -> /
 * - account/*     -> /account
 */
export default function TaxonomyLeaf({ group, category, name, slug, breadcrumbs }: TaxonomyLeafProps) {
    const slugLower = slug.toLowerCase();
    const isNeeds = slugLower.startsWith('needs/');
    const isHealthcare = slugLower.startsWith('healthcare/');
    const isLearn = slugLower.startsWith('learn/');
    const isHome = slugLower === 'home';
    const isAccount = slugLower.startsWith('account/');

    const cta = isNeeds
        ? { label: 'Request This Service', href: `/needs/request?type=${encodeURIComponent(name)}` }
        : isHealthcare
              ? { label: 'Book a Consultation', href: '/healthcare/doctors' }
          : isLearn
              ? { label: 'Enroll in a Course', href: '/learn/courses' }
            : isHome
              ? { label: 'Visit Home', href: '/' }
              : isAccount
                ? { label: 'Manage Your Account', href: '/account' }
                : { label: `Use ${name}`, href: '/' };

    const panels = [
        { label: 'Related Needs', href: '/needs', show: isNeeds || slugLower.includes('need') },
        { label: 'Healthcare', href: '/healthcare', show: isHealthcare },
        { label: 'Learn', href: '/learn', show: isLearn },
        { label: 'Home', href: '/', show: isHome },
        { label: 'Account', href: '/account', show: isAccount },
    ];

    return (
        <div className="max-w-4xl mx-auto px-4 sm:px-6 py-8">
            <nav className="flex items-center gap-2 text-sm text-muted-foreground mb-6">
                {breadcrumbs.map((b, i) => (
                    <span key={i} className="flex items-center gap-2">
                        {b.href ? <Link href={b.href}>{b.label}</Link> : <span className="font-medium text-foreground">{b.label}</span>}
                        {i < breadcrumbs.length - 1 && <span>/</span>}
                    </span>
                ))}
            </nav>

            <header className="mb-8">
                <h1 className="text-2xl font-semibold text-foreground capitalize">{name.replace(/-/g, ' ')}</h1>
                <p className="mt-1 text-sm text-muted-foreground capitalize">{category} / {group}</p>
            </header>

            <div className="flex flex-wrap gap-3">
                <Link
                    href={cta.href}
                    className="inline-flex items-center rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-500 transition-colors"
                >
                    {cta.label}
                </Link>
                {panels.filter((p) => p.show).map((p) => (
                    <Link
                        key={p.label}
                        href={p.href}
                        className="inline-flex items-center rounded-lg border border-input bg-background px-4 py-2.5 text-sm font-medium text-foreground hover:bg-muted transition-colors"
                    >
                        {p.label}
                    </Link>
                ))}
            </div>

            <div className="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-4">
                {(['What it includes', 'Typical providers', 'Related taxonomy'] as const).map((label) => (
                    <div key={label} className="rounded-xl border border-input bg-background/80 p-5">
                        <h3 className="text-sm font-semibold text-foreground mb-2">{label}</h3>
                        {label === 'What it includes' && (
                            <p className="text-sm text-muted-foreground">
                                Discover the full scope of this service or item. Use the request form to get quotes from
                                verified providers near your selected location.
                            </p>
                        )}
                        {label === 'Typical providers' && (
                            <p className="text-sm text-muted-foreground">
                                Providers in this taxonomy category can be verified, rated and reviewed in your area.
                            </p>
                        )}
                        {label === 'Related taxonomy' && (
                            <p className="text-sm text-muted-foreground">
                                <Link href={`/taxa/${group}`} className="underline font-medium">
                                    Explore the {group} group
                                </Link>
                            </p>
                        )}
                    </div>
                ))}
            </div>
        </div>
    );
}
