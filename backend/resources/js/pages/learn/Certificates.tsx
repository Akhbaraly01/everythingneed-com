import AppLayout from '@/layouts/AppLayout';
import { Head, Link } from '@inertiajs/react';
import { api, errorMessage } from '@/lib/api';
import { formatDateTime } from '@/lib/utils';
import { Award, Download, ShieldCheck } from 'lucide-react';
import { useEffect, useState } from 'react';
import EmptyState from '@/components/shared/EmptyState';
import LoadingState, { ErrorState } from '@/components/shared/LoadingState';

interface Certificate {
    id: string;
    certificate_number: string;
    issued_at: string;
    course_title?: string;
    course?: { id: string; title: string };
    user?: { name: string; email: string };
}

interface MyCertificatesProps {
    certificates?: Certificate[];
}

export default function MyCertificates({ certificates: initialCertificates }: MyCertificatesProps) {
    const [certificates, setCertificates] = useState<Certificate[]>(initialCertificates ?? []);
    const [loading, setLoading] = useState(!initialCertificates);
    const [error, setError] = useState<string | null>(null);
    const [attempt, setAttempt] = useState(0);

    useEffect(() => {
        if (initialCertificates) return;
        setLoading(true);
        setError(null);
        api.get<{ data: Certificate[] }>('/api/learn/my-certificates')
            .then((res) => setCertificates(res.data ?? []))
            .catch((e) => {
                setCertificates([]);
                setError(errorMessage(e, 'Failed to load your certificates'));
            })
            .finally(() => setLoading(false));
    }, [initialCertificates, attempt]);

    if (loading) {
        return (
            <AppLayout>
                <Head title="My Certificates" />
                <LoadingState />
            </AppLayout>
        );
    }

    return (
        <AppLayout>
            <Head title="My Certificates" />

            <div className="space-y-6">
                <h1 className="text-2xl font-bold text-gray-900 dark:text-white">My Certificates</h1>

                {error ? (
                    <ErrorState message={error} onRetry={() => setAttempt((n) => n + 1)} />
                ) : certificates.length === 0 ? (
                    <EmptyState
                        icon={<Award className="h-10 w-10" />}
                        title="No certificates yet"
                        hint="Complete courses and pass quizzes to earn certificates."
                    />
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2">
                        {certificates.map((cert) => (
                            <div key={cert.id} id={`certificate-${cert.id}`} className="relative overflow-hidden rounded-xl border border-[#b58a2c]/40 bg-gradient-to-br from-[#fcf8ee] via-white to-[#f3ecda] p-6 shadow-sm dark:from-gray-800 dark:via-gray-800 dark:to-gray-900">
                                <div className="absolute inset-x-4 top-2 border-t border-[#b58a2c]/30" />
                                <Award className="h-10 w-10 text-[#b58a2c]" />
                                <p className="mt-3 font-semibold text-gray-900 dark:text-white">{cert.course_title ?? cert.course?.title ?? 'Course'}</p>
                                <p className="mt-1 font-mono text-xs text-gray-500">{cert.certificate_number}</p>
                                <p className="text-sm text-gray-500">Issued: {formatDateTime(cert.issued_at)}</p>
                                <div className="mt-4 flex flex-wrap gap-2">
                                    <Link
                                        href={`/learn/certificates/${cert.id}`}
                                        className="inline-flex items-center gap-2 rounded-lg bg-[#0d3b33] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1c5c4d]"
                                    >
                                        <ShieldCheck className="h-4 w-4" /> View certificate
                                    </Link>
                                    <a
                                        href={`/learn/certificates/${cert.id}/download`}
                                        className="inline-flex items-center gap-2 rounded-lg border border-[#b58a2c]/50 px-4 py-2 text-sm font-medium text-[#0d3b33] hover:bg-[#b58a2c]/10 dark:text-amber-200"
                                    >
                                        <Download className="h-4 w-4" /> Download
                                    </a>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}

