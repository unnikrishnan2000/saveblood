<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Enums\BloodBagStatus;

class BloodBag extends Model
{
    use SoftDeletes;

    protected $table = "blood_bags";
    protected $fillable = [
        "refrigerator_id",
        "bag_number",
        "blood_group",
        "donor_name",
        "collection_date",
        "expiry_date",
        "quantity_ml",
        "status",
        "created_by",
        "updated_by",
        "verified_by"
    ];

    protected function casts(): array
    {
        return [
            'status' => BloodBagStatus::class,
            'collection_date' => 'date',
            'expiry_date' => 'date',
        ];
    }

    protected function bloodGroup(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => strtoupper($value),
        );
    }

    protected function daysUntilExpiry(): Attribute
    {
        return Attribute::make(
            get: fn () => now()->startOfDay()->diffInDays($this->expiry_date, false),
        );
    }

    public function refrigerator()
    {
        return $this->belongsTo(Refrigerator::class);
    }
}
