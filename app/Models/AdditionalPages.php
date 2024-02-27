<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdditionalPages extends Model
{
    protected $table = 'additional_pages';
    protected $hidden = ['page'];
    protected $fillable = ['page', 'title', 'content'];
}
