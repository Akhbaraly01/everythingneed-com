<?php

namespace Modules\Rides\Services;

use App\Services\Engines\ComposesPrices;

/**
 * Server-owned transport pricing.
 *
 * A client may ask for a quote, but it can never set one: every price in
 * the transportation vertical is computed here from the vertical, the
 * distance, the cargo, the hire duration, and the chosen service tier.
 *
 * Pricing model (Bolt / Uber / Booking.com style):
 *   base + (distance_km * per_km) + (hours * per_hour) + (weight_kg * per_kg)
 *   then scaled by the selected service tier multiplier and clamped to the
 *   tier's minimum. The provider can later send a counter-quote.
 */
class TransportPricingService
{
    use ComposesPrices;

    /**
     * The transport verticals and the rates that apply to each one.
     *
     * @return array<string, array{base: float, per_km: float, per_hour: float, per_kg: float, minimum: float, tiers: string[]}>
     */
    public static function verticals(): array
    {
        return config('rides.verticals', [
            'passenger-transport' => [
                'base' => 3.00, 'per_km' => 1.20, 'per_hour' => 12.00, 'per_kg' => 0.00, 'minimum' => 3.00,
                'tiers' => ['economy', 'standard', 'fast', 'premium'],
            ],
            'moving-services' => [
                'base' => 35.00, 'per_km' => 0.90, 'per_hour' => 18.00, 'per_kg' => 0.05, 'minimum' => 35.00,
                'tiers' => ['standard', 'fast', 'premium'],
            ],
            'delivery-logistics' => [
                'base' => 5.00, 'per_km' => 0.80, 'per_hour' => 8.00, 'per_kg' => 0.10, 'minimum' => 5.00,
                'tiers' => ['economy', 'standard', 'fast', 'drop'],
            ],
            'vehicle-equipment-hire' => [
                'base' => 40.00, 'per_km' => 0.70, 'per_hour' => 25.00, 'per_kg' => 0.00, 'minimum' => 40.00,
                'tiers' => ['standard', 'premium'],
            ],
            'flight-services' => [
                'base' => 80.00, 'per_km' => 1.10, 'per_hour' => 30.00, 'per_kg' => 0.08, 'minimum' => 80.00,
                'tiers' => ['standard', 'premium'],
            ],
        ]);
    }

    /**
     * The default vertical when a booking does not name one.
     */
    public static function defaultVertical(): string
    {
        return 'passenger-transport';
    }

    public static function isVertical(?string $serviceType): bool
    {
        return $serviceType !== null && $serviceType !== '' && array_key_exists($serviceType, self::verticals());
    }

    /**
     * The service tiers available for a given vertical.
     *
     * @return string[]
     */
    public static function tiersFor(string $serviceType): array
    {
        $vertical = self::isVertical($serviceType) ? $serviceType : self::defaultVertical();
        return self::verticals()[$vertical]['tiers'] ?? ['economy'];
    }

    /**
     * Compute the platform price for a booking.
     *
     * @param  string  $serviceType  the transport vertical
     * @param  string  $tier  the selected service tier
     * @param  float|null  $distanceKm  known distance; null means unknown
     * @param  float|null  $weightKg  cargo weight
     * @param  int  $quantity  number of items
     * @param  float  $hours  hire duration in hours
     * @return array{price: float, currency: string, service_type: string, tier: string, breakdown: array<string, float>, composition: array<string, float>}
     */
    public static function quote(
        string $serviceType,
        string $tier = 'economy',
        ?float $distanceKm = null,
        ?float $weightKg = null,
        int $quantity = 1,
        float $hours = 0.0,
    ): array {
        $vertical = self::isVertical($serviceType) ? $serviceType : self::defaultVertical();
        $rates = self::verticals()[$vertical];

        $tiers = config('rides.tiers', []);
        $tierCfg = $tiers[$tier] ?? $tiers['economy'] ?? ['multiplier' => 1.0, 'minimum' => $rates['minimum']];
        $multiplier = (float) ($tierCfg['multiplier'] ?? 1.0);
        $tierMinimum = (float) ($tierCfg['minimum'] ?? $rates['minimum']);

        $distance = max(0.0, (float) ($distanceKm ?? 0.0));
        $weight = max(0.0, (float) ($weightKg ?? 0.0));
        $quantity = max(1, $quantity);
        $hours = max(0.0, $hours);

        $breakdown = [
            'base' => round($rates['base'], 2),
            'distance' => round($distance * $rates['per_km'], 2),
            'duration' => round($hours * $rates['per_hour'], 2),
            'cargo' => round($weight * $rates['per_kg'], 2),
        ];

        $price = array_sum($breakdown);

        // A multi-item booking is not one item: scale the call-out by the
        // number of items, but never the distance.
        if ($quantity > 1) {
            $breakdown['base'] = round($rates['base'] * $quantity, 2);
            $price = array_sum($breakdown);
        }

        // Apply tier multiplier, then clamp to the higher of the tier minimum
        // and the vertical minimum. Final money composition is centralised.
        $price = $price * $multiplier;
        $price = max($tierMinimum, $rates['minimum'], $price);
        $composition = self::composePrice($price);

        return [
            'price' => $composition['total'],
            'currency' => (string) config('rides.currency', 'USD'),
            'service_type' => $vertical,
            'tier' => $tier,
            'breakdown' => $breakdown,
            'composition' => $composition,
        ];
    }
}
