<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BloodBank extends Model
{
    use SoftDeletes;
    //
    protected $table = 'blood_banks';
    protected $fillable = [
        "name",
        "location",
        "contact_number",
        "created_by",
        "updated_by",
        "verified_by"
    ];
    public function refrigerators()
    {
        return $this->hasMany(Refrigerator::class);
    }
    public function users()
    {
        return $this->belongsToMany(User::class, "blood_bank_users", "blood_bank_id", "user_id");
    }
    public function bloodBags()
    {
        return $this->hasManyThrough(BloodBag::class, Refrigerator::class);
    }
    public function createdBy()
    {
        return $this->belongsTo(User::class, "created_by");
    }
    public function updatedBy()
    {
        return $this->belongsTo(User::class, "updated_by");
    }
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, "verified_by");
    }
}
