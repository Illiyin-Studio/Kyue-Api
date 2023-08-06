<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StaffSpecialization extends Model
{
    protected $table = 'staff_specialization';
    protected $primaryKey = 'id_staff_specialization';
    protected $fillable = ['id_staff_specialization','id_staff','id_partner_category','soft_delete'];

    public function PartnerCategory(): HasOne
    {
        return $this->hasOne(PartnerCategory::class, 'id_partner_category', 'id_partner_category')->select([
            'id_partner_category','id_partner','id_category','color'
        ]);
    }

}
