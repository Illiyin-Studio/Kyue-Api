<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingService extends Model
{
    protected $table = 'booking_service';
    protected $primaryKey = 'id_booking_service';
    protected $fillable = ['id_booking_service','id_booking','id_partner_service','range_time','soft_delete'];
}
