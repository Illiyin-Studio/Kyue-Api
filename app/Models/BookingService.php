<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BookingService extends Model
{
    protected $table = 'booking_service';
    protected $primaryKey = 'id_booking_service';
    protected $fillable = ['id_booking_service','id_booking','id_partner_service','range_time','soft_delete'];

    public function OnePartnerService(): HasOne
    {
        return $this->hasOne(PartnerService::class, 'id_partner_service', 'id_partner_service')
        ->select(
            'id_partner_service','id_partner_category','name_service','price','duration','description'
        );
    }
}
