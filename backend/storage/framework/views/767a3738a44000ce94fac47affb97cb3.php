<?php
    $seconds = max(1, (int) ($seconds ?? 60));
?>
<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Too Many Requests — <?php echo e(config('app.name', 'EverythingNeed')); ?></title>
    <style>
        :root { color-scheme: light dark; }
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            background: #f8fafc; color: #0f172a; padding: 1.5rem;
        }
        @media (prefers-color-scheme: dark) {
            body { background: #01050f; color: #e2e8f0; }
            .card { background: #0b1220 !important; border-color: #1e293b !important; }
            a { color: #7dd3fc !important; }
        }
        .card {
            width: 100%; max-width: 30rem; background: #fff; border: 1px solid #e2e8f0;
            border-radius: 1rem; padding: 2rem; text-align: center;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .07);
        }
        .code { font-size: 3rem; font-weight: 800; letter-spacing: -.05em; margin: 0; color: #e11d48; }
        h1 { font-size: 1.25rem; margin: .5rem 0 .75rem; }
        p { line-height: 1.6; color: #64748b; margin: 0 0 1.5rem; }
        .count { font-variant-numeric: tabular-nums; font-weight: 700; color: inherit; }
        a {
            display: inline-block; padding: .65rem 1.25rem; border-radius: .6rem;
            background: #0f172a; color: #fff; text-decoration: none; font-weight: 600;
        }
        @media (prefers-color-scheme: dark) { a { background: #7dd3fc; color: #01050f !important; } }
    </style>
</head>
<body>
    <main class="card">
        <p class="code">429</p>
        <h1>Too many requests</h1>
        <p>
            You have reached the request limit for this page. Please wait
            <span class="count" id="retry"><?php echo e($seconds); ?></span> seconds before trying again.
        </p>
        <a href="/">Return to the homepage</a>
    </main>
    <script>
        var remaining = <?php echo e($seconds); ?>;
        var el = document.getElementById('retry');
        var timer = setInterval(function () {
            remaining -= 1;
            if (remaining <= 0) {
                clearInterval(timer);
                window.location.reload();
                return;
            }
            el.textContent = remaining;
        }, 1000);
    </script>
</body>
</html>
<?php /**PATH C:\Users\Lenovo\Desktop\EVERYTHINGNEED\MY PROJECT\everythingneed-com\backend\resources\views/errors/throttled.blade.php ENDPATH**/ ?>