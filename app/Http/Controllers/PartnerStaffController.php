<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

use App\Models\Partner;
use App\Models\Staff;
use App\Models\StaffAvailability;
use App\Models\StaffSpecialization;
use App\Models\PartnerCategory;
use App\Models\Review;

class PartnerStaffController extends Controller
{ /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    /**
     * @OA\Get(
     *      path="/partner-staff/show-all",
     *      operationId="showAllPartnerStaff",
     *      tags={"Partner Staff"},
     *      summary="Show All Partner Staff",
     *      description="Returns Partner Staff Data",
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
            $staff = Staff::orderBy('updated_at', 'desc')->get();
            if (count($staff) === 0) {
                throw ValidationException::withMessages([
                    'error' => 'Staff data is null',
                ]);
            }
            return ResultHelpers::success($staff, 200, true);
        } catch (ValidationException $e) {
            return ResultHelpers::errors($e->getMessage(), 400, false);
        }
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-staff/show-by-partner-category",
     *      operationId="showByPartnerCategoryPartnerStaff",
     *      tags={"Partner Staff"},
     *      summary="Show partner staff by ID Partner Category",
     *      description="Returns partner staff",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_partner_category is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(
     *                  property="id_partner_category",
     *                  type="array",
     *                  example={1, 2},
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
    public function showByPartnerCategory(Request $request)
    {
        $requestData = $request->only([
            'id_partner_category',
        ]);

        $id_partner_category = $requestData['id_partner_category'] ?? null;

        // Validate id_partner_category
        if (!$id_partner_category) {
          return ResultHelpers::errors('id_partner_category is required.', 400, false);
        }

        $id_partner_category = is_array($id_partner_category) ? $id_partner_category : [$id_partner_category];

        try {
          $data = StaffSpecialization::where('staff_specialization.soft_delete', 0)
            ->whereIn('staff_specialization.id_partner_category', $id_partner_category)
            ->join('staff', 'staff.id_staff', '=', 'staff_specialization.id_staff')
            ->where('staff.soft_delete', 0)
            ->select([
                'staff_specialization.id_staff_specialization',
                'staff_specialization.id_staff',
                'staff_specialization.id_partner_category',
                'staff.name',
                'staff.email',
                'staff.position',
                'staff.profile_icon',
            ])
            ->get()
            ->map(function ($staff) {
                return [
                    'id_staff_specialization' => $staff->id_staff_specialization,
                    'id_staff' => $staff->id_staff,
                    'id_partner_category' => $staff->id_partner_category,
                    'staff_detail' => [
                        'id_staff' => $staff->id_staff,
                        'name' => $staff->name,
                        'email' => $staff->email,
                        'position' => $staff->position,
                        'profile_icon' => $staff->profile_icon,
                    ],
                ];
            });

          if ($data->isEmpty()) {
            return ResultHelpers::success([], 200, true);
        }

        return ResultHelpers::success($data, 200, true);
        } catch (\Throwable $th) {
          return ResultHelpers::errors('Failed to fetch staff data: ' . $th->getMessage(), 500, false);
        }

        // $data = StaffSpecialization::where('staff_specialization.soft_delete', 0)
        //     ->whereIn('staff_specialization.id_partner_category', $id_partner_category)
        //     ->rightJoin('staff', 'staff.id_staff', '=', 'staff_specialization.id_staff')
        //     ->where('staff.soft_delete', 0)
        //     ->with('StaffDetail')
        //     ->select([
        //         'staff_specialization.id_staff_specialization',
        //         'staff_specialization.id_staff',
        //         'staff_specialization.id_partner_category',
        //     ])
        //     ->get();
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-staff/store",
     *      operationId="storePartnerStaff",
     *      tags={"Partner Staff"},
     *      summary="Store partner staff",
     *      description="Returns partner staff data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_staff</b> is for update & remove this object for create new data.
                    <br> - specialization (get from id_partner_category - PartnerCategory)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_staff", type="int", example="1"),
     *              @OA\Property(property="id_partner", type="int", example="1"),
     *              @OA\Property(property="profile_icon", type="string", format="base64", example="base64_string"),
     *              @OA\Property(property="name", type="string", example="Anneth Rebecca"),
     *              @OA\Property(property="email", type="string", example="annethrebecca@mail.co"),
     *              @OA\Property(property="position", type="string", example="Team Member"),
     *              @OA\Property(property="description", type="string", example="A beauty salon is a business that deals with cosmetic, facial, and hair care for both men and women."),
     *              @OA\Property(
     *                  property="availability_days",
     *                  type="array",
     *                  example={"Sun", "Mon", "Tue"},
     *                  @OA\Items(type="number", format="integer"),
     *              ),
     *              @OA\Property(
     *                  property="availability_start_time",
     *                  type="array",
     *                  example={null, "09:00", "09:00"},
     *                  @OA\Items(type="string", format="time"),
     *              ),
     *              @OA\Property(
     *                  property="availability_end_time",
     *                  type="array",
     *                  example={null, "15:00", "15:00"},
     *                  @OA\Items(type="string", format="time"),
     *              ),
     *              @OA\Property(
     *                  property="availability_status",
     *                  type="array",
     *                  example={0, 1, 1},
     *                  @OA\Items(type="number", format="integer"),
     *              ),
     *              @OA\Property(
     *                  property="specialization",
     *                  type="array",
     *                  example={"1", "2", "3"},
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
    public function store(Request $request)
    {
        $requestData = $request->only([
            'id_staff',
            'id_partner',
            'profile_icon',
            'name',
            'email',
            'position',
            'description',
            'availability_days',
            'availability_start_time',
            'availability_end_time',
            'availability_status',
            'specialization',
        ]);

        $id_staff = $requestData['id_staff'] ?? null;
        $id_partner = $requestData['id_partner'] ?? null;
        $profile_icon = $requestData['profile_icon'] ?? null;
        $name = $requestData['name'] ?? null;
        $email = $requestData['email'] ?? null;
        $position = $requestData['position'] ?? null;
        $description = $requestData['description'] ?? null;
        $availability_days = $requestData['availability_days'] ?? null;
        $availability_start_time = $requestData['availability_start_time'] ?? null;
        $availability_end_time = $requestData['availability_end_time'] ?? null;
        $availability_status = $requestData['availability_status'] ?? null;
        $specialization = $requestData['specialization'] ?? null;

        $data = Staff::select([
            'id_staff',
            'id_partner',
            'name',
            'description',
            'position',
            'star_rating',
            'profile_icon',
        ])
            ->find($id_staff);

        if (!$data) {
            if (!$id_partner) return ResultHelpers::errors('ID Partner is required for new data.', 400, false);
            if (!$name) return ResultHelpers::errors('Name is required for new data.', 400, false);
            if (!$email) return ResultHelpers::errors('Email is required for new data.', 400, false);
            if (!$position) return ResultHelpers::errors('Position is required for new data.', 400, false);
            if (!$description) return ResultHelpers::errors('Description is required for new data.', 400, false);

            $staff_email = Staff::where('email', $email)
                ->where('id_partner', $id_partner)
                ->first();

            if ($staff_email) return ResultHelpers::errors('Email is already used.', 400, false);
            $data = new Staff();
        }

        $id_partner && $data->id_partner = $id_partner;
        $name && $data->name = $name;
        $email && $data->email = $email;
        $position && $data->position = $position;
        $description && $data->description = $description;
        $data->save();

        if ($profile_icon) {
            try {
                if ($data->profile_icon) Storage::disk('public')->delete($data->icon);
                $image_64 = $profile_icon; //your base64 encoded data

                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                // find substring fro replace here eg: data:image/png;base64,

                $image = str_replace($replace, '', $image_64);

                $image = str_replace(' ', '+', $image);
                $image = str_replace('svg+xml', 'svg', $image);

                $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                $image_path = 'staff_profile/' . $image_name;
                $image_path = str_replace('svg+xml', 'svg', $image_path);

                Storage::disk('public')->put($image_path, base64_decode($image));

                $data->profile_icon = $image_path;
                $data->save();
            } catch (\Throwable $th) {
                // throw $th;
            }
        }

        $staff_availability = StaffAvailability::where('soft_delete', 0)
            ->where('id_staff', $id_staff)
            ->orderBy('number_of_week', 'ASC')
            ->first();

        $day = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $short_day = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

        if (!$staff_availability) {
            for ($i = 0; $i < 7; $i++) {
                if ($i >= 1 && $i <= 6) {
                    $status = 0;
                }

                StaffAvailability::create([
                    'id_staff' => $data->id_staff,
                    'number_of_week' => $i,
                    'day' => $day[$i],
                    'short_day' => $short_day[$i],
                    'start_time' => $start_time ?? null,
                    'end_time' => $end_time ?? null,
                    'status' => $status ?? 0,
                ]);
            }
        }

        if ($availability_days) {
            foreach ($availability_days as $key => $value) {
                $new_availability = StaffAvailability::where('id_staff', $data->id_staff)
                    ->where('short_day', $value)
                    ->first();

                if ($new_availability) {
                    $availability_start_time[$key] && $new_availability->start_time = $availability_start_time[$key];
                    $availability_end_time[$key] && $new_availability->end_time = $availability_end_time[$key];
                    $availability_status[$key] !== null && $new_availability->status = $availability_status[$key];
                    $new_availability->save();
                }
            }
        }

        if ($specialization) {
            StaffSpecialization::where('id_staff', $data->id_staff)
                ->whereNotIn('id_partner_category', $specialization)
                ->forceDelete();

            foreach ($specialization as $key => $value) {
                $partner_category = PartnerCategory::where('partner_category.id_partner', $id_partner)
                    ->find($value);
                if ($partner_category) {
                    $new_specialization = StaffSpecialization::where('id_partner_category', $value)
                        ->where('id_staff', $data->id_staff)
                        ->first();

                    if (!$new_specialization) StaffSpecialization::create([
                        'id_partner_category' => $value,
                        'id_staff' => $data->id_staff,
                    ]);
                }
            }
        }

        $data = $data->with('StaffAvailability', 'StaffSpecialization.PartnerCategory.Categories')->find($id_staff);
        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-staff/update-status",
     *      operationId="updateStatusPartnerStaff",
     *      tags={"Partner Staff"},
     *      summary="Update Status active the partner staff",
     *      description="Returns message status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_staff is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_staff", type="int", example="1")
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
    public function updateStatus(Request $request)
    {
        $requestData = $request->only([
            'id_staff',
        ]);

        $id = $requestData['id_staff'] ?? null;
        $staff = Staff::where('id_staff', $id)->first();
        $message = '';
        if (!$staff) return ResultHelpers::errors('Staff data not found.', 400, false);
        if ($staff->soft_delete == 0) {
            $staff->soft_delete = 1;
            $message = 'Staff has been deactivated';
        } else if ($staff->soft_delete == 1) {
            $staff->soft_delete = 0;
            $message = 'Staff Success Activated.';
        }
        $staff->save();
        return ResultHelpers::success($message, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-staff/list",
     *      operationId="showPartnerStaff",
     *      tags={"Partner Staff"},
     *      summary="Show partner staff",
     *      description="Returns partner staff data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="int", example="1"),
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

        $partner = Partner::where('soft_delete', 0)
            ->find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        $data = Staff::where('soft_delete', 0)
            ->where('id_partner', $id_partner)
            ->select([
                'id_staff',
                'name',
                'email',
                'position',
                'profile_icon',
                'created_at as date'
            ])
            ->orderBy('name', 'ASC')
            ->get();

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-staff/details",
     *      operationId="showDetailPartnerStaff",
     *      tags={"Partner Staff"},
     *      summary="Show detail partner staff",
     *      description="Returns detail partner staff data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_staff</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_staff", type="int", example="1"),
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
    public function details(Request $request)
    {
        $requestData = $request->only([
            'id_staff',
        ]);

        $id_staff = $requestData['id_staff'] ?? null;

        $data = Staff::find($id_staff);

        if (!$data) return ResultHelpers::errors('Partner data not found.', 400, false);

        $staff_availability = StaffAvailability::where('soft_delete', 0)
            ->where('id_staff', $id_staff)
            ->orderBy('number_of_week', 'ASC')
            ->first();

        $day = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $short_day = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

        if (!$staff_availability) {
            for ($i = 0; $i < 7; $i++) {
                if ($i >= 1 && $i <= 6) {
                    $start_time = '12:00';
                    $end_time = '16:00';
                    $status = 1;
                }

                StaffAvailability::create([
                    'id_staff' => $id_staff,
                    'number_of_week' => $i,
                    'day' => $day[$i],
                    'short_day' => $short_day[$i],
                    'start_time' => $start_time ?? null,
                    'end_time' => $end_time ?? null,
                    'status' => $status ?? 0,
                ]);
            }
        }

        $staff_availability = StaffAvailability::where('soft_delete', 0)
            ->where('id_staff', $id_staff)
            ->select([
                'id_staff_availability',
                'number_of_week',
                'day',
                'short_day',
                'status',
                'start_time',
                'end_time',
            ])
            ->orderBy('number_of_week', 'ASC')
            ->get();

        $staff_specialization = StaffSpecialization::where('staff_specialization.soft_delete', 0)
            ->where('staff_specialization.id_staff', $id_staff)
            ->rightJoin('partner_category', 'partner_category.id_partner_category', '=', 'staff_specialization.id_partner_category')
            ->rightJoin('categories', 'partner_category.id_category', '=', 'categories.id_category')
            ->select([
                'staff_specialization.id_staff_specialization',
                'categories.id_category',
                'categories.category',
                'partner_category.color',
            ])
            ->get();

        $review = Review::where('review.soft_delete', 0)
            ->rightJoin('booking', 'booking.id_booking', '=', 'review.id_booking')
            ->where('booking.id_staff', $id_staff)
            ->with('ReviewAsset')
            ->orderBy('review.created_at', 'DESC')
            ->select([
                'review.id_review',
                'review.star_rating',
                'review.comment',
            ])
            ->get();

        $data['staff_availability'] = $staff_availability;
        $data['staff_specialization'] = $staff_specialization;
        $data['review'] = $review;

        return ResultHelpers::success($data, 200, true);
    }
}
