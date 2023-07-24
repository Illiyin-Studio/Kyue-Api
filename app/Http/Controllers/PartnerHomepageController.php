<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

use App\Models\Partner;
use App\Models\PartnerService;
use App\Models\Staff;
use App\Models\Booking;

class PartnerHomepageController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-homepage/filters",
     *      operationId="filtersPartnerHomepage",
     *      tags={"Partner Homepage"},
     *      summary="Show filters partner homepage",
     *      description="Returns filters partner homepage data",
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
    public function filters(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        $partner_service = PartnerService::leftJoin('partner_category', 'partner_category.id_partner_category', '=', 'partner_service.id_partner_category')
            ->where('partner_category.id_partner', $id_partner)
            ->where('partner_service.soft_delete', 0)
            ->select([
                'partner_service.id_partner_service',
                'partner_service.name_service',
            ])
            ->get();

        $staff = Staff::where('soft_delete', 0)
            ->where('id_partner', $id_partner)
            ->select([
                'id_staff',
                'name',
                'email',
                'star_rating',
                'profile_icon',
            ])
            ->orderBy('star_rating', 'DESC')
            ->get();

        foreach ($staff as $key => $value) {
            if($value->profile_icon){
                $url_icon = Storage::disk('public')->url($value->profile_icon);
                $value['profile_icon'] = $url_icon;
            }
        }

        $data['partner_service'] = $partner_service;
        $data['staff'] = $staff;
        
        return ResultHelpers::success($data, 200, true);
    }




    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-homepage/booking",
     *      operationId="bookingPartnerHomepage",
     *      tags={"Partner Homepage"},
     *      summary="Show booking partner homepage",
     *      description="Returns booking partner homepage data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.
                    <br> - Remove start_date & end_date for retrieve today data
                    <br> - Remove object if filter is not used
                    <br> - Default filter date: today",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="start_date", type="number", format="integer", example="2023-07-17"),
     *              @OA\Property(property="end_date", type="number", format="integer", example="2023-07-23"),
     *              @OA\Property(
     *                  property="id_partner_service",
     *                  type="array",
     *                  example={1, 2, 3},
     *                  @OA\Items(type="number", format="integer"),
     *              ),
     *              @OA\Property(
     *                  property="id_staff",
     *                  type="array",
     *                  example={1, 2, 3},
     *                  @OA\Items(type="number", format="integer"),
     *              ),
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
            'start_date',
            'end_date',
            'id_partner_service',
            'id_staff',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $start_date = $requestData['start_date'] ?? null;
        $end_date = $requestData['end_date'] ?? null;
        $id_partner_service = $requestData['id_partner_service'] ?? null;
        $id_staff = $requestData['id_staff'] ?? null;
        
        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);
        
        if(!$start_date || !$end_date){
            $now = Carbon::now();
            $start_date = $now->copy()->startOfWeek();
            $end_date = $now->copy()->endOfWeek();
        }

        $data = Booking::where('soft_delete', 0)
            ->select([
                'id_booking','id_customer','id_staff','datetime','end_datetime','comment',
                'total_payment','status','booking_code','payment_type','payment_ref',
                DB::raw('DATE_FORMAT(booking.datetime, "%Y-%m-%d") as formatted_datetime')
            ])
            ->where(function($q) use ($id_staff){
                $id_staff && $q->whereIn('id_staff', $id_staff);
            })
            ->where(function($q) use ($start_date, $end_date){
                $start_date && $q->whereDate('datetime', '>=', $start_date);
                $end_date && $q->whereDate('datetime', '<=', $end_date);
            })
            ->with(['Customer','Staff','ManyBookingService' => function ($query) use ($id_partner_service) {
                $id_partner_service && $query->whereIn('partner_service.id_partner_service', $id_partner_service);
            }])
            ->get();
            // ->groupBy('formatted_datetime');
            // ->transform(function($item){
            //     if(!$item->BookingService->count())return;
            //     else return $item;
            // });

        return ResultHelpers::success($data, 200, true);
    }
}
