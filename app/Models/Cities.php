<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cities extends Model
{
    protected $table = 'cities';
    protected $primaryKey = 'id_city';
    protected $fillable = ['id_city','city','id_country','soft_delete'];

    public function Country(): HasOne
    {
        return $this->hasOne(Countries::class, 'id_country', 'id_country')->select([
            'id_country',
            'country',
            'phone_code',
            'icon',
        ]);
    }
}
