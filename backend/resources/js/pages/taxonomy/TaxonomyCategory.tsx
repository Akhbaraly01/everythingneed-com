import { Link } from '@inertiajs/react';

type TaxonomyCategoryProps = {
    group: string;
    category: string;
    breadcrumbs: { label: string; href?: string }[];
};

export default function TaxonomyCategory({ group, category, breadcrumbs }: TaxonomyCategoryProps) {
    const taxa = ['cleaning', 'maintenance', 'skills', 'repairs', 'installations', 'tutoring', 'events'];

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
                <h1 className="text-2xl font-semibold text-foreground capitalize">{category.replace(/-/g, ' ')}</h1>
                <p className="mt-1 text-sm text-muted-foreground capitalize">{group} · {category}</p>
            </header>

            <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                {taxa.map((t) => (
                    <Link
                        key={t}
                        href={`/taxa/${group}/${category}/${t}`}
                        className="rounded-lg border border-input bg-background px-4 py-3 text-sm font-medium text-foreground hover:bg-muted transition-colors capitalize"
                    >
                        {t.replace(/-/g, ' ')}
                    </Link>
                ))}
            </div>
        </div>
    );
}
