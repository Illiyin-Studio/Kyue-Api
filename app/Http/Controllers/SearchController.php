<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

use App\Models\Customer;
use App\Models\Categories;
use App\Models\Partner;
use App\Models\PartnerService;
use App\Models\PartnerImages;
use App\Models\Review;
use App\Models\SavedService;
use App\Models\HistorySearch;

class SearchController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/search",
     *      operationId="search",
     *      tags={"Search"},
     *      summary="Show with search",
     *      description="Returns with search data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Default limit: 4",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="city", type="string", example="Manchester"),
     *              @OA\Property(property="search", type="string", example="beauty"),
     *              @OA\Property(property="limit", type="number", format="integer", example="4"),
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
    public function search(Request $request)
    {
        $requestData = $request->only([
            'city',
            'search',
            'limit',
        ]);

        $city = $requestData['city'] ?? null;
        $search = $requestData['search'] ?? null;
        $limit = $requestData['limit'] ?? 4;

        $partner = Partner::where('partner.soft_delete', 0)
            ->select([
                'partner.id_partner',
                'partner.uuid',
                'partner.company_name',
                'partner.address',
                'partner.slug',
                'partner.about',
                'partner.star_rating',
                'partner.profile_icon',
                'partner.city',
                'partner.country',
                'partner.latitude',
                'partner.longitude',
                'partner.created_at AS registered_date',
            ])
            ->where('partner.company_name', '!=', null)
            ->leftJoin('partner_category', 'partner.id_partner', '=', 'partner_category.id_partner')
            ->leftJoin('partner_service', 'partner_category.id_partner_category', '=', 'partner_service.id_partner_category')
            ->where(function ($q) use ($city) {
                $city && $q->where('partner.city', $city);
            })
            ->where(function ($q) use ($search) {
                $search && $q->where(function ($q2) use ($search) {
                    $search && $q2->orWhere('partner.company_name', 'LIKE', "%$search%");
                    $search && $q2->orWhere('partner_service.name_service', 'LIKE', "%$search%");
                });
            })
            ->groupBy('id_partner')
            ->limit($limit)
            ->get();

        $service = PartnerService::where('name_service', 'LIKE', "%$search%")
            ->select([
                'name_service'
            ])
            ->distinct()
            ->limit($limit)
            ->get();

        $data['service'] = $service;
        $data['partner'] = $partner;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/search/list",
     *      operationId="listSearch",
     *      tags={"Search"},
     *      summary="Show list search",
     *      description="Returns list search data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>lat</b>(latitude), <b>lng</b>(longitude) & <b>city</b> is required.
                    <br> - <b>filter</b> (1: Recommend, 2: Top Rate, 3: Highest Price, 4: Lowest Price, 5: Newest)
                    <br> - <b>Remove the object or fill with null value</b> if the filter is not used",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="lat", type="number", format="double", example="-7.997771423622316"),
     *              @OA\Property(property="lng", type="number", format="double", example="112.62425664703215"),
     *              @OA\Property(property="city", type="string", example="Manchester"),
     *              @OA\Property(property="search", type="string", example="beauty"),
     *              @OA\Property(property="filter", type="number", format="integer", example="1"),
     *              @OA\Property(property="min_price", type="number", format="float", example="10"),
     *              @OA\Property(property="max_price", type="number", format="float", example="1000"),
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
    public function list(Request $request)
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
        if (!$lat || !$lng) return ResultHelpers::errors('Lat & Long is required.', 400, false);

        $orderBy = "distance";
        $orderType = "ASC";

        if ($filter == 1) {
            $orderBy = "distance";
            $orderType = "ASC";
        } else if ($filter == 2) {
            $orderBy = "star_rating";
            $orderType = "DESC";
        } else if ($filter == 3) {
            $orderBy = "start_price";
            $orderType = "DESC";
        } else if ($filter == 4) {
            $orderBy = "start_price";
            $orderType = "ASC";
        } else if ($filter == 5) {
            $orderBy = "registered_date";
            $orderType = "DESC";
        }


        $data = Partner::where('partner.soft_delete', 0)
            ->select([
                'partner.id_partner',
                'partner.uuid',
                'partner.company_name',
                'partner.address',
                'partner.slug',
                'partner.about',
                'partner.star_rating',
                'partner.profile_icon',
                'partner.city',
                'partner.country',
                'partner.latitude',
                'partner.longitude',
                'partner.created_at AS registered_date',
            ])
            ->where('partner.company_name', '!=', null)
            ->leftJoin('partner_category', 'partner.id_partner', '=', 'partner_category.id_partner')
            ->leftJoin('partner_service', 'partner_category.id_partner_category', '=', 'partner_service.id_partner_category')
            ->selectRaw("( 3959 * acos( cos( radians($lat) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians($lng) ) + sin( radians($lat) ) * sin( radians( latitude ) ) ) ) AS distance")
            ->selectRaw("min(partner_service.price) AS start_price")
            ->where(function ($q) use ($city) {
                $city && $q->where('partner.city', $city);
            })
            ->where(function ($q) use ($search) {
                $search && $q->orWhere('partner.company_name', 'LIKE', "%$search%");
                $search && $q->orWhere('partner_service.name_service', 'LIKE', "%$search%");
            })
            ->where(function ($q) use ($min_price, $max_price) {
                $min_price && $q->where('partner_service.price', '>=', $min_price);
                $max_price && $q->where('partner_service.price', '<=', $max_price);
            })
            ->orderBy($orderBy, $orderType)
            ->groupBy('id_partner')
            ->get();

        foreach ($data as $key => $value) {
            if ($value->icon) {
                $url_icon = Storage::disk('public')->url($value->icon);
                $value['icon'] = $url_icon;
            }
        }

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/search/detail-service",
     *      operationId="detailServiceSearch",
     *      tags={"Search"},
     *      summary="Show detail service search",
     *      description="Returns detail service search data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>lat</b>(latitude), <b>lng</b>(longitude) & <b>uuid</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="lat", type="number", format="double", example="-7.997771423622316"),
     *              @OA\Property(property="lng", type="number", format="double", example="112.62425664703215"),
     *              @OA\Property(property="uuid", type="string", example="123e4567-e89b-12d3-a456-426655440000"),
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
            'uuid',
        ]);

        $lat = $requestData['lat'] ?? null;
        $lng = $requestData['lng'] ?? null;
        $uuid = $requestData['uuid'] ?? null;
        if (!$lat || !$lng || !$uuid) return ResultHelpers::errors('Lat, Lng & UUID partner is required.', 400, false);

        $partner = Partner::where('partner.soft_delete', 0)
            ->select([
                'partner.id_partner',
                'partner.uuid',
                'partner.company_name',
                'partner.address',
                'partner.slug',
                'partner.about',
                'partner.star_rating',
                'partner.profile_icon',
                'partner.city',
                'partner.country',
                'partner.latitude',
                'partner.longitude',
                'partner.created_at AS registered_date',
            ])
            ->where('partner.company_name', '!=', null)
            ->selectRaw("( 3959 * acos( cos( radians($lat) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians($lng) ) + sin( radians($lat) ) * sin( radians( latitude ) ) ) ) AS distance")
            ->with(['PartnerAvailability', 'Staff', 'PartnerCategory.Categories', 'PartnerCategory.PartnerServices'])
            ->where('partner.uuid', $uuid)
            ->first();
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        $partner_images = PartnerImages::where('soft_delete', 0)
            ->where('id_partner', $partner->id_partner)
            ->select([
                'id_partner_images',
                'icon'
            ])
            ->get();

        $review = Review::where('review.soft_delete', 0)
            ->rightJoin('booking', 'booking.id_booking', '=', 'review.id_booking')
            ->where('booking.id_partner', $partner->id_partner)
            ->select([
                'review.id_review',
                'review.id_customer',
                'review.star_rating',
                'review.comment',
                'review.created_at as comment_date',
            ])
            ->with(['ReviewAsset', 'Customer'])
            ->get();

        foreach ($review as $key => $value) {
            $value['comment_date'] = Carbon::parse($value['comment_date'])->diffForHumans();
        }

        $partner['partner_images'] = $partner_images;
        $partner['review'] = $review;

        return ResultHelpers::success($partner, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/search/save-history",
     *      operationId="saveHistorySearch",
     *      tags={"Search"},
     *      summary="Save history search",
     *      description="Returns save history search data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>history</b> & <b>id_customer</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="number", format="integer", example="1"),
     *              @OA\Property(property="history", type="string", example="beauty"),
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
    public function saveHistory(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
            'history',
        ]);

        $history = $requestData['history'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        if (!$history || !$id_customer) return ResultHelpers::errors('ID Customer & History is required.', 400, false);

        $data = HistorySearch::where('history', $history)
            ->where('id_customer', $id_customer)
            ->first();

        if (!$data) $data = new HistorySearch();
        $data->history = $history;
        $data->id_customer = $id_customer;
        $data->soft_delete = 0;
        $data->save();

        return ResultHelpers::success('History saved.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/search/show-history",
     *      operationId="showHistorySearch",
     *      tags={"Search"},
     *      summary="Show history search",
     *      description="Returns history search data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_customer</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="number", format="integer", example="1"),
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
    public function showHistory(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $data = HistorySearch::where('soft_delete', 0)
            ->where('id_customer', $id_customer)
            ->select([
                'id_history_search', 'id_customer', 'history'
            ])
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/search/delete-history",
     *      operationId="deleteHistorySearch",
     *      tags={"Search"},
     *      summary="Delete history search",
     *      description="Returns delete history search data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>history</b> & <b>id_customer</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_history_search", type="number", format="integer", example="1"),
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
    public function deleteHistory(Request $request)
    {
        $requestData = $request->only([
            'id_history_search',
        ]);

        $id_history_search = $requestData['id_history_search'] ?? null;
        if (!$id_history_search) return ResultHelpers::errors('ID History Search is required.', 400, false);

        $data = HistorySearch::find($id_history_search);
        if ($data) {
            $data->soft_delete = 1;
            $data->save();
        }

        return ResultHelpers::success('History deleted.', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/search/save-service",
     *      operationId="saveServiceSearch",
     *      tags={"Search"},
     *      summary="Save service search",
     *      description="Returns save service search data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> & <b>id_customer</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_customer", type="number", format="integer", example="1"),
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
    public function saveService(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'id_customer',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        if (!$id_partner || !$id_customer) return ResultHelpers::errors('ID Customer & ID Partner is required.', 400, false);

        $data = SavedService::where('id_partner', $id_partner)
            ->where('id_customer', $id_customer)
            ->first();

        if (!$data) $data = new SavedService();
        $data->id_partner = $id_partner;
        $data->id_customer = $id_customer;
        $data->soft_delete = 0;
        $data->save();

        return ResultHelpers::success('Service saved.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/search/remove-service",
     *      operationId="removeServiceSearch",
     *      tags={"Search"},
     *      summary="Remove service search",
     *      description="Returns remove service search data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> & <b>id_customer</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_customer", type="number", format="integer", example="1"),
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
    public function removeService(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'id_customer',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        if (!$id_partner || !$id_customer) return ResultHelpers::errors('ID Customer & ID Partner is required.', 400, false);

        $data = SavedService::where('id_partner', $id_partner)
            ->where('id_customer', $id_customer)
            ->first();

        if ($data) {
            $data->soft_delete = 1;
            $data->save();
        }

        return ResultHelpers::success('Service removed.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/search/show-saved-service",
     *      operationId="showSavedServiceSearch",
     *      tags={"Search"},
     *      summary="Show saved service search",
     *      description="Returns saved service search data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>lat</b>(latitude), <b>lng</b>(longitude) & <b>id_customer</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="lat", type="number", format="double", example="-7.997771423622316"),
     *              @OA\Property(property="lng", type="number", format="double", example="112.62425664703215"),
     *              @OA\Property(property="id_customer", type="number", format="integer", example="1"),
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
    public function showSavedService(Request $request)
    {
        $requestData = $request->only([
            'lat',
            'lng',
            'id_customer',
        ]);

        $lat = $requestData['lat'] ?? null;
        $lng = $requestData['lng'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        if (!$lat || !$lng) return ResultHelpers::errors('Lat & Long is required.', 400, false);

        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $data = SavedService::where('saved_service.soft_delete', 0)
            ->where('saved_service.id_customer', $id_customer)
            ->leftJoin('partner', 'partner.id_partner', '=', 'saved_service.id_partner')
            ->select([
                'saved_service.id_saved_service',
                'saved_service.id_partner',
                'partner.uuid',
                'partner.company_name',
                'partner.slug',
                'partner.about',
                'partner.address',
                'partner.star_rating',
                'partner.profile_icon',
            ])
            ->selectRaw("( 3959 * acos( cos( radians($lat) ) * cos( radians( partner.latitude ) ) * cos( radians( partner.longitude ) - radians($lng) ) + sin( radians($lat) ) * sin( radians( partner.latitude ) ) ) ) AS distance")
            ->get();

        foreach ($data as $key => $value) {
            if ($value->profile_icon) {
                $url_icon = Storage::disk('public')->url($value->profile_icon);
                $value['profile_icon'] = $url_icon;
            }
        }

        return ResultHelpers::success($data, 200, true);
    }
}
