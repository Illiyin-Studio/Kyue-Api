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
use App\Models\TransactionHistory;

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
                    <br> - type (1: this week, 2: last week, 3: this month, 4: last month, 5: this year, 6: last year)
                    <br> - Remove type for retrieve all time data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="type", type="number", format="integer", example="1"),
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
            'type',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $type = $requestData['type'] ?? null;

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        if ($type == 1) {
            $start_date = Carbon::now()->startOfWeek();
            $end_date = $start_date->copy()->endOfWeek();
        } else if ($type == 2) {
            $start_date = Carbon::now()->subWeeks(1)->startOfWeek();
            $end_date = $start_date->copy()->endOfWeek();
        } else if ($type == 3) {
            $start_date = Carbon::now()->firstOfMonth();
            $end_date = $start_date->copy()->endOfMonth();
        } else if ($type == 4) {
            $start_date = Carbon::now()->subMonths(1)->firstOfMonth();
            $end_date = $start_date->copy()->endOfMonth();
        } else if ($type == 5) {
            $start_date = Carbon::now()->firstOfYear();
            $end_date = $start_date->copy()->endOfYear();
        } else if ($type == 6) {
            $start_date = Carbon::now()->subYears(1)->firstOfYear();
            $end_date = $start_date->copy()->endOfYear();
        } else {
            $first_booking = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->orderBy('created_at', 'ASC')
                ->first();

            if (!$first_booking) $start_date = Carbon::now()->firstOfYear();
            else $start_date = Carbon::parse($first_booking->created_at)->firstOfYear();
            $end_date = Carbon::now()->endOfYear();
        }

        if ($type == 1 || $type == 2) {
            $number_date = $start_date->copy()->day;
            $number_end_date = $end_date->copy()->day;
            $earnings = [];

            $total_earning = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->whereDate('datetime', '>=', $start_date)
                ->whereDate('datetime', '<=', $end_date)
                ->where('status', 3)
                ->sum('total_payment');

            $first_date = $start_date->copy();
            for ($i = $number_date; $i <= $number_end_date; $i++) {
                $earning_credit = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', $first_date)
                    ->where('status', 3)
                    ->where('payment_type', 1)
                    ->sum('total_payment');

                $earning_apple = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', $first_date)
                    ->where('status', 3)
                    ->where('payment_type', 2)
                    ->sum('total_payment');

                $earning_google = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', $first_date)
                    ->where('status', 3)
                    ->where('payment_type', 3)
                    ->sum('total_payment');

                $earning_cash = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', $first_date)
                    ->where('status', 3)
                    ->where('payment_type', 4)
                    ->sum('total_payment');

                $data_day['earning_credit'] = $earning_credit;
                $data_day['earning_apple'] = $earning_apple;
                $data_day['earning_google'] = $earning_google;
                $data_day['earning_cash'] = $earning_cash;
                $data_day['day'] = $i;
                $data_day['label'] = $first_date->copy()->format('d M');
                $data_day['date'] = $first_date->copy()->format('Y-m-d');

                array_push($earnings, $data_day);
                $first_date = $first_date->addDays();
            }
        } else if ($type == 3 || $type == 4) {
            $number_date = $start_date->copy()->weekOfMonth;
            $number_end_date = $end_date->copy()->weekOfMonth;
            $earnings = [];

            $total_earning = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->whereDate('datetime', '>=', $start_date)
                ->whereDate('datetime', '<=', $end_date)
                ->where('status', 3)
                ->sum('total_payment');

            $first_date = $start_date->copy();
            for ($i = $number_date; $i <= $number_end_date; $i++) {
                if ($i == 1) $first_date = $start_date->copy()->firstOfMonth();
                else $first_date = $first_date->startOfWeek();
                if ($i == $number_end_date) $last_date = $first_date->copy()->endOfWeek();
                else $last_date = $first_date->copy()->endOfWeek();

                $earning_credit = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 1)
                    ->sum('total_payment');

                $earning_apple = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 2)
                    ->sum('total_payment');

                $earning_google = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 3)
                    ->sum('total_payment');

                $earning_cash = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 4)
                    ->sum('total_payment');

                $data_week['earning_credit'] = $earning_credit;
                $data_week['earning_apple'] = $earning_apple;
                $data_week['earning_google'] = $earning_google;
                $data_week['earning_cash'] = $earning_cash;
                $data_week['week'] = $i;
                $data_week['label'] = 'Week ' . $i;
                $data_week['date'] = $first_date->copy()->format('Y-m-d');

                array_push($earnings, $data_week);
                $first_date = $first_date->addWeeks(1);
            }
        } else if ($type == 5 || $type == 6) {
            $number_date = $start_date->copy()->month;
            $number_end_date = $end_date->copy()->month;
            $earnings = [];

            $total_earning = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->whereDate('datetime', '>=', $start_date)
                ->whereDate('datetime', '<=', $end_date)
                ->where('status', 3)
                ->sum('total_payment');

            $first_date = $start_date->copy();
            for ($i = $number_date; $i <= $number_end_date; $i++) {
                $first_date = $first_date->firstOfMonth();
                $last_date = $first_date->copy()->endOfMonth();

                $earning_credit = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 1)
                    ->sum('total_payment');

                $earning_apple = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 2)
                    ->sum('total_payment');

                $earning_google = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 3)
                    ->sum('total_payment');

                $earning_cash = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 4)
                    ->sum('total_payment');

                $data_month['earning_credit'] = $earning_credit;
                $data_month['earning_apple'] = $earning_apple;
                $data_month['earning_google'] = $earning_google;
                $data_month['earning_cash'] = $earning_cash;
                $data_month['month'] = $i;
                $data_month['label'] = $first_date->copy()->format('M');
                $data_month['date'] = $first_date->copy()->format('Y-m-d');

                array_push($earnings, $data_month);
                $first_date = $first_date->addMonths(1);
            }
        } else {
            $number_date = $start_date->copy()->year;
            $number_end_date = $end_date->copy()->year;
            $earnings = [];

            $total_earning = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->whereDate('datetime', '>=', $start_date)
                ->whereDate('datetime', '<=', $end_date)
                ->where('status', 3)
                ->sum('total_payment');

            $first_date = $start_date->copy();
            for ($i = $number_date; $i <= $number_end_date; $i++) {
                $first_date = $first_date->firstOfYear();
                $last_date = $first_date->copy()->endOfYear();

                $earning_credit = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 1)
                    ->sum('total_payment');

                $earning_apple = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 2)
                    ->sum('total_payment');

                $earning_google = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 3)
                    ->sum('total_payment');

                $earning_cash = Booking::where('soft_delete', 0)
                    ->where('id_partner', $id_partner)
                    ->whereDate('datetime', '>=', $first_date)
                    ->whereDate('datetime', '<=', $last_date)
                    ->where('status', 3)
                    ->where('payment_type', 4)
                    ->sum('total_payment');

                $data_year['earning_credit'] = $earning_credit;
                $data_year['earning_apple'] = $earning_apple;
                $data_year['earning_google'] = $earning_google;
                $data_year['earning_cash'] = $earning_cash;
                $data_year['year'] = $i;
                $data_year['label'] = $first_date->copy()->format('Y');
                $data_year['date'] = $first_date->copy()->format('Y-m-d');

                array_push($earnings, $data_year);
                $first_date = $first_date->addYears(1);
            }
        }

        $data['total_earning'] = $total_earning;
        $data['earnings'] = $earnings;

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
                    <br> - Payment Type (1: credit_card, 2: apple_pay, 3: google_pay, 4: cash).
                    <br> - Remove payment_type for retrieve all data.
                    <br> - type (1: this week, 2: last week, 3: this month, 4: last month, 5: this year, 6: last year)
                    <br> - Remove type for retrieve all time data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="type", type="number", format="integer", example="1"),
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
            'type',
            'payment_type',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $type = $requestData['type'] ?? null;
        $payment_type = $requestData['payment_type'] ?? null;

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        if ($type == 1) {
            $start_date = Carbon::now()->startOfWeek();
            $end_date = $start_date->copy()->endOfWeek();
        } else if ($type == 2) {
            $start_date = Carbon::now()->subWeeks(1)->startOfWeek();
            $end_date = $start_date->copy()->endOfWeek();
        } else if ($type == 3) {
            $start_date = Carbon::now()->firstOfMonth();
            $end_date = $start_date->copy()->endOfMonth();
        } else if ($type == 4) {
            $start_date = Carbon::now()->subMonths(1)->firstOfMonth();
            $end_date = $start_date->copy()->endOfMonth();
        } else if ($type == 5) {
            $start_date = Carbon::now()->firstOfYear();
            $end_date = $start_date->copy()->endOfYear();
        } else if ($type == 6) {
            $start_date = Carbon::now()->subYears(1)->firstOfYear();
            $end_date = $start_date->copy()->endOfYear();
        } else {
            $first_booking = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->orderBy('created_at', 'ASC')
                ->first();

            if (!$first_booking) $start_date = Carbon::now()->firstOfYear();
            else $start_date = Carbon::parse($first_booking->created_at)->firstOfYear();
            $end_date = Carbon::now()->endOfYear();
        }

        if ($type == 1 || $type == 2) {
            $number_date = $start_date->copy()->day;
            $number_end_date = $end_date->copy()->day;
            $appointments = [];

            $total_appointment = BookingService::where('booking_service.soft_delete', 0)
                ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                ->where('booking.id_partner', $id_partner)
                ->whereDate('booking.datetime', '>=', $start_date)
                ->whereDate('booking.datetime', '<=', $end_date)
                ->where('booking.status', '>=', 2)
                ->where('booking.status', '<=', 3)
                ->where(function ($q) use ($payment_type) {
                    $payment_type && $q->where('payment_type', $payment_type);
                })
                ->count();

            $first_date = $start_date->copy();
            for ($i = $number_date; $i <= $number_end_date; $i++) {
                $appointment = BookingService::where('booking_service.soft_delete', 0)
                    ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                    ->where('booking.id_partner', $id_partner)
                    ->whereDate('booking.datetime', $first_date)
                    ->where('booking.status', '>=', 2)
                    ->where('booking.status', '<=', 3)
                    ->where(function ($q) use ($payment_type) {
                        $payment_type && $q->where('payment_type', $payment_type);
                    })
                    ->count();

                $data_day['appointment'] = $appointment;
                $data_day['day'] = $i;
                $data_day['label'] = $first_date->format('d M');
                $data_day['date'] = $first_date->format('Y-m-d');

                array_push($appointments, $data_day);
                $first_date = $first_date->addDays();
            }
        } else if ($type == 3 || $type == 4) {
            $number_date = $start_date->copy()->weekOfMonth;
            $number_end_date = $end_date->copy()->weekOfMonth;
            $appointments = [];

            $total_appointment = BookingService::where('booking_service.soft_delete', 0)
                ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                ->where('booking.id_partner', $id_partner)
                ->whereDate('booking.datetime', '>=', $start_date)
                ->whereDate('booking.datetime', '<=', $end_date)
                ->where('booking.status', '>=', 2)
                ->where('booking.status', '<=', 3)
                ->where(function ($q) use ($payment_type) {
                    $payment_type && $q->where('payment_type', $payment_type);
                })
                ->count();

            $first_date = $start_date->copy();
            for ($i = $number_date; $i <= $number_end_date; $i++) {
                if ($i == 1) $first_date = $start_date->copy()->firstOfMonth();
                else $first_date = $first_date->startOfWeek();
                if ($i == $number_end_date) $last_date = $first_date->copy()->endOfWeek();
                else $last_date = $first_date->copy()->endOfWeek();

                $appointment = BookingService::where('booking_service.soft_delete', 0)
                    ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                    ->where('booking.id_partner', $id_partner)
                    ->whereDate('booking.datetime', '>=', $first_date)
                    ->whereDate('booking.datetime', '<=', $last_date)
                    ->where('booking.status', '>=', 2)
                    ->where('booking.status', '<=', 3)
                    ->where(function ($q) use ($payment_type) {
                        $payment_type && $q->where('payment_type', $payment_type);
                    })
                    ->count();

                $data_week['appointment'] = $appointment;
                $data_week['week'] = $i;
                $data_week['label'] = 'Week ' . $i;
                $data_week['date'] = $first_date->format('Y-m-d');

                array_push($appointments, $data_week);
                $first_date = $first_date->addWeeks(1);
            }
        } else if ($type == 5 || $type == 6) {
            $number_date = $start_date->copy()->month;
            $number_end_date = $end_date->copy()->month;
            $appointments = [];

            $total_appointment = BookingService::where('booking_service.soft_delete', 0)
                ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                ->where('booking.id_partner', $id_partner)
                ->whereDate('booking.datetime', '>=', $start_date)
                ->whereDate('booking.datetime', '<=', $end_date)
                ->where('booking.status', '>=', 2)
                ->where('booking.status', '<=', 3)
                ->where(function ($q) use ($payment_type) {
                    $payment_type && $q->where('payment_type', $payment_type);
                })
                ->count();

            $first_date = $start_date->copy();
            for ($i = $number_date; $i <= $number_end_date; $i++) {
                $first_date = $first_date->firstOfMonth();
                $last_date = $first_date->copy()->endOfMonth();

                $appointment = BookingService::where('booking_service.soft_delete', 0)
                    ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                    ->where('booking.id_partner', $id_partner)
                    ->whereDate('booking.datetime', '>=', $first_date)
                    ->whereDate('booking.datetime', '<=', $last_date)
                    ->where('booking.status', '>=', 2)
                    ->where('booking.status', '<=', 3)
                    ->where(function ($q) use ($payment_type) {
                        $payment_type && $q->where('payment_type', $payment_type);
                    })
                    ->count();

                $data_month['appointment'] = $appointment;
                $data_month['month'] = $i;
                $data_month['label'] = $first_date->copy()->format('M');
                $data_month['date'] = $first_date->format('Y-m-d');

                array_push($appointments, $data_month);
                $first_date = $first_date->addMonths(1);
            }
        } else {
            $number_date = $start_date->copy()->year;
            $number_end_date = $end_date->copy()->year;
            $appointments = [];

            $total_appointment = BookingService::where('booking_service.soft_delete', 0)
                ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                ->where('booking.id_partner', $id_partner)
                ->whereDate('booking.datetime', '>=', $start_date)
                ->whereDate('booking.datetime', '<=', $end_date)
                ->where('booking.status', '>=', 2)
                ->where('booking.status', '<=', 3)
                ->where(function ($q) use ($payment_type) {
                    $payment_type && $q->where('payment_type', $payment_type);
                })
                ->count();

            $first_date = $start_date->copy();
            for ($i = $number_date; $i <= $number_end_date; $i++) {
                $first_date = $first_date->firstOfYear();
                $last_date = $first_date->copy()->endOfYear();

                $appointment = BookingService::where('booking_service.soft_delete', 0)
                    ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
                    ->where('booking.id_partner', $id_partner)
                    ->whereDate('booking.datetime', '>=', $first_date)
                    ->whereDate('booking.datetime', '<=', $last_date)
                    ->where('booking.status', '>=', 2)
                    ->where('booking.status', '<=', 3)
                    ->where(function ($q) use ($payment_type) {
                        $payment_type && $q->where('payment_type', $payment_type);
                    })
                    ->count();

                $data_year['appointment'] = $appointment;
                $data_year['year'] = $i;
                $data_year['label'] = $first_date->copy()->format('Y');
                $data_year['date'] = $first_date->format('Y-m-d');

                array_push($appointments, $data_year);
                $first_date = $first_date->addYears(1);
            }
        }

        $data['total_appointment'] = $total_appointment;
        $data['appointments'] = $appointments;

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
                    <br> - Payment Type (1: credit_card, 2: apple_pay, 3: google_pay, 4: cash).
                    <br> - Remove payment_type for retrieve all data.
                    <br> - type (1: this week, 2: last week, 3: this month, 4: last month, 5: this year, 6: last year)
                    <br> - Remove type for retrieve all time data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="type", type="number", format="integer", example="1"),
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
            'type',
            'payment_type',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $type = $requestData['type'] ?? null;
        $payment_type = $requestData['payment_type'] ?? null;

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        if ($type == 1) {
            $start_date = Carbon::now()->startOfWeek();
            $end_date = $start_date->copy()->endOfWeek();
        } else if ($type == 2) {
            $start_date = Carbon::now()->subWeeks(1)->startOfWeek();
            $end_date = $start_date->copy()->endOfWeek();
        } else if ($type == 3) {
            $start_date = Carbon::now()->firstOfMonth();
            $end_date = $start_date->copy()->endOfMonth();
        } else if ($type == 4) {
            $start_date = Carbon::now()->subMonths(1)->firstOfMonth();
            $end_date = $start_date->copy()->endOfMonth();
        } else if ($type == 5) {
            $start_date = Carbon::now()->firstOfYear();
            $end_date = $start_date->copy()->endOfYear();
        } else if ($type == 6) {
            $start_date = Carbon::now()->subYears(1)->firstOfYear();
            $end_date = $start_date->copy()->endOfYear();
        } else {
            $first_booking = Booking::where('soft_delete', 0)
                ->where('id_partner', $id_partner)
                ->orderBy('created_at', 'ASC')
                ->first();

            if (!$first_booking) $start_date = Carbon::now()->firstOfYear();
            else $start_date = Carbon::parse($first_booking->created_at)->firstOfYear();
            $end_date = Carbon::now()->endOfYear();
        }

        $total_service = BookingService::where('booking_service.soft_delete', 0)
            ->rightJoin('booking', 'booking.id_booking', '=', 'booking_service.id_booking')
            ->where('booking.id_partner', $id_partner)
            ->whereDate('booking.datetime', '>=', $start_date)
            ->whereDate('booking.datetime', '<=', $end_date)
            ->where('booking.status', '>=', 2)
            ->where('booking.status', '<=', 3)
            ->where(function ($q) use ($payment_type) {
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
                ->where(function ($q) use ($payment_type) {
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
                'id_booking', 'id_customer', 'id_staff', 'datetime', 'end_datetime', 'comment',
                'total_payment', 'status', 'booking_code', 'payment_type', 'payment_ref',
                DB::raw('DATE_FORMAT(booking.datetime, "%Y-%m-%d") as formatted_datetime')
            ])
            ->where('id_partner', $id_partner)
            ->with('Customer', 'Staff', 'ManyBookingService.OnePartnerService')
            ->orderBy('id_booking', 'DESC')
            ->limit($limit)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-dashboard/recent-transaction",
     *      operationId="recentTransactionPartnerDashboard",
     *      tags={"Partner Dashboard"},
     *      summary="Show recent transaction partner dashboard",
     *      description="Returns recent transaction partner dashboard data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.
                    <br> - transaction_type (1: From Booking, 2: Withdraw, 3: Withdraw Rejected)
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
    public function recentTransaction(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'limit',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $limit = $requestData['limit'] ?? 10;

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        $data = TransactionHistory::where('soft_delete', 0)
            ->select([
                'id_transaction_history', 'transaction_type', 'id_partner', 'id_booking', 'amount',
                'profit', 'created_at',
                DB::raw('DATE_FORMAT(created_at, "%Y-%m-%d") as formatted_datetime'),
                DB::raw('(amount + profit) as total_amount')
            ])
            ->where('id_partner', $id_partner)
            ->with('Booking.Customer')
            ->orderBy('created_at', 'DESC')
            ->limit($limit)
            ->get();

        return ResultHelpers::success($data, 200, true);
    }
}
