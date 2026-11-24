import { Link } from '@inertiajs/react';

type TaxonomyGroupProps = {
    group: string;
    breadcrumbs: { label: string; href?: string }[];
};

export default function TaxonomyGroup({ group, breadcrumbs }: TaxonomyGroupProps) {
    const categories = [
        'services', 'products', 'learning', 'healthcare', 'account', 'travel', 'food',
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

            <header className="mb-6">
                <h1 className="text-2xl font-semibold text-foreground capitalize">{group.replace(/-/g, ' ')}</h1>
                <p className="mt-1 text-sm text-muted-foreground">Browse every {group} taxonomy and its providers.</p>
            </header>

            <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                {categories.map((c) => (
                    <Link
                        key={c}
                        href={`/taxa/${group}/${c}`}
                        className="rounded-lg border border-input bg-background px-4 py-3 text-sm font-medium text-foreground hover:bg-muted transition-colors text-center capitalize"
                    >
                        {c}
                    </Link>
                ))}
            </div>
        </div>
    );
}
