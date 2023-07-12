<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PartnerCategory extends Model
{
    protected $table = 'partner_category';
    protected $primaryKey = 'id_partner_category';
    protected $fillable = ['id_partner_category','id_partner','id_category','color','soft_delete'];
}
