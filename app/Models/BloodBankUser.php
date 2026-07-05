<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodBankUser extends Model
{
    //
    protected $table = "blood_bank_users";
    protected $fillable = [
        "blood_bank_id",
        "user_id",
        "created_by",
        "updated_by",
        "verified_by"
    ];
    public function bloodBank()
    {
        return $this->belongsTo(BloodBank::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
