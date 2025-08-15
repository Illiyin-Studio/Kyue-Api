<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

use App\Models\Customer;
use App\Models\Partner;
use App\Models\PartnerService;
use App\Models\Staff;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\TransactionHistory;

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
                    <br> - Status (0: Waiting Payment, 1: Waiting Partner Confirm , 2: Confirmed , 3: Completed, 4: Cancelled)
                    <br> - payment_type (1: credit_card, 2: apple_pay, 3: google_pay, 4: paid_at_venue).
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

        if (!$start_date || !$end_date) {
            if ($start_date) $now = Carbon::parse($start_date);
            else $now = Carbon::now();
            $start_date = $now->copy()->startOfWeek();
            $end_date = $now->copy()->endOfWeek();
        }

        $data = Booking::where('soft_delete', 0)
            ->select([
                'id_booking', 'uuid', 'id_customer', 'id_staff', 'datetime', 'end_datetime', 'comment', 'total_booking',
                'total_discount', 'total_payment', 'status', 'booking_code', 'payment_type', 'payment_ref',
                DB::raw('DATE_FORMAT(booking.datetime, "%Y-%m-%d") as formatted_datetime')
            ])
            ->where(function ($q) use ($id_staff) {
                $id_staff && $q->whereIn('id_staff', $id_staff);
            })
            ->where(function ($q) use ($start_date, $end_date) {
                $start_date && $q->whereDate('datetime', '>=', $start_date);
                $end_date && $q->whereDate('datetime', '<=', $end_date);
            })
            ->where('id_partner', $id_partner)
            ->whereHas('ManyBookingService', function ($query) use ($id_partner_service) {
                $id_partner_service && $query->whereIn('booking_service.id_partner_service', $id_partner_service);
            })
            ->with(['Customer', 'Staff', 'ManyBookingService' => function ($query) use ($id_partner_service) {
                $id_partner_service && $query->whereIn('booking_service.id_partner_service', $id_partner_service);
                $query->with('OnePartnerService');
            }])
            ->get();

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-homepage/confirm",
     *      operationId="confirmPartnerHomepage",
     *      tags={"Partner Homepage"},
     *      summary="Confirm booking partner homepage",
     *      description="Returns confirm booking partner homepage data",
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
    public function confirm(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;

        if (!$id_booking) return ResultHelpers::errors('ID Booking is required.', 400, false);

        $data = Booking::find($id_booking);
        if (!$data) return ResultHelpers::errors('Booking not found.', 400, false);

        $data->status = 2;
        $data->save();

        return ResultHelpers::success('Booking confirmed.', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-homepage/reschedule",
     *      operationId="reschedulePartnerHomepage",
     *      tags={"Partner Homepage"},
     *      summary="Reschedule booking partner homepage",
     *      description="Returns reschedule booking partner homepage data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_booking</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_booking", type="number", format="integer", example="1"),
     *              @OA\Property(property="datetime", type="string", format="datetime", example="2023-06-20 11:00"),
     *              @OA\Property(property="comment", type="string", example="I really love with this service"),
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
    public function reschedule(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
            'datetime',
            'comment',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;
        $datetime = $requestData['datetime'] ?? null;
        $comment = $requestData['comment'] ?? null;

        if (!$id_booking) return ResultHelpers::errors('ID Booking is required.', 400, false);
        if (!$datetime) return ResultHelpers::errors('Datetime is required.', 400, false);

        $data = Booking::find($id_booking);
        if (!$data) return ResultHelpers::errors('Booking not found.', 400, false);

        if ($datetime) {
            $start = Carbon::parse($datetime);
            if (!$start) $start = Carbon::now();
            $start_format = $start->copy()->format('Y-m-d H:i');

            $booking_service = BookingService::where('id_booking', $id_booking)
                ->where('soft_delete', 0)
                ->get();

            $counted_time = 0;
            $start_range_time_service = $start->copy();
            $end_range_time_service = $start_range_time_service->copy();
            foreach ($booking_service as $key => $value) {
                $partner_service = PartnerService::find($value->id_partner_service);
                if ($partner_service) {
                    $counted_time += $partner_service->duration;
                    $start_range_time_service = $end_range_time_service->copy();
                    $end_range_time_service = $start_range_time_service->copy()->addMinutes($partner_service->duration);
                    $range_time_service = $start_range_time_service->copy()->format('H:i') . ' - ' . $end_range_time_service->copy()->format('H:i');

                    $value->range_time = $range_time_service;
                    $value->save();
                }
            }

            $end_datetime = $start->copy()->addMinutes($counted_time)->format('Y-m-d H:i');
            $start_format && $data->datetime = $start_format;
            $end_datetime && $data->end_datetime = $end_datetime;
            $comment && $data->comment = $comment;
            $data->save();
        }

        ////////////////////////////////////////////////////////////////////////////////
        // BOOKING MAILER CUSTOMER
        // ToDo: Slicing email template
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

            $mail->Subject = 'Booking Re-scheduled';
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
                            <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">Booking Re-scheduled</h4>
                            <p
                                style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                Your booking has been rescheduled by provider. Please check our dashboard for further information!</p>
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

        ////////////////////////////////////////////////////////////////////////////////
        // BOOKING MAILER PARTNER
        // ToDo: Slicing email template
        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);     // Passing `true` enables exceptions

        $partner = Partner::find($data->id_partner);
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
            $mail->addAddress($partner->email);
            $mail->addCC($partner->email);
            $mail->addBCC($partner->email);

            $mail->isHTML(true);

            $mail->Subject = 'Booking Re-scheduled';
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
                            <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">Booking Re-scheduled</h4>
                            <p
                                style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                One of the booking schedules has been rescheduled by yourself with the name (' . $customer->fullname . '). Please check our dashboard for further information!</p>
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

        return ResultHelpers::success('Booking rescheduled.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-homepage/completed",
     *      operationId="completedPartnerHomepage",
     *      tags={"Partner Homepage"},
     *      summary="Completed booking partner homepage",
     *      description="Returns completed booking partner homepage data",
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
    public function completed(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;

        if (!$id_booking) return ResultHelpers::errors('ID Booking is required.', 400, false);

        $data = Booking::find($id_booking);
        if (!$data) return ResultHelpers::errors('Booking not found.', 400, false);

        $data->status = 3;
        $data->save();

        $transaction_history = TransactionHistory::where('id_booking', $id_booking)
            ->where('id_partner', $data->id_partner)
            ->first();

        $total_amount = 0;
        $total_profit = 0;

        if (!$transaction_history) {
            $transaction_history = new TransactionHistory();
            $partner = Partner::find($data->id_partner);
            if ($partner) {
                $total_amount = $data->total_booking;
                $total_profit = $data->total_payment - $data->total_booking;
                if ($data->payment_type != 4) $partner->balance += $total_amount;
                $partner->save();
            }
        } else {
            $total_amount = $transaction_history->amount;
            $total_profit = $transaction_history->profit;
        }

        $transaction_history->id_booking = $id_booking;
        $transaction_history->id_partner = $data->id_partner;
        $transaction_history->transaction_type = 1;
        $transaction_history->amount = $total_amount;
        $transaction_history->profit = $total_profit;
        $transaction_history->save();

        return ResultHelpers::success('Booking completed.', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-homepage/cancel",
     *      operationId="cancelPartnerHomepage",
     *      tags={"Partner Homepage"},
     *      summary="Cancel booking partner homepage",
     *      description="Returns cancel booking partner homepage data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_booking</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_booking", type="number", format="integer", example="1"),
     *              @OA\Property(property="comment", type="string", example="I want to change other service."),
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
    public function cancel(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
            'comment',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;
        $comment = $requestData['comment'] ?? null;

        if (!$id_booking) return ResultHelpers::errors('ID Booking is required.', 400, false);

        $data = Booking::find($id_booking);
        if (!$data) return ResultHelpers::errors('Booking not found.', 400, false);

        $data->status = 4;
        $comment && $data->comment = $comment;
        $data->save();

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

            $mail->Subject = 'Booking Cancelled';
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
                            <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">Booking Cancelled</h4>
                            <p
                                style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                Your booking has been cancelled by provider. Please check our dashboard for further information!</p>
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

        require base_path("vendor/autoload.php");
        $mail = new PHPMailer(true);     // Passing `true` enables exceptions

        $partner = Partner::find($data->id_partner);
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
            $mail->addAddress($partner->email);
            $mail->addCC($partner->email);
            $mail->addBCC($partner->email);

            $mail->isHTML(true);

            $mail->Subject = 'Booking Cancelled';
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
                            <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">Booking Cancelled</h4>
                            <p
                                style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                One of the booking schedules has been cancelled by yourself with the name (' . $customer->fullname . '). Please check our dashboard for further information!</p>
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

        return ResultHelpers::success('Cancel booking successful.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-homepage/notification",
     *      operationId="notificationPartnerHomepage",
     *      tags={"Partner Homepage"},
     *      summary="Show notification partner homepage",
     *      description="Returns notification partner homepage data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.
                    <br> - Notification (1: Unread, 2: Already Read)",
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
    public function notification(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        $data = Booking::where('soft_delete', 0)
            ->where('notification', '!=', 0)
            ->where('id_partner', $id_partner)
            ->select([
                'id_booking', 'id_customer', 'notification', 'status',
                DB::raw('DATE_FORMAT(booking.datetime, "%Y-%m-%d") as formatted_datetime')
            ])
            ->with(['Customer', 'ManyBookingService.OnePartnerService'])
            ->orderBy('booking.datetime', 'DESC')
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-homepage/read-notification",
     *      operationId="readNotificationPartnerHomepage",
     *      tags={"Partner Homepage"},
     *      summary="Show read notification partner homepage",
     *      description="Returns read notification partner homepage data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_booking</b> is required.
                    <br> - Notification (1: Unread, 2: Already Read)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(
     *                  property="id_booking",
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
    public function readNotification(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;

        if ($id_booking) {
            Booking::whereIn('id_booking', $id_booking)
                ->update([
                    'notification' => 2
                ]);
        }

        return ResultHelpers::success('Booking notification was read successful.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner-homepage/read-all-notification",
     *      operationId="readAllNotificationPartnerHomepage",
     *      tags={"Partner Homepage"},
     *      summary="Show read all notification partner homepage",
     *      description="Returns read all notification partner homepage data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.
                    <br> - Notification (1: Unread, 2: Already Read)",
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
    public function readAllNotification(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        Booking::where('id_partner', $id_partner)
            ->update([
                'notification' => 2
            ]);

        return ResultHelpers::success('All booking notification was read successful.', 200, true);
    }

    public function deleteNotification(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;

        if (!$id_booking) return ResultHelpers::errors('ID Booking is required.', 400, false);

        $booking = Booking::find($id_booking);
        if (!$booking) return ResultHelpers::errors('Booking not found.', 400, false);

        // Soft delete the notification by setting soft_delete to 1
        $booking->notification = 0;
        $booking->save();

        return ResultHelpers::success('Notification deleted successfully.', 200, true);
    }

    public function deleteAllNotifications(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'booking_ids',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $booking_ids = $requestData['booking_ids'] ?? null;

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);

        if ($booking_ids && is_array($booking_ids)) {
        // Delete only specific booking IDs that are not status 1
        Booking::where('id_partner', $id_partner)
            ->whereIn('id_booking', $booking_ids)
            ->where('status', '!=', 1) // Extra safety check
            ->where('soft_delete', 0)
            ->update([
                'notification' => 0
            ]);
        } else {
            // Fallback: delete all notifications except status 1
            Booking::where('id_partner', $id_partner)
                ->where('status', '!=', 1) // Don't delete notifications with accept button
                ->where('soft_delete', 0)
                ->update([
                    'notification' => 0
                ]);
        }

        return ResultHelpers::success('All notifications deleted successfully.', 200, true);
    }
}

