<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReviewAsset extends Model
{
    protected $table = 'review_asset';
    protected $primaryKey = 'id_review_asset';
    protected $fillable = ['id_review_asset','id_review','asset_url','asset_path','soft_delete'];
}
