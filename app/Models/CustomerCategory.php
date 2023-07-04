<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerCategory extends Model
{
    protected $table = 'customer_category';
    protected $primaryKey = 'id_customer_category';
    protected $fillable = ['id_customer_category','id_customer','id_category','soft_delete'];
}
