<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Storage;

use App\Models\Customer;
use App\Models\Categories;
use App\Models\Partner;

class HomepageController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/homepage/list-categories",
     *      operationId="listCategoriesHomepage",
     *      tags={"Homepage"},
     *      summary="Show categories",
     *      description="Returns categories data",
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
    public function listCategories(Request $request)
    {
        $data = Categories::where('soft_delete', 0)
            ->select([
                'id_category',
                'category',
                'icon',
            ])
            ->get();
    
        foreach ($data as $key => $value) {
            if($value->icon){
                $url_icon = Storage::disk('public')->url($value->icon);
                $value['icon'] = $url_icon;
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/homepage/popular-near-you",
     *      operationId="popularNearYouHomepage",
     *      tags={"Homepage"},
     *      summary="Show popular near you",
     *      description="Returns popular near you data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>lat</b>(latitude) & <b>lng</b>(longitude) is required.
                    <br> - Default limit: 8",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="lat", type="number", format="double", example="-7.997771423622316"),
     *              @OA\Property(property="lng", type="number", format="double", example="112.62425664703215"),
     *              @OA\Property(property="limit", type="number", format="integer", example="8"),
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
    public function popularNearYou(Request $request)
    {
        $requestData = $request->only([
            'lat',
            'lng',
            'limit',
        ]);

        $lat = $requestData['lat'] ?? null;
        $lng = $requestData['lng'] ?? null;
        $limit = $requestData['limit'] ?? 8;
        if (!$lat || !$lng) return ResultHelpers::errors('Lat & Long is required.', 400, false);

        $data = Partner::where('soft_delete', 0)
            ->select([
                'id_partner',
                'uuid',
                'company_name',
                'address',
                'star_rating',
                'profile_icon',
            ])
            ->selectRaw("( 3959 * acos( cos( radians($lat) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians($lng) ) + sin( radians($lat) ) * sin( radians( latitude ) ) ) ) AS distance")
            ->orderBy('distance', 'ASC')
            ->get();

        foreach ($data as $key => $value) {
            if($value->profile_icon){
                $url_icon = Storage::disk('public')->url($value->profile_icon);
                $value['profile_icon'] = $url_icon;
            }
        }
        
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/homepage/top-rated",
     *      operationId="topRatedHomepage",
     *      tags={"Homepage"},
     *      summary="Show top rated",
     *      description="Returns top rated data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>lat</b>(latitude) & <b>lng</b>(longitude) is required.
                    <br> - Default limit: 6",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="lat", type="number", format="double", example="-7.997771423622316"),
     *              @OA\Property(property="lng", type="number", format="double", example="112.62425664703215"),
     *              @OA\Property(property="limit", type="number", format="integer", example="6"),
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
    public function topRated(Request $request)
    {
        $requestData = $request->only([
            'lat',
            'lng',
            'limit',
        ]);

        $lat = $requestData['lat'] ?? null;
        $lng = $requestData['lng'] ?? null;
        $limit = $requestData['limit'] ?? 6;
        if (!$lat || !$lng) return ResultHelpers::errors('Lat & Long is required.', 400, false);

        $data = Partner::where('soft_delete', 0)
            ->select([
                'id_partner',
                'uuid',
                'company_name',
                'address',
                'star_rating',
                'profile_icon',
            ])
            ->selectRaw("( 3959 * acos( cos( radians($lat) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians($lng) ) + sin( radians($lat) ) * sin( radians( latitude ) ) ) ) AS distance")
            ->having('distance', '<=', '25')
            ->orderBy('star_rating', 'DESC')
            ->get();

        foreach ($data as $key => $value) {
            if($value->profile_icon){
                $url_icon = Storage::disk('public')->url($value->profile_icon);
                $value['profile_icon'] = $url_icon;
            }
        }
        
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/homepage/recently-viewed",
     *      operationId="recentlyViewedHomepage",
     *      tags={"Homepage"},
     *      summary="Show recently viewed",
     *      description="Returns recently viewed data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>lat</b>(latitude) & <b>lng</b>(longitude) is required.
                    <br> - id_partner is array type & required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="lat", type="number", format="double", example="-7.997771423622316"),
     *              @OA\Property(property="lng", type="number", format="double", example="112.62425664703215"),
     *              @OA\Property(
     *                  property="id_partner",
     *                  type="array",
     *                  example={3, 1, 2},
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
    public function recentlyViewed(Request $request)
    {
        $requestData = $request->only([
            'lat',
            'lng',
            'id_partner',
        ]);

        $lat = $requestData['lat'] ?? null;
        $lng = $requestData['lng'] ?? null;
        $id_partner = $requestData['id_partner'] ?? null;
        if (!$lat || !$lng || !$id_partner) return ResultHelpers::errors('Lat, Long & id_partner is required.', 400, false);

        $string_id_partner = implode(",", $id_partner);
        $data = Partner::where('soft_delete', 0)
            ->select([
                'id_partner',
                'uuid',
                'company_name',
                'address',
                'star_rating',
                'profile_icon',
            ])
            ->selectRaw("( 3959 * acos( cos( radians($lat) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians($lng) ) + sin( radians($lat) ) * sin( radians( latitude ) ) ) ) AS distance")
            ->whereIn('id_partner', $id_partner)
            ->orderByRaw("FIELD(id_partner, $string_id_partner)")
            ->get();

        foreach ($data as $key => $value) {
            if($value->profile_icon){
                $url_icon = Storage::disk('public')->url($value->profile_icon);
                $value['profile_icon'] = $url_icon;
            }
        }
        
        return ResultHelpers::success($data, 200, true);
    }
}
