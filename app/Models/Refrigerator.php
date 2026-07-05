<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Refrigerator extends Model
{
    use SoftDeletes;
    //
    protected $table = "refrigerators";
    protected $fillable = [
        "blood_bank_id",
        "name",
        "code",
        "min_safe_temp",
        "max_safe_temp",
        "created_by",
        "updated_by",
        "verified_by"
    ];
    public function bloodBags()
    {
        return $this->hasMany(BloodBag::class);
    }
    public function temperatureLogs()
    {
        return $this->hasMany(TemperatureLog::class);
    }
    public function bloodBank()
    {
        return $this->belongsTo(BloodBank::class);
    }
}
