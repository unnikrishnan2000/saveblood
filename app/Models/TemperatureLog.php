<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class TemperatureLog extends Model
{
    protected $table = "temperature_logs";
    protected $fillable = [
        "refrigerator_id",
        "temperature",
        "recorded_at",
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'temperature' => 'float',
        ];
    }

    protected function status(): Attribute
    {
        return Attribute::get(function () {
            return match (true) {
                $this->temperature <= 6 => 'safe',
                $this->temperature <= 8 => 'warning',
                default => 'critical',
            };
        });
    }

    public function refrigerator()
    {
        return $this->belongsTo(Refrigerator::class);
    }
}
