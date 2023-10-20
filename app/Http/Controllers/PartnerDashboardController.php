<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use App\Models\Partner;
use App\Models\PartnerService;
use App\Models\Booking;
use App\Models\BookingService;

class PartnerDashboardController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-dashboard/cashflow",
     *      operationId="cashflowPartnerDashboard",
     *      tags={"Partner Dashboard"},
     *      summary="Show cashflow partner dashboard",
     *      description="Returns cashflow partner dashboard data",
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
     *      path="/partner-dashboard/appointment",
     *      operationId="appointmentPartnerDashboard",
     *      tags={"Partner Dashboard"},
     *      summary="Show appointment partner dashboard",
     *      description="Returns appointment partner dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.
                    <br> - Remove start_date & end_date for retrieve this month data.
                    <br> - Payment Type (1: credit_card, 2: apple_pay, 3: google_pay, 4: cash).
                    <br> - Remove payment_type for retrieve all data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="start_date", type="string", format="date", example="2023-07-01"),
     *              @OA\Property(property="end_date", type="string", format="date", example="2023-07-31"),
     *              @OA\Property(property="payment_type", type="number", format="integer", example="1"),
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
    public function appointment(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'start_date',
            'end_date',
            'payment_type',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $start_date = $requestData['start_date'] ?? null;
        $end_date = $requestData['end_date'] ?? null;
        $payment_type = $requestData['payment_type'] ?? null;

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
        $appointment_per_day = [];

        $total_appointment = BookingService::where('booking_service.soft_delete', 0)
            ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
            ->where('booking.id_partner', $id_partner)
            ->whereDate('booking.datetime', '>=', $start_date)
            ->whereDate('booking.datetime', '<=', $end_date)
            ->where('booking.status', '>=', 2)
            ->where('booking.status', '<=', 3)
            ->where(function ($q) use ($payment_type){
                $payment_type && $q->where('payment_type', $payment_type);
            })
            ->count();

        for($i = 0; $i < $number_end_date; $i++){
            $appointment = BookingService::where('booking_service.soft_delete', 0)
                ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                ->where('booking.id_partner', $id_partner)
                ->whereDate('booking.datetime', $start_date)
                ->where('booking.status', '>=', 2)
                ->where('booking.status', '<=', 3)
                ->where(function ($q) use ($payment_type){
                    $payment_type && $q->where('payment_type', $payment_type);
                })
                ->count();

            $data_day['appointment'] = $appointment; 
            $data_day['day'] = ($i + 1); 
            $data_day['date'] = $start_date->format('Y-m-d');
            $data_day['formatted_date'] = $start_date->format('d M');

            array_push($appointment_per_day, $data_day);
            $start_date = $start_date->addDays();
        }

        $data['total_appointment'] = $total_appointment;
        $data['appointment_per_day'] = $appointment_per_day;
        
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-dashboard/popularity",
     *      operationId="popularityPartnerDashboard",
     *      tags={"Partner Dashboard"},
     *      summary="Show popularity partner dashboard",
     *      description="Returns popularity partner dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.
                    <br> - Remove start_date & end_date for retrieve this month data.
                    <br> - Payment Type (1: credit_card, 2: apple_pay, 3: google_pay, 4: cash).
                    <br> - Remove payment_type for retrieve all data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="start_date", type="string", format="date", example="2023-07-01"),
     *              @OA\Property(property="end_date", type="string", format="date", example="2023-07-31"),
     *              @OA\Property(property="payment_type", type="number", format="integer", example="1"),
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
    public function popularity(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'start_date',
            'end_date',
            'payment_type',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $start_date = $requestData['start_date'] ?? null;
        $end_date = $requestData['end_date'] ?? null;
        $payment_type = $requestData['payment_type'] ?? null;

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

        $total_service = BookingService::where('booking_service.soft_delete', 0)
            ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
            ->where('booking.id_partner', $id_partner)
            ->whereDate('booking.datetime', '>=', $start_date)
            ->whereDate('booking.datetime', '<=', $end_date)
            ->where('booking.status', '>=', 2)
            ->where('booking.status', '<=', 3)
            ->where(function ($q) use ($payment_type){
                $payment_type && $q->where('booking.payment_type', $payment_type);
            })
            ->count();
        
        $partner_service = PartnerService::where('partner_service.soft_delete', 0)
            ->rightJoin('partner_category', 'partner_category.id_partner_category', '=', 'partner_service.id_partner_category')
            ->where('partner_category.id_partner', $id_partner)
            ->select([
                'partner_service.id_partner_service',
                'partner_service.name_service',
            ])
            ->get();

        foreach ($partner_service as $key => $value) {
            $total_popularity = BookingService::where('booking_service.soft_delete', 0)
                ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                ->where('booking.id_partner', $id_partner)
                ->whereDate('booking.datetime', '>=', $start_date)
                ->whereDate('booking.datetime', '<=', $end_date)
                ->where('booking.status', '>=', 2)
                ->where('booking.status', '<=', 3)
                ->where('booking_service.id_partner_service', $value->id_partner_service)
                ->where(function ($q) use ($payment_type){
                    $payment_type && $q->where('booking.payment_type', $payment_type);
                })
                ->count();

            $value['total_popularity'] = $total_popularity;
            $value['percentage'] = $total_popularity !== 0 ? round(($total_popularity / $total_service) * 100) : 0;
        }
        
        $data['total_service'] = $total_service;
        $data['partner_service'] = $partner_service;
        
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-dashboard/booking",
     *      operationId="bookingPartnerDashboard",
     *      tags={"Partner Dashboard"},
     *      summary="Show booking partner dashboard",
     *      description="Returns booking partner dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.
                    <br> - Remove limit for retrieve all data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="limit", type="number", format="integer", example="10"),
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
    public function booking(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'limit',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $limit = $requestData['limit'] ?? -1;

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        $data = Booking::where('soft_delete', 0)
            ->select([
                'id_booking','id_customer','id_staff','datetime','end_datetime','comment',
                'total_payment','status','booking_code','payment_type','payment_ref',
                DB::raw('DATE_FORMAT(booking.datetime, "%Y-%m-%d") as formatted_datetime')
            ])
            ->where('id_partner', $id_partner)
            ->with('Customer','Staff','ManyBookingService.OnePartnerService')
            ->orderBy('id_booking', 'DESC')
            ->limit($limit)
            ->get();
        
        return ResultHelpers::success($data, 200, true);
    }
}
