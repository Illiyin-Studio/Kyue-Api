<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\Booking;
use App\Models\Customer;
use Doctrine\Common\Annotations\Annotation\Required;
use Illuminate\Http\Request;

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

        // foreach ($bookingList as $month => $value) {
        //     $monthNumber = array_search($month, array_keys($bookingList)) + 1;
        //     $totalPayment = Booking::where('soft_delete', 0)->whereYear('created_at', $year)
        //         ->whereMonth('created_at', $monthNumber)
        //         ->sum('total_payment');
        //     $bookingList[$month] = $totalPayment;
        // }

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

        foreach ($bookingList as $month => $value) {
            $monthNumber = array_search($month, array_keys($bookingList)) + 1;
            $totalPayment = Booking::where('soft_delete', 0)->whereYear('created_at', $year)
                ->whereMonth('created_at', $monthNumber)
                ->sum('total_payment');
            $bookingList[$month] = $totalPayment;
        }

        return ResultHelpers::success($bookingList, 200, true);
    }


    /**
     * @OA\Post(
     *      path="/admin-dashboard/customer-by-status",
     *      operationId="customerByStatus",
     *      tags={"Admin Dashboard"},
     *      summary="Show customer data by status",
     *      description="Returns customer data by status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>year</b> is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="status", type="string", example="active/nonactive"),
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
        if (!$status) return ResultHelpers::errors('Status field is required.', 400, false);
        $status = 0;
        if ($requestData['status'] == 'active') {
            $status = 0;
        } else if ($requestData['status'] == 'nonactive') {
            $status = 1;
        } else {
            return ResultHelpers::errors('status value must be active or nonactive', 400, false);
        }
        $customer = Customer::where('soft_delete', $status)->get();
        return ResultHelpers::success($customer, 200, true);
    }
}
