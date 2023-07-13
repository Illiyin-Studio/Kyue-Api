<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PartnerAvailability extends Model
{
    protected $table = 'partner_availability';
    protected $primaryKey = 'id_partner_availability';
    protected $fillable = ['id_partner_availability','id_partner','number_of_week','day','short_day',
        'start_time','end_time','status','soft_delete'];
}
