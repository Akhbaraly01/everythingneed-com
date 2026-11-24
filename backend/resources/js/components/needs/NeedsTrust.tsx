import { useState } from 'react';
import { Link } from '@inertiajs/react';
import {
    MapPin,
    Search,
    MessageCircle,
    ShieldCheck,
    CreditCard,
    Headset,
    ChevronDown,
    CheckCircle2,
    Sparkles,
    Briefcase,
    Tag,
    Users,
} from 'lucide-react';

/**
 * TaskRabbit-style trust layer for the Needs flow (REA comparison):
 * numbered 3-step explainer, trust signals, and an FAQ accordion.
 */
const STEPS = [
    {
        n: 1,
        title: 'Choose your task and location',
        body: 'Tell us what you need and where — use real geolocation or search any country, state and city.',
        Icon: MapPin,
    },
    {
        n: 2,
        title: 'Browse trusted providers',
        body: 'Compare verified workers, professionals and sellers with reviews, ratings and transparent prices.',
        Icon: Search,
    },
    {
        n: 3,
        title: 'Chat, confirm and book',
        body: 'Message the provider directly, confirm the details, then pay securely when the job is booked.',
        Icon: MessageCircle,
    },
];

const TRUST = [
    { title: 'Verified providers', body: 'ID-checked workers and vetted businesses only.', Icon: ShieldCheck },
    { title: 'Secure payments', body: 'Funds are protected until the job is confirmed done.', Icon: CreditCard },
    { title: 'Human support', body: 'Real people help with disputes, refunds and rebooking.', Icon: Headset },
];

interface FaqItem {
    q: string;
    a: string;
    Icon?: typeof MapPin;
    href?: string;
    testId?: string;
}

const FAQS: FaqItem[] = [
    {
        q: 'How are providers vetted?',
        a: 'Every provider completes identity verification, and businesses are checked before they can respond to requests. Reviews and ratings come only from completed jobs.',
    },
    {
        q: 'How does pricing and payment work?',
        a: 'You see the full price before booking. Payments are held securely and released to the provider when you confirm the work is complete.',
    },
    {
        q: 'Can I cancel or reschedule?',
        a: 'Yes — open the booking and choose Cancel or Reschedule. Cancellations before the provider starts are free.',
    },
    {
        q: 'What if I am not happy with the work?',
        a: 'Open a dispute from the booking page. Our support team reviews the case and can refund, rebook or escalate the issue.',
    },
    {
        q: 'How much does it cost to post a request?',
        a: 'Posting a need is free. You only pay when you accept a provider and book the job.',
    },
    {
        q: 'What can I request?',
        a: 'Anything from cleaning, building and transport to tutoring, healthcare, legal help, hotels, flights and merchant supply.',
    },
    // Merged from the old top-of-page accordion (need-section-accordion).
    {
        q: 'How does a need request work?',
        a: 'Post your need, admins review it privately and contact verified providers. Track the journey from draft to completed.',
        Icon: Briefcase,
        href: '/needs/request',
        testId: 'need-accordion-search',
    },
    {
        q: 'Top services by category',
        a: 'Browse the fastest-growing categories of real services on EverythingNeed.',
        Icon: Tag,
        href: '/needs',
        testId: 'need-accordion-top',
    },
    {
        q: 'Top providers in your area',
        a: 'Verified, rated workers and professionals ready to serve you today.',
        Icon: Users,
        href: '/needs/providers',
        testId: 'need-accordion-providers',
    },
    {
        q: 'Needs Trust — what we guarantee',
        a: 'Verified providers, secure payments, real reviews and a money-back review path.',
        Icon: ShieldCheck,
        href: '/needs',
        testId: 'need-accordion-trust',
    },
];

export default function NeedsTrust() {
    const [open, setOpen] = useState<number | null>(0);

    return (
        <section data-testid="needs-trust" className="space-y-6">
            {/* 3-step explainer */}
            <div className="rounded-2xl border border-border bg-gradient-to-b from-card to-muted/40 p-5">
                <div className="mb-4 flex items-center gap-2">
                    <Sparkles className="h-4 w-4 text-primary" />
                    <h2 className="text-base font-semibold text-foreground">How it works</h2>
                </div>
                <ol className="grid gap-4 sm:grid-cols-3">
                    {STEPS.map(({ n, title, body, Icon }) => (
                        <li key={n} className="relative rounded-xl border border-border bg-background p-4">
                            <span className="absolute -top-2 left-4 inline-flex h-6 w-6 items-center justify-center rounded-full bg-indigo-600 text-xs font-bold text-white">
                                {n}
                            </span>
                            <Icon className="mt-2 h-5 w-5 text-indigo-600" />
                            <h3 className="mt-2 text-sm font-semibold text-foreground">{title}</h3>
                            <p className="mt-1 text-[12px] leading-relaxed text-muted-foreground">{body}</p>
                        </li>
                    ))}
                </ol>
            </div>

            {/* Trust signals */}
            <div className="grid gap-3 sm:grid-cols-3">
                {TRUST.map(({ title, body, Icon }) => (
                    <div key={title} className="flex items-start gap-3 rounded-xl border border-border bg-background p-4">
                        <span className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40">
                            <Icon className="h-4 w-4" />
                        </span>
                        <div>
                            <h3 className="text-sm font-semibold text-foreground">{title}</h3>
                            <p className="mt-0.5 text-[12px] text-muted-foreground">{body}</p>
                        </div>
                    </div>
                ))}
            </div>

            {/* FAQ + merged accordion — one section, fully expandable, before the footer. */}
            <div className="rounded-2xl border border-border bg-background p-5" data-testid="need-section-faq">
                <h2 className="mb-3 text-base font-semibold text-foreground">Frequently asked questions</h2>
                <div className="divide-y divide-border" data-testid="need-section-accordion">
                    {FAQS.map((f, i) => {
                        const Icon = f.Icon ?? CheckCircle2;
                        const isOpen = open === i;
                        return (
                            <div key={i}>
                                <button
                                    type="button"
                                    onClick={() => setOpen(isOpen ? null : i)}
                                    className="flex w-full items-center justify-between gap-3 py-3 text-left"
                                    aria-expanded={isOpen}
                                    data-testid={f.testId ?? `need-faq-${i}`}
                                >
                                    <span className="flex items-center gap-2 text-sm font-medium text-foreground">
                                        <Icon className="h-3.5 w-3.5 shrink-0 text-primary" />
                                        {f.q}
                                    </span>
                                    <ChevronDown className={`h-4 w-4 shrink-0 text-muted-foreground transition-transform ${isOpen ? 'rotate-180' : ''}`} />
                                </button>
                                {isOpen && (
                                    <div className="pb-3 pl-6 pr-2 text-[12px] leading-relaxed text-muted-foreground">
                                        {f.a}
                                        {f.href && (
                                            <Link href={f.href} className="ml-1 font-medium text-primary hover:underline">
                                                Learn more →
                                            </Link>
                                        )}
                                    </div>
                                )}
                            </div>
                        );
                    })}
                </div>
                <p className="mt-4 text-[12px] text-muted-foreground">
                    Still stuck?{' '}
                    <Link href="/needs/providers" className="font-medium text-primary hover:underline">
                        Browse providers
                    </Link>{' '}
                    or{' '}
                    <Link href="/account/support/create" className="font-medium text-primary hover:underline">
                        contact support
                    </Link>
                    .
                </p>
            </div>
        </section>
    );
}
