<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class Categories extends Model
{
    protected $table = 'categories';
    protected $primaryKey = 'id_category';
    protected $fillable = ['id_category', 'category', 'icon', 'soft_delete'];

    protected function Icon(): Attribute
    {
        if (property_exists((object)$this->attributes, 'icon')) {
            if ($this->attributes['icon']) {
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['icon']),
                );
            } else return Attribute::make(
                get: fn ($value) => null,
            );
        } else return Attribute::make(
            get: fn ($value) => null,
        );
    }
}
