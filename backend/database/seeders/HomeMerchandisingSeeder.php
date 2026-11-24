<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Needs\Entities\NeedItem;

/**
 * Phase 16 homepage merchandising defaults (G8 quick links, G9 flash sales,
 * G17 CMS-owned side banners). Idempotent: natural keys are upserted, and an
 * admin's edits to a quick link/banner are never overwritten on a re-seed.
 */
class HomeMerchandisingSeeder extends Seeder
{
    /** @var list<array{slug: string, title: string, icon: string, gradient: string, href: string}> */
    public const QUICK_LINKS = [
        ['slug' => 'learn', 'title' => 'Learn', 'icon' => 'GraduationCap', 'gradient' => 'from-emerald-500 to-teal-600', 'href' => '/learn'],
        ['slug' => 'healthcare', 'title' => 'Healthcare', 'icon' => 'HeartPulse', 'gradient' => 'from-rose-500 to-pink-600', 'href' => '/healthcare'],
        ['slug' => 'pharmacy', 'title' => 'Pharmacy', 'icon' => 'Pill', 'gradient' => 'from-cyan-500 to-blue-600', 'href' => '/pharmacy'],
        ['slug' => 'needs', 'title' => 'Request Your Need', 'icon' => 'Sparkles', 'gradient' => 'from-amber-500 to-orange-600', 'href' => '/needs/request'],
        ['slug' => 'hotels', 'title' => 'Hotels', 'icon' => 'Hotel', 'gradient' => 'from-violet-500 to-purple-600', 'href' => '/hotels'],
        ['slug' => 'jobs', 'title' => 'Jobs', 'icon' => 'BriefcaseBusiness', 'gradient' => 'from-blue-500 to-indigo-600', 'href' => '/jobs'],
        ['slug' => 'services', 'title' => 'Services', 'icon' => 'Wrench', 'gradient' => 'from-slate-500 to-slate-700', 'href' => '/services'],
        ['slug' => 'flights', 'title' => 'Flights', 'icon' => 'Plane', 'gradient' => 'from-sky-500 to-blue-600', 'href' => '/flights'],
        ['slug' => 'products', 'title' => 'Products', 'icon' => 'ShoppingBag', 'gradient' => 'from-orange-500 to-red-600', 'href' => '/products'],
        ['slug' => 'properties', 'title' => 'Properties', 'icon' => 'Building2', 'gradient' => 'from-lime-500 to-green-600', 'href' => '/properties'],
    ];

    /**
     * Side-banner slots consumed by TripleBanner. `icon` values match the
     * component's icon map and the CMS banner validator whitelist.
     *
     * @var list<array<string, mixed>>
     */
    public const SIDE_BANNERS = [
        [
            'title' => 'Request Your Need',
            'subtitle' => 'Describe what you need and receive offers from providers.',
            'cta_label' => 'Request now',
            'link_url' => '/needs/request',
            'position' => 'side_top',
            'gradient' => 'from-amber-500 to-orange-600',
            'icon' => 'sparkles',
            'sort_order' => 0,
        ],
        [
            'title' => 'Learn New Skills',
            'subtitle' => 'Expert-led courses and free learning resources.',
            'cta_label' => 'Start learning',
            'link_url' => '/learn',
            'position' => 'side_top',
            'gradient' => 'from-emerald-500 to-teal-600',
            'icon' => 'learn',
            'sort_order' => 1,
        ],
        [
            'title' => 'Healthcare',
            'subtitle' => 'Book a consultation with a verified provider.',
            'cta_label' => 'Book now',
            'link_url' => '/healthcare',
            'position' => 'side_bottom',
            'gradient' => 'from-rose-500 to-pink-600',
            'icon' => 'health',
            'sort_order' => 0,
        ],
        [
            'title' => 'Pharmaceutical Services',
            'subtitle' => 'Medicines and health supplies, delivered.',
            'cta_label' => 'Order now',
            'link_url' => '/healthcare/pharmaceutical-services',
            'position' => 'side_bottom',
            'gradient' => 'from-cyan-500 to-blue-600',
            'icon' => 'package',
            'sort_order' => 1,
        ],
    ];

    public function run(): void
    {
        $now = now();

        $this->seedQuickLinks($now);
        $this->seedSideBanners($now);
        $this->seedFlashDeals($now);
    }

    private function seedQuickLinks(\DateTimeInterface $now): void
    {
        foreach (self::QUICK_LINKS as $index => $link) {
            $exists = DB::table('home_quick_links')->where('slug', $link['slug'])->exists();
            if ($exists) {
                continue; // admin owns the row after creation
            }

            DB::table('home_quick_links')->insert([
                'id' => (string) Str::uuid(),
                'slug' => $link['slug'],
                'title' => $link['title'],
                'icon' => $link['icon'],
                'gradient' => $link['gradient'],
                'href' => $link['href'],
                'sort_order' => $index,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function seedSideBanners(\DateTimeInterface $now): void
    {
        // The migration adds these columns; guard so a partial/fresh install
        // never crashes the whole `db:seed` chain.
        $columns = array_flip(Schema::getColumnListing('cms_banners'));

        foreach (self::SIDE_BANNERS as $banner) {
            $row = array_intersect_key($banner, $columns);
            $row['position'] = $banner['position'];
            $row['title'] = $banner['title'];
            $row['image_url'] = null;
            $row['is_active'] = true;
            if (isset($columns['status'])) {
                $row['status'] = 'published';
            }
            if (isset($columns['alt_text'])) {
                $row['alt_text'] = $banner['title'].' promotion';
            }

            $exists = DB::table('cms_banners')
                ->where('title', $banner['title'])
                ->where('position', $banner['position'])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('cms_banners')->insert(array_merge($row, [
                'id' => (string) Str::uuid(),
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    /**
     * Turn a few real published listings into live flash sales. Windows are
     * relative to the seed run so a re-seeded demo always has an active sale.
     * Admin-scheduled sales (deal_type already 'flash') are left untouched.
     */
    private function seedFlashDeals(\DateTimeInterface $now): void
    {
        // Strictly idempotent: once three sales exist, a re-seed must not
        // convert another three standard listings into promotions.
        $existing = DB::table('need_items')->where('deal_type', NeedItem::DEAL_FLASH)->count();
        if ($existing >= 3) {
            return;
        }

        $candidates = DB::table('need_items')
            ->where('status', NeedItem::STATUS_PUBLISHED)
            ->where('is_available', true)
            ->where('deal_type', NeedItem::DEAL_STANDARD)
            ->orderBy('created_at')
            ->limit(3 - $existing)
            ->get(['id', 'price']);

        if ($candidates->isEmpty()) {
            return;
        }

        foreach ($candidates as $candidate) {
            $price = (float) ($candidate->price ?? 0);

            DB::table('need_items')->where('id', $candidate->id)->update([
                'deal_type' => NeedItem::DEAL_FLASH,
                'flash_price' => $price > 0 ? round($price * 0.8, 2) : null,
                'starts_at' => $now->format('Y-m-d H:i:s'),
                'ends_at' => date('Y-m-d H:i:s', $now->getTimestamp() + 3 * 86400),
                'updated_at' => $now->format('Y-m-d H:i:s'),
            ]);
        }
    }
}
