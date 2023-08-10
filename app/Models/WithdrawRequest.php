<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WithdrawRequest extends Model
{
    protected $table = 'withdraw_request';
    protected $primaryKey = 'id_withdraw_request';
    protected $fillable = ['id_withdraw_request','id_partner','amount','status','note','soft_delete'];
}
