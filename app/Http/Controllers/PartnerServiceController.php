<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use App\Models\Categories;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

use App\Models\Partner;
use App\Models\PartnerCategory;
use App\Models\PartnerService;
use App\Models\PartnerServiceEmployee;
use App\Models\Staff;

class PartnerServiceController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-service/list",
     *      operationId="listPartnerService",
     *      tags={"Partner Service"},
     *      summary="Show list of partner service",
     *      description="Returns list of partner service data",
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
    public function list(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        $partnerCategories = PartnerCategory::where('soft_delete', 0)
            ->with(['Categories', 'partnerServices'])
            ->where('id_partner', $id_partner)
            ->select([
                'id_partner_category',
                'id_partner',
                'id_category',
                'color',
            ])
            ->get();

        foreach ($partnerCategories as $category) {
            foreach ($category->partnerServices as $service) {
                $service->staff = Staff::where('partner_service_employee.soft_delete', 0)
                    ->where('id_partner_service', $service->id_partner_service)
                    ->join('partner_service_employee', 'staff.id_staff', '=', 'partner_service_employee.id_staff')
                    ->where('staff.soft_delete', 0)
                    ->select([
                        'staff.id_staff',
                        'staff.id_partner',
                        'staff.name',
                        'staff.email',
                        'staff.position',
                        'staff.description',
                        'staff.star_rating',
                        'staff.profile_icon',
                    ])->get();
            }
        }

        return ResultHelpers::success($partnerCategories, 200, true);
    }




    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-service/store-category",
     *      operationId="storeCategoryPartnerService",
     *      tags={"Partner Service"},
     *      summary="Store category of partner service",
     *      description="Returns category of partner service data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_partner_category object for create new data Partner Category <b>or</b>
                    <br> - Fill in the id_partner_category object for update data Category
                    <br> - Empty object if you don't want to change data
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner_category", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_category", type="number", format="integer", example="1"),
     *              @OA\Property(property="color", type="string", example="66c1ee"),
     *              @OA\Property(property="soft_delete", type="integer", example="0"),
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
    public function storeCategory(Request $request)
    {
        $requestData = $request->only([
            'id_partner_category',
            'id_partner',
            'id_category',
            'color',
            'soft_delete',
        ]);

        $id_partner_category = $requestData['id_partner_category'] ?? null;
        $id_partner = $requestData['id_partner'] ?? null;
        $id_category = $requestData['id_category'] ?? null;
        $color = $requestData['color'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_partner) {
            $partner = Partner::find($id_partner);
            if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);
        }

        if ($id_partner_category) $data = PartnerCategory::find($id_partner_category);
        else $data = PartnerCategory::where('id_partner', $id_partner)->where('id_category', $id_category)->first();

        if (!$data) $data = new PartnerCategory();
        $id_partner && $data->id_partner = $id_partner;
        $id_category && $data->id_category = $id_category;
        $color && $data->color = $color;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        !$data->color && $data->color = '66c1ee';
        if ($id_partner_category === null) $data->soft_delete = 0;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-service/store-service",
     *      operationId="storeServicePartnerService",
     *      tags={"Partner Service"},
     *      summary="Store service of partner service",
     *      description="Returns service of partner service data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_partner_service object for create new data Partner Service <b>or</b>
                    <br> - Fill in the id_partner_service object for update data Service
                    <br> - Empty object if you don't want to change data
                    <br> - Duration using minutes type (e.g: 90 for 1hour 30minutes)
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner_service", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_partner_category", type="number", format="integer", example="1"),
     *              @OA\Property(property="name_service", type="number", format="integer", example="Blow Dry"),
     *              @OA\Property(property="price", type="number", format="float", example="25.75"),
     *              @OA\Property(property="duration", type="number", format="integer", example="45"),
     *              @OA\Property(
     *                  property="id_staff",
     *                  type="array",
     *                  example={1, 2},
     *                  @OA\Items(type="number", format="integer"),
     *              ),
     *              @OA\Property(property="description", type="string", example="Hello! I’d like to have a classic bridal makeup."),
     *              @OA\Property(property="soft_delete", type="integer", example="0"),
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
    public function storeService(Request $request)
    {
        $requestData = $request->only([
            'id_partner_service',
            'id_partner_category',
            'name_service',
            'price',
            'duration',
            'id_staff',
            'description',
            'soft_delete',
        ]);

        $id_partner_service = $requestData['id_partner_service'] ?? null;
        $id_partner_category = $requestData['id_partner_category'] ?? null;
        $name_service = $requestData['name_service'] ?? null;
        $price = $requestData['price'] ?? null;
        $duration = $requestData['duration'] ?? null;
        $id_staff = $requestData['id_staff'] ?? null;
        $description = $requestData['description'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_partner_category) {
            $partner_category = PartnerCategory::find($id_partner_category);
            if (!$partner_category) return ResultHelpers::errors('Partner Category data not found.', 400, false);
        }

        if ($id_partner_service) $data = PartnerService::find($id_partner_service);
        else $data = PartnerService::where('id_partner_category', $id_partner_category)->where('name_service', $name_service)->first();

        if (!$data) $data = new PartnerService();
        $id_partner_category && $data->id_partner_category = $id_partner_category;
        $name_service && $data->name_service = $name_service;
        $price && $data->price = $price;
        $duration && $data->duration = $duration;
        $description && $data->description = $description;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->save();

        if ($id_staff) {
            PartnerServiceEmployee::where('id_partner_service', $data->id_partner_service)
                ->delete();

            foreach ($id_staff as $key => $value) {
                PartnerServiceEmployee::create([
                    'id_partner_service' => $data->id_partner_service,
                    'id_staff' => $value,
                ]);
            }
        }

        return ResultHelpers::success($data, 200, true);
    }
}
