<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use App\Models\Booking;
use App\Models\BookingService;
use App\Models\Partner;
use App\Models\Customer;

class PartnerClientController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-client/list",
     *      operationId="listPartnerClient",
     *      tags={"Partner Client"},
     *      summary="Show list of partner client",
     *      description="Returns list of partner client data",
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

        $data = Booking::where('booking.soft_delete', 0)
            ->where('booking.id_partner', $id_partner)
            ->rightJoin('customer', 'customer.id_customer', '=', 'booking.id_customer')
            ->select([
                'booking.id_customer',
                'customer.fullname',
                'customer.email',
                'customer.phone',
                'customer.profile_icon',
            ])
            ->groupBy('id_customer')
            ->distinct()
            ->orderBy('fullname', 'ASC')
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
     *      path="/partner-client/details",
     *      operationId="detailsPartnerClient",
     *      tags={"Partner Client"},
     *      summary="Show details of partner client",
     *      description="Returns details of partner client data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> and <b>id_customer</b> is required.",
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
    public function details(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'id_customer',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        $customer = Customer::select(
            'id_customer','fullname','email','phone','profile_icon','birth'
        )
            ->find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer data not found.', 400, false);
        $customer['age'] = $customer->age;
        if($customer->profile_icon){
            $url_icon = Storage::disk('public')->url($customer->profile_icon);
            $customer['profile_icon'] = $url_icon;
        }

        $purchases_history = BookingService::rightJoin('partner_service', 'partner_service.id_partner_service', 'booking_service.id_partner_service')
            ->rightJoin('booking', 'booking.id_booking', 'booking_service.id_booking')
            ->where('booking.id_customer', $id_customer)
            ->where('booking.id_partner', $id_partner)
            ->where('booking.soft_delete', 0)
            ->where('booking_service.soft_delete', 0)
            ->select([
                'booking_service.id_booking_service',
                'booking.id_booking',
                'partner_service.name_service',
                'partner_service.price',
                'partner_service.duration',
            ])
            ->orderBy('booking_service.id_booking_service', 'DESC')
            ->get()
            ->unique('name_service');

        $bookings = Booking::where('soft_delete', 0)
            ->select([
                'id_booking','id_customer','id_staff','datetime','end_datetime','comment',
                'total_payment','status','booking_code','payment_type','payment_ref',
            ])
            ->where('id_customer', $id_customer)
            ->where('id_partner', $id_partner)
            ->with(['Customer','Staff','ManyBookingService.OnePartnerService'])
            ->orderBy('id_booking', 'DESC')
            ->get();

        $data['customer'] = $customer;
        $data['purchases_history'] = $purchases_history;
        $data['bookings'] = $bookings;

        
        return ResultHelpers::success($data, 200, true);
    }
}
