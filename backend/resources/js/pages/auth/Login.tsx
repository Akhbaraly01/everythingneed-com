import { useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import TurnstileWidget from '@/components/auth/TurnstileWidget';
import { Button } from '@/components/shared/Button';
import { useLanguage } from '@/lib/use-language';
import { Mail, Lock, User, Shield, ArrowLeft } from 'lucide-react';

export default function Login() {
    const { t } = useLanguage();
    const { uiTexts } = usePage().props as {
        uiTexts?: { ui?: Record<string, { label?: string; value?: string }> };
    };
    const loginTitle =
        uiTexts?.ui?.login_title?.value || t('auth.loginTitle', { defaultValue: 'everythingneed.com' });
    const loginSubtitle =
        uiTexts?.ui?.login_subtitle?.value || t('auth.loginSubtitle', { defaultValue: 'Your one-stop platform for all human needs' });

    const [activeTab, setActiveTab] = useState<'login' | 'signup'>('login');

    const loginForm = useForm({ email: '', password: '', remember: false, 'cf-turnstile-response': '' });
    const signupForm = useForm({ name: '', email: '', password: '', password_confirmation: '', 'cf-turnstile-response': '' });

    const handleLogin = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            await loginForm.post('/login');
            // Two-step OTP: /login now redirects to /auth/otp-verify on success.
        } catch {
            // Inertia surfaces validation errors automatically.
        }
    };

    const handleSignup = async (e: React.FormEvent) => {
        e.preventDefault();
        try {
            await signupForm.post('/register');
        } catch {
            // Inertia surfaces validation errors automatically.
        }
    };

    return (
        <div className="min-h-screen flex items-center justify-center bg-gradient-to-br from-[#0f172a] via-[#1e293b] to-[#334155] px-4 py-8">
            <Head title="Log in" />
            <Link
                href="/"
                className="absolute top-6 left-6 inline-flex items-center gap-2 text-white/80 hover:text-white transition-colors"
            >
                <ArrowLeft className="h-4 w-4" /> Back home
            </Link>

            <div className="relative w-full max-w-md">
                {/* Glass card */}
                <div className="relative rounded-3xl p-8 bg-white/10 backdrop-blur-xl border border-white/20 shadow-2xl overflow-hidden">
                    <div className="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-primary via-secondary to-accent" />
                    <div className="text-center mb-8">
                        <div className="inline-flex items-center justify-center h-14 w-14 rounded-full bg-primary/20 text-primary mb-4">
                            <Shield className="h-7 w-7" />
                        </div>
                        <h1 className="text-2xl font-bold text-white tracking-tight">{loginTitle}</h1>
                        <p className="mt-2 text-white/70 text-sm">{loginSubtitle}</p>
                    </div>

                    <div className="grid w-full grid-cols-2 rounded-xl bg-white/5 p-1 border border-white/10 mb-8">
                        {(['login', 'signup'] as const).map((tab) => (
                            <Button
                                key={tab}
                                type="button"
                                onClick={() => setActiveTab(tab)}
                                variant={activeTab === tab ? 'primary' : 'ghost'}
                                size="sm"
                                className="rounded-lg px-4 py-2 text-sm font-medium"
                            >
                                {tab === 'login' ? t('auth.tabSignIn', { defaultValue: 'Sign In' }) : t('auth.tabSignUp', { defaultValue: 'Sign Up' })}
                            </Button>
                        ))}
                    </div>

                    {activeTab === 'login' && (
                        <form onSubmit={handleLogin} className="space-y-5">
                            <div className="space-y-2">
                                <label className="text-white/80 text-sm font-medium block">{t('auth.email', { defaultValue: 'Email' })}</label>
                                <div className="relative">
                                    <Mail className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-white/40" />
                                    <input
                                        id="login-email"
                                        type="email"
                                        placeholder={t('auth.emailPh', { defaultValue: 'Enter your email' })}
                                        value={loginForm.data.email}
                                        onChange={(e) => loginForm.setData('email', e.target.value)}
                                        className="h-12 w-full rounded-lg border border-white/20 bg-white/5 pl-10 pr-4 text-white focus:outline-none focus:ring-1 focus:ring-primary placeholder-white/30"
                                    />
                                </div>
                                {loginForm.errors.email && <p className="text-red-400 text-xs">{loginForm.errors.email}</p>}
                            </div>
                            <div className="space-y-2">
                                <label className="text-white/80 text-sm font-medium block">{t('auth.password', { defaultValue: 'Password' })}</label>
                                <div className="relative">
                                    <Lock className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-white/40" />
                                    <input
                                        id="login-password"
                                        type="password"
                                        placeholder={t('auth.passwordPh', { defaultValue: 'Enter your password' })}
                                        value={loginForm.data.password}
                                        onChange={(e) => loginForm.setData('password', e.target.value)}
                                        className="h-12 w-full rounded-lg border border-white/20 bg-white/5 pl-10 pr-4 text-white focus:outline-none focus:ring-1 focus:ring-primary placeholder-white/30"
                                    />
                                </div>
                                {loginForm.errors.password && <p className="text-red-400 text-xs">{loginForm.errors.password}</p>}
                            </div>
                            <div className="flex items-center justify-between text-xs">
                                <label className="flex items-center gap-2 text-white/80">
                                    <input
                                        type="checkbox"
                                        checked={loginForm.data.remember}
                                        onChange={(e) => loginForm.setData('remember', e.target.checked)}
                                        className="rounded border-white/5 text-primary"
                                    />
                                    {t('auth.remember', { defaultValue: 'Remember me' })}
                                </label>
                                <Link href="/forgot-password" className="text-primary/90 hover:text-primary underline underline-offset-4">
                                    {t('auth.forgot', { defaultValue: 'Forgot password?' })}
                                </Link>
                            </div>
                            <TurnstileWidget onToken={(token) => loginForm.setData('cf-turnstile-response', token ?? '')} />
                            <Button type="submit" loading={loginForm.processing} fullWidth className="bg-gradient-to-r from-primary to-secondary hover:from-secondary hover:to-accent shadow-lg text-white font-semibold">
                                {t('auth.tabSignIn', { defaultValue: 'Sign In' })}
                            </Button>
                        </form>
                    )}

                    {activeTab === 'signup' && (
                        <form onSubmit={handleSignup} className="space-y-5">
                            <div className="space-y-2">
                                <label className="text-white/80 text-sm font-medium block">{t('auth.fullName', { defaultValue: 'Full Name' })}</label>
                                <div className="relative">
                                    <User className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-white/40" />
                                    <input
                                        id="signup-name"
                                        type="text"
                                        placeholder={t('auth.fullNamePh', { defaultValue: 'Enter your full name' })}
                                        value={signupForm.data.name}
                                        onChange={(e) => signupForm.setData('name', e.target.value)}
                                        className="h-12 w-full rounded-lg border border-white/20 bg-white/5 pl-10 pr-4 text-white focus:outline-none focus:ring-1 focus:ring-primary placeholder-white/30"
                                    />
                                </div>
                            </div>
                            <div className="space-y-2">
                                <label className="text-white/80 text-sm font-medium block">{t('auth.email', { defaultValue: 'Email' })}</label>
                                <div className="relative">
                                    <Mail className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-white/40" />
                                    <input
                                        id="signup-email"
                                        type="email"
                                        placeholder={t('auth.emailPh', { defaultValue: 'Enter your email' })}
                                        value={signupForm.data.email}
                                        onChange={(e) => signupForm.setData('email', e.target.value)}
                                        className="h-12 w-full rounded-lg border border-white/20 bg-white/5 pl-10 pr-4 text-white focus:outline-none focus:ring-1 focus:ring-primary placeholder-white/30"
                                    />
                                </div>
                                {signupForm.errors.email && <p className="text-red-400 text-xs">{signupForm.errors.email}</p>}
                            </div>
                            <div className="space-y-2">
                                <label className="text-white/80 text-sm font-medium block">{t('auth.password', { defaultValue: 'Password' })}</label>
                                <div className="relative">
                                    <Lock className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-white/40" />
                                    <input
                                        id="signup-password"
                                        type="password"
                                        placeholder={t('auth.passwordCreatePh', { defaultValue: 'Create a password' })}
                                        value={signupForm.data.password}
                                        onChange={(e) => signupForm.setData('password', e.target.value)}
                                        className="h-12 w-full rounded-lg border border-white/20 bg-white/5 pl-10 pr-4 text-white focus:outline-none focus:ring-1 focus:ring-primary placeholder-white/30"
                                    />
                                </div>
                                {signupForm.errors.password && <p className="text-red-400 text-xs">{signupForm.errors.password}</p>}
                            </div>
                            <div className="space-y-2">
                                <label className="text-white/80 text-sm font-medium block">{t('auth.passwordConfirm', { defaultValue: 'Confirm password' })}</label>
                                <div className="relative">
                                    <Lock className="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-white/40" />
                                    <input
                                        id="signup-password-confirm"
                                        type="password"
                                        placeholder={t('auth.passwordConfirmPh', { defaultValue: 'Confirm your password' })}
                                        value={signupForm.data.password_confirmation}
                                        onChange={(e) => signupForm.setData('password_confirmation', e.target.value)}
                                        className="h-12 w-full rounded-lg border border-white/20 bg-white/5 pl-10 pr-4 text-white focus:outline-none focus:ring-1 focus:ring-primary placeholder-white/30"
                                    />
                                </div>
                                {signupForm.errors.password_confirmation && <p className="text-red-400 text-xs">{signupForm.errors.password_confirmation}</p>}
                            </div>
                            <TurnstileWidget onToken={(token) => signupForm.setData('cf-turnstile-response', token ?? '')} />
                            <Button type="submit" loading={signupForm.processing} fullWidth className="bg-gradient-to-r from-primary to-secondary hover:from-secondary hover:to-accent shadow-lg text-white font-semibold">
                                {t('auth.tabSignUp', { defaultValue: 'Sign Up' })}
                            </Button>
                            <p className="text-white/60 text-xs text-center">
                                Already have an account?{' '}
                                <Link href="/login" className="text-primary hover:text-primary underline underline-offset-4" onClick={() => setActiveTab('login')}>
                                    Sign in
                                </Link>
                            </p>
                        </form>
                    )}
                </div>

                {/* Decorative glow blobs */}
                <div className="absolute -top-24 -right-24 w-96 h-96 bg-primary/20 rounded-full blur-[120px] pointer-events-none" />
                <div className="absolute -bottom-24 -left-24 w-80 h-80 bg-secondary/20 rounded-full blur-[120px] pointer-events-none" />
            </div>
        </div>
    );
}
