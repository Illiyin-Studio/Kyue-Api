<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffSpecialization extends Model
{
    protected $table = 'staff_specialization';
    protected $primaryKey = 'id_staff_specialization';
    protected $fillable = ['id_staff_specialization','id_staff','id_partner_category','soft_delete'];

    public function PartnerCategory(): BelongsTo
    {
        return $this->belongsTo(PartnerCategory::class, 'id_partner_category', 'id_partner_category')->select([
            'id_partner_category','id_partner','id_category','color'
        ])->where('soft_delete', 0);
    }

    public function StaffDetail(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'id_staff', 'id_staff')->select([
            'id_staff','id_partner','name','email','position','description','star_rating','profile_icon'
        ])->where('soft_delete', 0);
    }

}
