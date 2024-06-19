<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Awobaz\Compoships\Compoships;

class Booking extends Model
{
    use Compoships;

    protected $table = 'booking';
    protected $primaryKey = 'id_booking';
    protected $fillable = [
        'id_booking', 'uuid', 'id_customer', 'id_partner', 'id_staff', 'datetime', 'end_datetime',
        'comment', 'discount_code', 'total_discount', 'total_booking', 'tax', 'fee', 'total_payment', 'status',
        'booking_code', 'payment_type', 'payment_ref', 'notification', 'soft_delete'
    ];

    public function BookingService(): HasManyThrough
    {
        return $this->hasManyThrough(
            PartnerService::class,
            BookingService::class,
            'id_booking',
            'id_partner_service',
            'id_booking',
            'id_partner_service',
        )->select([
            'partner_service.id_partner_service',
            'partner_service.name_service',
            'partner_service.price',
            'partner_service.duration',
            'booking_service.range_time',
        ]);
    }

    public function ManyBookingService(): HasMany
    {
        return $this->hasMany(BookingService::class, 'id_booking', 'id_booking')
            ->select(['id_booking_service', 'id_booking', 'id_partner_service', 'range_time'])
            ->where('soft_delete', 0);
    }

    public function Customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'id_customer', 'id_customer')
            ->select(
                'id_customer',
                'fullname',
                'email',
                'phone',
                'birth',
                'profile_icon'
            );
    }

    public function Partner(): HasOne
    {
        return $this->hasOne(Partner::class, 'id_partner', 'id_partner')
            ->select(
                'id_partner',
                'uuid',
                'email',
                'company_name',
                'address',
                'about',
                'fullname',
                'profile_icon',
                'cancellation_policy',
                'other_policy',
            );
    }

    public function MyReview(): HasOne
    {
        return $this->hasOne(Review::class, 'id_booking', 'id_booking')
            ->select(
                'id_review',
                'id_customer',
                'id_booking',
                'star_rating',
                'comment',
                'created_at'
            );
    }

    public function Staff(): HasOne
    {
        return $this->hasOne(Staff::class, 'id_staff', 'id_staff')
            ->select(
                'id_staff',
                'name',
                'email',
                'position',
                'description',
                'star_rating',
                'profile_icon'
            );
    }
}
