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
    public function summary()
    {
        $summaryRevenue = [
            'week' => '',
            'month' => '',
            'year' => '',
            'total_revenue' => ''
        ];

        $timePeriods = [
            'week' => [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()],
            'month' => [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()],
            'year' => [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()]
        ];

        $totalRevenue = 0;
        foreach ($timePeriods as $period => $dates) {
            $revenue = Booking::where('soft_delete', 0)
                ->whereBetween('created_at', $dates)
                ->sum('total_payment');

            $summaryRevenue[$period] = $revenue;
            $totalRevenue += $revenue;
        }

        $summaryRevenue['total_revenue'] = $totalRevenue;

        return ResultHelpers::success($summaryRevenue, 200, true);
    }
}
