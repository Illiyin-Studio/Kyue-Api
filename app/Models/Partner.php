<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $table = 'partner';
    protected $primaryKey = 'id_partner';
    protected $fillable = ['id_partner','email','company_name','address','postcode','city','country','fullname',
        'phone','password','latitude','longitude','balance','star_rating','soft_delete'];
}
