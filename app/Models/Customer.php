<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class Customer extends Model
{
    protected $table = 'customer';
    protected $primaryKey = 'id_customer';
    protected $fillable = ['id_customer','uuid','fullname','email','phone','password','birth','profile_icon',
        'status','email_code','forgot_password','token','soft_delete'];

    protected function age(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($this->attributes['birth'])->diff(Carbon::now())->format('%y'),
        );
    }

    protected function ProfileIcon(): Attribute
    {
        if(property_exists((object)$this->attributes, 'profile_icon')){
            if($this->attributes['profile_icon']){
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['profile_icon']),
                );
            }else return Attribute::make(
                get: fn ($value) => null,
            );
        }else return Attribute::make(
            get: fn ($value) => null,
        );
    }
}
