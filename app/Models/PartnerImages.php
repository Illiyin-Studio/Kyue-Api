<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PartnerImages extends Model
{
    protected $table = 'partner_images';
    protected $primaryKey = 'id_partner_images';
    protected $fillable = ['id_partner_images','id_partner','icon','soft_delete'];
}
