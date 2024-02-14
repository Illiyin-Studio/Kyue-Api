<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use App\Models\AdminNotifications;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

use App\Models\Partner;
use App\Models\Staff;
use App\Models\Customer;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\PartnerService;
use App\Models\Review;
use App\Models\ReviewAsset;

class MyBookingController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/my-booking/show",
     *      operationId="showMyBooking",
     *      tags={"My Booking"},
     *      summary="Show list my booking page",
     *      description="Returns list my booking data",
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
    public function show(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        if (!$id_customer) return ResultHelpers::errors('ID Partner is required.', 400, false);


        $upcoming = Booking::with(['Partner', 'Staff', 'BookingService', 'MyReview.ReviewAsset', 'MyReview.Customer'])
            ->where('id_customer', $id_customer)
            ->where('status', '<=', 2)
            ->where('soft_delete', 0)
            ->select([
                'id_booking',
                'uuid',
                'id_customer',
                'id_partner',
                'id_staff',
                'datetime',
                'end_datetime',
                'comment',
                'total_booking',
                'total_payment',
                'status',
                'booking_code',
                'payment_type',
                'payment_ref',
            ])
            ->orderBy('updated_at', 'DESC')
            ->get();

        $previous = Booking::with(['Partner', 'Staff', 'BookingService', 'MyReview.ReviewAsset', 'MyReview.Customer'])
            ->where('id_customer', $id_customer)
            ->where('status', '>', 2)
            ->where('soft_delete', 0)
            ->select([
                'id_booking',
                'uuid',
                'id_customer',
                'id_partner',
                'id_staff',
                'datetime',
                'end_datetime',
                'comment',
                'total_booking',
                'total_payment',
                'status',
                'booking_code',
                'payment_type',
                'payment_ref',
            ])
            ->orderBy('updated_at', 'DESC')
            ->get();

        $data['upcoming'] = $upcoming;
        $data['previous'] = $previous;

        return ResultHelpers::success($data, 200, true);
    }




    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/my-booking/leave-review",
     *      operationId="leaveReviewMyBooking",
     *      tags={"My Booking"},
     *      summary="Leave review my booking page",
     *      description="Returns review my booking data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_customer</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_booking", type="number", format="integer", example="1"),
     *              @OA\Property(property="id_customer", type="number", format="integer", example="1"),
     *              @OA\Property(property="star_rating", type="number", format="float", example="4.5"),
     *              @OA\Property(property="comment", type="string", example="I really love with this service"),
     *              @OA\Property(
     *                  property="assets",
     *                  type="array",
     *                  example={"base64_1", "base64_2"},
     *                  @OA\Items(type="string", format="base64"),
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
    public function leaveReview(Request $request)
    {
        $requestData = $request->only([
            'id_booking',
            'id_customer',
            'star_rating',
            'comment',
            'assets',
        ]);

        $id_booking = $requestData['id_booking'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $star_rating = $requestData['star_rating'] ?? null;
        $comment = $requestData['comment'] ?? null;
        $assets = $requestData['assets'] ?? null;

        if (!$id_booking) return ResultHelpers::errors('ID Booking is required.', 400, false);
        if (!$id_customer) return ResultHelpers::errors('ID Customer is required.', 400, false);
        if (!$star_rating) return ResultHelpers::errors('Star Rating is required.', 400, false);
        if (!$comment) return ResultHelpers::errors('Comment is required.', 400, false);

        $booking = Booking::find($id_booking);
        if (!$booking) return ResultHelpers::errors('Booking not found.', 400, false);
        $customer = Customer::find($id_customer);
        if (!$customer) return ResultHelpers::errors('Customer not found.', 400, false);

        $data = Review::where('id_booking', $id_booking)
            ->where('id_customer', $id_customer)
            ->first();

        if (!$data) $data = new Review();
        $id_booking && $data->id_booking = $id_booking;
        $id_customer && $data->id_customer = $id_customer;
        $star_rating && $data->star_rating = $star_rating;
        $comment && $data->comment = $comment;
        $id_booking && $data->id_booking = $id_booking;
        $data->save();

        // Calculate Provider Star Rating
        $rating_provider = Review::rightJoin('booking', 'booking.id_booking', '=', 'review.id_booking')
            ->where('review.soft_delete', 0)
            ->where('booking.id_partner', $booking->id_partner)
            ->avg('review.star_rating');

        $provider = Partner::find($booking->id_partner);
        if ($provider) {
            $provider->star_rating = $rating_provider;
            $provider->save();
        }

        // Calculate Staff Star Rating
        $rating_staff = Review::rightJoin('booking', 'booking.id_booking', '=', 'review.id_booking')
            ->where('review.soft_delete', 0)
            ->where('booking.id_staff', $booking->id_staff)
            ->avg('review.star_rating');

        $staff = Staff::find($booking->id_staff);
        if ($staff) {
            $staff->star_rating = $rating_staff;
            $staff->save();
        }

        // add notifications admin
        $notification = new AdminNotifications();
        $notification->status = 0;
        $notification->name = 'Customer (Review Leaved)';
        $notification->description = "Customer $customer->fullname has left a review.";
        $notification->save();

        if ($assets != null) {
            if (count($assets) > 0) {
                $review_asset = ReviewAsset::where('id_review', $data->id_review)
                    ->get();

                foreach ($review_asset as $key => $value) {
                    if ($value && $value->asset_path) Storage::disk('public')->delete($value->asset_path);
                    $value->delete();
                }
            }
            foreach ($assets as $key => $value) {
                try {
                    $new_review_asset = new ReviewAsset();
                    $new_review_asset->id_review = $data->id_review;
                    $image_64 = $value; //your base64 encoded data

                    $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                    $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                    // find substring fro replace here eg: data:image/png;base64,

                    $image = str_replace($replace, '', $image_64);

                    $image = str_replace(' ', '+', $image);
                    $image = str_replace('svg+xml', 'svg', $image);

                    $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                    $image_path = 'review_assets/' . $image_name;
                    $image_path = str_replace('svg+xml', 'svg', $image_path);
                    $image_path = str_replace('quicktime', 'mov', $image_path);

                    Storage::disk('public')->put($image_path, base64_decode($image));
                    $asset_url = Storage::disk('public')->url($image_path);

                    $new_review_asset->asset_url = $asset_url;
                    $new_review_asset->asset_path = $image_path;
                    $new_review_asset->save();
                } catch (\Throwable $th) {
                    // throw $th;
                }
            }
        }

        return ResultHelpers::success('Leave review successful.', 200, true);
    }




    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/my-booking/reschedule",
     *      operationId="rescheduleMyBooking",
     *      tags={"My Booking"},
     *      summary="Reschedule my booking page",
     *      description="Returns reschedule my booking data",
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

        $customer = Customer::find($data->id_customer);

        // add notifications admin
        $notification = new AdminNotifications();
        $notification->status = 0;
        $notification->name = 'Customer (Booking Rescheduled)';
        $notification->description = "The booking from customer $customer->fullname has been rescheduled";
        $notification->save();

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

            $mail->Subject = 'Kyue Mailer';
            $mail->Body = '  
                    <body>
                    <h1>Booking Reschedule by Customer</h1>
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

        $partner = Customer::find($data->id_partner);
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

            $mail->Subject = 'Kyue Mailer';
            $mail->Body = '  
                    <body>
                    <h1>Booking Reschedule by Customer</h1>
                    </body>
                ';

            // $mail->AltBody = plain text version of email body;

            if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
        } catch (Exception $e) {
            return ResultHelpers::errors('Email could not be sent.', 400, false);
        }

        return ResultHelpers::success('Reschedule booking successful.', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/my-booking/cancel",
     *      operationId="cancelMyBooking",
     *      tags={"My Booking"},
     *      summary="Cancel my booking page",
     *      description="Returns cancel my booking data",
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
        $data->save();

        $customer = Customer::find($data->id_customer);

        // add notifications admin
        $notification = new AdminNotifications();
        $notification->status = 0;
        $notification->name = 'Customer (Booking Canceled)';
        $notification->description = "Customer $customer->fullname has canceled the booking.";
        $notification->save();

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

            $mail->Subject = 'Kyue Mailer';
            $mail->Body = '  
                    <body>
                    <h1>Booking Cancel by Customer</h1>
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

        $partner = Customer::find($data->id_partner);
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

            $mail->Subject = 'Kyue Mailer';
            $mail->Body = '  
                    <body>
                    <h1>Booking Cancel by Customer</h1>
                    </body>
                ';

            // $mail->AltBody = plain text version of email body;

            if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
        } catch (Exception $e) {
            return ResultHelpers::errors('Email could not be sent.', 400, false);
        }

        return ResultHelpers::success('Cancel booking successful.', 200, true);
    }
}
