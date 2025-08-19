<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use App\Models\AdminNotifications;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Mollie\Laravel\Facades\Mollie;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Cache;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

use App\Models\Customer;
use App\Models\Partner;
use App\Models\PartnerService;
use App\Models\Staff;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\Review;
use App\Models\ReviewAsset;

class BookingController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    /**
     * @OA\Get(
     *      path="/booking/show-all",
     *      operationId="showAllBooking",
     *      tags={"Booking"},
     *      summary="Show All Booking",
     *      description="Returns Booking Data",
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
            $booking = Booking::with('BookingService')->orderBy('updated_at', 'desc')->get();
            if (count($booking) === 0) {
                throw ValidationException::withMessages([
                    'error' => 'Booking data is null',
                ]);
            }
            return ResultHelpers::success($booking, 200, true);
        } catch (ValidationException $e) {
            return ResultHelpers::errors($e->getMessage(), 400, false);
        }
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/show-with-service",
     *      operationId="showBookingWithService",
     *      tags={"Booking"},
     *      summary="Show Booking With Service",
     *      description="Returns booking with service data data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_booking</b> is required.",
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

    public function showWithService(Request $request)
    {
        $requestData = $request->only(['id_booking']);
        $id_booking = $requestData['id_booking'] ?? null;
        if (!$id_booking) return ResultHelpers::errors('id_booking is required', 400, false);

        $booking = Booking::with('BookingService')->find($id_booking);

        if (!$booking) return ResultHelpers::errors('booking not found', 400, false);

        return ResultHelpers::success($booking, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/show-with-customer",
     *      operationId="showBookingWithCustomer",
     *      tags={"Booking"},
     *      summary="Show Booking With Customer",
     *      description="Returns booking with customer data data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_booking</b> is required.",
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

    public function showWithCustomer(Request $request)
    {
        $requestData = $request->only(['id_booking']);

        $id_booking = $requestData['id_booking'] ?? null;
        if (!$id_booking) return ResultHelpers::errors('id_booking required', 400, false);

        $booking = Booking::with('Customer')->find($id_booking);
        if (!$booking)  return ResultHelpers::errors('booking not found', 400, false);
        return ResultHelpers::success($booking, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/show",
     *      operationId="showBooking",
     *      tags={"Booking"},
     *      summary="Show Booking",
     *      description="Returns booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>uuid</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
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
    public function show(Request $request)
    {
        $requestData = $request->only([
            'uuid',
        ]);

        $uuid = $requestData['uuid'] ?? null;

        $data = Booking::where('uuid', $uuid)
            ->with(['Partner', 'Customer', 'Staff', 'ManyBookingService.OnePartnerService'])
            ->first();

        $data['review'] = Review::where('id_customer', $data->id_customer)->where('id_booking', $data->id_booking)->first();
        if ($data['review']) {
            $data['review']['review_assets'] = ReviewAsset::where('id_review', $data['review']->id_review)->get();
        }

        if (!$data) return ResultHelpers::errors('Booking data not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/show-service",
     *      operationId="showServiceBooking",
     *      tags={"Booking"},
     *      summary="Show list service by click staff on booking page",
     *      description="Returns list service data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> & <b>id_staff</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_staff", type="number", format="integer", example="1"),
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
    public function showService(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'id_staff',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $id_staff = $requestData['id_staff'] ?? null;
        if (!$id_partner || !$id_staff) return ResultHelpers::errors('ID Partner & ID Staff is required.', 400, false);

        $data = PartnerService::where('partner_service.soft_delete', 0)
            ->rightJoin('partner_category', 'partner_category.id_partner_category', '=', 'partner_service.id_partner_category')
            ->rightJoin('partner_service_employee', 'partner_service_employee.id_partner_service', '=', 'partner_service.id_partner_service')
            ->where('partner_category.id_partner', $id_partner)
            ->where('partner_service_employee.id_staff', $id_staff)
            ->select([
                'partner_service.id_partner_service',
                'partner_service.name_service',
                'partner_service.price',
                'partner_service.duration',
            ])
            ->get();

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/store",
     *      operationId="storeBooking",
     *      tags={"Booking"},
     *      summary="Store booking",
     *      description="Returns store booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_booking</b> is for update & remove this object for create new data.
                    <br> - remove object if you don't want to change the data.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_booking", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_customer", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_staff", type="number", format="integer", example="1"),
     *              @OA\Property(property="datetime", type="string", format="datetime", example="2023-06-20 11:00"),
     *              @OA\Property(property="comment", type="string", example="Hello! I’d like to have a classic bridal makeup."),
     *              @OA\Property(
     *                  property="id_partner_service",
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
    public function store(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
            'id_customer',
            'id_partner',
            'id_staff',
            'datetime',
            'comment',
            'id_partner_service',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $id_partner = $requestData['id_partner'] ?? null;
        $id_staff = $requestData['id_staff'] ?? null;
        $datetime = $requestData['datetime'] ?? null;
        $comment = $requestData['comment'] ?? null;
        $id_partner_service = $requestData['id_partner_service'] ?? null;

        $storeType = 'update';
        if ($id_booking) $data = Booking::find($id_booking);
        else {
            $data = new Booking();
            $storeType = 'add';
        }
        if (!$data) $data = new Booking();

        $customer = Customer::find($id_customer);
        $partner = Partner::find($id_partner);
        $staff = Staff::find($id_staff);

        if (!$customer) return ResultHelpers::errors('Customer not found.', false, 400);
        if (!$partner) return ResultHelpers::errors('Partner not found.', false, 400);
        if (!$staff) return ResultHelpers::errors('Staff not found.', false, 400);

        $counted_time = 0;
        $total_booking = 0;
        $discount = 0;
        if ($id_partner_service) {
            $counted_time = PartnerService::whereIn('id_partner_service', $id_partner_service)
                ->sum('duration');

            $total_booking = PartnerService::whereIn('id_partner_service', $id_partner_service)
                ->sum('price');

            if ($total_booking > 0) {
                // Tax 20%
                $tax = (0.2 * $total_booking);
                $total_booking = $total_booking - $tax;
                $data->tax = $tax;

                // Payment calculation
                $data->total_booking = $total_booking;
                $total_payment = $total_booking - $discount;
                // Warning: Fee is commented because now is pay at venue
                // $fee = round(($total_payment * ($partner->fee_percentage / 100)) + ($partner->fee_peni / 100), 2);
                // $data->fee = $fee;

                // $total_payment += $fee;
                $total_payment += $tax;
                $data->total_payment = round($total_payment, 2);
            }
        }

        !$data->uuid && $data->uuid = Str::uuid()->toString();
        $id_customer && $data->id_customer = $id_customer;
        $id_partner && $data->id_partner = $id_partner;
        $id_staff && $data->id_staff = $id_staff;
        $comment && $data->comment = $comment;

        if ($datetime) {
            $start = Carbon::parse($datetime);
            if (!$start) $start = Carbon::now();
            $start_format = $start->copy()->format('Y-m-d H:i');
            if (!$counted_time) $counted_time = 0;
            $end_datetime = $start->copy()->addMinutes($counted_time)->format('Y-m-d H:i');

            $start_format && $data->datetime = $start_format;
            $end_datetime && $data->end_datetime = $end_datetime;
        }

        if (!$data->booking_code) {
            $words = explode(" ", $partner->company_name);
            $acronym = "";

            foreach ($words as $w) {
                $acronym .= mb_substr($w, 0, 1);
            }

            $total_digit = 7;
            $total_booking = Booking::where('id_partner', $partner->id_partner)->count() + 1;
            $digit_acronym = strlen($acronym);
            $digit_booking = strlen($total_booking);
            $digit_booking_needs = $total_digit - $digit_acronym;
            if ($digit_booking > $digit_booking_needs) {
                $total_booking = substr($total_booking, $digit_booking - $digit_booking_needs);
            } else {
                for ($i = 0; $i < (int)($digit_booking_needs - $digit_booking); $i++) {
                    $acronym .= "0";
                }
            }

            $data->booking_code = $acronym . $total_booking;
        }
        $data->save();

        if ($storeType == 'add') {
            // add notifications admin
            $notification = new AdminNotifications();
            $notification->status = 0;
            $notification->name = 'Customer (Service Booked)';
            $notification->description = "$customer->fullname has successfully booked new services at the $partner->company_name.";
            $notification->save();
        }

        if ($id_partner_service) {
            BookingService::where('id_booking', $data->id_booking)
                ->forceDelete();

            $start_range_time_service = $start->copy();
            $end_range_time_service = $start_range_time_service->copy();
            foreach ($id_partner_service as $key => $value) {
                $partner_service = PartnerService::find($value);
                if ($partner_service) {
                    $start_range_time_service = $end_range_time_service->copy();
                    $end_range_time_service = $start_range_time_service->copy()->addMinutes($partner_service->duration);
                    $range_time_service = $start_range_time_service->copy()->format('H:i') . ' - ' . $end_range_time_service->copy()->format('H:i');

                    BookingService::create([
                        'id_booking' => $data->id_booking,
                        'id_partner_service' => $value,
                        'range_time' => $range_time_service,
                    ]);
                }
            }
        }

        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);     // Passing `true` enables exceptions

        $customer = Customer::find($data->id_customer);
        try {
            $mail->SMTPDebug = 0;
            $mail->isSMTP();
            $mail->Host = env('MAIL_HOST');
            $mail->SMTPAuth = true;
            $mail->Username = env('MAIL_USERNAME');
            $mail->Password = env('MAIL_PASSWORD');
            $mail->SMTPSecure = env('MAIL_ENCRYPTION');
            $mail->Port = env('MAIL_PORT');

            $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
            $mail->addAddress($customer->email);
            $mail->addCC($customer->email);
            $mail->addBCC($customer->email);

            $mail->isHTML(true);

            $mail->Subject = 'Thanks For Booking';
            $mail->Body = '
                <body
                    style="box-sizing: border-box; margin: 0; padding: 0; font-family: sans-serif; font-size: 16px; line-height: 1.5em; background: #F8F9FB;">
                    <div style="box-sizing: border-box; width: 100%; border-top: 4px solid #66C1EE; padding: 40px 20px;">
                        <div style="box-sizing: border-box; margin-top: 48px auto 0; text-align: center;">
                        <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1707983098/kyue/g5lvaa0we3gqxuhmxh2m.png" alt="Logo"
                            width="110" height="48" style="box-sizing: border-box; width: auto; height: 48px; margin: auto;" />
                        </div>
                        <div
                        style="box-sizing: border-box; width: 100%; padding: 32px; background: #FFF; border-radius: 12px; max-width: 480px; text-align: center; margin: 48px auto 0;">
                        <div style="box-sizing: border-box; margin: 0 auto; text-align: center;">
                            <!-- <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/ovamfuf2emnxdvubzs72.png"
                            alt="Success" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" /> -->
                            <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/xxd0jlvmwbqyhejjn2rs.png"
                            alt="Info" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" />
                            <!-- <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/dgrvu6gzt2h9h0eefmei.png"
                            alt="Alert" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" /> -->
                            <div style="box-sizing: border-box; margin-top: 24px;">
                            <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">Thanks For Booking</h4>
                            <p
                                style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                Your booking has been entered into our system. Please proceed with the payment to continue the booking process!</p>
                            </div>
                        </div>
                        <div>
                            <a type="button" href="' . env("CUSTOMER_URL") . '"
                            style="box-sizing: border-box; display: inline-block; width: 100%; margin-top: 32px; padding: 14px 32px; border: 1px solid #162238; border-radius: 8px; font-size: 16px; font-weight: 600; background-color: #162238; text-decoration: none; color: #FFF;">
                            Open Kyue</a>
                        </div>
                        </div>
                        <div style="box-sizing: border-box; margin-top: 48px;">
                        <p
                            style="box-sizing: border-box; margin: 0; font-size: 14px; line-height: 1.5em; color: #959EAE; font-weight: 400; text-align: center;">
                            You\'re receiving this
                            email because of
                            your account on <a href="https://kyue.app"
                            style="box-sizing: border-box; text-decoration: none; color: #66C1EE;">kyue.app</a></p>
                        </div>
                    </div>
                </body>
            ';

            // $mail->AltBody = plain text version of email body;

            if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
        } catch (Exception $e) {
            return ResultHelpers::errors('Email could not be sent.', 400, false);
        }

        $data->BookingService->makeHidden('laravel_through_key');
        $data->with('BookingService');
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/delete",
     *      operationId="deleteBooking",
     *      tags={"Booking"},
     *      summary="Delete booking",
     *      description="Returns delete booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>uuid</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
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
    public function delete(Request $request)
    {
        $requestData = $request->only([
            'uuid',
        ]);

        $uuid = $requestData['uuid'] ?? null;
        Booking::where('uuid', $uuid)
            ->first()
            ->update([
                'soft_delete' => 1
            ]);

        return ResultHelpers::success('Booking deleted.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/staff-hour-booked",
     *      operationId="staffHourBookedBooking",
     *      tags={"Booking"},
     *      summary="Show staff hour booked for booking",
     *      description="Returns staff hour booked for booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_staff</b> and <b>date</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_staff", type="integer", example="1"),
     *              @OA\Property(property="date", type="string", example="2023-12-12"),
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
    public function staffHourBooked(Request $request)
    {
        $requestData = $request->only([
            'id_staff',
            'date',
        ]);

        $id_staff = $requestData['id_staff'] ?? null;
        $date = $requestData['date'] ?? null;
        if (!$id_staff || !$date) return ResultHelpers::errors('ID Staff & Date is required.', false, 400);

        $data = Booking::where('id_staff', $id_staff)
            ->whereDate('datetime', $date)
            ->where('soft_delete', 0)
            ->where('status', '>', 0)
            ->where('status', '<', 4)
            ->select([
                'id_booking',
                'id_staff',
                'uuid',
                'datetime',
                'end_datetime',
            ])
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/request-payment",
     *      operationId="requestPaymentBooking",
     *      tags={"Booking"},
     *      summary="Request payment booking",
     *      description="Returns request payment booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_booking</b> & <b>payment_type</b> is required.
                    <br> - payment_type (1: credit_card, 2: apple_pay, 3: google_pay, 4: paid_at_venue).",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_booking", type="number", format="integer", example="1"),
     *              @OA\Property(property="payment_type", type="number", format="integer", example="1"),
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
    public function requestPayment(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
            'payment_type',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;
        $payment_type = $requestData['payment_type'] ?? null;
        if (!$id_booking || !$payment_type) return ResultHelpers::errors('ID Booking & Payment Type is required.', false, 400);
        $booking = Booking::with('Partner', 'Customer', 'Staff', 'ManyBookingService.OnePartnerService')
            ->find($id_booking);
        if (!$booking) return ResultHelpers::errors('Booking not found.', false, 400);
        $payment_type && $booking->payment_type = $payment_type;
        $booking->save();
        $booking->BookingService->makeHidden('laravel_through_key');

        if ($payment_type <= 3) {
            try {
                if (!$booking->payment_ref) {
                    $payment = Mollie::api()->payments()->create([
                        'amount' => [
                            'currency' => 'GBP', // Type of currency you want to send
                            'value' => number_format((float)$booking->total_payment, 2, '.', ''), // You must send the correct number of decimals, thus we enforce the use of strings
                        ],
                        'description' => 'Payment Booking Service',
                        'redirectUrl' => route('mollie--success'), // after the payment completion where you to redirect
                    ]);

                    $result_payment = Mollie::api()->payments()->get($payment->id);
                    $booking->payment_ref = $payment->id;
                    $booking->save();
                } else $result_payment = Mollie::api()->payments()->get($booking->payment_ref);

                $data['status'] = $result_payment->status;
                $data['paid'] = $result_payment->isPaid();
                $data['expired'] = $result_payment->expiredAt;
                $data['url_payment'] = $result_payment->getCheckoutUrl();
            } catch (\Throwable $th) {
                // throw $th;
                $data['error'] = true;
                $data['detail'] = $th->getMessage();
            }
        } else {
            if ($booking->status < 1) {
                $booking->status = 1;
                $booking->save();

                $hour_duration = floor(Carbon::parse($booking->datetime)->diffInMinutes(Carbon::parse($booking->end_datetime)) / 60);
                $minutes_duration = Carbon::parse($booking->datetime)->diffInMinutes(Carbon::parse($booking->end_datetime)) % 60;
                $hour_label = $hour_duration > 0 ? $hour_duration . 'h ' : '';
                $minutes_label = $minutes_duration > 0 ? $minutes_duration . 'm' : '';
                $duration_label = $hour_label . $minutes_label;

                $label_service = '';
                foreach ($booking->ManyBookingService as $key => $value) {
                    $label_service .= '
                    <div style="display: table; clear: both; width: 100%; margin-top: ' . ($key != 0 ? "12px" : "0px") . ';">
                        <div style="display: block;float: left;">
                        <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0 0 4px;">' . $value->OnePartnerService->name_service . '</p>
                        <div style="display: block;">
                            <p style="color: #959EAE;margin: 0;font-size: 14px;line-height: 18px;display: inline;">' . $value->range_time . '</p>
                            <span style="width: 4px;height: 4px;border-radius: 100%;background-color: #959EAE;margin: auto 8px;display: inline-block;position: relative;top: -3px;"></span>
                            <p style="color: #959EAE;margin: 0;font-size: 14px;line-height: 18px;display: inline;">' . $value->OnePartnerService->duration . 'm</p>
                        </div>
                        </div>
                        <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;display: block;float: right;">£' . number_format((float)$value->OnePartnerService->price, 2, '.', '') . '</p>
                    </div>';
                }

                require base_path("vendor/autoload.php");
                $mail = new PHPMailer(true);     // Passing `true` enables exceptions

                try {
                    $mail->SMTPDebug = 0;
                    $mail->isSMTP();
                    $mail->Host = env('MAIL_HOST');
                    $mail->SMTPAuth = true;
                    $mail->Username = env('MAIL_USERNAME');
                    $mail->Password = env('MAIL_PASSWORD');
                    $mail->SMTPSecure = env('MAIL_ENCRYPTION');
                    $mail->Port = env('MAIL_PORT');

                    $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                    $mail->addAddress($booking->Customer->email);
                    $mail->addCC($booking->Customer->email);
                    $mail->addBCC($booking->Customer->email);

                    $mail->isHTML(true);

                    $mail->Subject = 'Booking Receipt';
                    $mail->Body = '
                        <body style="margin: 0; padding: 0; font-family: sans-serif; font-size: 16px; line-height: 1.5em; background: #F8F9FB;display: block;">
                            <div style="border-top: 4px solid #66C1EE; padding: 40px 20px; display: block; margin: 0 auto; width: 100%;">
                            <div style="display: block; margin: 0 auto;">
                                <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1707983098/kyue/g5lvaa0we3gqxuhmxh2m.png" alt="Logo"
                                width="110" height="48" style="width: auto; height: 48px;display: block;margin: 0 auto;" />
                            <div
                                style="width: 100%; display: block; margin: 40px auto 0; padding: 32px; background: #FFF; border-radius: 12px; max-width: 480px; text-align: center; border-top: 2px solid #66C1EE;">
                                <div style="display: block; margin: 0 auto; row-gap: 24px;width: 100%;">
                                <img src="https://res.cloudinary.com/dcuclssha/image/upload/v1708917858/Date_Success_vjfnzz.png" alt="Success" width="100" height="100" style="width: auto; height: 100px; margin: 0 auto;" />
                                <div style="display: block;width: 100%; margin-top: 12px;">
                                    <h4 style="margin: 0 auto 32px; color: #162238; font-size: 24px; font-weight: 600;">Payment Success!</h4>
                                    <p style="margin: 0 0 16px; font-size: 20px; color: #162238; font-weight: 400; text-align: left;">Dear <span style="font-weight: 600;">' . $booking->Customer->fullname . '</span>,</p>
                                    <p style="margin: 0; font-size: 18px; color: #162238; font-weight: 400; text-align: left;">Your booking reservation has been successfully confirmed. Receipt details are provided below.</p>
                                    <div style="height: max-content;border-top: 2px dashed #E0E3EB;margin: 24px 0 24px;"></div>
                                    <div style="display:block; padding:20px 16px;border-radius:12px;background:#F3F5F8;text-align: left;">
                                    <div style="display: block;">
                                        <p style="color: #162238;font-weight: 600;font-size: 18px;line-height: 22px;margin: 0 0 4px;">' . Carbon::parse($booking->datetime)->format('d M Y') . ' at ' . Carbon::parse($booking->datetime)->format('H:i') . '</p>
                                        <p style="color: #959EAE;margin: 0;">Booking ref: <span style="margin-left: 8px;display: inline-block;color: #162238;font-weight: 600;">#' . $booking->booking_code . '</span></p>
                                    </div>
                                    <div style="height: max-content;border-top: #E0E3EB 1px solid;margin: 16px 0;"></div>
                                    <div style="display: block;">
                                        <div style="display: table; clear: both; width: 100%; margin-bottom: 12px;">
                                        <div style="display: inline;float: left;">
                                            <img src="https://res.cloudinary.com/dcuclssha/image/upload/v1708483207/oveeugyovempefugcrba.png" width="22" height="22" style="object-fit: cover;border-radius: 100%;display: inline;position: relative;top: 4px;">
                                            <p style="color: #162238;font-weight: 600;font-size: 16px;line-height: 20px;margin: 0;display: inline;">' . $booking->Partner->company_name . '</p>
                                        </div>
                                        <span style="display: inline;background-color: #66C1EE;color: white;font-size: 12px;line-height: 16px;padding: 4px 8px;border-radius: 64px;margin-top: 8px;float: right;">' . ($booking->status == 1 ? "Need Acc" : "Confirmed") . '</span>
                                        </div>
                                        <div style="display: table; clear: both; width: 100%; margin-bottom: 12px;">
                                        <div style="display: inline; float: left;">
                                            <p style="color: #959EAE;margin: 0 0 4px;font-size: 14px;line-height: 18px;">Specialist</p>
                                            <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;">' . $booking->Staff->name . '</p>
                                        </div>
                                        <div style="display: inline; float: right;">
                                            <p style="color: #959EAE;margin: 0 0 4px;font-size: 14px;line-height: 18px;">Total Duration</p>
                                            <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;">' . $duration_label . '</p>
                                        </div>
                                        </div>
                                    </div>
                                    <div style="height: max-content;border-top: #E0E3EB 1px solid;margin: 16px 0;"></div>
                                    ' . $label_service . '
                                    <div style="background-color: white;border: 1px solid #E0E3EB;border-radius: 12px;padding: 12px 16px;font-size: 14px;line-height: 18px;margin: 20px auto;">
                                        ' . $booking->comment . '
                                    </div>
                                    <div style="height: max-content;border-top: #E0E3EB 1px solid;margin: 16px 0;"></div>
                                    <div style="display: table;clear: both;width: 100%;">
                                        <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;float: left;">Tax</p>
                                        <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;float: right;">£' . number_format((float)$booking->tax, 2, '.', '') . '</p>
                                    </div>
                                    <div style="display: table;clear: both;width: 100%; margin-top: 12px;">
                                        <p style="color: #162238;font-weight: 600;font-size: 18px;line-height: 22px;margin: 0;float: left;">Total</p>
                                        <p style="color: #66C1EE;font-weight: 600;font-size: 18px;line-height: 22px;margin: 0;float: right;">£' . number_format((float)$booking->total_payment, 2, '.', '') . '</p>
                                    </div>
                                    </div>
                                </div>
                                </div>
                                <a type="button" href="' . env("CUSTOMER_URL") . '/account/bookings"
                                style="display: block; padding: 14px 32px; gap: 8px; border: 1px solid #162238; border-radius: 8px; font-size: 16px; font-weight: 600; background-color: #162238; text-decoration: none; color: #FFF;margin-top: 32px;">View my Bookings</a>
                            </div>
                            <div>
                                <p style="display:block; text-align: center; margin: 0 auto; font-size: 14px; line-height: 1.5em; color: #959EAE; font-weight: 400;">You\'re receiving this
                                email because of
                                your account on <a href="https://kyue.app" style="text-decoration: none; color: #66C1EE;">kyue.app</a></p>
                            </div>
                            </div>
                        </body>
                    ';

                    // $mail->AltBody = plain text version of email body;

                    if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                } catch (Exception $e) {
                    return ResultHelpers::errors('Email could not be sent.', 400, false);
                }

                require base_path("vendor/autoload.php");
                $mail = new PHPMailer(true);     // Passing `true` enables exceptions

                try {
                    $mail->SMTPDebug = 0;
                    $mail->isSMTP();
                    $mail->Host = env('MAIL_HOST');
                    $mail->SMTPAuth = true;
                    $mail->Username = env('MAIL_USERNAME');
                    $mail->Password = env('MAIL_PASSWORD');
                    $mail->SMTPSecure = env('MAIL_ENCRYPTION');
                    $mail->Port = env('MAIL_PORT');

                    $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                    $mail->addAddress($booking->Partner->email);
                    $mail->addCC($booking->Partner->email);
                    $mail->addBCC($booking->Partner->email);

                    $mail->isHTML(true);

                    $mail->Subject = 'New Booking by Customer';
                    $mail->Body = '
                    <body
                        style="box-sizing: border-box; margin: 0; padding: 0; font-family: sans-serif; font-size: 16px; line-height: 1.5em; background: #F8F9FB;">
                        <div style="box-sizing: border-box; width: 100%; border-top: 4px solid #66C1EE; padding: 40px 20px;">
                            <div style="box-sizing: border-box; margin-top: 48px auto 0; text-align: center;">
                            <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1707983098/kyue/g5lvaa0we3gqxuhmxh2m.png" alt="Logo"
                                width="110" height="48" style="box-sizing: border-box; width: auto; height: 48px; margin: auto;" />
                            </div>
                            <div
                            style="box-sizing: border-box; width: 100%; padding: 32px; background: #FFF; border-radius: 12px; max-width: 480px; text-align: center; margin: 48px auto 0;">
                            <div style="box-sizing: border-box; margin: 0 auto; text-align: center;">
                                <!-- <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/ovamfuf2emnxdvubzs72.png"
                                alt="Success" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" /> -->
                                <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/xxd0jlvmwbqyhejjn2rs.png"
                                alt="Info" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" />
                                <!-- <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/dgrvu6gzt2h9h0eefmei.png"
                                alt="Alert" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" /> -->
                                <div style="box-sizing: border-box; margin-top: 24px;">
                                <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">New Booking Coming</h4>
                                <p
                                    style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                    A new booking has been made by a customer. Kindly check your dashboard and accept the booking to proceed with the booking process!</p>
                                </div>
                            </div>
                            <div>
                                <a type="button" href="' . env("CUSTOMER_URL") . '/provider"
                                style="box-sizing: border-box; display: inline-block; width: 100%; margin-top: 32px; padding: 14px 32px; border: 1px solid #162238; border-radius: 8px; font-size: 16px; font-weight: 600; background-color: #162238; text-decoration: none; color: #FFF;">
                                Open Kyue</a>
                            </div>
                            </div>
                            <div style="box-sizing: border-box; margin-top: 48px;">
                            <p
                                style="box-sizing: border-box; margin: 0; font-size: 14px; line-height: 1.5em; color: #959EAE; font-weight: 400; text-align: center;">
                                You\'re receiving this
                                email because of
                                your account on <a href="https://kyue.app"
                                style="box-sizing: border-box; text-decoration: none; color: #66C1EE;">kyue.app</a></p>
                            </div>
                        </div>
                    </body>
                ';

                    // $mail->AltBody = plain text version of email body;

                    if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                } catch (Exception $e) {
                    return ResultHelpers::errors('Email could not be sent.', 400, false);
                }
            }

            $data['status'] = "closed";
            $data['paid'] = true;
            $data['expired'] = null;
            $data['url_payment'] = null;
        }

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/booking/accept-payment",
     *      operationId="acceptPaymentBooking",
     *      tags={"Booking"},
     *      summary="Accept payment booking",
     *      description="Returns accept payment booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_booking</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_booking", type="number", format="integer", example="1"),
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
    public function acceptPayment(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;
        $payment_ref = $requestData['payment_ref'] ?? null;
        $data = Booking::with('Partner', 'Customer', 'Staff', 'ManyBookingService.OnePartnerService')
            ->find($id_booking);
        if (!$data) return ResultHelpers::errors('Booking not found.', false, 400);
        if (!$data->payment_type) return ResultHelpers::errors('Payment has not been selected, please select the payment first.', false, 400);
        if ($data->status < 1) {
            if ($data->payment_type != 4) {
                try {
                    $result_payment = Mollie::api()->payments()->get($data->payment_ref);
                    if (!$result_payment->isPaid()) return ResultHelpers::errors('Payment has not been completed, please complete the payment first.', false, 400);
                } catch (\Throwable $th) {
                    // throw $th;
                }
            }

            $data->status = 1;
            $data->save();

            $hour_duration = floor(Carbon::parse($data->datetime)->diffInMinutes(Carbon::parse($data->end_datetime)) / 60);
            $minutes_duration = Carbon::parse($data->datetime)->diffInMinutes(Carbon::parse($data->end_datetime)) % 60;
            $hour_label = $hour_duration > 0 ? $hour_duration . 'h ' : '';
            $minutes_label = $minutes_duration > 0 ? $minutes_duration . 'm' : '';
            $duration_label = $hour_label . $minutes_label;

            $label_service = '';
            foreach ($data->ManyBookingService as $key => $value) {
                $label_service .= '
                    <div style="display: table; clear: both; width: 100%; margin-top: ' . ($key != 0 ? "12px" : "0px") . ';">
                        <div style="display: block;float: left;">
                        <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0 0 4px;">' . $value->OnePartnerService->name_service . '</p>
                        <div style="display: block;">
                            <p style="color: #959EAE;margin: 0;font-size: 14px;line-height: 18px;display: inline;">' . $value->range_time . '</p>
                            <span style="width: 4px;height: 4px;border-radius: 100%;background-color: #959EAE;margin: auto 8px;display: inline-block;position: relative;top: -3px;"></span>
                            <p style="color: #959EAE;margin: 0;font-size: 14px;line-height: 18px;display: inline;">' . $value->OnePartnerService->duration . 'm</p>
                        </div>
                        </div>
                        <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;display: block;float: right;">£' . number_format((float)$value->OnePartnerService->price, 2, '.', '') . '</p>
                    </div>';
            }

            require base_path("vendor/autoload.php");
            $mail = new PHPMailer(true);     // Passing `true` enables exceptions

            try {
                $mail->SMTPDebug = 0;
                $mail->isSMTP();
                $mail->Host = env('MAIL_HOST');
                $mail->SMTPAuth = true;
                $mail->Username = env('MAIL_USERNAME');
                $mail->Password = env('MAIL_PASSWORD');
                $mail->SMTPSecure = env('MAIL_ENCRYPTION');
                $mail->Port = env('MAIL_PORT');

                $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                $mail->addAddress($data->Customer->email);
                $mail->addCC($data->Customer->email);
                $mail->addBCC($data->Customer->email);

                $mail->isHTML(true);

                $mail->Subject = 'Payment Success';
                $mail->Body = '
                    <body style="margin: 0; padding: 0; font-family: sans-serif; font-size: 16px; line-height: 1.5em; background: #F8F9FB;display: block;">
                        <div style="border-top: 4px solid #66C1EE; padding: 40px 20px; display: block; margin: 0 auto; width: 100%;">
                        <div style="display: block; margin: 0 auto;">
                            <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1707983098/kyue/g5lvaa0we3gqxuhmxh2m.png" alt="Logo"
                            width="110" height="48" style="width: auto; height: 48px;display: block;margin: 0 auto;" />
                        <div
                            style="width: 100%; display: block; margin: 40px auto 0; padding: 32px; background: #FFF; border-radius: 12px; max-width: 480px; text-align: center; border-top: 2px solid #66C1EE;">
                            <div style="display: block; margin: 0 auto; row-gap: 24px;width: 100%;">
                            <img src="https://res.cloudinary.com/dcuclssha/image/upload/v1708917858/Date_Success_vjfnzz.png" alt="Success" width="100" height="100" style="width: auto; height: 100px; margin: 0 auto;" />
                            <div style="display: block;width: 100%; margin-top: 12px;">
                                <h4 style="margin: 0 auto 32px; color: #162238; font-size: 24px; font-weight: 600;">Payment Success!</h4>
                                <p style="margin: 0 0 16px; font-size: 20px; color: #162238; font-weight: 400; text-align: left;">Dear <span style="font-weight: 600;">' . $data->Customer->fullname . '</span>,</p>
                                <p style="margin: 0; font-size: 18px; color: #162238; font-weight: 400; text-align: left;">Your booking reservation has been successfully confirmed. Receipt details are provided below.</p>
                                <div style="height: max-content;border-top: 2px dashed #E0E3EB;margin: 24px 0 24px;"></div>
                                <div style="display:block; padding:20px 16px;border-radius:12px;background:#F3F5F8;text-align: left;">
                                <div style="display: block;">
                                    <p style="color: #162238;font-weight: 600;font-size: 18px;line-height: 22px;margin: 0 0 4px;">' . Carbon::parse($data->datetime)->format('d M Y') . ' at ' . Carbon::parse($data->datetime)->format('H:i') . '</p>
                                    <p style="color: #959EAE;margin: 0;">Booking ref: <span style="margin-left: 8px;display: inline-block;color: #162238;font-weight: 600;">#' . $data->booking_code . '</span></p>
                                </div>
                                <div style="height: max-content;border-top: #E0E3EB 1px solid;margin: 16px 0;"></div>
                                <div style="display: block;">
                                    <div style="display: table; clear: both; width: 100%; margin-bottom: 12px;">
                                    <div style="display: inline;float: left;">
                                        <img src="https://res.cloudinary.com/dcuclssha/image/upload/v1708483207/oveeugyovempefugcrba.png" width="22" height="22" style="object-fit: cover;border-radius: 100%;display: inline;position: relative;top: 4px;">
                                        <p style="color: #162238;font-weight: 600;font-size: 16px;line-height: 20px;margin: 0;display: inline;">' . $data->Partner->company_name . '</p>
                                    </div>
                                    <span style="display: inline;background-color: #66C1EE;color: white;font-size: 12px;line-height: 16px;padding: 4px 8px;border-radius: 64px;margin-top: 8px;float: right;">' . ($data->status == 1 ? "Need Acc" : "Confirmed") . '</span>
                                    </div>
                                    <div style="display: table; clear: both; width: 100%; margin-bottom: 12px;">
                                    <div style="display: inline; float: left;">
                                        <p style="color: #959EAE;margin: 0 0 4px;font-size: 14px;line-height: 18px;">Specialist</p>
                                        <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;">' . $data->Staff->name . '</p>
                                    </div>
                                    <div style="display: inline; float: right;">
                                        <p style="color: #959EAE;margin: 0 0 4px;font-size: 14px;line-height: 18px;">Total Duration</p>
                                        <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;">' . $duration_label . '</p>
                                    </div>
                                    </div>
                                </div>
                                <div style="height: max-content;border-top: #E0E3EB 1px solid;margin: 16px 0;"></div>
                                ' . $label_service . '
                                <div style="background-color: white;border: 1px solid #E0E3EB;border-radius: 12px;padding: 12px 16px;font-size: 14px;line-height: 18px;margin: 20px auto;">
                                    ' . $data->comment . '
                                </div>
                                <div style="height: max-content;border-top: #E0E3EB 1px solid;margin: 16px 0;"></div>
                                <div style="display: table;clear: both;width: 100%;">
                                    <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;float: left;">Tax</p>
                                    <p style="color: #162238;font-weight: 600;font-size: 14px;line-height: 18px;margin: 0;float: right;">£' . number_format((float)$data->tax, 2, '.', '') . '</p>
                                </div>
                                <div style="display: table;clear: both;width: 100%; margin-top: 12px;">
                                    <p style="color: #162238;font-weight: 600;font-size: 18px;line-height: 22px;margin: 0;float: left;">Total</p>
                                    <p style="color: #66C1EE;font-weight: 600;font-size: 18px;line-height: 22px;margin: 0;float: right;">£' . number_format((float)$data->total_payment, 2, '.', '') . '</p>
                                </div>
                                </div>
                            </div>
                            </div>
                            <a type="button" href="' . env("CUSTOMER_URL") . '/account/bookings"
                            style="display: block; padding: 14px 32px; gap: 8px; border: 1px solid #162238; border-radius: 8px; font-size: 16px; font-weight: 600; background-color: #162238; text-decoration: none; color: #FFF;margin-top: 32px;">View my Bookings</a>
                        </div>
                        <div>
                            <p style="display:block; text-align: center; margin: 0 auto; font-size: 14px; line-height: 1.5em; color: #959EAE; font-weight: 400;">You\'re receiving this
                            email because of
                            your account on <a href="https://kyue.app" style="text-decoration: none; color: #66C1EE;">kyue.app</a></p>
                        </div>
                        </div>
                    </body>
                ';

                // $mail->AltBody = plain text version of email body;

                if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
            } catch (Exception $e) {
                return ResultHelpers::errors('Email could not be sent.', 400, false);
            }

            require base_path("vendor/autoload.php");
            $mail = new PHPMailer(true);     // Passing `true` enables exceptions

            try {
                $mail->SMTPDebug = 0;
                $mail->isSMTP();
                $mail->Host = env('MAIL_HOST');
                $mail->SMTPAuth = true;
                $mail->Username = env('MAIL_USERNAME');
                $mail->Password = env('MAIL_PASSWORD');
                $mail->SMTPSecure = env('MAIL_ENCRYPTION');
                $mail->Port = env('MAIL_PORT');

                $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
                $mail->addAddress($data->Partner->email);
                $mail->addCC($data->Partner->email);
                $mail->addBCC($data->Partner->email);

                $mail->isHTML(true);

                $mail->Subject = 'New Booking Coming';
                $mail->Body = '
                    <body
                        style="box-sizing: border-box; margin: 0; padding: 0; font-family: sans-serif; font-size: 16px; line-height: 1.5em; background: #F8F9FB;">
                        <div style="box-sizing: border-box; width: 100%; border-top: 4px solid #66C1EE; padding: 40px 20px;">
                            <div style="box-sizing: border-box; margin-top: 48px auto 0; text-align: center;">
                            <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1707983098/kyue/g5lvaa0we3gqxuhmxh2m.png" alt="Logo"
                                width="110" height="48" style="box-sizing: border-box; width: auto; height: 48px; margin: auto;" />
                            </div>
                            <div
                            style="box-sizing: border-box; width: 100%; padding: 32px; background: #FFF; border-radius: 12px; max-width: 480px; text-align: center; margin: 48px auto 0;">
                            <div style="box-sizing: border-box; margin: 0 auto; text-align: center;">
                                <!-- <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/ovamfuf2emnxdvubzs72.png"
                                alt="Success" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" /> -->
                                <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/xxd0jlvmwbqyhejjn2rs.png"
                                alt="Info" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" />
                                <!-- <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/dgrvu6gzt2h9h0eefmei.png"
                                alt="Alert" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" /> -->
                                <div style="box-sizing: border-box; margin-top: 24px;">
                                <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">New Booking Coming</h4>
                                <p
                                    style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                    A new booking has been made by a customer. Kindly check your dashboard and accept the booking to proceed with the booking process!</p>
                                </div>
                            </div>
                            <div>
                                <a type="button" href="' . env("CUSTOMER_URL") . '/provider"
                                style="box-sizing: border-box; display: inline-block; width: 100%; margin-top: 32px; padding: 14px 32px; border: 1px solid #162238; border-radius: 8px; font-size: 16px; font-weight: 600; background-color: #162238; text-decoration: none; color: #FFF;">
                                Open Kyue</a>
                            </div>
                            </div>
                            <div style="box-sizing: border-box; margin-top: 48px;">
                            <p
                                style="box-sizing: border-box; margin: 0; font-size: 14px; line-height: 1.5em; color: #959EAE; font-weight: 400; text-align: center;">
                                You\'re receiving this
                                email because of
                                your account on <a href="https://kyue.app"
                                style="box-sizing: border-box; text-decoration: none; color: #66C1EE;">kyue.app</a></p>
                            </div>
                        </div>
                    </body>
                ';

                // $mail->AltBody = plain text version of email body;

                if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
            } catch (Exception $e) {
                return ResultHelpers::errors('Email could not be sent.', 400, false);
            }
        }

        $data->BookingService->makeHidden('laravel_through_key');
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/booking/webhook-mollie/accept",
     *      operationId="acceptWebhookMollieBooking",
     *      tags={"Booking"},
     *      summary="Accept payment booking",
     *      description="Returns accept payment booking data",
     *      @OA\Parameter(
     *          name="uuid",
     *          in="query",
     *          description="UUID is from booking_uuid.",
     *          required=true,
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
    public function webhookMollieAccept(Request $request)
    {
        $requestData = $request->only([
            'uuid',
        ]);

        $uuid = $requestData['uuid'] ?? null;
        if (!$uuid) return ResultHelpers::errors('UUID is required.', false, 400);

        $data = Booking::where('uuid', $uuid)
            ->with('BookingService')
            ->first();
        if (!$data) return ResultHelpers::errors('The booking was not found.', false, 400);

        if ($data->status < 1) $data->status = 1;
        $data->save();

        $data->BookingService->makeHidden('laravel_through_key');
        return ResultHelpers::success($data, 200, true);
    }

    public function applyDiscount(Request $request)
  {
      $requestData = $request->only([
          'id_booking',
          'discount_code',
      ]);

      $id_booking = $requestData['id_booking'] ?? null;
      $discount_code = $requestData['discount_code'] ?? null;

      if (!$id_booking || !$discount_code) {
          return ResultHelpers::errors('ID Booking and Discount Code are required.', 400, false);
      }

      $booking = Booking::find($id_booking);
      if (!$booking) {
          return ResultHelpers::errors('Booking not found.', 400, false);
      }

      $discounts = [
          'SAVE10' => ['type' => 'percentage', 'value' => 10, 'expiry' => '2025-12-31', 'usage_limit' => null],
          'FIXED15' => ['type' => 'fixed', 'value' => 15, 'expiry' => '2025-08-31', 'usage_limit' => null],
      ];

      if (!array_key_exists($discount_code, $discounts)) {
          return ResultHelpers::errors('Invalid discount code.', 400, false);
      }

      $discount = $discounts[$discount_code];

      if ($discount['expiry'] && Carbon::parse($discount['expiry'])->isPast()) {
          return ResultHelpers::errors('Discount code has expired.', 400, false);
      }

      $used_count = Cache::get('discount_' . $discount_code . '_used', 0);
      if ($discount['usage_limit'] !== null && $used_count >= $discount['usage_limit']) {
          return ResultHelpers::errors('Discount code usage limit exceeded.', 400, false);
      }

      $discount_amount = 0;
      if ($discount['type'] === 'fixed') {
          $discount_amount = $discount['value'];
      } elseif ($discount['type'] === 'percentage') {
          $discount_amount = ($discount['value'] / 100) * $booking->total_booking;
      }

      $booking->discount_code = $discount_code;
      $booking->total_discount = $discount_amount;

      $total_payment = $booking->total_booking - $discount_amount + $booking->tax;
      $booking->total_payment = round($total_payment, 2);
      $booking->save();

      if ($discount['usage_limit'] !== null) {
          Cache::put('discount_' . $discount_code . '_used', $used_count + 1);
      }

      return ResultHelpers::success(['discount_amount' => $discount_amount], 200, true);
  }
}
