<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PartnerHearAbout extends Model
{
    protected $table = 'partner_hear_about';
    protected $primaryKey = 'id_partner_hear_about';
    protected $fillable = ['id_partner_hear_about','id_partner','hear_about_kyue','soft_delete'];
}
