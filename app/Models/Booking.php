<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Awobaz\Compoships\Compoships;

class Booking extends Model
{
    use Compoships;

    protected $table = 'booking';
    protected $primaryKey = 'id_booking';
    protected $fillable = ['id_booking','id_customer','id_partner','id_staff','datetime','end_datetime',
        'comment','discount_code','total_discount','total_booking','total_payment','status',
        'booking_code','payment_type','payment_ref','soft_delete'];

    public function BookingService(): HasManyThrough
    {
        return $this->hasManyThrough(
            PartnerService::class,
            BookingService::class, 
            'id_booking',
            'id_partner_service',
            'id_booking',
            'id_booking',
        )->select([
            'partner_service.name_service',
            'partner_service.price',
            'partner_service.duration',
            'booking_service.range_time',
        ]);
    }

    public function MyReview(): HasOne
    {
        return $this->hasOne(
            Review::class, ['id_booking','id_customer'], ['id_booking','id_customer']
        )->select(
            'id_review','id_customer','id_booking','star_rating','comment'
        );
    }
}
