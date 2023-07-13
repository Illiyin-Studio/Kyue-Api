<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Storage;

use App\Models\Partner;
use App\Models\PartnerService;

class BookingController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/",
     *      operationId="booking",
     *      tags={"Booking"},
     *      summary="Show detail service search",
     *      description="Returns detail service search data",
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
    public function detailService(Request $request)
    {
        $requestData = $request->only([
            'lat',
            'lng',
            'city',
            'search',
            'filter',
            'min_price',
            'max_price',
        ]);

        $lat = $requestData['lat'] ?? null;
        $lng = $requestData['lng'] ?? null;
        $city = $requestData['city'] ?? null;
        $search = $requestData['search'] ?? null;
        $filter = $requestData['filter'] ?? null;
        $min_price = $requestData['min_price'] ?? null;
        $max_price = $requestData['max_price'] ?? null;
        if (!$lat || !$lng || !$city) return ResultHelpers::errors('Lat & Long is required.', 400, false);

        $orderBy = "distance";
        $orderType = "ASC";

        if($filter == 1){
            $orderBy = "distance";
            $orderType = "ASC";
        }else if($filter == 2){
            $orderBy = "star_rating";
            $orderType = "DESC";
        }else if($filter == 3){
            $orderBy = "start_price";
            $orderType = "DESC";
        }else if($filter == 4){
            $orderBy = "start_price";
            $orderType = "ASC";
        }else if($filter == 5){
            $orderBy = "registered_date";
            $orderType = "DESC";
        }


        $data = Partner::where('partner.soft_delete', 0)
            ->select([
                'partner.id_partner',
                'partner.company_name',
                'partner.address',
                'partner.star_rating',
                'partner.profile_icon',
                'partner.city',
                'partner.country',
                'partner.created_at AS registered_date',
            ])
            ->leftJoin('partner_category', 'partner.id_partner', '=', 'partner_category.id_partner')
            ->leftJoin('partner_service', 'partner_category.id_partner_category', '=', 'partner_service.id_partner_category')
            ->selectRaw("( 3959 * acos( cos( radians($lat) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians($lng) ) + sin( radians($lat) ) * sin( radians( latitude ) ) ) ) AS distance")
            ->selectRaw("min(partner_service.price) AS start_price")
            ->where(function($q) use ($city, $search){
                $city && $q->where('partner.city', $city);
                $search && $q->where('partner.company_name', 'LIKE', "%$search%");
            })
            ->where(function($q) use ($min_price, $max_price){
                $min_price && $q->where('partner_service.price', '>=', $min_price);
                $max_price && $q->where('partner_service.price', '<=', $max_price);
            })
            ->orderBy($orderBy, $orderType)
            ->groupBy('id_partner')
            ->get();

        foreach ($data as $key => $value) {
            if($value->icon){
                $url_icon = Storage::disk('public')->url($value->icon);
                $value['icon'] = $url_icon;
            }
        }
        
        return ResultHelpers::success($data, 200, true);
    }
}
