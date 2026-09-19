<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BdDistrict extends Model
{
    public $timestamps = false;
    protected $table = 'bd_districts';
    protected $fillable = ['id', 'name', 'bn_name'];

    public function upazilas(): HasMany
    {
        return $this->hasMany(BdUpazila::class, 'district_id');
    }
}
