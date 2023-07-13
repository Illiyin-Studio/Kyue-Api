<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffAvailability extends Model
{
    protected $table = 'staff_availability';
    protected $primaryKey = 'id_staff_availability';
    protected $fillable = ['id_staff_availability','id_staff','number_of_week','day','short_day',
        'start_time','end_time','status','soft_delete'];
}
