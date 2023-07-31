<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartnerServiceEmployee extends Model
{
    protected $table = 'partner_service_employee';
    protected $primaryKey = 'id_service_employee';
    protected $fillable = ['id_service_employee','id_partner_service','id_staff','soft_delete'];
}
