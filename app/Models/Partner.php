<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    protected $table = 'partner';
    protected $primaryKey = 'id_partner';
    protected $fillable = ['id_partner','email','company_name','address','postcode','city','country','fullname',
        'phone','password','latitude','longitude','balance','star_rating','status','email_code',
        'forgot_password','soft_delete'];

    public function PartnerAvailability(): HasMany
    {
        return $this->hasMany(PartnerAvailability::class, 'id_partner', 'id_partner')->select([
            'id_partner_availability','id_partner','number_of_week','day',
            'short_day','start_time','end_time','status'
        ]);
    }

    public function Staff(): HasMany
    {
        return $this->hasMany(Staff::class, 'id_partner', 'id_partner')->select([
            'id_staff','id_partner','name','email',
            'position','description','star_rating',
            'profile_icon'
        ]);
    }

    public function PartnerCategory(): HasMany
    {
        return $this->hasMany(PartnerCategory::class, 'id_partner', 'id_partner')->select([
            'id_partner_category','id_partner','id_category','color'
        ]);
    }
}
