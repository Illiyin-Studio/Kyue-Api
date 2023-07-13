<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SavedService extends Model
{
    protected $table = 'saved_service';
    protected $primaryKey = 'id_saved_service';
    protected $fillable = ['id_saved_service','id_customer','id_partner','soft_delete'];
}
