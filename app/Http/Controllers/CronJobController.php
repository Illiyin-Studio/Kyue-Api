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

                    $mail->Subject = 'Booking Reminder';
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
                                    <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">Booking Reminder</h4>
                                    <p
                                        style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                        You have a scheduled booking for tomorrow. Please remember to arrive on time!</p>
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

                    $mail->Subject = 'You Missed A Booking';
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
                                    <!-- <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/xxd0jlvmwbqyhejjn2rs.png"
                                    alt="Info" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" /> -->
                                    <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/dgrvu6gzt2h9h0eefmei.png"
                                    alt="Alert" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" />
                                    <div style="box-sizing: border-box; margin-top: 24px;">
                                    <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">You Missed A Booking</h4>
                                    <p
                                        style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                        Your booking time has expired by more than 15 minutes, and you haven\'t received confirmation from the provider indicating completion. Please reach out to the provider for further information.</p>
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
            }
        }

        return ResultHelpers::success('Cronjob Success.', 200, true);
    }
}
