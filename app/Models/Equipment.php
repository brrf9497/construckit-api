<?php

namespace App\Models;

use App\Enums\EquipmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Equipment extends Model
{
    use HasFactory, SoftDeletes;

    public const TIME_ZONE = 'America/Santiago';

    protected $table = 'equipment';

    protected $fillable = [
        'internal_code', 'type', 'license_plate', 'brand', 'model',
        'current_hour_meter', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => EquipmentStatus::class,
            'current_hour_meter' => 'decimal:2',
        ];
    }

    public function fuelLoads(): HasMany
    {
        return $this->hasMany(FuelLoad::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }
}
