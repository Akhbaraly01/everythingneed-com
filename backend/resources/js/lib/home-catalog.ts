export interface HomeQuickLinkOption {
    slug: string;
    title: string;
    icon?: string | null;
    gradient?: string | null;
    href: string;
    blurb?: string;
}

export const DEFAULT_HOME_QUICK_LINKS: HomeQuickLinkOption[] = [
    {
        slug: 'learn',
        title: 'Learn',
        icon: 'GraduationCap',
        gradient: 'from-emerald-500 to-teal-600',
        href: '/learn',
        blurb: 'Courses, skills and certifications',
    },
    {
        slug: 'healthcare',
        title: 'Healthcare',
        icon: 'HeartPulse',
        gradient: 'from-rose-500 to-pink-600',
        href: '/healthcare',
        blurb: 'Doctors, labs and appointments',
    },
    {
        slug: 'pharmacy',
        title: 'Pharmacy',
        icon: 'Pill',
        gradient: 'from-cyan-500 to-blue-600',
        href: '/pharmacy',
        blurb: 'Medicines delivered to your door',
    },
    {
        slug: 'needs',
        title: 'Request Your Need',
        icon: 'Sparkles',
        gradient: 'from-amber-500 to-orange-600',
        href: '/needs/request',
        blurb: 'Post it and get offers from providers',
    },
    {
        slug: 'hotels',
        title: 'Hotels',
        icon: 'Hotel',
        gradient: 'from-violet-500 to-purple-600',
        href: '/hotels',
        blurb: 'Stays for every trip',
    },
    {
        slug: 'jobs',
        title: 'Jobs',
        icon: 'BriefcaseBusiness',
        gradient: 'from-blue-500 to-indigo-600',
        href: '/jobs',
        blurb: 'Work and hiring',
    },
    {
        slug: 'services',
        title: 'Services',
        icon: 'Wrench',
        gradient: 'from-slate-500 to-slate-700',
        href: '/services',
        blurb: 'Trusted local professionals',
    },
];

export function resolveHomeQuickLinks(
    links?: HomeQuickLinkOption[] | null,
): HomeQuickLinkOption[] {
    return links && links.length > 0 ? links : DEFAULT_HOME_QUICK_LINKS;
}
