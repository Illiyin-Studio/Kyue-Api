<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TransactionHistory extends Model
{
    protected $table = 'transaction_history';
    protected $primaryKey = 'id_transaction_history';
    protected $fillable = ['id_transaction_history','transaction_type','id_partner','id_booking','amount',
        'profit','soft_delete'];

    public function Booking(): HasOne
    {
        return $this->hasOne(Booking::class, 'id_booking', 'id_booking')->select([
            'id_booking','id_customer','datetime','total_payment'
        ]);
    }
}
