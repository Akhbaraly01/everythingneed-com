import { useEffect, useState } from 'react';
import { Link } from '@inertiajs/react';
import FlightShell from '@/components/flights/FlightShell';
import { Badge, Busy, Empty, Notice, Panel, PanelTitle, Stat } from '@/components/flights/Ui';
import { api, errorMessage } from '@/lib/api';
import { FS_API, money, shortDate, titleCase, type LoyaltyAccount } from '@/lib/flight-services';
import { cn } from '@/lib/utils';
import { Award, ArrowRight, Coins, Plane, TrendingUp, Gift, Sparkles } from 'lucide-react';

const TIERS = [
    { code: 'blue', label: 'Blue', threshold: 0, perks: 'Earn miles on every ticket' },
    { code: 'silver', label: 'Silver', threshold: 15000, perks: 'Priority waitlist + bonus miles' },
    { code: 'gold', label: 'Gold', threshold: 50000, perks: 'Free seat selection + extra baggage' },
    { code: 'platinum', label: 'Platinum', threshold: 125000, perks: 'Lounge access + priority boarding' },
];

export default function Loyalty() {
    const [account, setAccount] = useState<LoyaltyAccount | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        let active = true;
        api.get<{ data: LoyaltyAccount }>(`${FS_API}/loyalty`)
            .then((res) => {
                if (active) setAccount(res.data ?? null);
            })
            .catch((e: unknown) => {
                if (active) setError(errorMessage(e, 'Could not load your miles account'));
            })
            .finally(() => {
                if (active) setLoading(false);
            });
        return () => {
            active = false;
        };
    }, []);

    const tierIndex = TIERS.findIndex((t) => t.code === account?.tier);
    const currentThreshold = TIERS[Math.max(0, tierIndex)]?.threshold ?? 0;
    const next = account?.next_tier ?? null;
    const nextThreshold = next ? currentThreshold + next.miles_needed : currentThreshold;
    const progress = next
        ? Math.min(100, Math.round(((account?.lifetime_miles ?? 0) - currentThreshold) / Math.max(1, nextThreshold - currentThreshold) * 100))
        : 100;

    return (
        <FlightShell
            title="Miles & rewards"
            description="Earn miles on every ticket, redeem them at checkout, and unlock better fares, seats and baggage as you climb tiers."
            active="/flights/loyalty"
            heroAside={account && (
                <div className="rounded-xl bg-white/15 px-5 py-3 text-center backdrop-blur">
                    <h1 className="text-2xl font-bold text-gray-900 dark:text-white sr-only">Miles &amp; rewards</h1>
                    <p className="text-xs uppercase tracking-widest text-sky-100">Membership</p>
                    <p className="font-mono text-sm font-semibold">{account.membership_number}</p>
                </div>
            )}
        >
            {error && <div className="mb-4"><Notice tone="error">{error}</Notice></div>}
            {loading && <Busy label="Loading your miles account…" />}

            {!loading && account && (
                <>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <Stat label="Available miles" value={account.miles_balance.toLocaleString()} hint={`Worth ${money(account.miles_value)} at checkout`} />
                        <Stat label="Lifetime miles" value={account.lifetime_miles.toLocaleString()} hint="Determines your tier" />
                        <Stat label="Status credits" value={account.status_credits.toLocaleString()} hint="Earned on flown segments" />
                        <Stat label="Current tier" value={<Badge tone="info">{account.tier_label}</Badge>} hint={account.airline_code ? `Programme ${account.airline_code}` : 'EverythingNeed Miles'} />
                    </div>

                    {/* Tier progress */}
                    <Panel className="mt-6">
                        <PanelTitle
                            title="Tier progress"
                            hint={next ? `${next.miles_needed.toLocaleString()} more lifetime miles to reach ${next.label}.` : 'You have reached the highest tier.'}
                        />
                        <div className="h-3 w-full overflow-hidden rounded-full bg-muted">
                            <div className="h-full rounded-full bg-gradient-to-r from-sky-500 to-indigo-600 transition-all" style={{ width: `${progress}%` }} />
                        </div>
                        <div className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            {TIERS.map((tier, i) => (
                                <div
                                    key={tier.code}
                                    className={cn(
                                        'rounded-xl border p-4',
                                        i <= tierIndex ? 'border-primary/50 bg-primary/5' : 'border-border bg-card',
                                    )}
                                >
                                    <div className="flex items-center justify-between">
                                        <span className="flex items-center gap-1.5 text-sm font-semibold">
                                            <Award className="h-4 w-4 text-primary" /> {tier.label}
                                        </span>
                                        {i <= tierIndex && <Badge tone="good">Unlocked</Badge>}
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground">{tier.threshold.toLocaleString()} lifetime miles</p>
                                    <p className="mt-2 text-xs">{tier.perks}</p>
                                </div>
                            ))}
                        </div>
                    </Panel>

                    <div className="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                        <Panel>
                            <PanelTitle title="Miles ledger" hint="Every earn, redemption, adjustment and expiry is recorded here." />
                            {account.transactions.length === 0 ? (
                                <Empty
                                    icon={<Coins className="h-8 w-8" />}
                                    title="No miles activity yet"
                                    hint="Book a flight to start earning. Your first miles post as soon as the ticket is issued."
                                    action={
                                        <Link href="/flights" className="rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground">
                                            Find a flight
                                        </Link>
                                    }
                                />
                            ) : (
                                <div className="divide-y divide-border">
                                    {account.transactions.map((tx) => (
                                        <div key={tx.id} className="flex items-center justify-between gap-3 py-3">
                                            <div className="flex min-w-0 items-center gap-3">
                                                <span className={cn(
                                                    'flex h-8 w-8 shrink-0 items-center justify-center rounded-lg',
                                                    tx.type === 'earn' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700',
                                                )}>
                                                    {tx.type === 'earn' ? <TrendingUp className="h-4 w-4" /> : <Gift className="h-4 w-4" />}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="truncate text-sm font-medium">{tx.description ?? titleCase(tx.type)}</p>
                                                    <p className="text-xs text-muted-foreground">{shortDate(tx.created_at)} · {titleCase(tx.type)}</p>
                                                </div>
                                            </div>
                                            <span className={cn('shrink-0 text-sm font-semibold', tx.miles >= 0 ? 'text-emerald-600' : 'text-red-600')}>
                                                {tx.miles >= 0 ? '+' : ''}{tx.miles.toLocaleString()} mi
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </Panel>

                        <aside className="space-y-4">
                            <Panel>
                                <h3 className="flex items-center gap-2 text-sm font-semibold"><Sparkles className="h-4 w-4 text-primary" /> How miles work</h3>
                                <ul className="mt-3 space-y-2 text-xs text-muted-foreground">
                                    <li className="flex gap-2"><Plane className="mt-0.5 h-3.5 w-3.5 shrink-0" /> Earn miles on the total paid, multiplied by your fare family.</li>
                                    <li className="flex gap-2"><Coins className="mt-0.5 h-3.5 w-3.5 shrink-0" /> 100 miles = {money(1)}. Redeem up to 50% of a booking at checkout.</li>
                                    <li className="flex gap-2"><Gift className="mt-0.5 h-3.5 w-3.5 shrink-0" /> Miles used on a cancelled booking are returned automatically.</li>
                                </ul>
                            </Panel>
                            <Panel>
                                <h3 className="text-sm font-semibold">Redeem on your next trip</h3>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Enter your miles amount on the payment step of checkout, or use promo code ENMILES.
                                </p>
                                <Link href="/flights" className="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-primary">
                                    Search flights <ArrowRight className="h-4 w-4" />
                                </Link>
                            </Panel>
                        </aside>
                    </div>
                </>
            )}
        </FlightShell>
    );
}
