import AppLayout from '@/layouts/AppLayout';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft, Download, Printer, ShieldCheck } from 'lucide-react';
import { useEffect, useState } from 'react';
import { api, errorMessage } from '@/lib/api';

interface Certificate {
    id: string;
    course_title: string;
    instructor_name?: string | null;
    certificate_number: string;
    issued_at: string;
}

interface DetailProps {
    certificate_id: string;
}

const serif = { fontFamily: "Georgia, 'Palatino Linotype', 'Book Antiqua', 'Times New Roman', serif" };

function Corner({ className, flipX = false, flipY = false }: { className: string; flipX?: boolean; flipY?: boolean }) {
    return (
        <svg
            viewBox="0 0 100 100"
            fill="none"
            aria-hidden="true"
            className={className}
            style={{ transform: `scale(${flipX ? -1 : 1}, ${flipY ? -1 : 1})` }}
        >
            <path d="M4 96V26C4 13.8 13.8 4 26 4h70" stroke="currentColor" strokeWidth="2.4" />
            <path d="M14 96V32c0-9.9 8.1-18 18-18h64" stroke="currentColor" strokeWidth="0.9" opacity="0.55" />
            <path
                d="M26 46c12 0 20 8 20 20 0 4-1 8-3 11-2-9-10-17-20-19 8-1 11-5 3-12z"
                fill="currentColor"
                opacity="0.9"
            />
            <circle cx="34" cy="34" r="3.1" fill="currentColor" />
        </svg>
    );
}

function Seal() {
    return (
        <svg viewBox="0 0 200 200" role="img" aria-label="Certified achievement seal" className="w-[88px] shrink-0 drop-shadow-md sm:w-[112px]">
            <defs>
                <linearGradient id="cert-gold" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stopColor="#d9c083" />
                    <stop offset="0.5" stopColor="#b58a2c" />
                    <stop offset="1" stopColor="#8f6a1c" />
                </linearGradient>
                <path id="cert-seal-arc-top" d="M 100,100 m -70,0 a 70,70 0 1,1 140,0" fill="none" />
                <path id="cert-seal-arc-bottom" d="M 100,100 m 70,0 a 70,70 0 1,1 -140,0" fill="none" />
            </defs>
            <circle cx="100" cy="100" r="94" fill="url(#cert-gold)" />
            <circle cx="100" cy="100" r="86" fill="#0d3b33" />
            <circle cx="100" cy="100" r="78" fill="none" stroke="url(#cert-gold)" strokeWidth="3" />
            <circle cx="100" cy="100" r="58" fill="none" stroke="#d9c083" strokeWidth="0.8" opacity="0.7" />
            <text fontFamily="'Trebuchet MS', Verdana, sans-serif" fontSize="12.5" letterSpacing="3.2" fill="#d9c083" fontWeight="700">
                <textPath href="#cert-seal-arc-top" startOffset="50%" textAnchor="middle">EVERYTHINGNEED</textPath>
            </text>
            <text fontFamily="'Trebuchet MS', Verdana, sans-serif" fontSize="9" letterSpacing="2.6" fill="#efe2c0">
                <textPath href="#cert-seal-arc-bottom" startOffset="50%" textAnchor="middle">CERTIFIED ACHIEVEMENT</textPath>
            </text>
            <path d="M100 63l8.2 16.6 18.3 2.7-13.2 12.9 3.1 18.2L100 105l-16.4 8.4 3.1-18.2-13.2-12.9 18.3-2.7z" fill="url(#cert-gold)" />
            <path d="M100 116l-7 20 7-4 7 4z" fill="#d9c083" />
        </svg>
    );
}

export default function CertificateDetail({ certificate_id }: DetailProps) {
    const { auth } = usePage().props as { auth?: { user?: { name?: string } } };
    const [certificate, setCertificate] = useState<Certificate | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        api.get<{ data: Certificate }>(`/api/learn/certificates/${certificate_id}`)
            .then((res) => setCertificate(res.data))
            .catch((e) => setError(errorMessage(e, 'Certificate not found')))
            .finally(() => setLoading(false));
    }, [certificate_id]);

    const issued = certificate?.issued_at
        ? new Date(certificate.issued_at).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })
        : '';

    return (
        <AppLayout title="Certificate">
            <Head title="Certificate" />
            <style>{`
                @media print {
                    @page { size: A4 landscape; margin: 0; }
                    body * { visibility: hidden; }
                    .certificate-print-wrap, .certificate-print-wrap * { visibility: visible; }
                    .certificate-print-wrap { position: absolute; left: 0; top: 0; width: 297mm; margin: 0; padding: 0; overflow: visible; }
                    .certificate-sheet { width: 297mm; height: 210mm; max-width: none; box-shadow: none; border-radius: 0; }
                    .no-print { display: none !important; }
                }
            `}</style>

            <div className="mx-auto max-w-6xl space-y-5">
                <div className="no-print flex flex-wrap items-center justify-between gap-3">
                    <Link href="/learn/certificates" className="inline-flex items-center gap-1.5 text-sm font-medium text-[#0d3b33] hover:text-[#1c5c4d]">
                        <ArrowLeft className="h-4 w-4" /> My certificates
                    </Link>

                    {certificate && (
                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href={`/certificates/verify/${certificate.certificate_number}`}
                                className="inline-flex items-center gap-2 rounded-lg border border-[#0d3b33]/25 bg-white px-4 py-2 text-sm font-medium text-[#0d3b33] hover:bg-[#0d3b33]/5"
                            >
                                <ShieldCheck className="h-4 w-4" /> Verify publicly
                            </Link>
                            <a
                                href={`/learn/certificates/${certificate.id}/download?inline=1`}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-2 rounded-lg border border-[#0d3b33]/25 bg-white px-4 py-2 text-sm font-medium text-[#0d3b33] hover:bg-[#0d3b33]/5"
                            >
                                <Printer className="h-4 w-4" /> Print / Save as PDF
                            </a>
                            <a
                                href={`/learn/certificates/${certificate.id}/download`}
                                className="inline-flex items-center gap-2 rounded-lg bg-[#0d3b33] px-4 py-2 text-sm font-semibold text-white hover:bg-[#1c5c4d]"
                            >
                                <Download className="h-4 w-4" /> Download
                            </a>
                        </div>
                    )}
                </div>

                {loading ? (
                    <div className="rounded-lg bg-white p-12 text-center shadow dark:bg-gray-800">
                        <p className="text-gray-500">Loading certificate...</p>
                    </div>
                ) : error || !certificate ? (
                    <div className="rounded-lg bg-white p-12 text-center shadow dark:bg-gray-800">
                        <h3 className="text-lg font-medium text-gray-900 dark:text-white">Certificate not found</h3>
                        <p className="mt-1 text-sm text-gray-500">{error ?? 'This certificate does not exist.'}</p>
                    </div>
                ) : (
                    <div className="certificate-print-wrap overflow-x-auto pb-2">
                        <div
                            className="certificate-sheet relative mx-auto w-full max-w-[1120px] overflow-hidden bg-[#fcf8ee] text-[#22302a] shadow-2xl ring-1 ring-black/10"
                            style={serif}
                        >
                            <div
                                className="pointer-events-none absolute inset-0"
                                style={{
                                    backgroundImage:
                                        'radial-gradient(circle at 50% 6%, rgba(217,192,131,0.22) 0, transparent 42%), repeating-linear-gradient(45deg, rgba(181,138,44,0.045) 0, rgba(181,138,44,0.045) 1px, transparent 1px, transparent 9px), repeating-linear-gradient(-45deg, rgba(13,59,51,0.035) 0, rgba(13,59,51,0.035) 1px, transparent 1px, transparent 9px)',
                                }}
                                aria-hidden="true"
                            />

                            <div className="relative m-3 border-[3px] border-[#0d3b33] p-[5px] sm:m-4">
                                <div className="border border-[#b58a2c] p-[5px]">
                                    <div className="relative flex flex-col items-center border border-[#b58a2c]/50 px-4 py-7 text-center sm:px-10 sm:py-8">
                                        <Corner className="absolute left-2 top-2 h-8 w-8 text-[#b58a2c] sm:h-11 sm:w-11" />
                                        <Corner className="absolute right-2 top-2 h-8 w-8 text-[#b58a2c] sm:h-11 sm:w-11" flipX />
                                        <Corner className="absolute bottom-2 left-2 h-8 w-8 text-[#b58a2c] sm:h-11 sm:w-11" flipY />
                                        <Corner className="absolute bottom-2 right-2 h-8 w-8 text-[#b58a2c] sm:h-11 sm:w-11" flipX flipY />

                                        <p className="m-0 text-[9px] uppercase tracking-[0.55em] text-[#0d3b33] sm:text-[11px]" style={{ fontFamily: "'Trebuchet MS', Verdana, sans-serif" }}>
                                            EverythingNeed Learning
                                        </p>
                                        <div className="mt-2 flex w-40 items-center gap-2 text-[#b58a2c] sm:w-56">
                                            <span className="h-px flex-1 bg-gradient-to-r from-transparent to-[#b58a2c]" />
                                            <span className="h-1.5 w-1.5 rotate-45 bg-[#b58a2c]" />
                                            <span className="h-px flex-1 bg-gradient-to-l from-transparent to-[#b58a2c]" />
                                        </div>

                                        <h1 className="mt-3 text-2xl leading-none text-[#082a24] sm:text-[42px]" style={{ letterSpacing: '0.045em' }}>
                                            Certificate
                                            <span className="mt-1 block text-[11px] uppercase italic tracking-[0.32em] text-[#b58a2c] sm:text-[15px]">of</span>
                                            Completion
                                        </h1>

                                        <p className="mt-4 text-[11px] italic tracking-[0.06em] text-[#6c6a5d] sm:text-[13px]">This is to certify that</p>

                                        <p className="mt-2 inline-block border-b border-[#b58a2c]/65 px-3 pb-1 text-2xl leading-tight text-[#082a24] sm:px-6 sm:text-[38px]">
                                            {auth?.user?.name ?? 'Learner'}
                                        </p>

                                        <p className="mt-2 text-[11px] italic tracking-[0.06em] text-[#6c6a5d] sm:text-[13px]">
                                            has successfully completed the course
                                        </p>

                                        <p className="mt-2 text-base font-bold text-[#0d3b33] sm:text-[23px]">{certificate.course_title}</p>

                                        {certificate.instructor_name && (
                                            <p className="mt-2 text-[10px] uppercase tracking-[0.14em] text-[#6c6a5d] sm:text-[11px]">
                                                Instructor &middot; <strong className="font-semibold tracking-[0.08em] text-[#0d3b33]">{certificate.instructor_name}</strong>
                                            </p>
                                        )}

                                        <p className="mt-3 max-w-2xl text-[10px] italic leading-relaxed text-[#7a7668] sm:text-[11px]">
                                            Completed all lessons and assessments in accordance with the course requirements of the EverythingNeed Learning programme.
                                        </p>

                                        <div className="mt-5 flex w-full items-end justify-between gap-3 sm:px-5">
                                            <div className="w-[27%] text-center">
                                                <span
                                                    className="block min-h-[24px] pb-1 text-base text-[#23443a] sm:min-h-[34px] sm:text-[22px]"
                                                    style={{ fontFamily: "'Segoe Script', 'Brush Script MT', 'Lucida Handwriting', cursive" }}
                                                >
                                                    {certificate.instructor_name || 'EverythingNeed Learning'}
                                                </span>
                                                <span className="block border-t border-[#22302a]/55" />
                                                <span className="mt-1.5 block text-[7px] uppercase tracking-[0.24em] text-[#6c6a5d] sm:text-[8px]" style={{ fontFamily: "'Trebuchet MS', Verdana, sans-serif" }}>
                                                    Course Instructor
                                                </span>
                                            </div>

                                            <Seal />

                                            <div className="w-[27%] text-center">
                                                <span
                                                    className="block min-h-[24px] pb-1 text-base text-[#23443a] sm:min-h-[34px] sm:text-[22px]"
                                                    style={{ fontFamily: "'Segoe Script', 'Brush Script MT', 'Lucida Handwriting', cursive" }}
                                                >
                                                    EverythingNeed
                                                </span>
                                                <span className="block border-t border-[#22302a]/55" />
                                                <span className="mt-1.5 block text-[7px] uppercase tracking-[0.24em] text-[#6c6a5d] sm:text-[8px]" style={{ fontFamily: "'Trebuchet MS', Verdana, sans-serif" }}>
                                                    Director of Learning
                                                </span>
                                            </div>
                                        </div>

                                        <div className="mt-4 flex w-full flex-col items-center justify-between gap-1 border-t border-[#b58a2c]/45 pt-2 text-[8px] uppercase tracking-[0.08em] text-[#6c6a5d] sm:flex-row sm:gap-4 sm:text-[9px]" style={{ fontFamily: "'Trebuchet MS', Verdana, sans-serif" }}>
                                            <span>Issued {issued}</span>
                                            <span className="font-bold tracking-[0.12em] text-[#0d3b33]">Certificate ID {certificate.certificate_number}</span>
                                            <span className="normal-case tracking-normal">
                                                Verify: /certificates/verify/{certificate.certificate_number}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}

