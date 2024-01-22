<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Staff extends Model
{
    protected $table = 'staff';
    protected $primaryKey = 'id_staff';
    protected $fillable = [
        'id_staff', 'id_partner', 'name', 'email', 'position', 'description',
        'star_rating', 'profile_icon', 'soft_delete'
    ];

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

    public function StaffAvailability(): HasMany
    {
        return $this->hasMany(StaffAvailability::class, 'id_staff', 'id_staff')->select([
            'id_staff_availability', 'id_staff', 'number_of_week', 'day',
            'short_day', 'start_time', 'end_time', 'status'
        ])->where('soft_delete', 0);
    }

    public function StaffSpecialization(): HasMany
    {
        return $this->hasMany(StaffSpecialization::class, 'id_staff', 'id_staff')->select([
            'id_staff_specialization', 'id_staff', 'id_partner_category'
        ])->where('soft_delete', 0);
    }
}
