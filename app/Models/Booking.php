<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'booking';
    protected $primaryKey = 'id_booking';
    protected $fillable = ['id_booking','id_customer','id_partner','id_staff','datetime','end_datetime',
        'comment','discount_code','total_discount','total_booking','total_payment','status',
        'booking_code','payment_ref','soft_delete'];
}
