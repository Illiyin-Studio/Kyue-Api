<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use App\Models\AdminNotifications;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

use App\Models\Customer;
use App\Models\CustomerCategory;
use App\Models\Categories;
use App\Models\AuthenticationToken;

class CustomerController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    /**
     * @OA\Get(
     *      path="/customer/show-all",
     *      operationId="showAllCustomer",
     *      tags={"Customer"},
     *      summary="Show All Customer",
     *      description="Returns Customer Data",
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
            $customers = Customer::orderBy('updated_at', 'desc')->get();;

            if (count($customers) === 0) {
                throw ValidationException::withMessages([
                    'error' => 'Customer data is null',
                ]);
            }
            return ResultHelpers::success($customers, 200, true);
        } catch (ValidationException $e) {
            return ResultHelpers::errors($e->getMessage(), 400, false);
        }
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/store",
     *      operationId="storeCustomer",
     *      tags={"Customer"},
     *      summary="Store new or update customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_customer object for create new data Customer <b>or</b>
                    <br> - Fill in the id_customer object for update data Customer
                    <br> - Empty object if you don't want to change data
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="fullname", type="string", example="solikin"),
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
     *              @OA\Property(property="birth", type="string", example="2001-01-01"),
     *              @OA\Property(property="password", type="string", example="solikin"),
     *              @OA\Property(property="soft_delete", type="int", example="0"),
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
            'id_customer',
            'fullname',
            'email',
            'phone',
            'birth',
            'password',
            'soft_delete',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $fullname = $requestData['fullname'] ?? null;
        $email = $requestData['email'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $birth = $requestData['birth'] ?? null;
        $password = $requestData['password'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_customer) {
            $data = Customer::find($id_customer);
            $dataType = 'update';
        } else {
            $data = Customer::where('email', $email)->first();
            if ($data) return ResultHelpers::errors('Customer with the email is already in use.', 400, false);
            $data = new Customer();
            $dataType = 'add';
            $data->uuid = Str::uuid()->toString();
        }

        // Only set passwords for new customers
        if ($dataType == 'add') {
            $password = $request->input('password');
            if (!$password) {
                return ResultHelpers::errors('Password is required for new customers.', 400, false);
            }
            $data->password = Hash::make($password);
        }

        // Check email uniqueness when updating
        if ($dataType == 'update' && $email && $email != $data->email) {
            $existing = Customer::where('email', $email)->first();
            if ($existing && $existing->id_customer != $data->id_customer) {
                return ResultHelpers::errors('Email is already in use.', 400, false);
            }
        }

        $token = Str::random(25);

        !$data->uuid && $data->uuid = Str::uuid()->toString();
        $fullname && $data->fullname = $fullname;
        $email && $data->email = $email;
        $phone && $data->phone = $phone;
        $birth && $data->birth = $birth;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        $email_code = mt_rand(1111, 9999);
        if ($data->status < 1 || $data->status == null) {
            if ((Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5 || $data->updated_at == null)) {

                $token && $data->token = $token;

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
                    $mail->addAddress($data->email);
                    $mail->addCC($data->email);
                    $mail->addBCC($data->email);

                    $mail->isHTML(true);

                    $mail->Subject = 'Verify Your Identity';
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
                                <div style="box-sizing: border-box; margin: 0 auto;">
                                    <div style="box-sizing: border-box;">
                                    <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">Verify Your
                                        Identity</h4>
                                    <h3
                                        style="box-sizing: border-box; display: inline-block; width: 100%; max-width: 200px; margin: 32px 0 16px; color: #162238; font-size: 32px; font-weight: 600; padding: 20px; border-radius: 8px; background: #EFF9FF; text-align: center;">
                                        ' . $email_code . '</h3>
                                    <p style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400;">Before you
                                        sign in, we need to verify
                                        your identity. Enter the following code on the sign-in page or click the button below.</p>
                                    </div>
                                </div>
                                <div>
                                    <a type="button" href="' . env("CUSTOMER_URL") . '/verify/' . $token . '"
                                    style="box-sizing: border-box; display: inline-block; width: 100%; margin-top: 32px; padding: 14px 32px; border: 1px solid #162238; border-radius: 8px; font-size: 16px; font-weight: 600; background-color: #162238; text-decoration: none; color: #FFF;">Verify</a>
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
                    else {
                        $data->email_code = $email_code;
                        $data->save();
                    }
                } catch (Exception $e) {
                    return ResultHelpers::errors('Email could not be sent.', 400, false);
                    // return ResultHelpers::errors('Mailer Error: ' . $mail->ErrorInfo, 400, false);
                }
            } else {
                $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
                return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend code verification again.', 400, false);
            }
        }

        $data->save();

        if ($data->status == 1) $data['new_user'] = true;
        else $data['new_user'] = false;

        // add notifications admin
        if ($dataType == 'add') {
            $notification = new AdminNotifications();
            $notification->status = 0;
            $notification->name = 'New Customer';
            $notification->description = "New customer named $data->fullname has registered.";
            $notification->save();
        }
        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/update-status",
     *      operationId="updateStatusCustomer",
     *      tags={"Customer"},
     *      summary="Update Status active the customer",
     *      description="Returns message status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - uuid is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="uuid", type="int", example="123e4567-e89b-12d3-a456-426655440000")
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
            'uuid',
        ]);

        $uuid = $requestData['uuid'] ?? null;

        $customer = Customer::where('uuid', $uuid)->first();
        $message = '';
        if (!$customer) return ResultHelpers::errors('Customer data not found.', 400, false);
        if ($customer->soft_delete == 0) {
            $customer->soft_delete = 1;
            $message = 'customer has been deactivated';
        } else if ($customer->soft_delete == 1) {
            $customer->soft_delete = 0;
            $message = 'Customer Success Activated.';
        }
        $customer->save();
        return ResultHelpers::success($message, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/check-token",
     *      operationId="checkTokenCustomer",
     *      tags={"Customer"},
     *      summary="Check token customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - token is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="token", type="string", example="25digittoken"),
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
    public function checkToken(Request $request)
    {
        $requestData = $request->only([
            'token',
        ]);

        $token = $requestData['token'] ?? null;

        $data = Customer::where('token', $token)->first();
        if (!$data) return ResultHelpers::errors('Customer with that token is not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/email-verification/resend",
     *      operationId="emailVerificationResendCustomer",
     *      tags={"Customer"},
     *      summary="Resend email verification customer",
     *      description="Returns email customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email to resend email code",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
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
    public function emailVerificationResend(Request $request)
    {
        $requestData = $request->only([
            'email',
        ]);

        $email = $requestData['email'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);

        $data = Customer::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);

        if ($data->token) $token = $data->token;
        else $token = $token = Str::random(25);
        $email_code = mt_rand(1111, 9999);
        if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5 || $data->updated_at == null) {

            $token && $data->token = $token;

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

                $mail->setFrom(env('MAIL_FROM_NAME'));
                $mail->addAddress($data->email);
                $mail->addCC($data->email);
                $mail->addBCC($data->email);

                $mail->isHTML(true);

                $mail->Subject = 'Verify Your Identity';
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
                            <div style="box-sizing: border-box; margin: 0 auto;">
                                <div style="box-sizing: border-box;">
                                <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">Verify Your
                                    Identity</h4>
                                <h3
                                    style="box-sizing: border-box; display: inline-block; width: 100%; max-width: 200px; margin: 32px 0 16px; color: #162238; font-size: 32px; font-weight: 600; padding: 20px; border-radius: 8px; background: #EFF9FF; text-align: center;">
                                    ' . $email_code . '</h3>
                                <p style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400;">Before you
                                    sign in, we need to verify
                                    your identity. Enter the following code on the sign-in page or click the button below.</p>
                                </div>
                            </div>
                            <div>
                                <a type="button" href="' . env("CUSTOMER_URL") . '/verify/' . $token . '"
                                style="box-sizing: border-box; display: inline-block; width: 100%; margin-top: 32px; padding: 14px 32px; border: 1px solid #162238; border-radius: 8px; font-size: 16px; font-weight: 600; background-color: #162238; text-decoration: none; color: #FFF;">Verify</a>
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
                else {
                    $data->email_code = $email_code;
                    $data->save();
                    return ResultHelpers::success($data, 200, true);
                }
            } catch (Exception $e) {
                return ResultHelpers::errors('Email could not be sent.', 400, false);
            }
        } else {
            $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
            return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend code verification again.', 400, false);
        }
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/email-verification/verify",
     *      operationId="emailVerificationVerifyCustomer",
     *      tags={"Customer"},
     *      summary="Verify email verification customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Token</b> and <b>Code</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="token", type="string", example="25digittoken"),
     *              @OA\Property(property="code", type="string", example="1234"),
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
    public function emailVerificationVerify(Request $request)
    {
        $requestData = $request->only([
            'token',
            'code',
        ]);

        $token = $requestData['token'] ?? null;
        $code = $requestData['code'] ?? null;
        if (!$token) return ResultHelpers::errors('Token must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);

        $data = Customer::where('token', $token)
            ->first();
        if (!$data) return ResultHelpers::errors('Data customer not found, please request OTP first.', 400, false);

        if ($data->email_code == $code) {
            $data->email_code = null;
            $data->token = null;
            $data->status = 1;
            $data->save();

            $str_token = Str::random(100);
            $expired = Carbon::now()->endOfDay();

            $auth_token = new AuthenticationToken();
            $auth_token->user_auth = "customer-" . $data->id_customer;
            $auth_token->token = $str_token;
            $auth_token->expired = $expired;
            $auth_token->save();

            if ($data->status == 1) $data['new_user'] = true;
            else $data['new_user'] = false;
            $data['token'] = $str_token;

            AuthenticationToken::where('expired', '<=', $expired->copy()->subDays(10))
                ->forceDelete();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        ////////////////////////////////////////////////////////////////////////////////
        // WELCOME MAILER
        // ToDo: Slicing email template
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
            $mail->addAddress($data->email);
            $mail->addCC($data->email);
            $mail->addBCC($data->email);

            $mail->isHTML(true);

            $mail->Subject = 'Welcome to Kyue';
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
                            <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/ovamfuf2emnxdvubzs72.png"
                            alt="Success" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" />
                            <!-- <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/xxd0jlvmwbqyhejjn2rs.png"
                            alt="Info" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" /> -->
                            <!-- <img src="https://res.cloudinary.com/deeipp8xc/image/upload/v1708490733/kyue/dgrvu6gzt2h9h0eefmei.png"
                            alt="Alert" width="100" height="100" style="box-sizing: border-box; width: auto; height: 100px;" /> -->
                            <div style="box-sizing: border-box; margin-top: 24px;">
                            <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">Welcome to Kyue</h4>
                            <p
                                style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400; margin-top: 16px;">
                                Thank you for choosing Kyue, your go-to destination for personalized salon services! We\'re thrilled to have you join our community of beauty enthusiasts and can\'t wait to pamper you with top-notch services tailored just for you. Get ready to embrace a world of beauty and relaxation with Kyue!</p>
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

        return ResultHelpers::success($data, 200, true);
    }




    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/category-store",
     *      operationId="storeCategoryCustomer",
     *      tags={"Customer"},
     *      summary="Store new or update customer category",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_customer_category object for create new data Customer Category <b>or</b>
                    <br> - Fill in the id_customer_category object for update data Customer Category",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer_category", type="int", example="1"),
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(
     *                  property="id_category",
     *                  type="array",
     *                  example={1, 2, 3},
     *                  @OA\Items(type="int"),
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
    public function categoryStore(Request $request)
    {
        $requestData = $request->only([
            'id_customer_category',
            'id_customer',
            'id_category',
        ]);

        $id_customer_category = $requestData['id_customer_category'] ?? null;
        $id_customer = $requestData['id_customer'] ?? null;
        $id_category = $requestData['id_category'] ?? null;

        $data = Customer::where('soft_delete', 0)
            ->find($id_customer);
        if (!$data) return ResultHelpers::errors('Data customer not found, please request OTP and verify email first.', 400, false);

        if ($id_category) {
            CustomerCategory::where('id_customer', $id_customer)->forceDelete();
            foreach ($id_category as $key => $value) {
                $category = Categories::find($value);
                if (!$category) return ResultHelpers::errors('Data category not found.', 400, false);

                $new_customer_category = new CustomerCategory();
                $new_customer_category->id_customer = $id_customer;
                $new_customer_category->id_category = $value;
                $new_customer_category->save();
            }
        }

        $data->status = 2;
        $data->save();
        return ResultHelpers::success('Customer category saved.', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/forgot-password/request",
     *      operationId="forgotPasswordRequestCustomer",
     *      tags={"Customer"},
     *      summary="Request email sent for forgot password customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email to resend forgot password code",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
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
    public function forgotPasswordRequest(Request $request)
    {
        $requestData = $request->only([
            'email',
        ]);

        $email = $requestData['email'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);

        $data = Customer::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data customer not found, please register first.', 400, false);

        if (Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5) {
            $forgot_code = Str::random(25);
            $data->forgot_password = $forgot_code;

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

                $mail->setFrom(env('MAIL_FROM_NAME'));
                $mail->addAddress($data->email);
                $mail->addCC($data->email);
                $mail->addBCC($data->email);

                $mail->isHTML(true);

                $mail->Subject = 'Forgot Password Code';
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
                            <div style="box-sizing: border-box; margin: 0 auto;">
                                <div style="box-sizing: border-box;">
                                <h4 style="box-sizing: border-box; margin: 0; color: #162238; font-size: 24px; font-weight: 600;">
                                Forgot Password Code</h4>
                                <h3
                                    style="box-sizing: border-box; display: inline-block; width: 100%; max-width: 200px; margin: 32px 0 16px; color: #162238; font-size: 32px; font-weight: 600; padding: 20px; border-radius: 8px; background: #EFF9FF; text-align: center;">
                                    ' . $forgot_code . '</h3>
                                <p style="box-sizing: border-box; margin: 0; font-size: 16px; color: #959EAE; font-weight: 400;">Before you
                                    change password, we need to verify
                                    your identity. Enter the following code on the forgot password page or click the button below.</p>
                                </div>
                            </div>
                            <div>
                                <a type="button" href="' . env("CUSTOMER_URL") . '/reset-password/' . $forgot_code . '"
                                style="box-sizing: border-box; display: inline-block; width: 100%; margin-top: 32px; padding: 14px 32px; border: 1px solid #162238; border-radius: 8px; font-size: 16px; font-weight: 600; background-color: #162238; text-decoration: none; color: #FFF;">Verify</a>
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
                else {
                    $data->save();

                    // add notifications admin
                    $notification = new AdminNotifications();
                    $notification->status = 0;
                    $notification->name = 'Customer (Password)';
                    $notification->description = "$data->fullname has requested a password reset.";
                    $notification->save();

                    return ResultHelpers::success('Email has been sent.', 200, true);
                }
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }
        } else {
            $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
            return ResultHelpers::errors('Please wait ' . $timeToWaiting . ' minutes to resend forgot password email again.', 400, false);
        }
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/forgot-password/check-code",
     *      operationId="forgotPasswordCheckCodeCustomer",
     *      tags={"Customer"},
     *      summary="Check code forgot password customer",
     *      description="Returns forgot password customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - code is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="code", type="string", example="codeforgotpassword"),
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
    public function forgotPasswordCheckCode(Request $request)
    {
        $requestData = $request->only([
            'code',
        ]);

        $code = $requestData['code'] ?? null;

        $data = Customer::where('forgot_password', $code)->first();
        if (!$data) return ResultHelpers::errors('Customer with that code forgot password is not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/forgot-password/submit",
     *      operationId="forgotPasswordSubmitCustomer",
     *      tags={"Customer"},
     *      summary="Submit forgot password with code customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b>, <b>Code</b>, and <b>Password</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
     *              @OA\Property(property="code", type="string", example="aMsaLz31dsa)31ewq@1sdf^$kjsdnf)(#)"),
     *              @OA\Property(property="new_password", type="string", example="solikin"),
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
    public function forgotPasswordSubmit(Request $request)
    {
        $requestData = $request->only([
            'email',
            'code',
            'new_password',
        ]);

        $email = $requestData['email'] ?? null;
        $code = $requestData['code'] ?? null;
        $new_password = $requestData['new_password'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);
        if (!$new_password) return ResultHelpers::errors('New Password must filled.', 400, false);

        $data = Customer::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data customer not found, please register first.', 400, false);

        if ($data->forgot_password == $code) {
            $password = Hash::make($new_password);
            $data->forgot_password = null;
            $data->password = $password;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        // add notifications admin
        $notification = new AdminNotifications();
        $notification->status = 0;
        $notification->name = 'Customer (Password)';
        $notification->description = "Customer $data->fullname has changed their password.";
        $notification->save();

        return ResultHelpers::success('Password has been changed.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/login",
     *      operationId="loginCustomer",
     *      tags={"Customer"},
     *      summary="Login of customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - email is <b>required</b>
                    <br> - password is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
     *              @OA\Property(property="password", type="string", example="solikin"),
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
    public function login(Request $request)
    {
        $requestData = $request->only([
            'email',
            'password',
        ]);

        $email = $requestData['email'] ?? null;
        $password = $requestData['password'] ?? null;

        $data = Customer::where('email', $email)
            ->select([
                'id_customer AS id',
                'uuid',
                'fullname',
                'email',
                'password',
                'status',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data customer not found, please register first.', 400, false);
        if ($data->status < 1) return ResultHelpers::errors('Please verify email first', 400, false);
        $decrypt = Hash::check($password, $data->password);
        if (!$decrypt) return ResultHelpers::errors('Wrong password.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "customer-" . $data->id_customer;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $auth_token->save();

        if ($data->status == 1) $data['new_user'] = true;
        else $data['new_user'] = false;
        $data['token'] = $str_token;
        unset($data['password']);
        unset($data['status']);

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/change-password",
     *      operationId="changePasswordCustomer",
     *      tags={"Customer"},
     *      summary="Change password of customer",
     *      description="Returns change password customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - id_customer <b>required</b>
                    <br> - current_password is <b>required</b>
                    <br> - new_password is <b>required</b>",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="number", format="integer", example="1"),
     *              @OA\Property(property="current_password", type="string", example="current_password"),
     *              @OA\Property(property="new_password", type="string", example="new_password"),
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
    public function changePassword(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
            'current_password',
            'new_password',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $current_password = $requestData['current_password'] ?? null;
        $new_password = $requestData['new_password'] ?? null;

        $data = Customer::select([
            'id_customer',
            'password',
        ])
            ->find($id_customer);

        if (!$data) return ResultHelpers::errors('Data customer not found.', 400, false);
        $decrypt = Hash::check($current_password, $data->password);
        if (!$decrypt) return ResultHelpers::errors('Wrong current password.', 400, false);

        $new_password && $new_password = Hash::make($new_password);
        $new_password && $data->password = $new_password;
        $data->save();

        return ResultHelpers::success('Change password successful.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/change-profile-icon",
     *      operationId="changeProfileIconCustomer",
     *      tags={"Customer"},
     *      summary="Change profile icon customer",
     *      description="Returns customer data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_customer</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_customer", type="int", example="1"),
     *              @OA\Property(property="profile_icon", type="string", example="data:image/png;base64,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"),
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
    public function changeProfileIcon(Request $request)
    {
        $requestData = $request->only([
            'id_customer',
            'profile_icon',
        ]);

        $id_customer = $requestData['id_customer'] ?? null;
        $profile_icon = $requestData['profile_icon'] ?? null;

        if ($id_customer) $data = Customer::where('soft_delete', 0)
            ->find($id_customer);
        if (!$data) return ResultHelpers::errors('Customer data not found.', 400, false);

        if ($profile_icon) {
            try {
                if ($data->profile_icon) Storage::disk('public')->delete($data->profile_icon);
                $image_64 = $profile_icon; //your base64 encoded data

                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                // find substring fro replace here eg: data:image/png;base64,

                $image = str_replace($replace, '', $image_64);

                $image = str_replace(' ', '+', $image);
                $image = str_replace('svg+xml', 'svg', $image);

                $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                $image_path = 'customer_profile/' . $image_name;
                $image_path = str_replace('svg+xml', 'svg', $image_path);

                Storage::disk('public')->put($image_path, base64_decode($image));

                $data->profile_icon = $image_path;
                $data->save();
            } catch (\Throwable $th) {
                // throw $th;
            }
        }

        return ResultHelpers::success('Profile Icon has been changed.', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/customer/show",
     *      operationId="showCustomer",
     *      tags={"Customer"},
     *      summary="Show customer",
     *      description="Returns customer data",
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

        $data = Customer::where('uuid', $uuid)->first();
        if (!$data) return ResultHelpers::errors('Customer data not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }
}
