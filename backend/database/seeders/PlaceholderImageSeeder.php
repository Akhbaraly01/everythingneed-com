<?php

namespace Database\Seeders;

use Database\Seeders\Support\PlaceholderArt;
use Database\Seeders\Support\SeederPreconditions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Admin\Entities\MediaItem;

/**
 * Placeholder artwork for every vertical whose cards were image-less:
 * hotels, restaurants, courses, medicines, need items/requests, property
 * listings, service definitions, community-aid campaigns and CMS banners.
 * Runs after the demo seeders in DatabaseSeeder.
 *
 * Fill-if-empty: rows that already carry a real image_url/images entry are
 * never touched (external URLs, uploads). Generated files live under
 * seed/<plural>/<id>.png on the public disk and get a media-library row
 * (meta.design = 2, meta.source = "generated"). Banners render as text-free
 * wide backdrops because BannerSlider overlays its own copy.
 *
 * REAL PHOTOS WIN: files dropped into database/seeders/assets/<seed folder>/
 * under the row's id or slug — `{id|slug}.jpg|jpeg|png|webp` — are used
 * instead of generated art and later replace art an earlier run generated
 * (media meta.source = "photo"). Custom/external URLs are never replaced,
 * except URLs on known-dead placeholder hosts, which are always healed to a
 * local seed file. Photos keep their real mime and dimensions in the media
 * library and drop the superseded PNG.
 */
class PlaceholderImageSeeder extends Seeder
{
    private const PHOTO_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /** Absolute assets root (tests); null = database/seeders/assets. */
    public static ?string $assetDir = null;

    public function run(): void
    {
        if (! SeederPreconditions::requireGd('vertical placeholder images')) {
            $this->command?->warn('GD missing: vertical placeholder images skipped (testing environment).');

            return;
        }

        $this->fillSquares('hotels', 'image_url', 'seed/hotels', 'HOTEL', 'bed');
        $this->fillSquares('restaurants', 'image_url', 'seed/restaurants', 'RESTAURANT', 'food');
        $this->fillSquares('courses', 'thumbnail_url', 'seed/courses', 'COURSE', 'book');
        $this->fillSquares('medicines', 'image_url', 'seed/medicines', 'PHARMACY', 'pill');
        $this->fillSquares('need_items', 'image_url', 'seed/needs', 'REQUEST', 'bag', true, $this->needArtResolver());
        $this->fillJsonSquares('need_requests', 'images', 'seed/need-requests', 'REQUEST', 'bag', $this->needArtResolver());
        $this->fillJsonSquares('properties', 'images', 'seed/properties', 'PROPERTY', 'house');
        // Admin-created service catalogue rows ship image-less; their cards
        // on /services and the building-services rail fell back to icons.
        $this->fillSquares('service_definitions', 'image_url', 'seed/services', 'SERVICE', 'wrench', true, $this->serviceArtResolver());
        // Community-aid campaigns: cover art keeps doctor, course and aid
        // cards visually distinct in the healthcare rail.
        $this->fillJsonSquares('aid_requests', 'images', 'seed/aid', 'AID', 'heart');
        // Avatars render as glyph-only art (round crops make big headlines
        // illegible): doctors + service workers whose cards fell back to a
        // gray icon with no photo.
        $this->fillSquares('doctors', 'avatar_url', 'seed/doctors', '', 'user', false);
        $this->fillSquares('service_workers', 'avatar_url', 'seed/service-workers', '', 'user', false);
        $this->fillBanners();
    }

    /** Fill a scalar url column on a table of square (800x800) cards. */
    private function fillSquares(
        string $table,
        string $column,
        string $folder,
        string $eyebrow,
        string $glyph,
        bool $withText = true,
        ?callable $artResolver = null,
    ): void {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        foreach ($this->rows($table, $column) as $row) {
            $current = (string) ($row->{$column} ?? '');
            $photo = $this->findAssetPhoto($folder, $row);

            if (! $this->shouldApply($current, $folder, $photo)) {
                continue;
            }

            $title = $this->rowTitle($row);
            [$rowEyebrow, $rowGlyph] = $artResolver
                ? $artResolver($row)
                : [$eyebrow, $glyph];
            $image = $this->resolveImage($folder, (string) $row->id, $photo, $title, $rowEyebrow, $rowGlyph, $withText);

            if ($image === null) {
                continue;
            }

            $relative = $folder.'/'.$row->id.'.'.$image['ext'];
            Storage::disk('public')->put($relative, $image['bytes']);
            DB::table($table)->where('id', $row->id)->update([$column => '/storage/'.$relative]);
            $this->mediaRow($relative, $title, $folder, $rowEyebrow, $image, $photo !== null);
        }
    }

    /** Fill a json-array image column (properties, need requests, aid). */
    private function fillJsonSquares(
        string $table,
        string $column,
        string $folder,
        string $eyebrow,
        string $glyph,
        ?callable $artResolver = null,
    ): void {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }

        foreach ($this->rows($table, $column) as $row) {
            $current = $row->{$column};
            $existing = is_array($current) ? $current : (is_string($current) && $current !== '' ? (array) json_decode($current, true) : []);
            $firstUrl = is_string($existing[0] ?? null) ? $existing[0] : '';
            $photo = $this->findAssetPhoto($folder, $row);

            if (! $this->shouldApply($firstUrl, $folder, $photo)) {
                continue;
            }

            $title = $this->rowTitle($row);
            [$rowEyebrow, $rowGlyph] = $artResolver
                ? $artResolver($row)
                : [$eyebrow, $glyph];
            $image = $this->resolveImage($folder, (string) $row->id, $photo, $title, $rowEyebrow, $rowGlyph, true);

            if ($image === null) {
                continue;
            }

            $relative = $folder.'/'.$row->id.'.'.$image['ext'];
            Storage::disk('public')->put($relative, $image['bytes']);
            DB::table($table)->where('id', $row->id)->update([$column => json_encode(['/storage/'.$relative])]);
            $this->mediaRow($relative, $title, $folder, $rowEyebrow, $image, $photo !== null);
        }
    }

    /**
     * Category-aware artwork for need items and need requests.
     *
     * Every building and transport vertical gets its own eyebrow + glyph so
     * a Building Services page shows design drawings, materials, trucks and
     * tools instead of one generic parcel icon.
     *
     * @return callable(object): array{0: string, 1: string}
     */
    private function needArtResolver(): callable
    {
        return function (object $row): array {
            $slug = $this->categorySlugFor($row, 'need_categories');

            return $this->verticalArt($slug, 'REQUEST', 'bag');
        };
    }

    /**
     * Category-aware artwork for the fixed-price service catalogue.
     *
     * @return callable(object): array{0: string, 1: string}
     */
    private function serviceArtResolver(): callable
    {
        return function (object $row): array {
            $slug = $this->categorySlugFor($row, 'service_categories');

            return $this->verticalArt($slug, 'SERVICE', 'wrench');
        };
    }

    /**
     * Resolve the taxonomy slug a row hangs under (need_items.category_id ->
     * need_categories.slug, service_definitions.category_id ->
     * service_categories.slug). Returns '' when it cannot be resolved.
     */
    private function categorySlugFor(object $row, string $taxonomyTable): string
    {
        $categoryId = $row->category_id ?? null;

        if (! is_string($categoryId) || $categoryId === '') {
            return '';
        }

        try {
            if (! Schema::hasTable($taxonomyTable)) {
                return '';
            }

            return (string) (DB::table($taxonomyTable)->where('id', $categoryId)->value('slug') ?? '');
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Eyebrow + glyph for a vertical slug.
     *
     * @return array{0: string, 1: string}
     */
    private function verticalArt(string $slug, string $fallbackEyebrow, string $fallbackGlyph): array
    {
        $map = [
            // Building & construction
            'building-architectural-design' => ['DESIGN', 'ruler'],
            'building-materials' => ['MATERIALS', 'box'],
            'building-contractors' => ['CONTRACTOR', 'hammer'],
            'building-trades' => ['TRADES', 'wrench'],
            'building-renovation-repair' => ['RENOVATION', 'hammer'],
            'building-interior-exterior-design' => ['INTERIOR', 'sofa'],
            'building-property-inspection' => ['INSPECTION', 'book'],
            'building-equipment-rental' => ['EQUIPMENT', 'truck'],
            'building-emergency-repair' => ['EMERGENCY', 'wrench'],
            'building-services' => ['BUILDING', 'hammer'],
            // Transport & logistics
            'passenger-transport' => ['RIDE', 'car'],
            'moving-services' => ['MOVING', 'truck'],
            'delivery-logistics' => ['DELIVERY', 'box'],
            'vehicle-equipment-hire' => ['HIRE', 'car'],
            'flight-services' => ['FLIGHT', 'plane'],
            'transportation' => ['TRANSPORT', 'truck'],
            'transport' => ['TRANSPORT', 'truck'],
            'moving-packing' => ['MOVING', 'truck'],
            'courier' => ['DELIVERY', 'box'],
            // Services taxonomy children (fixed-price catalogue)
            'architectural-design' => ['DESIGN', 'ruler'],
            'building-materials' => ['MATERIALS', 'box'],
            'building-contractors' => ['CONTRACTOR', 'hammer'],
            'building-trades' => ['TRADES', 'wrench'],
            'renovation-repair' => ['RENOVATION', 'hammer'],
            'interior-exterior-design' => ['INTERIOR', 'sofa'],
            'property-inspection' => ['INSPECTION', 'book'],
            'construction-equipment-rental' => ['EQUIPMENT', 'truck'],
            'maintenance-emergency-repair' => ['EMERGENCY', 'wrench'],
        ];

        return $map[$slug] ?? [$fallbackEyebrow, $fallbackGlyph];
    }

    /** Wide, text-free backdrops for the CMS banner slider. */
    private function fillBanners(): void
    {
        if (! Schema::hasTable('cms_banners') || ! Schema::hasColumn('cms_banners', 'image_url')) {
            return;
        }

        foreach ($this->rows('cms_banners', 'image_url') as $row) {
            if (! $this->shouldApply((string) ($row->image_url ?? ''), 'seed/banners', null)) {
                continue;
            }

            $bytes = PlaceholderArt::renderBackdrop((string) $row->id.'-'.($row->title ?? ''), 'star');

            if ($bytes === null) {
                continue;
            }

            $image = ['bytes' => $bytes, 'ext' => 'png', 'mime' => 'image/png', 'width' => 1200, 'height' => 320];
            $relative = 'seed/banners/'.$row->id.'.png';
            Storage::disk('public')->put($relative, $bytes);
            DB::table('cms_banners')->where('id', $row->id)->update(['image_url' => '/storage/'.$relative]);
            $this->mediaRow($relative, (string) ($row->title ?? 'Banner'), 'seed/banners', 'OFFER', $image, false);
        }
    }

    /**
     * Apply an image when the row is empty/placeholder/missing-file, or when
     * the current URL is our generated art (a real photo always wins).
     * External URLs and photo-sourced rows are left alone.
     */
    private function shouldApply(string $url, string $folder, ?string $photo): bool
    {
        $url = trim($url);
        if ($this->needsFill($url, $folder)) {
            return true;
        }

        if ($photo !== null && str_starts_with($url, '/storage/'.$folder.'/')) {
            return $this->mediaSource($url) !== 'photo';
        }

        return false;
    }

    /** Photo bytes + real mime/dimensions, else stored or generated art. */
    private function resolveImage(
        string $folder,
        string $id,
        ?string $photo,
        string $title,
        string $eyebrow,
        string $glyph,
        bool $withText,
    ): ?array {
        if ($photo !== null) {
            $bytes = (string) file_get_contents($photo);
            $mime = 'image/png';
            $width = 800;
            $height = 800;
            $info = @getimagesize($photo);

            if (is_array($info)) {
                $width = (int) $info[0];
                $height = (int) $info[1];
                $mime = (string) ($info['mime'] ?? $mime);
            }

            $this->dropStaleGenerated($folder, $id, strtolower(pathinfo($photo, PATHINFO_EXTENSION)));

            return [
                'bytes' => $bytes,
                'ext' => strtolower(pathinfo($photo, PATHINFO_EXTENSION)),
                'mime' => $mime,
                'width' => $width,
                'height' => $height,
            ];
        }

        $relative = $folder.'/'.$id.'.png';
        $dims = str_contains($folder, 'banners') ? [1200, 320] : [800, 800];
        $bytes = Storage::disk('public')->exists($relative)
            ? (string) Storage::disk('public')->get($relative)
            : PlaceholderArt::render($id, $withText ? $title : '', $eyebrow, $glyph);

        if ($bytes === null) {
            return null;
        }

        return ['bytes' => $bytes, 'ext' => 'png', 'mime' => 'image/png', 'width' => $dims[0], 'height' => $dims[1]];
    }

    /** Real photo dropped into assets/<seed folder>/<id|slug>.<ext>. */
    private function findAssetPhoto(string $folder, object $row): ?string
    {
        $dir = (self::$assetDir ?? base_path('database/seeders/assets')).DIRECTORY_SEPARATOR.Str::after($folder, 'seed/');

        if (! is_dir($dir)) {
            return null;
        }

        $names = [(string) $row->id];
        $slug = Str::slug($this->rowTitle($row));
        if ($slug !== '' && $slug !== (string) $row->id) {
            $names[] = $slug;
        }

        foreach ($names as $name) {
            foreach (self::PHOTO_EXTENSIONS as $ext) {
                $path = $dir.DIRECTORY_SEPARATOR.$name.'.'.$ext;
                if (is_file($path)) {
                    return $path;
                }
            }
        }

        return null;
    }

    /** meta.source ("photo"|"generated") of a stored seed URL, if any. */
    private function mediaSource(string $url): ?string
    {
        $path = Str::after($url, '/storage/');
        $media = MediaItem::where('path', $path)->where('disk', 'public')->first();
        $meta = $media?->meta;

        return is_array($meta) ? ($meta['source'] ?? null) : null;
    }

    /** Remove a superseded generated PNG + media row when a photo takes over. */
    private function dropStaleGenerated(string $folder, string $id, string $newExt): void
    {
        if ($newExt === 'png') {
            return;
        }

        $stale = $folder.'/'.$id.'.png';
        if (Storage::disk('public')->exists($stale)) {
            Storage::disk('public')->delete($stale);
        }

        MediaItem::where('path', $stale)->where('disk', 'public')->delete();
    }

    /**
     * Empty/placeholder URLs get filled; URLs pointing into our seed folder
     * are healed when the file vanished; anything else (custom uploads,
     * external URLs) is left alone.
     */
    private function needsFill(?string $url, string $folder): bool
    {
        $url = trim((string) $url);
        if ($url === '' || $url === '/placeholder.svg') {
            return true;
        }
        // A known-dead external service is not a "custom image": replace it
        // with local seed art so no row keeps a URL that 404s forever.
        if (SeederPreconditions::isDeadExternalImageUrl($url)) {
            return true;
        }
        if (! str_starts_with($url, '/storage/'.$folder.'/')) {
            return false;
        }

        return ! Storage::disk('public')->exists(Str::after($url, '/storage/'));
    }

    /** Live rows only (soft-deleted records are skipped). */
    private function rows(string $table, string $column)
    {
        $query = DB::table($table)->select($this->selectableColumns($table, $column));
        if (Schema::hasColumn($table, 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        return $query->get();
    }

    /** Prefer title, then name, when the table only carries one of them. */
    private function rowTitle(object $row): string
    {
        foreach (['title', 'name'] as $label) {
            if (property_exists($row, $label) && trim((string) $row->{$label}) !== '') {
                return (string) $row->{$label};
            }
        }

        return '';
    }

    /** id + image column + title/name + taxonomy link columns. */
    private function selectableColumns(string $table, string $column): array
    {
        $columns = ['id', $column];
        foreach (['title', 'name'] as $label) {
            if (Schema::hasColumn($table, $label)) {
                $columns[] = $label;
            }
        }

        // The category link drives the category-aware artwork.
        foreach (['category_id', 'service_category_id'] as $label) {
            if (Schema::hasColumn($table, $label)) {
                $columns[] = $label;
            }
        }

        return $columns;
    }

    /**
     * @param  array{bytes: string, ext: string, mime: string, width: int, height: int}  $image
     */
    private function mediaRow(
        string $relative,
        string $title,
        string $folder,
        string $eyebrow,
        array $image,
        bool $isPhoto,
    ): void {
        MediaItem::updateOrCreate(
            ['path' => $relative, 'disk' => 'public'],
            [
                'title' => mb_substr($title !== '' ? $title : $eyebrow, 0, 250),
                'file_name' => basename($relative),
                'mime_type' => $image['mime'],
                'size' => strlen($image['bytes']),
                'width' => $image['width'],
                'height' => $image['height'],
                'owner_type' => null,
                'owner_id' => null,
                'meta' => [
                    'folder' => Str::after($folder, 'seed/'),
                    'scope' => 'seed',
                    'design' => 2,
                    'source' => $isPhoto ? 'photo' : 'generated',
                ],
            ]
        );
    }
}
