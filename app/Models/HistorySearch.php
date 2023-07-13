<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistorySearch extends Model
{
    protected $table = 'history_search';
    protected $primaryKey = 'id_history_search';
    protected $fillable = ['id_history_search','id_customer','history','soft_delete'];
}
