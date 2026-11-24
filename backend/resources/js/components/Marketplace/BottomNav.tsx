import { Link, usePage } from '@inertiajs/react';
import {
    Home,
    FileText,
    GraduationCap,
    Heart,
    User,
    type LucideIcon,
} from 'lucide-react';
import { useLanguage } from '@/lib/use-language';

interface DockTab {
    id: string;
    labelKey: 'nav.home' | 'nav.needs' | 'nav.learn' | 'nav.healthcare' | 'nav.account';
    fallbackLabel: string;
    url: string;
    Icon: LucideIcon;
    /** Signature 3D orb gradient (active state). */
    orb: string;
    /** Matching glow shadow (active state). */
    glow: string;
    /** Inactive icon tint — explicit light + dark variants for the class-based theme. */
    tint: string;
}

// Mobile dock: 5 tabs, pinned to the bottom on every viewport < md.
// Every colour is theme-aware: the ThemeProvider puts `dark` / `light` on
// <html>, so `dark:` variants follow both the OS preference and an explicit
// user choice. The inactive tabs are frosted glass; the active tab is a
// lit 3D orb with a specular highlight, rim light and coloured glow.
const TABS: DockTab[] = [
    {
        id: 'home', labelKey: 'nav.home', fallbackLabel: 'Home', url: '/', Icon: Home,
        orb: 'from-sky-400 via-blue-500 to-indigo-600', glow: 'shadow-blue-500/50',
        tint: 'text-sky-600 dark:text-sky-300',
    },
    {
        id: 'needs', labelKey: 'nav.needs', fallbackLabel: 'Needs', url: '/needs', Icon: FileText,
        orb: 'from-violet-400 via-purple-500 to-fuchsia-600', glow: 'shadow-purple-500/50',
        tint: 'text-violet-600 dark:text-violet-300',
    },
    {
        id: 'learn', labelKey: 'nav.learn', fallbackLabel: 'Learn', url: '/learn', Icon: GraduationCap,
        orb: 'from-amber-400 via-orange-500 to-red-500', glow: 'shadow-orange-500/50',
        tint: 'text-amber-600 dark:text-amber-300',
    },
    {
        id: 'healthcare', labelKey: 'nav.healthcare', fallbackLabel: 'Health', url: '/healthcare', Icon: Heart,
        orb: 'from-rose-400 via-pink-500 to-rose-600', glow: 'shadow-rose-500/50',
        tint: 'text-rose-600 dark:text-rose-300',
    },
    {
        id: 'account', labelKey: 'nav.account', fallbackLabel: 'Account', url: '/account', Icon: User,
        orb: 'from-cyan-400 via-teal-500 to-emerald-600', glow: 'shadow-teal-500/50',
        tint: 'text-teal-600 dark:text-teal-300',
    },
];

export default function BottomNav() {
    const { url } = usePage();
    const { t } = useLanguage();
    const currentPath = url.split('?')[0];

    const isActive = (path: string): boolean => {
        if (path === '/') {
            return currentPath === '/' || currentPath === '/dashboard' || currentPath === '/home';
        }
        if (path === '/account') {
            return currentPath === '/account' || currentPath.startsWith('/account/') || currentPath === '/login';
        }
        return currentPath === path || currentPath.startsWith(`${path}/`);
    };

    return (
        <nav
            className="fixed inset-x-0 bottom-0 z-[60] isolate md:hidden"
            data-testid="site-nav-mobile"
            data-theme-aware="true"
            aria-label="Mobile navigation"
        >
            <div className="relative flex min-h-[78px] items-stretch justify-around rounded-t-[22px] border-t border-slate-200/80 bg-white/80 px-1 pb-[var(--safe-bottom)] shadow-[0_-10px_30px_-12px_rgba(15,23,42,0.25)] backdrop-blur-2xl backdrop-saturate-150 dark:border-white/10 dark:bg-slate-950/85 dark:shadow-[0_-10px_30px_-12px_rgba(0,0,0,0.75)]">
                {/* Hairline rim light across the top edge of the glass. */}
                <span
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-x-4 top-0 h-px bg-gradient-to-r from-transparent via-white/80 to-transparent dark:via-white/25"
                />
                {TABS.map((tab) => {
                    const active = isActive(tab.url);
                    return (
                        <Link
                            key={tab.id}
                            href={tab.url}
                            aria-current={active ? 'page' : undefined}
                            className={`tap-safe group relative flex min-w-0 flex-1 flex-col items-center justify-center gap-1 py-1.5 transition-all duration-300 ease-out active:scale-[0.94] motion-reduce:transition-none ${
                                active
                                    ? 'text-slate-900 dark:text-white'
                                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-100'
                            }`}
                        >
                            <span
                                aria-hidden="true"
                                className={`relative flex h-10 w-10 max-[399px]:h-9 max-[399px]:w-9 items-center justify-center overflow-hidden rounded-full border transform-gpu transition-[transform,box-shadow,background-color,border-color] duration-300 ease-out will-change-transform motion-reduce:transition-none ${
                                    active
                                        ? `scale-110 border-white/60 bg-gradient-to-br ${tab.orb} shadow-lg ${tab.glow} ring-1 ring-white/30 dark:border-white/30 dark:ring-white/10`
                                        : 'border-slate-300/70 bg-white/60 shadow-[inset_0_1px_0_rgba(255,255,255,0.95),0_2px_6px_rgba(15,23,42,0.08)] hover:-translate-y-0.5 hover:border-slate-400/80 dark:border-white/10 dark:bg-white/[0.07] dark:shadow-[inset_0_1px_0_rgba(255,255,255,0.08),0_3px_10px_rgba(0,0,0,0.4)] dark:hover:border-white/20'
                                }`}
                            >
                                {/* Specular highlight — the "lit glass" look. */}
                                <span
                                    aria-hidden="true"
                                    className={`pointer-events-none absolute inset-x-1 top-0 h-1/2 rounded-t-full bg-gradient-to-b to-transparent ${
                                        active ? 'from-white/70 dark:from-white/40' : 'from-white/80 dark:from-white/10'
                                    }`}
                                />
                                {/* Bottom rim reflection for the 3D sphere feel. */}
                                <span
                                    aria-hidden="true"
                                    className={`pointer-events-none absolute bottom-[2px] left-1/2 h-1 w-1/2 -translate-x-1/2 rounded-full blur-[2px] ${
                                        active ? 'bg-white/35' : 'bg-white/40 dark:bg-white/5'
                                    }`}
                                />
                                <tab.Icon
                                    className={`relative z-10 h-[19px] w-[19px] max-[399px]:h-[17px] max-[399px]:w-[17px] shrink-0 transition-transform duration-300 group-hover:scale-105 motion-reduce:transition-none ${
                                        active ? 'text-white drop-shadow-[0_1px_2px_rgba(0,0,0,0.28)]' : tab.tint
                                    }`}
                                    strokeWidth={active ? 2.25 : 1.85}
                                />
                            </span>
                            <span
                                className={`max-w-full truncate text-center text-[10px] font-medium leading-none tracking-tight max-[399px]:text-[9px] ${
                                    active ? 'font-bold text-slate-900 dark:text-white' : ''
                                }`}
                            >
                                {t(tab.labelKey) || tab.fallbackLabel}
                            </span>
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
