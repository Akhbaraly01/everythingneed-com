<?php

namespace Modules\Vehicles\Entities;

use App\Models\Model;
use Core\Support\HasSlug;

class VehicleType extends Model
{
    use HasSlug;

    protected $fillable = [
        'name',
        'slug',
        'code',
        'parent_id',
        'icon',
        'description',
        'default_attributes',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'default_attributes' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(VehicleType::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(VehicleType::class, 'parent_id')->orderBy('sort_order');
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'vehicle_type_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id')->orderBy('sort_order');
    }

    public function descendantIds(): array
    {
        $ids = [$this->id];
        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->descendantIds());
        }
        return $ids;
    }

    public function selfAndDescendantIds(): array
    {
        return $this->descendantIds();
    }
}
