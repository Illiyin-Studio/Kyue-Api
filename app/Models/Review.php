<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Awobaz\Compoships\Compoships;
use Carbon\Carbon;

class Review extends Model
{
    use Compoships;

    protected $table = 'review';
    protected $primaryKey = 'id_review';
    protected $fillable = ['id_review', 'id_customer', 'id_booking', 'star_rating', 'comment', 'soft_delete'];

    public function ReviewAsset(): HasMany
    {
        return $this->hasMany(ReviewAsset::class, 'id_review', 'id_review')->select([
            'id_review_asset', 'id_review', 'asset_url'
        ])->where('soft_delete', 0);
    }

    public function Customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'id_customer', 'id_customer')->select([
            'id_customer', 'fullname', 'profile_icon'
        ]);
    }
}
