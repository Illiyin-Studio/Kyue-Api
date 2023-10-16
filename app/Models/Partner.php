<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Partner extends Model
{
    protected $table = 'partner';
    protected $primaryKey = 'id_partner';
    protected $fillable = [
        'id_partner', 'uuid', 'email', 'company_name', 'address', 'postcode', 'city', 'country', 'fullname',
        'phone', 'birth', 'password', 'latitude', 'longitude', 'balance', 'star_rating', 'status', 'email_code', 'profile_icon',
        'forgot_password', 'token', 'soft_delete'
    ];

    public function PartnerAvailability(): HasMany
    {
        return $this->hasMany(PartnerAvailability::class, 'id_partner', 'id_partner')->select([
            'id_partner_availability', 'id_partner', 'number_of_week', 'day',
            'short_day', 'start_time', 'end_time', 'status'
        ]);
    }

    public function Staff(): HasMany
    {
        return $this->hasMany(Staff::class, 'id_partner', 'id_partner')->select([
            'id_staff', 'id_partner', 'name', 'email',
            'position', 'description', 'star_rating',
            'profile_icon'
        ]);
    }

    public function PartnerCategory(): HasMany
    {
        return $this->hasMany(PartnerCategory::class, 'id_partner', 'id_partner')->select([
            'id_partner_category', 'id_partner', 'id_category', 'color'
        ]);
    }

    public function AllReviews(): HasManyThrough
    {
        return $this->hasManyThrough(
            Review::class, // The related model (Review)
            Booking::class, // The intermediate model (Booking)
            'id_partner',   // Foreign key on the intermediate model (Booking)
            'id_booking',   // Foreign key on the related model (Review)
            'id_partner',   // Local key on the current model (Partner)
            'id_booking'    // Local key on the intermediate model (Booking)
        );
    }
    protected function ProfileIcon(): Attribute
    {
        if (property_exists((object)$this->attributes, 'profile_icon')) {
            if ($this->attributes['profile_icon']) {
                return Attribute::make(
                    get: fn ($value) => Storage::disk('public')->url($this->attributes['profile_icon']),
                );
            } else return Attribute::make(
                get: fn ($value) => null,
            );
        } else return Attribute::make(
            get: fn ($value) => null,
        );
    }
}
