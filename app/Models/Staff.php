<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    protected $table = 'staff';
    protected $primaryKey = 'id_staff';
    protected $fillable = ['id_staff','id_partner','name','email','position','description',
        'star_rating','profile_icon','soft_delete'];
}
