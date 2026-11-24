import { useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { Button } from '@/components/shared/Button';
import { Mail, Phone, Shield, ArrowLeft, RefreshCw } from 'lucide-react';

type Channel = 'email' | 'phone';

export default function OtpVerify() {
    const [channel, setChannel] = useState<Channel>('email');
    const [contact, setContact] = useState('');
    const [otp, setOtp] = useState<string[]>(['', '', '', '', '', '']);
    const [otpSent, setOtpSent] = useState(false);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const [sentTo, setSentTo] = useState('');

    const page = usePage() as { props?: Record<string, unknown> };
    const urlParams = new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '');
    const pendingToken = (urlParams.get('token') || page?.props?.pending_token || '') as string;
    const purpose = (urlParams.get('purpose') || page?.props?.purpose || 'login') as string;

    const isEmail = channel === 'email';

    const requestOtp = async () => {
        const trimmed = contact.trim();
        if (isEmail ? !trimmed.includes('@') : trimmed.length < 7) {
            setError(isEmail ? 'Enter a valid email.' : 'Enter a valid phone number.');
            return;
        }
        setLoading(true);
        setError('');
        try {
            const res = await api.post<{ ok: boolean; code?: string }>('/api/auth/otp/request', {
                contact: trimmed,
                purpose,
            });
            if (res.ok) {
                setSentTo(trimmed);
                setOtpSent(true);
            }
        } catch (e) {
            setError(errorMessage(e, 'Could not send OTP. Try again.'));
        } finally {
            setLoading(false);
        }
    };

    const verifyOtp = async () => {
        const code = otp.join('');
        if (code.length !== 6) {
            setError('Enter all 6 digits.');
            return;
        }
        setLoading(true);
        setError('');
        try {
            const res = await api.post<{ ok: boolean; redirect?: string }>('/api/auth/otp/verify', {
                contact: sentTo || contact,
                code,
                purpose,
                pending_token: pendingToken,
            });
            if (res.ok && res.redirect) {
                window.location.href = res.redirect;
            }
        } catch (e) {
            setError(errorMessage(e, 'Invalid or expired code.'));
        } finally {
            setLoading(false);
        }
    };

    const setDigit = (index: number, value: string) => {
        const digit = value.replace(/\D/g, '').slice(-1);
        setOtp((prev) => {
            const next = [...prev];
            next[index] = digit;
            return next;
        });
        if (digit && index < 5) {
            document.getElementById(`otp-${index + 1}`)?.focus();
        }
    };

    const resendOtp = async () => {
        if (!sentTo) return;
        setLoading(true);
        setError('');
        try {
            await api.post('/api/auth/otp/resend', { contact: sentTo, purpose });
        } catch (e) {
            setError(errorMessage(e, 'Could not resend code.'));
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="min-h-screen flex items-center justify-center bg-gradient-to-br from-[#0f172a] via-[#1e293b] to-[#334155] px-4 py-8">
            <Head title="Verify Your Login" />
            <Link
                href="/login"
                className="absolute top-6 left-6 inline-flex items-center gap-2 text-white/80 hover:text-white transition-colors"
            >
                <ArrowLeft className="h-4 w-4" /> Back to sign in
            </Link>

            <div className="relative w-full max-w-md">
                {/* Glass card */}
                <div className="relative rounded-3xl p-8 bg-white/10 backdrop-blur-xl border border-white/20 shadow-2xl overflow-hidden">
                    <div className="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-primary via-secondary to-accent" />
                    <div className="text-center mb-8">
                        <div className="inline-flex items-center justify-center h-14 w-14 rounded-full bg-primary/20 text-primary mb-4">
                            <Shield className="h-7 w-7" />
                        </div>
                        <h1 className="text-2xl font-bold text-white tracking-tight">Verify your identity</h1>
                        <p className="mt-2 text-white/70 text-sm">
                            A 6-digit code was sent to <span className="font-medium text-white">{sentTo || contact}</span>.
                        </p>
                    </div>

                    {!otpSent ? (
                        <div className="space-y-5">
                            <div className="grid w-full grid-cols-2 rounded-xl bg-white/5 p-1 border border-white/10">
                                {(['email', 'phone'] as Channel[]).map((c) => (
                                    <Button
                                        key={c}
                                        type="button"
                                        onClick={() => {
                                            setChannel(c);
                                            setError('');
                                        }}
                                        variant={channel === c ? 'primary' : 'ghost'}
                                        size="sm"
                                        className="rounded-lg px-4 py-2 text-sm"
                                    >
                                        {c === 'email' ? <Mail className="h-4 w-4 mr-2" /> : <Phone className="h-4 w-4 mr-2" />}
                                        {c === 'email' ? 'Email' : 'Phone'}
                                    </Button>
                                ))}
                            </div>
                            <div className="space-y-2">
                                <label className="text-white/80 text-sm font-medium block">
                                    {isEmail ? 'Email address' : 'Phone number'}
                                </label>
                                <div className="relative">
                                    {isEmail ? (
                                        <Mail className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-white/40" />
                                    ) : (
                                        <Phone className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-white/40" />
                                    )}
                                    <input
                                        id="otp-contact"
                                        type={isEmail ? 'email' : 'tel'}
                                        placeholder={isEmail ? 'you@example.com' : '+1 555 123 4567'}
                                        value={contact}
                                        onChange={(e) => setContact(e.target.value)}
                                        className="h-12 w-full rounded-lg border border-white/20 bg-white/5 pl-10 pr-4 text-white focus:outline-none focus:ring-1 focus:ring-primary placeholder-white/30"
                                    />
                                </div>
                                {error && <p className="text-red-400 text-xs">{error}</p>}
                            </div>
                            <Button
                                type="button"
                                loading={loading}
                                onClick={() => void requestOtp()}
                                fullWidth
                                className="bg-gradient-to-r from-primary to-secondary hover:from-secondary hover:to-accent shadow-lg"
                            >
                                {loading ? 'Sending...' : 'Send verification code'}
                            </Button>
                            <p className="text-white/60 text-xs text-center">
                                {isEmail ? 'Code arrives by email.' : 'Code arrives by SMS.'}
                            </p>
                        </div>
                    ) : (
                        <div className="space-y-5">
                            <p className="text-white/80 text-sm font-medium">
                                Enter the 6-digit code sent to{' '}
                                <span className="font-medium text-white">{sentTo}</span>
                            </p>
                            <div className="flex justify-center gap-2">
                                {otp.map((digit, index) => (
                                    <input
                                        key={index}
                                        id={`otp-${index}`}
                                        value={digit}
                                        onChange={(e) => setDigit(index, e.target.value)}
                                        maxLength={1}
                                        inputMode="numeric"
                                        autoComplete="one-time-code"
                                        className="h-14 w-14 rounded-xl border border-white/20 bg-white/5 text-2xl font-bold text-white text-center focus:outline-none focus:ring-2 focus:ring-primary transition-all"
                                    />
                                ))}
                            </div>
                            {error && <p className="text-red-400 text-xs text-center">{error}</p>}
                            <div className="space-y-3">
                                <Button
                                    type="button"
                                    loading={loading}
                                    onClick={() => void verifyOtp()}
                                    fullWidth
                                    className="bg-gradient-to-r from-primary to-secondary hover:from-secondary hover:to-accent shadow-lg text-white font-semibold"
                                    disabled={otp.join('').length !== 6}
                                >
                                    {loading ? 'Verifying...' : 'Verify code'}
                                </Button>
                                <Button
                                    type="button"
                                    onClick={() => void resendOtp()}
                                    variant="ghost"
                                    size="sm"
                                    fullWidth
                                    className="text-white/80 text-xs"
                                    disabled={loading}
                                >
                                    {loading ? '' : 'Resend code'}
                                </Button>
                            </div>
                            <p className="text-white/50 text-xs text-center">
                                {purpose === 'register'
                                    ? "Don't have an account? It's being created — just verify to finish."
                                    : 'Already verified? Sign in below.'}
                            </p>
                        </div>
                    )}
                </div>

                {/* Decorative glow blobs */}
                <div className="absolute -top-24 -right-24 w-96 h-96 bg-primary/20 rounded-full blur-[120px] pointer-events-none" />
                <div className="absolute -bottom-24 -left-24 w-80 h-80 bg-secondary/20 rounded-full blur-[120px] pointer-events-none" />
            </div>
        </div>
    );
}
