<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Carbon\Carbon;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

use App\Models\Booking;
use App\Models\Customer;

class CronJobController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/cronjob/appointment-reminders",
     *      operationId="appointmentRemindersCronjob",
     *      tags={"CronJob"},
     *      summary="Appointment Reminders cronjob",
     *      description="Returns Appointment Reminders cronjob data",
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
    public function appointmentReminders(Request $request)
    {
        $token = $request->header('Authorization') ?? null;
        if ($token != "@h3M9r9th@48vx^Q6JK") {
            $res['status_code'] = 401;
            $res['success'] = false;
            $res['error'] = "tokenInvalid";
            $res['detail'] = "Token is Invalid";

            return response($res, 401);
        }

        $now = Carbon::now()->addDays(1);
        $data = Booking::where('soft_delete', 0)
            ->whereDate('end_datetime', $now->copy()->toDateString())
            ->where('status', '>=', 1)
            ->where('status', '<=', 2)
            ->get();

        foreach ($data as $key => $value) {
            ////////////////////////////////////////////////////////////////////////////////
            // APPOINTMENT REMINDERS MAILER CUSTOMER
            // ToDo: Slicing email template
            if ($now->copy()->diffInMinutes(Carbon::parse($value->end_datetime)) == 0) {
                require base_path("vendor/autoload.php");
                $mail = new PHPMailer(true);     // Passing `true` enables exceptions

                $customer = Customer::find($value->id_customer);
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
                        <h1>You Have Booking for Tomorrow.</h1>
                        </body>
                    ';

                    // $mail->AltBody = plain text version of email body;

                    if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                } catch (Exception $e) {
                    return ResultHelpers::errors('Email could not be sent.', 400, false);
                }
            }
        }

        return ResultHelpers::success('Cronjob Success.', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/cronjob/no-show",
     *      operationId="noShowCronjob",
     *      tags={"CronJob"},
     *      summary="No Show cronjob",
     *      description="Returns No Show cronjob data",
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
    public function noShow(Request $request)
    {
        $token = $request->header('Authorization') ?? null;
        if ($token != "@h3M9r9th@48vx^Q6JK") {
            $res['status_code'] = 401;
            $res['success'] = false;
            $res['error'] = "tokenInvalid";
            $res['detail'] = "Token is Invalid";

            return response($res, 401);
        }

        $now = Carbon::now()->subMinutes(15);
        $data = Booking::where('soft_delete', 0)
            ->whereDate('end_datetime', $now->copy()->toDateString())
            ->where('status', '>=', 1)
            ->where('status', '<=', 2)
            ->get();

        foreach ($data as $key => $value) {
            ////////////////////////////////////////////////////////////////////////////////
            // NO SHOW MAILER CUSTOMER
            // ToDo: Slicing email template
            if ($now->copy()->diffInMinutes(Carbon::parse($value->end_datetime)) == 0) {
                require base_path("vendor/autoload.php");
                $mail = new PHPMailer(true);     // Passing `true` enables exceptions

                $customer = Customer::find($value->id_customer);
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
                        <h1>You Have No Show At Booking.</h1>
                        </body>
                    ';

                    // $mail->AltBody = plain text version of email body;

                    if (!$mail->send()) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                } catch (Exception $e) {
                    return ResultHelpers::errors('Email could not be sent.', 400, false);
                }
            }
        }

        return ResultHelpers::success('Cronjob Success.', 200, true);
    }
}
