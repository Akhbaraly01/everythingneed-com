<?php

namespace Modules\Rides\Entities;

use App\Models\Model;

class Airport extends Model
{
    protected $table = 'airports';

    protected $casts = [
        'terminals' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
        'is_active' => 'boolean',
    ];

    /**
     * Signature matches App\Models\Model::scopeSearch so PHP does not reject
     * the override. Airports always search IATA / city / name / country;
     * $columns is accepted but intentionally unused.
     */
    public function scopeSearch($query, ?string $term, array $columns = ['name'])
    {
        if (! $term) {
            return $query;
        }

        $term = strtolower(trim($term));

        return $query->where(function ($q) use ($term) {
            $q->whereRaw('lower(iata_code) like ?', [$term.'%'])
                ->orWhereRaw('lower(city) like ?', ['%'.$term.'%'])
                ->orWhereRaw('lower(name) like ?', ['%'.$term.'%'])
                ->orWhereRaw('lower(country) like ?', ['%'.$term.'%']);
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Airports sharing this one's nearby_group, including itself. */
    public function nearbyCodes(): array
    {
        if (! $this->nearby_group) {
            return [$this->iata_code];
        }

        return static::query()
            ->where('nearby_group', $this->nearby_group)
            ->pluck('iata_code')
            ->all();
    }

    public function label(): string
    {
        return "{$this->city} ({$this->iata_code}) — {$this->name}";
    }
}
