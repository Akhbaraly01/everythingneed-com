import { Link } from '@inertiajs/react';
import { type ReactNode } from 'react';
import { BrandLockup } from '@/components/brand/BrandLogo';

interface AuthLayoutProps {
    children: ReactNode;
    title?: string;
    description?: string;
}

export default function AuthLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <div className="flex min-h-screen flex-col bg-background">
            <div className="container mx-auto px-4 py-4">
                <Link href="/dashboard" className="inline-flex items-center gap-2">
                    {/* System logo: emblem + wordmark. The vector mark keeps
                        its brand colours on both themes, and the wordmark
                        follows the theme's foreground token. */}
                    <BrandLockup
                        size={36}
                        siteName={title}
                        title={title ?? 'everythingneed.com'}
                    />
                </Link>
                {description && (
                    <p className="mt-1 text-center text-sm text-muted-foreground">{description}</p>
                )}
            </div>
            <div className="flex flex-1 items-center justify-center px-4 py-8">
                <div className="w-full max-w-md rounded-xl border border-border bg-card p-6 shadow-lg">
                    {children}
                </div>
            </div>
        </div>
    );
}
