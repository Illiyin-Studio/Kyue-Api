<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerCategory extends Model
{
    protected $table = 'partner_category';
    protected $primaryKey = 'id_partner_category';
    protected $fillable = ['id_partner_category','id_partner','id_category','color','soft_delete'];

    public function Categories(): HasOne
    {
        return $this->hasOne(Categories::class, 'id_category', 'id_category')->select([
            'id_category','category'
        ]);
    }

    public function PartnerService(): HasMany
    {
        return $this->hasMany(PartnerService::class, 'id_partner_category', 'id_partner_category')->select([
            'id_partner_service','id_partner_category','name_service','price',
            'duration','description'
        ]);
    }
}
