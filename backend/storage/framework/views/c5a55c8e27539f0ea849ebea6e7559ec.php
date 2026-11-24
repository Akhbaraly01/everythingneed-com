<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Certificate of Completion &middot; <?php echo e($certificate->course_title); ?></title>
<style>
    @page { size: A4 landscape; margin: 0; }

    :root {
        --forest: #0d3b33;
        --forest-deep: #082a24;
        --forest-light: #1c5c4d;
        --gold: #b58a2c;
        --gold-soft: #d9c083;
        --gold-pale: #efe2c0;
        --cream: #fcf8ee;
        --ink: #22302a;
        --muted: #6c6a5d;
    }

    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    html, body { margin: 0; padding: 0; }

    body {
        background: #ded9cb;
        font-family: Georgia, 'Palatino Linotype', 'Book Antiqua', 'Times New Roman', serif;
        color: var(--ink);
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
    }

    .sheet {
        position: relative;
        width: 297mm;
        height: 210mm;
        background:
            radial-gradient(circle at 50% 8%, rgba(217, 192, 131, 0.20) 0, transparent 42%),
            radial-gradient(circle at 50% 108%, rgba(13, 59, 51, 0.10) 0, transparent 40%),
            var(--cream);
        overflow: hidden;
    }

    /* Fine engraved background texture (prints at exact color). */
    .guilloche {
        position: absolute;
        inset: 0;
        background-image:
            repeating-linear-gradient(45deg, rgba(181, 138, 44, 0.045) 0, rgba(181, 138, 44, 0.045) 1px, transparent 1px, transparent 9px),
            repeating-linear-gradient(-45deg, rgba(13, 59, 51, 0.035) 0, rgba(13, 59, 51, 0.035) 1px, transparent 1px, transparent 9px);
        pointer-events: none;
    }

    .frame {
        position: absolute;
        inset: 7mm;
        border: 1.4mm solid var(--forest);
        padding: 1.6mm;
        background: transparent;
    }

    .frame-inner {
        position: relative;
        height: 100%;
        border: 0.35mm solid var(--gold);
        padding: 2mm;
    }

    .frame-hairline {
        position: relative;
        height: 100%;
        border: 0.15mm solid rgba(181, 138, 44, 0.55);
        padding: 7mm 12mm 6mm;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }

    .corner {
        position: absolute;
        width: 15mm;
        height: 15mm;
        color: var(--gold);
    }
    .corner.tl { top: 1.5mm; left: 1.5mm; }
    .corner.tr { top: 1.5mm; right: 1.5mm; transform: scaleX(-1); }
    .corner.bl { bottom: 1.5mm; left: 1.5mm; transform: scaleY(-1); }
    .corner.br { bottom: 1.5mm; right: 1.5mm; transform: scale(-1, -1); }

    .brand {
        margin: 0;
        font-size: 9pt;
        letter-spacing: 0.55em;
        text-transform: uppercase;
        color: var(--forest);
        font-family: 'Trebuchet MS', Verdana, sans-serif;
    }

    .brand-rule {
        display: flex;
        align-items: center;
        gap: 3mm;
        width: 64mm;
        margin: 3mm auto 0;
        color: var(--gold);
    }
    .brand-rule::before, .brand-rule::after {
        content: "";
        flex: 1;
        height: 0.2mm;
        background: linear-gradient(90deg, transparent, var(--gold));
    }
    .brand-rule::after { transform: scaleX(-1); }
    .brand-rule .diamond {
        width: 1.9mm;
        height: 1.9mm;
        background: var(--gold);
        transform: rotate(45deg);
    }

    h1.title {
        margin: 3.6mm 0 0;
        font-size: 29pt;
        line-height: 1.05;
        font-weight: 400;
        color: var(--forest-deep);
        letter-spacing: 0.045em;
    }
    h1.title .of {
        display: block;
        font-size: 13pt;
        font-style: italic;
        letter-spacing: 0.32em;
        text-transform: uppercase;
        color: var(--gold);
        margin: 1.2mm 0;
    }

    .present {
        margin: 4.6mm 0 0;
        font-size: 10.5pt;
        font-style: italic;
        color: var(--muted);
        letter-spacing: 0.06em;
    }

    .recipient {
        margin: 2.2mm 0 0;
        font-size: 30pt;
        line-height: 1.1;
        color: var(--forest-deep);
        letter-spacing: 0.02em;
        padding: 0 6mm 1.6mm;
        border-bottom: 0.3mm solid rgba(181, 138, 44, 0.65);
        display: inline-block;
    }

    .course {
        margin: 2.6mm 0 0;
        font-size: 17.5pt;
        font-weight: 700;
        color: var(--forest);
        letter-spacing: 0.02em;
    }

    .instructor {
        margin: 2.4mm 0 0;
        font-size: 9.5pt;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: var(--muted);
    }
    .instructor strong { color: var(--forest); font-weight: 600; letter-spacing: 0.08em; }

    .note {
        margin: 2.8mm 0 0;
        max-width: 176mm;
        font-size: 8.6pt;
        line-height: 1.5;
        font-style: italic;
        color: #7a7668;
    }

    .achievement {
        flex: 1;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        width: 100%;
        padding: 0 4mm;
        margin-top: 2mm;
    }

    .signature {
        width: 58mm;
        text-align: center;
    }
    .signature .script {
        display: block;
        min-height: 11mm;
        font-family: 'Segoe Script', 'Brush Script MT', 'Lucida Handwriting', cursive;
        font-size: 16pt;
        line-height: 1.3;
        color: #23443a;
        padding-bottom: 1mm;
    }
    .signature .line {
        display: block;
        border-top: 0.25mm solid rgba(34, 48, 42, 0.55);
        margin: 0 2mm;
    }
    .signature .label {
        display: block;
        margin-top: 1.6mm;
        font-size: 7.6pt;
        letter-spacing: 0.24em;
        text-transform: uppercase;
        color: var(--muted);
        font-family: 'Trebuchet MS', Verdana, sans-serif;
    }

    .seal {
        width: 34mm;
        margin: 0 4mm -1mm;
        filter: drop-shadow(0 1mm 1.4mm rgba(8, 42, 36, 0.28));
    }

    .meta {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 4mm;
        width: 100%;
        margin-top: 3.4mm;
        padding-top: 2.6mm;
        border-top: 0.2mm solid rgba(181, 138, 44, 0.45);
        font-family: 'Trebuchet MS', Verdana, sans-serif;
        font-size: 7.4pt;
        letter-spacing: 0.08em;
        color: var(--muted);
        text-transform: uppercase;
    }
    .meta .code { color: var(--forest); font-weight: 700; letter-spacing: 0.12em; }
    .meta .verify { text-transform: none; letter-spacing: 0.02em; font-size: 7.6pt; }

    .print-fab {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 10;
        border: 0;
        border-radius: 999px;
        padding: 13px 22px;
        background: var(--forest);
        color: #fff;
        font-family: 'Trebuchet MS', Verdana, sans-serif;
        font-size: 10pt;
        font-weight: 600;
        letter-spacing: 0.04em;
        cursor: pointer;
        box-shadow: 0 10px 24px rgba(8, 42, 36, 0.28);
    }
    .print-fab:hover { background: var(--forest-light); }

    @media print {
        html, body { background: #ffffff; display: block; }
        .sheet { width: 297mm; height: 210mm; box-shadow: none; margin: 0; }
        .no-print { display: none !important; }
    }
</style>
</head>
<body>
<main class="sheet" aria-label="Certificate of Completion">
    <div class="guilloche" aria-hidden="true"></div>

    <div class="frame">
        <div class="frame-inner">
            <div class="frame-hairline">
                <svg class="corner tl" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                    <path d="M4 96V26C4 13.8 13.8 4 26 4h70" stroke="currentColor" stroke-width="2.4"/>
                    <path d="M14 96V32c0-9.9 8.1-18 18-18h64" stroke="currentColor" stroke-width="0.9" opacity="0.55"/>
                    <path d="M26 46c12 0 20 8 20 20 0 4-1 8-3 11-2-9-10-17-20-19 8-1 11-5 3-12z" fill="currentColor" opacity="0.9"/>
                    <circle cx="34" cy="34" r="3.1" fill="currentColor"/>
                </svg>
                <svg class="corner tr" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                    <path d="M4 96V26C4 13.8 13.8 4 26 4h70" stroke="currentColor" stroke-width="2.4"/>
                    <path d="M14 96V32c0-9.9 8.1-18 18-18h64" stroke="currentColor" stroke-width="0.9" opacity="0.55"/>
                    <path d="M26 46c12 0 20 8 20 20 0 4-1 8-3 11-2-9-10-17-20-19 8-1 11-5 3-12z" fill="currentColor" opacity="0.9"/>
                    <circle cx="34" cy="34" r="3.1" fill="currentColor"/>
                </svg>
                <svg class="corner bl" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                    <path d="M4 96V26C4 13.8 13.8 4 26 4h70" stroke="currentColor" stroke-width="2.4"/>
                    <path d="M14 96V32c0-9.9 8.1-18 18-18h64" stroke="currentColor" stroke-width="0.9" opacity="0.55"/>
                    <path d="M26 46c12 0 20 8 20 20 0 4-1 8-3 11-2-9-10-17-20-19 8-1 11-5 3-12z" fill="currentColor" opacity="0.9"/>
                    <circle cx="34" cy="34" r="3.1" fill="currentColor"/>
                </svg>
                <svg class="corner br" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                    <path d="M4 96V26C4 13.8 13.8 4 26 4h70" stroke="currentColor" stroke-width="2.4"/>
                    <path d="M14 96V32c0-9.9 8.1-18 18-18h64" stroke="currentColor" stroke-width="0.9" opacity="0.55"/>
                    <path d="M26 46c12 0 20 8 20 20 0 4-1 8-3 11-2-9-10-17-20-19 8-1 11-5 3-12z" fill="currentColor" opacity="0.9"/>
                    <circle cx="34" cy="34" r="3.1" fill="currentColor"/>
                </svg>

                <p class="brand">EverythingNeed Learning</p>
                <div class="brand-rule" aria-hidden="true"><span class="diamond"></span></div>

                <h1 class="title">Certificate <span class="of">of</span> Completion</h1>

                <p class="present">This is to certify that</p>

                <p class="recipient"><?php echo e($certificate->user?->name ?? 'Learner'); ?></p>

                <p class="present">has successfully completed the course</p>

                <p class="course"><?php echo e($certificate->course_title); ?></p>

                <?php if($certificate->instructor_name): ?>
                    <p class="instructor">Instructor &middot; <strong><?php echo e($certificate->instructor_name); ?></strong></p>
                <?php endif; ?>

                <p class="note">
                    Completed all lessons and assessments in accordance with the course requirements
                    of the EverythingNeed Learning programme.
                </p>

                <div class="achievement">
                    <div class="signature">
                        <span class="script"><?php echo e($certificate->instructor_name ?: 'EverythingNeed Learning'); ?></span>
                        <span class="line"></span>
                        <span class="label">Course Instructor</span>
                    </div>

                    <svg class="seal" viewBox="0 0 200 200" role="img" aria-label="Certified achievement seal">
                        <defs>
                            <linearGradient id="goldGrad" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#d9c083"/>
                                <stop offset="0.5" stop-color="#b58a2c"/>
                                <stop offset="1" stop-color="#8f6a1c"/>
                            </linearGradient>
                            <path id="sealArcTop" d="M 100,100 m -70,0 a 70,70 0 1,1 140,0" fill="none"/>
                            <path id="sealArcBottom" d="M 100,100 m 70,0 a 70,70 0 1,1 -140,0" fill="none"/>
                        </defs>
                        <circle cx="100" cy="100" r="94" fill="url(#goldGrad)"/>
                        <circle cx="100" cy="100" r="86" fill="#0d3b33"/>
                        <circle cx="100" cy="100" r="78" fill="none" stroke="url(#goldGrad)" stroke-width="3"/>
                        <circle cx="100" cy="100" r="58" fill="none" stroke="#d9c083" stroke-width="0.8" opacity="0.7"/>
                        <text font-family="'Trebuchet MS', Verdana, sans-serif" font-size="12.5" letter-spacing="3.2" fill="#d9c083" font-weight="700">
                            <textPath href="#sealArcTop" startOffset="50%" text-anchor="middle">EVERYTHINGNEED</textPath>
                        </text>
                        <text font-family="'Trebuchet MS', Verdana, sans-serif" font-size="9" letter-spacing="2.6" fill="#efe2c0">
                            <textPath href="#sealArcBottom" startOffset="50%" text-anchor="middle">CERTIFIED ACHIEVEMENT</textPath>
                        </text>
                        <path d="M100 63l8.2 16.6 18.3 2.7-13.2 12.9 3.1 18.2L100 105l-16.4 8.4 3.1-18.2-13.2-12.9 18.3-2.7z" fill="url(#goldGrad)"/>
                        <path d="M100 116l-7 20 7-4 7 4z" fill="#d9c083"/>
                    </svg>

                    <div class="signature">
                        <span class="script">EverythingNeed</span>
                        <span class="line"></span>
                        <span class="label">Director of Learning</span>
                    </div>
                </div>

                <div class="meta">
                    <span>Issued <?php echo e($certificate->issued_at?->format('F j, Y') ?? ''); ?></span>
                    <span class="code">Certificate ID <?php echo e($certificate->certificate_number); ?></span>
                    <span class="verify">Verify: <?php echo e(route('certificates.verify', $certificate->certificate_number)); ?></span>
                </div>
            </div>
        </div>
    </div>
</main>
<button type="button" class="print-fab no-print" onclick="window.print()">Print / Save as PDF</button>
</body>
</html>
<?php /**PATH C:\Users\Lenovo\Desktop\EVERYTHINGNEED\MY PROJECT\everythingneed-com\backend\resources\views/certificates/download.blade.php ENDPATH**/ ?>