import { spawnSync } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

/**
 * One-time demo photo fetcher (Home experience pass).
 *
 * Downloads genuinely free-licensed (Creative Commons / public domain)
 * photographs from Wikimedia Commons into database/seeders/assets/<folder>/
 * keyed by the Laravel Str::slug() of each row title. The seeders
 * (ProductImageSeeder, PlaceholderImageSeeder) then prefer these real photos
 * over generated art. Idempotent: existing files are never re-downloaded,
 * so re-running only fills gaps. Credits land in assets/CREDITS.md.
 *
 * Usage:  node scripts/fetch-demo-photos.mjs [--only=products,courses]
 */

const DB = process.env.DB_DATABASE || 'everythingneed';
const PG_USER = process.env.PGUSER || 'postgres';
const PG_HOST = process.env.PGHOST || '127.0.0.1';
const UA = 'EverythingNeedDevSeed/1.0 (local demo seeding; contact: dev@everythingneed.com)';
const ASSETS = join(process.cwd(), 'database', 'seeders', 'assets');
const CREDITS_JSON = join(ASSETS, 'credits.json');
const CREDITS_MD = join(ASSETS, 'CREDITS.md');

const HINTS = {
    '4K Action Camera': 'action camera',
    '55-inch Smart TV': 'flat screen television',
    'Canvas Slip-On Shoes': 'canvas sneakers shoes',
    'Casual Fleece Hoodie': 'hoodie sweatshirt',
    'Chino Trousers': 'chino trousers',
    'Classic Cotton T-Shirt': 'crew neck t-shirt',
    'Cotton Baseball Cap': 'baseball cap',
    'Dairy Goat Milk (per litre)': 'goat milk bottle',
    'Denim Jacket': 'denim jacket',
    'Drip Irrigation Starter Kit': 'drip irrigation',
    'Drone with 4K Camera': 'quadcopter drone',
    'External SSD 1TB': 'solid state drive ssd',
    'Fast Charger USB-C 65W': 'usb type-c charger',
    'Gaming Console Controller': 'game controller pad',
    'HD Webcam 1080p': 'webcam computer',
    'Hybrid Maize Seeds (5kg)': 'maize corn seeds',
    'Knapsack Sprayer 16L': 'backpack sprayer',
    'Knit Cardigan Sweater': 'knit cardigan sweater',
    'Leather Ankle Boots': 'leather ankle boots',
    'Linen Summer Shorts': 'men shorts clothing',
    'Mechanical Gaming Keyboard': 'mechanical keyboard',
    'Noise-Cancelling Earbuds': 'wireless earbuds',
    'Organic Compost (50kg bag)': 'compost bag',
    'Pleated Midi Skirt': 'pleated skirt',
    'Portable Bluetooth Speaker': 'bluetooth speaker',
    'Power Bank 20000mAh': 'power bank battery',
    'Running Sneakers': 'running shoes sneakers',
    'Slim-Fit Denim Jeans': 'blue jeans pair',
    'Smart Fitness Watch': 'fitness tracker watch',
    'Smart LED Bulb Set': 'led light bulb',
    'Smartphone 128GB': 'smartphone mobile phone',
    'Soundbar 2.1 Channel': 'soundbar speaker',
    'Striped Polo Shirt': 'polo shirt men',
    'Summer Floral Dress': 'sundress woman',
    'Tablet 10-inch WiFi': 'tablet computer touch',
    'Ultrabook Laptop 14-inch': 'laptop computer',
    'Wi-Fi Router Dual Band': 'wireless router wifi',
    'Wireless Bluetooth Headphones': 'bluetooth headphones',
    'Wireless Mouse': 'computer mouse',
    'Wool Blend Overcoat': 'overcoat winter coat',
    'Home Deep Cleaning': 'cleaning supplies',
    'AC Servicing & Repair': 'air conditioner service',
    'Furniture Assembly Visit': 'furniture assembly tools',
    'Solar Panel Installation': 'solar panel installation',
    'Leak Repair Visit': 'plumbing pipe wrench',
    'Hair Styling at Home': 'hair styling',
    'Event Catering Package': 'catering buffet food',
    'Local Moving Service': 'moving boxes relocation',
    'DEMO: Dialysis support for Ama': 'dialysis machine',
    'DEMO: Insulin for Kwame': 'insulin pen',
    'Business Management': 'business team meeting',
    'React Complete Guide': 'javascript code programming',
    'Laravel Advanced': 'php code programming',
    'Digital Marketing': 'social media marketing phone',
    'Photography Basics': 'photographer camera',
    'Accra Grand Hotel': 'hotel building accra',
    'Kumasi Royal Resort': 'resort swimming pool',
    'Takoradi Beach Lodge': 'beach hotel lodge',
    'Cape Coast Castle View Inn': 'guest house room',
    'Tamale Savannah Lodge': 'hotel lodge africa',
    'Bella Italia': 'italian pasta restaurant',
    'Sakura Japanese': 'sushi japanese food',
    'Taco Fiesta': 'tacos mexican food',
    'Modern Apartment': 'modern apartment building',
    'Cozy Studio': 'studio apartment interior',
    'Family Home': 'suburban house exterior',
    'Luxury Penthouse': 'penthouse terrace',
    'Office Space': 'modern office interior',
    'Beachfront Cottage': 'beach cottage',
    'Vitamin C': 'vitamin c tablets',
    'Multivitamin': 'vitamin capsules',
    'Bandage Roll': 'bandage',
    'Antiseptic Liquid': 'antiseptic solution bottle',
    'Baby Lotion': 'lotion bottle',
    'Eye Drops': 'eye drops bottle',
    'Metformin': 'metformin tablets',
    'Lisinopril': 'lisinopril pills',
    'Salbutamol Inhaler': 'asthma inhaler',
    'Zinc Tablets': 'zinc tablets supplement',
    'Omeprazole': 'omeprazole capsules',
    'Paracetamol': 'paracetamol tablets',
    'Ibuprofen': 'ibuprofen pills',
    'Cetirizine': 'cetirizine tablets',
    'Amoxicillin': 'amoxicillin capsules',
    'Local Moving Help': 'moving boxes',
    'Handyman Visit (2h)': 'hand tools',
    'Office Cleaning (per visit)': 'office cleaning mop',
    'Math Tutoring Session': 'mathematics education blackboard',
    'Birthday Party Setup': 'birthday party balloons',
    'PC Setup & Tune-up': 'computer repair assembly',
    'DEMO: Fix leaking kitchen sink': 'leaking sink faucet',
    'DEMO: Set up drip irrigation for vegetable beds': 'drip irrigation vegetables',
};

// Curated Commons file titles for rows whose search results kept landing on
// the wrong subject (museum displays, sketches, uniform diagrams). Keyed by
// "<folder>/<slug>"; overrides win over search ranking and are still logged
// to credits.json with query "curated".
const OVERRIDES = {
    'products/canvas-slip-on-shoes': 'File:Converse Jack Purcell sneakers on white canvas.jpg',
    'products/pleated-midi-skirt': 'File:Full pleated skirt.jpg',
    'products/wool-blend-overcoat': 'File:Winter coat with houndstooth pattern over long knitted dress with boots.jpg',
    'courses/digital-marketing': 'File:Social Media App Icons On The Screen of A Smartphone.jpg',
};

const TARGETS = [
    {
        folder: 'products',
        sql: "SELECT name AS title FROM products WHERE is_active AND name NOT LIKE 'E2E %' AND name NOT LIKE 'Playwright %' AND name <> 'my first try' ORDER BY name",
    },
    {
        folder: 'services',
        sql: "SELECT name AS title FROM service_definitions WHERE name NOT LIKE 'E2E %' AND deleted_at IS NULL ORDER BY name",
    },
    {
        folder: 'aid',
        sql: "SELECT title FROM aid_requests WHERE status IN ('approved','funded') AND title NOT LIKE 'E2E %' AND deleted_at IS NULL ORDER BY title",
    },
    {
        folder: 'courses',
        sql: "SELECT title FROM courses WHERE status = 'published' AND deleted_at IS NULL AND title NOT LIKE 'E2E %' AND title NOT LIKE 'Lb3 smoke %' ORDER BY title",
    },
    { folder: 'hotels', sql: 'SELECT name AS title FROM hotels ORDER BY name' },
    { folder: 'restaurants', sql: 'SELECT name AS title FROM restaurants ORDER BY name' },
    {
        folder: 'properties',
        sql: "SELECT title FROM properties WHERE deleted_at IS NULL AND title NOT LIKE 'E2E %' ORDER BY title",
    },
    { folder: 'medicines', sql: 'SELECT name AS title FROM medicines ORDER BY name' },
    {
        folder: 'needs',
        sql: "SELECT name AS title FROM need_items WHERE name NOT LIKE 'E2E %' AND deleted_at IS NULL ORDER BY name",
    },
    {
        folder: 'need-requests',
        sql: "SELECT title FROM need_requests WHERE title NOT LIKE 'E2E %' AND deleted_at IS NULL ORDER BY title",
    },
];

const BAD_TITLE =
    /\b(map|diagram|graph|logo|flag|coat of arms|poster|plaque|barcode|qr code|screenshot|timeline|infographic|painting|engraving|sketch|mural|graffiti)\b|chart|percent|survey/i;
// Non-product imagery Commons loves for generic nouns: sketches, archive
// plates, engravings, costume fashion plates, portraits, museum scans.
const PENALTY_TITLE =
    /\b(sketch|drawing|illustration|engraving|woodcut|etching|lithograph|costume|archive|portrait|museum|antique|cartoon|schematic|uniform|insignia|infographic|painting|watercolor|artwork|sculpture|statue|heraldry|emblem|daguerreotype|catalogue|catalog|manual|stamp|coin|lccn|plate|scan|selfie)\b|(18|19|20)\d{2}/i;
// Dropped only when the hint itself does not ask for that subject: keeps
// "Denim Jacket" from picking a leather jacket photo, "Laravel Advanced"
// from picking a yoga shot, "Casual Fleece Hoodie" from picking a mural.
const CONTEXT_RE =
    /\b(leather|painting|mural|graffiti|street art|yoga|fitness|chart|infographic|illustration|drawing|portrait|museum|antique|engraving)\b/i;
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

// Mirrors Laravel Str::slug(): dots are dropped ("Soundbar 2.1 Channel" ->
// "soundbar-21-channel"), everything else non-alphanumeric collapses to "-".
const slug = (text) =>
    text
        .toLowerCase()
        .replace(/\./g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

const stripHtml = (value) =>
    String(value || '')
        .replace(/<[^>]*>/g, '')
        .replace(/\s+/g, ' ')
        .trim();

const psql = (sql) => {
    const result = spawnSync('psql', ['-U', PG_USER, '-h', PG_HOST, '-d', DB, '-t', '-A', '-F', '\t', '-c', sql], {
        encoding: 'utf8',
    });

    if (result.status !== 0) {
        throw new Error(`psql failed: ${result.stderr || result.stdout}`);
    }

    return result.stdout
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);
};

const commonsSearch = async (query) => {
    const params = new URLSearchParams({
        action: 'query',
        generator: 'search',
        gsrsearch: `${query} filemime:image/jpeg`,
        gsrnamespace: '6',
        gsrlimit: '12',
        prop: 'imageinfo',
        iiprop: 'url|extmetadata',
        iiurlwidth: '900',
        format: 'json',
        formatversion: '2',
    });

    const response = await fetch(`https://commons.wikimedia.org/w/api.php?${params}`, {
        headers: { 'User-Agent': UA },
    });

    if (!response.ok) {
        throw new Error(`search HTTP ${response.status} for "${query}"`);
    }

    const data = await response.json();

    return (data.query?.pages || [])
        .filter((page) => page.imageinfo?.[0]?.thumburl)
        .map((page) => ({
            file: page.title,
            url: page.imageinfo[0].thumburl,
            page: page.imageinfo[0].descriptionurl || `https://commons.wikimedia.org/wiki/${encodeURIComponent(page.title)}`,
            license: stripHtml(page.imageinfo[0].extmetadata?.LicenseShortName?.value),
            artist: stripHtml(page.imageinfo[0].extmetadata?.Artist?.value),
        }));
};

const commonsFiles = async (titles) => {
    const params = new URLSearchParams({
        action: 'query',
        titles: titles.join('|'),
        prop: 'imageinfo',
        iiprop: 'url|extmetadata',
        iiurlwidth: '900',
        format: 'json',
        formatversion: '2',
    });

    const response = await fetch(`https://commons.wikimedia.org/w/api.php?${params}`, {
        headers: { 'User-Agent': UA },
    });

    if (!response.ok) throw new Error(`titles HTTP ${response.status}`);

    const data = await response.json();

    return (data.query?.pages || [])
        .filter((page) => page.imageinfo?.[0]?.thumburl && !page.missing)
        .map((page) => ({
            file: page.title,
            url: page.imageinfo[0].thumburl,
            page: page.imageinfo[0].descriptionurl || `https://commons.wikimedia.org/wiki/${encodeURIComponent(page.title)}`,
            license: stripHtml(page.imageinfo[0].extmetadata?.LicenseShortName?.value),
            artist: stripHtml(page.imageinfo[0].extmetadata?.Artist?.value),
        }));
};

const pickCandidate = (candidates, hint) => {
    const clean = candidates.filter(
        (candidate) => !BAD_TITLE.test(candidate.file) && !PENALTY_TITLE.test(candidate.file),
    );
    const contextual = clean.filter((candidate) => !CONTEXT_RE.test(candidate.file) || CONTEXT_RE.test(hint));
    const pool = contextual.length > 0 ? contextual : clean.length > 0 ? clean : candidates;
    if (pool.length === 0) return null;

    const words = hint
        .toLowerCase()
        .split(/\s+/)
        .filter((word) => word.length > 3);

    let best = pool[0];
    let bestScore = -Infinity;

    for (const candidate of pool) {
        const title = candidate.file.toLowerCase();
        const keywordScore = words.reduce((total, word) => total + (title.includes(word) ? 2 : 0), 0);
        const score = keywordScore - (PENALTY_TITLE.test(candidate.file) ? 50 : 0);
        if (score > bestScore) {
            best = candidate;
            bestScore = score;
        }
    }

    return best;
};

const downloadJpeg = async (url) => {
    const response = await fetch(url, { headers: { 'User-Agent': UA } });
    if (!response.ok) throw new Error(`download HTTP ${response.status}`);

    const bytes = Buffer.from(await response.arrayBuffer());
    if (bytes.length < 6000 || bytes[0] !== 0xff || bytes[1] !== 0xd8) {
        throw new Error(`not a usable jpeg (${bytes.length} bytes)`);
    }

    return bytes;
};

const loadCredits = () => {
    if (!existsSync(CREDITS_JSON)) return {};
    try {
        return JSON.parse(readFileSync(CREDITS_JSON, 'utf8'));
    } catch {
        return {};
    }
};

const writeCredits = (credits) => {
    writeFileSync(CREDITS_JSON, JSON.stringify(credits, null, 2) + '\n', 'utf8');

    const folders = [...new Set(Object.values(credits).map((entry) => entry.folder))].sort();
    const lines = [
        '# Demo photo credits',
        '',
        'Real photographs downloaded once into `database/seeders/assets/` for',
        'local demo seeding. All files come from Wikimedia Commons and are',
        'freely licensed (Creative Commons or public domain) — see each row for',
        'the exact license and source page. Do not replace with copyrighted',
        'material.',
        '',
    ];

    for (const folder of folders) {
        lines.push(`## ${folder}`, '');
        lines.push('| File | Source page | Author | License |');
        lines.push('| --- | --- | --- | --- |');
        for (const [file, entry] of Object.entries(credits).sort()) {
            if (entry.folder !== folder) continue;
            lines.push(`| ${file} | ${entry.page} | ${entry.artist || 'see source'} | ${entry.license || 'see source'} |`);
        }
        lines.push('');
    }

    writeFileSync(CREDITS_MD, lines.join('\n'), 'utf8');
};

const main = async () => {
    const onlyArg = process.argv.find((arg) => arg.startsWith('--only='));
    const only = onlyArg ? onlyArg.slice('--only='.length).split(',').map((s) => s.trim()) : null;
    const credits = loadCredits();
    const failed = [];
    let fetched = 0;
    let skipped = 0;

    for (const target of TARGETS) {
        if (only && !only.includes(target.folder)) continue;

        const dir = join(ASSETS, target.folder);
        mkdirSync(dir, { recursive: true });

        const titles = psql(target.sql);
        console.log(`\n[${target.folder}] ${titles.length} rows`);

        for (const title of titles) {
            const name = slug(title);
            const existing = ['jpg', 'jpeg', 'png', 'webp']
                .map((ext) => join(dir, `${name}.${ext}`))
                .find((path) => existsSync(path));

            if (existing) {
                skipped += 1;
                continue;
            }

            const query = (HINTS[title] || title.replace(/^DEMO:\s*/i, '')).trim();
            const override = OVERRIDES[`${target.folder}/${name}`];

            try {
                const pick = override
                    ? (await commonsFiles([override]))[0]
                    : pickCandidate(await commonsSearch(query), query);

                if (!pick) {
                    failed.push(
                        `${target.folder}/${name} (no result for "${override || query}")`,
                    );
                    continue;
                }

                const bytes = await downloadJpeg(pick.url);
                writeFileSync(join(dir, `${name}.jpg`), bytes);

                credits[`${target.folder}/${name}.jpg`] = {
                    folder: target.folder,
                    title,
                    file: pick.file,
                    page: pick.page,
                    artist: pick.artist,
                    license: pick.license,
                    query: override ? 'curated' : query,
                };

                fetched += 1;
                console.log(`  ok  ${name} <- ${pick.file}`);
                await sleep(200);
            } catch (error) {
                failed.push(`${target.folder}/${name}: ${error.message}`);
            }
        }
    }

    writeCredits(credits);

    console.log(`\nDone. fetched=${fetched} skipped-existing=${skipped} failed=${failed.length}`);
    for (const entry of failed) console.log(`  FAIL ${entry}`);
    if (failed.length > 0) process.exitCode = 1;
};

main().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
