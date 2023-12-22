<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use App\Models\Partner;
use App\Models\TransactionHistory;
use App\Models\WithdrawRequest;
use App\Models\Booking;

class PartnerWalletController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-wallet/show",
     *      operationId="partnerWallet",
     *      tags={"Partner Wallet"},
     *      summary="Show partner wallet",
     *      description="Returns partner wallet data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function show(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;

        if (!$id_partner) return ResultHelpers::errors('ID Partner is required.', 400, false);

        $partner = Partner::find($id_partner);
        if(!$partner) return ResultHelpers::errors('Booking not found.', 400, false);

        $balance = $partner->balance;
        $first_month = Carbon::now()->firstOfMonth();
        $end_month = $first_month->copy()->endOfMonth();

        $profit = TransactionHistory::where('id_partner', $id_partner)
            ->where('transaction_type', 1)
            ->sum('amount');
        $withdraw = TransactionHistory::where('id_partner', $id_partner)
            ->where('transaction_type', 2)
            ->sum('amount');

        $prev_balance = (($balance - $profit) - $withdraw);
        $prev_balance < 0 ? $prev_balance = 0 : null;
        if($profit > $withdraw){
            if($profit == 0) $percentage_profit = 0;
            else if($prev_balance == 0) $percentage_profit = 100;
            else $percentage_profit = round(($profit / $prev_balance) * 100);
        }else {
            $percentage_profit = 0;
        }
        
        $transaction_history = TransactionHistory::where('id_partner', $id_partner)
            ->select([
                'id_transaction_history',
                'id_booking',
                'amount',
                DB::raw('DATE_FORMAT(created_at, "%Y-%m-%d") as trasnsaction_date'),
                DB::raw('DATE_FORMAT(created_at, "%H:%i") as trasnsaction_time')
            ])
            ->with('Booking.Customer')
            ->orderBy('id_transaction_history', 'DESC')
            ->get();

        $data['balance'] = $balance;
        $data['prev_balance'] = $prev_balance;
        $data['percentage_profit'] = $percentage_profit;
        $data['transaction_history'] = $transaction_history;
        
        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-wallet/cashflow",
     *      operationId="cashflowPartnerWallet",
     *      tags={"Partner Wallet"},
     *      summary="Show cashflow partner wallet",
     *      description="Returns cashflow partner wallet data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.
                    <br> - Remove start_date & end_date for retrieve this month data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="start_date", type="string", format="date", example="2023-07-01"),
     *              @OA\Property(property="end_date", type="string", format="date", example="2023-07-31"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function cashflow(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'start_date',
            'end_date',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $start_date = $requestData['start_date'] ?? null;
        $end_date = $requestData['end_date'] ?? null;

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        if(!$start_date && !$end_date) {
            $start_date = Carbon::now()->firstOfMonth();
            $end_date = $start_date->copy()->endOfMonth();
        }else {
            $start_date && $start_date = Carbon::parse($start_date);
            $end_date && $end_date = Carbon::parse($end_date);

            if(!$start_date) $start_date = $end_date->copy();
            if(!$end_date) $end_date = $start_date->copy();
        }

        $number_date = $start_date->copy()->day;
        $number_end_date = $end_date->copy()->day;
        $earning_per_day = [];

        $total_earning = Booking::where('soft_delete', 0)
            ->where('id_partner', $id_partner)
            ->whereDate('datetime', '>=', $start_date)
            ->whereDate('datetime', '<=', $end_date)
            ->where('status', 3)
            ->sum('total_payment');

        for($i = 0; $i < $number_end_date; $i++){
            $earning_credit = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->whereDate('datetime', $start_date)
                ->where('status', 3)
                ->where('payment_type', 1)
                ->sum('total_payment'); 

            $earning_apple = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->whereDate('datetime', $start_date)
                ->where('status', 3)
                ->where('payment_type', 2)
                ->sum('total_payment'); 

            $earning_google = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->whereDate('datetime', $start_date)
                ->where('status', 3)
                ->where('payment_type', 3)
                ->sum('total_payment'); 

            $earning_cash = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->whereDate('datetime', $start_date)
                ->where('status', 3)
                ->where('payment_type', 4)
                ->sum('total_payment'); 

            $data_day['earning_credit'] = $earning_credit; 
            $data_day['earning_apple'] = $earning_apple; 
            $data_day['earning_google'] = $earning_google; 
            $data_day['earning_cash'] = $earning_cash; 
            $data_day['day'] = ($i + 1); 
            $data_day['date'] = $start_date->format('Y-m-d');
            $data_day['formatted_date'] = $start_date->format('d M');

            array_push($earning_per_day, $data_day);
            $start_date = $start_date->addDays();
        }

        $data['total_earning'] = $total_earning;
        $data['earning_per_day'] = $earning_per_day;
        
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-wallet/request-withdraw",
     *      operationId="requestWithdrawPartnerWallet",
     *      tags={"Partner Wallet"},
     *      summary="Request withdraw partner wallet",
     *      description="Returns request withdraw partner wallet data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>all payload</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="card_number", type="string", example="4298 1490 2256 0773"),
     *              @OA\Property(property="card_holder", type="string", example="Jeanice Mayoral"),
     *              @OA\Property(property="amount", type="number", format="float", example="50"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function requestWithdraw(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'card_number',
            'card_holder',
            'amount',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $card_number = $requestData['card_number'] ?? null;
        $card_holder = $requestData['card_holder'] ?? null;
        $amount = $requestData['amount'] ?? null;

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        if(!$card_number || !$card_holder || !$amount) return ResultHelpers::errors('card_number, card_holder & amount is required.', 400, false);
        if($amount > $partner->balance) return ResultHelpers::errors('Your balance is not enough for withdraw request.', 400, false);

        $partner->balance -= $amount;
        $partner->save();
        TransactionHistory::create([
            'id_partner' => $id_partner,
            'transaction_type' => 2,
            'amount' => $amount,
        ]);

        $data = new WithdrawRequest();
        $data->id_partner = $id_partner;
        $data->amount = $amount;
        $data->save();
        
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-wallet/approve-withdraw",
     *      operationId="approveWithdrawPartnerWallet",
     *      tags={"Partner Wallet"},
     *      summary="Approve withdraw partner wallet",
     *      description="Returns approve withdraw partner wallet data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_withdraw_request</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_withdraw_request", type="number", format="integer", example="1"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function approveWithdraw(Request $request)
    {
        $requestData = $request->only([
            'id_withdraw_request',
        ]);

        $id_withdraw_request = $requestData['id_withdraw_request'] ?? null;

        $data = WithdrawRequest::find($id_withdraw_request);
        if (!$data) return ResultHelpers::errors('Withdraw request data not found.', 400, false);
        
        $partner = Partner::find($data->id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        if($data->status == 0){
            $data->status = 1;
        }else if($data->status == 2) return ResultHelpers::errors('Withdraw request already rejected.', 400, false);

        $data->save();
        
        return ResultHelpers::success('Withdraw request approved.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-wallet/reject-withdraw",
     *      operationId="rejectWithdrawPartnerWallet",
     *      tags={"Partner Wallet"},
     *      summary="reject withdraw partner wallet",
     *      description="Returns reject withdraw partner wallet data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_withdraw_request</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_withdraw_request", type="number", format="integer", example="1"),
     *              @OA\Property(property="note", type="string", example="Card number not valid"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request"
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Server Error"
     *      )
     * )
     */
    public function rejectWithdraw(Request $request)
    {
        $requestData = $request->only([
            'id_withdraw_request',
            'note',
        ]);

        $id_withdraw_request = $requestData['id_withdraw_request'] ?? null;
        $note = $requestData['note'] ?? null;

        $data = WithdrawRequest::find($id_withdraw_request);
        if (!$data) return ResultHelpers::errors('Withdraw request data not found.', 400, false);
        
        $partner = Partner::find($data->id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        if($data->status == 0){
            TransactionHistory::create([
                'id_partner' => $data->id_partner,
                'transaction_type' => 3,
                'amount' => $data->amount,
            ]);

            $partner->balance += $data->amount;
            $data->status = 2;
            $data->note = $note;
        }else if($data->status == 1) return ResultHelpers::errors('Withdraw request already approved.', 400, false);

        $partner->save();
        $data->save();
        
        return ResultHelpers::success('Withdraw request rejected.', 200, true);
    }
}
