<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RevenueController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    /**
     * @OA\Get(
     *      path="/revenue/show-all",
     *      operationId="showAllRevenue",
     *      tags={"Revenue"},
     *      summary="Show All Revenue",
     *      description="Returns Revenue Data",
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
    public function showAll()
    {
        try {
            $revenue = Booking::orderBy('updated_at', 'desc')->get();
            if (count($revenue) === 0) {
                throw ValidationException::withMessages([
                    'error' => 'Customer data is null',
                ]);
            }
            return ResultHelpers::success($revenue, 200, true);
        } catch (ValidationException $e) {
            return ResultHelpers::errors($e->getMessage(), 400, false);
        }
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/revenue/show",
     *      operationId="showRevenue",
     *      tags={"Revenue"},
     *      summary="Show Revenue",
     *      description="Returns Revenue data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b> id</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_booking", type="string", example="1"),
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
            'id_booking',
        ]);

        $id = $requestData['id_booking'] ?? null;

        $data = Booking::where('id_booking', $id)->first();
        if (!$data) return ResultHelpers::errors('Revenue data not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/revenue/summary",
     *      operationId="summaryRevenue",
     *      tags={"Revenue"},
     *      summary="Show Summary Revenue",
     *      description="Returns summary week, month and year Data",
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
    public function summary(Request $request)
    {
        $summaryRevenue = [
            'week' => '',
            'month' => '',
            'year' => ''
        ];

        //get revenue current week
        $currentWeekStartDate = Carbon::now()->startOfWeek();
        $currentWeekEndDate = Carbon::now()->endOfWeek();
        $weekRevenue = Booking::where('soft_delete', 0)->whereBetween('created_at', [$currentWeekStartDate, $currentWeekEndDate])->pluck('total_payment');
        $totalWeek = 0;
        foreach ($weekRevenue as $item) {
            $totalWeek += $item;
        }
        $summaryRevenue['week'] =  $totalWeek;


        //get revenue current month
        $currentMonthStartDate = Carbon::now()->startOfMonth();
        $currentMonthEndDate = Carbon::now()->endOfMonth();
        $monthRevenue = Booking::where('soft_delete', 0)->whereBetween('created_at', [$currentMonthStartDate, $currentMonthEndDate])->pluck('total_payment');
        $totalMont = 0;
        foreach ($monthRevenue as $item) {
            $totalMont += $item;
        }
        $summaryRevenue['month'] =  $totalMont;

        //get revenue current year
        $currentYear = Carbon::now()->year;
        $yearlyRevenue = Booking::where('soft_delete', 0)->whereYear('created_at', $currentYear)->pluck('total_payment');
        $totalYear = 0;
        foreach ($yearlyRevenue as $item) {
            $totalYear += $item;
        }
        $summaryRevenue['year'] =  $totalYear;
        return ResultHelpers::success($summaryRevenue, 200, true);
    }
}
