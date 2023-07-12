<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PartnerService extends Model
{
    protected $table = 'partner_service';
    protected $primaryKey = 'id_partner_service';
    protected $fillable = ['id_partner_service','name_service','id_partner_category','price','duration',
        'description','soft_delete'];
}
