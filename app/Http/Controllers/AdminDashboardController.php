<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use Doctrine\Common\Annotations\Annotation\Required;
use Illuminate\Http\Request;
use Carbon\Carbon;
use DB;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\AuthenticationToken;

class AdminDashboardController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-dashboard/summary",
     *      operationId="summaryAdminDashboard",
     *      tags={"Admin Dashboard"},
     *      summary="Show Summary Admin Dashboard",
     *      description="Returns summary total Booking, total Revenue and total Customer",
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

    public function summary()
    {
        $summary = [
            'total_booking'  => '',
            'total_revenue' => '',
            'total_customer' => ''
        ];
        $booking = Booking::where('soft_delete', 0)->get();
        $revenue = Booking::where('soft_delete', 0)->pluck('total_payment');
        $customer = Customer::where('soft_delete', 0)->get();
        $totalRevenue = 0;
        foreach ($revenue as $item) {
            $totalRevenue += $item;
        }
        $summary['total_booking'] = count($booking);
        $summary['total_revenue'] = $totalRevenue;
        $summary['total_customer'] = count($customer);

        return ResultHelpers::success($summary, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-dashboard/booking-list-month",
     *      operationId="bookingListMonthAdminDashboard",
     *      tags={"Admin Dashboard"},
     *      summary="Show booking list month Admin Dashboard",
     *      description="Returns booking list data by month",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>year</b> is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="year", type="string", example="2023"),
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

    public function bookingListMonth(Request $request)
    {
        $requestData = $request->only([
            'year',
        ]);

        $year = $requestData['year'] ?? null;
        if (!$year) return ResultHelpers::errors('Year field is required.', 400, false);

        $bookingList = [
            'January' =>  '',
            'February' => '',
            'March' => '',
            'April' => '',
            'May' => '',
            'June' => '',
            'July' => '',
            'August' => '',
            'September' => '',
            'October' => '',
            'November' => '',
            'December' => ''
        ];

        foreach ($bookingList as $month => $value) {
            $monthNumber = array_search($month, array_keys($bookingList)) + 1;
            $totalData = Booking::where('soft_delete', 0)
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $monthNumber)
                ->count();
            $bookingList[$month] = $totalData;
        }

        return ResultHelpers::success($bookingList, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/admin-dashboard/revenue-list-month",
     *      operationId="revenueListMonthAdminDashboard",
     *      tags={"Admin Dashboard"},
     *      summary="Show revenue list month Admin Dashboard",
     *      description="Returns revenue list data by month",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>year</b> is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="year", type="string", example="2023"),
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


    public function revenueListMonth(Request $request)
    {
        $requestData = $request->only([
            'year',
        ]);

        $year = $requestData['year'] ?? null;
        if (!$year) return ResultHelpers::errors('Year field is required.', 400, false);

        $bookingList = [
            'January' =>  '',
            'February' => '',
            'March' => '',
            'April' => '',
            'May' => '',
            'June' => '',
            'July' => '',
            'August' => '',
            'September' => '',
            'October' => '',
            'November' => '',
            'December' => ''
        ];

        $total_revenue = 0;
        foreach ($bookingList as $month => $value) {
            $monthNumber = array_search($month, array_keys($bookingList)) + 1;
            $totalPayment = Booking::where('soft_delete', 0)
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $monthNumber)
                ->sum('total_payment');
            $totalPayment = round($totalPayment, 2);

            $total_revenue += $totalPayment;
            $bookingList[$month] = $totalPayment;
        }

        $last_year = Carbon::parse($year . '-01-01')->subYears(1);
        $revenue_last_year = Booking::where('soft_delete', 0)
            ->whereYear('created_at', $last_year->copy()->year)
            ->sum('total_payment');
        $revenue_last_year = round($revenue_last_year, 2);

        if ($total_revenue >= $revenue_last_year) {
            $difference = $total_revenue - $revenue_last_year;
            if ($total_revenue == 0) $percentage = 0;
            else if ($revenue_last_year == 0) $percentage = 100;
            else $percentage = round(($total_revenue / $revenue_last_year) * 100);
            $data['difference_value'] = $difference;
            $data['difference_label'] = 'more than last month';
            $data['percentage'] = $percentage;
        } else {
            $difference = $revenue_last_year - $total_revenue;
            if ($total_revenue == 0) $percentage = -100;
            else $percentage = 0 - round(($total_revenue / $revenue_last_year) * 100);
            $data['difference_value'] = $difference;
            $data['difference_label'] = 'less than last month';
            $data['percentage'] = $percentage;
        }

        $data['booking_list'] = $bookingList;
        return ResultHelpers::success($data, 200, true);
    }


    /**
     * @OA\Post(
     *      path="/admin-dashboard/customer-by-status",
     *      operationId="customerByStatus",
     *      tags={"Admin Dashboard"},
     *      summary="Show yearly customer data by status",
     *      description="Returns customer data by status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - empty the <b>status</b> parameter to show all customer <br>
                - <b>year</b> is required
                - status : <b>active</b> = customer active data,<br>
                <b>nonactive</b> = customer nonactive data",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="year", type="int", example="2023"),
     *              @OA\Property(property="status", type="string", example="active"),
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


    public function customerByStatus(Request $request)
    {
        $requestData = $request->only([
            'status',
        ]);
        $status = $requestData['status'] ?? null;
        $year = $requestData['year'] ?? null;

        if ($status == 'active') {
            $status = 0;
        } else if ($status == 'nonactive') {
            $status = 1;
        }

        $bookingList = [
            'January' =>  '',
            'February' => '',
            'March' => '',
            'April' => '',
            'May' => '',
            'June' => '',
            'July' => '',
            'August' => '',
            'September' => '',
            'October' => '',
            'November' => '',
            'December' => ''
        ];

        foreach ($bookingList as $month => $value) {
            $monthNumber = array_search($month, array_keys($bookingList)) + 1;
            if (!empty($status)) {
                $totalPayment = Booking::where('soft_delete', $status)
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $monthNumber)
                    ->sum('total_payment');
                $bookingList[$month] = $totalPayment;
            } else {
                $totalPayment = Booking::whereMonth('created_at', $monthNumber)->sum('total_payment');
                $bookingList[$month] = $totalPayment;
            }
        }

        return ResultHelpers::success($bookingList, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-dashboard/registered",
     *      operationId="registeredAdminDashboard",
     *      tags={"Admin Dashboard"},
     *      summary="Show Registered Admin Dashboard",
     *      description="Returns registered Customer",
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

    public function registered()
    {
        $now = Carbon::now();
        $first_of_week = $now->copy()->startOfWeek();
        $last_week = $first_of_week->copy()->subDays(7);
        $day_now = $first_of_week->copy();

        $weekly_registered = [];
        $total_registered = 0;
        for ($i = 0; $i < 7; $i++) {
            $customer = Customer::whereDate('created_at', $day_now->copy()->toDateString())
                ->where('soft_delete', 0)
                ->count();

            $total_registered += $customer;

            $result['date'] = $day_now->copy()->toDateString();
            $result['day'] = $day_now->copy()->format('l');
            $result['total'] = $customer;

            array_push($weekly_registered, $result);
            $day_now = $day_now->addDays(1);
        }

        $total_registered_last_week = Customer::whereDate('created_at', '>=', $last_week->copy()->startOfWeek()->toDateString())
            ->whereDate('created_at', '<=', $last_week->copy()->endOfWeek()->toDateString())
            ->where('soft_delete', 0)
            ->count();

        if ($total_registered > $total_registered_last_week) {
            $registered_percentage = $total_registered_last_week > 0 ? round(($total_registered / $total_registered_last_week) * 100) : 100;
            $registered_percentage > 100 ? $registered_percentage = 100 : null;
        } else if ($total_registered_last_week > $total_registered) {
            $registered_percentage = $total_registered > 0 ? round(($total_registered / $total_registered_last_week) * 100) : 100;
            $registered_percentage > 100 ? $registered_percentage = 100 : null;
            $registered_percentage = 0 - $registered_percentage;
        } else $registered_percentage = 0;

        if ($total_registered >= $total_registered_last_week) {
            $difference = $total_registered - $total_registered_last_week;
            $data['difference_value'] = $difference;
            $data['difference_label'] = 'more registered users than last week';
        } else {
            $difference = $total_registered_last_week - $total_registered;
            $data['difference_value'] = $difference;
            $data['difference_label'] = 'fewer registered users than last week';
        }

        $data['total_registered'] = $total_registered;
        $data['total_registered_last_week'] = $total_registered_last_week;
        $data['registered_percentage'] = $registered_percentage;
        $data['weekly'] = $weekly_registered;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-dashboard/loggedin",
     *      operationId="loggedinAdminDashboard",
     *      tags={"Admin Dashboard"},
     *      summary="Show Loggedin Admin Dashboard",
     *      description="Returns loggedin Customer",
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

    public function loggedin()
    {
        $now = Carbon::now();
        $first_of_week = $now->copy()->startOfWeek();
        $last_week = $first_of_week->copy()->subDays(7);
        $day_now = $first_of_week->copy();

        $weekly_loggedin = [];
        $total_loggedin = 0;
        for ($i = 0; $i < 7; $i++) {
            $customer = AuthenticationToken::where('user_auth', 'LIKE', 'customer-%')
                ->whereDate('created_at', $day_now->copy()->toDateString())
                ->where('soft_delete', 0)
                ->groupBy('user_auth')
                ->get()
                ->count();

            $total_loggedin += $customer;

            $result['date'] = $day_now->copy()->toDateString();
            $result['day'] = $day_now->copy()->format('l');
            $result['total'] = $customer;

            array_push($weekly_loggedin, $result);
            $day_now = $day_now->addDays(1);
        }

        $total_loggedin_last_week = AuthenticationToken::where('user_auth', 'LIKE', 'customer-%')
            ->whereDate('created_at', '>=', $last_week->copy()->startOfWeek()->toDateString())
            ->whereDate('created_at', '<=', $last_week->copy()->endOfWeek()->toDateString())
            ->where('soft_delete', 0)
            ->groupBy('user_auth')
            ->groupBy(DB::raw('Date(created_at)'))
            ->get()
            ->count();

        if ($total_loggedin > $total_loggedin_last_week) {
            $loggedin_percentage = $total_loggedin_last_week > 0 ? round(($total_loggedin / $total_loggedin_last_week) * 100) : 100;
            $loggedin_percentage > 100 ? $loggedin_percentage = 100 : null;
        } else if ($total_loggedin_last_week > $total_loggedin) {
            $loggedin_percentage = $total_loggedin > 0 ? round(($total_loggedin / $total_loggedin_last_week) * 100) : 100;
            $loggedin_percentage > 100 ? $loggedin_percentage = 100 : null;
            $loggedin_percentage = 0 - $loggedin_percentage;
        } else $loggedin_percentage = 0;

        if ($total_loggedin >= $total_loggedin_last_week) {
            $difference = $total_loggedin - $total_loggedin_last_week;
            $data['difference_value'] = $difference;
            $data['difference_label'] = 'more logged in than last week';
        } else {
            $difference = $total_loggedin_last_week - $total_loggedin;
            $data['difference_value'] = $difference;
            $data['difference_label'] = 'fewer logged in than last week';
        }

        $data['total_loggedin'] = $total_loggedin;
        $data['total_loggedin_last_week'] = $total_loggedin_last_week;
        $data['loggedin_percentage'] = $loggedin_percentage;
        $data['weekly'] = $weekly_loggedin;

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-dashboard/nonactive",
     *      operationId="nonactiveAdminDashboard",
     *      tags={"Admin Dashboard"},
     *      summary="Show Nonactive Admin Dashboard",
     *      description="Returns Nonactive Customer",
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

    public function nonactive()
    {
        $now = Carbon::now();
        $first_of_week = $now->copy()->startOfWeek();
        $last_week = $first_of_week->copy()->subDays(7);
        $day_now = $first_of_week->copy();

        $weekly_registered = [];
        $total_registered = 0;
        for ($i = 0; $i < 7; $i++) {
            $customer = Customer::whereDate('updated_at', $day_now->copy()->toDateString())
                ->whereNotIn('status', [1, 2])
                ->where('soft_delete', 0)
                ->count();

            $total_registered += $customer;

            $result['date'] = $day_now->copy()->toDateString();
            $result['day'] = $day_now->copy()->format('l');
            $result['total'] = $customer;

            array_push($weekly_registered, $result);
            $day_now = $day_now->addDays(1);
        }

        $total_registered_last_week = Customer::whereDate('updated_at', '>=', $last_week->copy()->startOfWeek()->toDateString())
            ->whereDate('updated_at', '<=', $last_week->copy()->endOfWeek()->toDateString())
            ->whereNotIn('status', [1, 2])
            ->where('soft_delete', 0)
            ->count();

        if ($total_registered > $total_registered_last_week) {
            $registered_percentage = $total_registered_last_week > 0 ? round(($total_registered / $total_registered_last_week) * 100) : 100;
            $registered_percentage > 100 ? $registered_percentage = 100 : null;
        } else if ($total_registered_last_week > $total_registered) {
            $registered_percentage = $total_registered > 0 ? round(($total_registered / $total_registered_last_week) * 100) : 100;
            $registered_percentage > 100 ? $registered_percentage = 100 : null;
            $registered_percentage = 0 - $registered_percentage;
        } else $registered_percentage = 0;

        if ($total_registered >= $total_registered_last_week) {
            $difference = $total_registered - $total_registered_last_week;
            $data['difference_value'] = $difference;
            $data['difference_label'] = 'more nonactive than last week';
        } else {
            $difference = $total_registered_last_week - $total_registered;
            $data['difference_value'] = $difference;
            $data['difference_label'] = 'fewer nonactive than last week';
        }

        $data['total_registered'] = $total_registered;
        $data['total_registered_last_week'] = $total_registered_last_week;
        $data['registered_percentage'] = $registered_percentage;
        $data['weekly'] = $weekly_registered;

        return ResultHelpers::success($data, 200, true);
    }
}
