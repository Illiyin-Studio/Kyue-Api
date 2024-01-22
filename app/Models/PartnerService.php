<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerService extends Model
{
    protected $table = 'partner_service';
    protected $primaryKey = 'id_partner_service';
    protected $fillable = [
        'id_partner_service', 'name_service', 'id_partner_category', 'price', 'duration',
        'description', 'soft_delete'
    ];

    public function Staff()
    {
        return $this->hasMany(Staff::class, 'id_partner_service')
            ->where('soft_delete', 0);
    }
}
