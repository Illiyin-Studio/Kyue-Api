<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

use App\Models\Partner;
use App\Models\PartnerCategory;
use App\Models\PartnerHearAbout;
use App\Models\Categories;
use App\Models\AuthenticationToken;
use App\Models\Booking;
use App\Models\Review;

class PartnerController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

    /**
     * @OA\Get(
     *      path="/partner/show-all",
     *      operationId="showAllPartner",
     *      tags={"Partner"},
     *      summary="Show All Partner",
     *      description="Returns Partner Data",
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
            $partner = Partner::orderBy('updated_at', 'desc')->get();;

            if (count($partner) === 0) {
                throw ValidationException::withMessages([
                    'error' => 'Partner data is null',
                ]);
            }
            return ResultHelpers::success($partner, 200, true);
        } catch (ValidationException $e) {
            return ResultHelpers::errors($e->getMessage(), 400, false);
        }
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/show",
     *      operationId="showPartner",
     *      tags={"Partner"},
     *      summary="Show partner",
     *      description="Returns partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="string", example="1"),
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
            'id_partner',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;

        $data = Partner::find($id_partner);
        if (!$data) return ResultHelpers::errors('Partner data not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/reviews",
     *      operationId="showPartnerReviews",
     *      tags={"Partner"},
     *      summary="Show partner Reviews",
     *      description="Returns partner Reviews data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="string", example="1"),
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

    public function reviews(Request $request)
    {
        $requestData = $request->only([
            'id_partner'
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        if (!$id_partner) return ResultHelpers::errors('id_partner field required', 400, false);

        $partner = Partner::find($id_partner);
        if (!$partner) return ResultHelpers::errors('partner not found', 400, false);

        $partnerReviews = $partner->AllReviews;
        count($partnerReviews) ? $partnerReviews = $partner->AllReviews : $partnerReviews = 'Reviews is empty';
        return ResultHelpers::success($partnerReviews, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/email-verification/request",
     *      operationId="emailVerificationRequestPartner",
     *      tags={"Partner"},
     *      summary="Request email verification partner",
     *      description="Returns partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email to request email code",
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
    public function emailVerificationRequest(Request $request)
    {
        $requestData = $request->only([
            'email',
        ]);

        $email = $requestData['email'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);

        $data = Partner::where('email', $email)
            ->first();
        if (!$data) {
            $data = new Partner();
            $data->email = $email;
            $data->uuid = Str::uuid()->toString();
        }

        $token = Str::random(25);
        !$data->uuid && $data->uuid = Str::uuid()->toString();
        if ($data->status <= 1) $data->status = 0;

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
     *      path="/partner/email-verification/resend",
     *      operationId="emailVerificationResendPartner",
     *      tags={"Partner"},
     *      summary="Resend email verification partner",
     *      description="Returns email partner data",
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

        $data = Partner::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data partner not found.', 400, false);

        if ($data->token) $token = $data->token;
        else $token = $token = Str::random(25);

        if ($data->status <= 1) $data->status = 0;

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
     *      path="/partner/check-token",
     *      operationId="checkTokenPartner",
     *      tags={"Partner"},
     *      summary="Check token partner",
     *      description="Returns partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - token is required.
                    <br> - step (1: verify OTP, 2: input credentials) default = 1.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="token", type="string", example="25digittoken"),
     *              @OA\Property(property="step", type="int", example="1"),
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
            'step',
        ]);

        $token = $requestData['token'] ?? null;
        $step = $requestData['step'] ?? 1;

        if ($step == 1) $data = Partner::where('token', $token)->where('status', 0)->first();
        else $data = Partner::where('token', $token)->where('status', 1)->first();
        if (!$data) return ResultHelpers::errors('Partner with that token and step is not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/check",
     *      operationId="checkPartner",
     *      tags={"Partner"},
     *      summary="Check partner",
     *      description="Returns partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - uuid is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="uuid", type="string", example="25digittoken"),
     *              @OA\Property(property="slug", type="string", example="nihala-beauty"),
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
    public function check(Request $request)
    {
        $requestData = $request->only([
            'uuid',
            'slug',
        ]);

        $uuid = $requestData['uuid'] ?? null;
        $slug = $requestData['slug'] ?? null;

        if (!$uuid && !$slug) return ResultHelpers::errors('UUID or Slug must filled once.', 400, false);

        $data = Partner::where('soft_delete', 0)
            ->where(function ($q) use ($uuid, $slug) {
                $uuid && $q->orwhere('uuid', $uuid);
                $slug && $q->orwhere('slug', $slug);
            })->first();
        if (!$data) return ResultHelpers::errors('Partner with that uuid or slug is not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/email-verification/verify",
     *      operationId="emailVerificationVerifyPartner",
     *      tags={"Partner"},
     *      summary="Verify email verification partner",
     *      description="Returns partner data",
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

        $data = Partner::where('token', $token)
            ->first();
        if (!$data) return ResultHelpers::errors('Data partner not found, please request OTP first.', 400, false);

        if ($data->email_code == $code) {
            $token = Str::random(25);
            $data->email_code = null;
            $data->token = $token;
            $data->status = 1;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/store",
     *      operationId="storePartner",
     *      tags={"Partner"},
     *      summary="Store new or update partner",
     *      description="Returns partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_partner object for create new data Partner <b>or</b>
                    <br> - Fill in the id_partner object for update data Partner
                    <br> - Empty object if you don't want to change data
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="int", example="1"),
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
     *              @OA\Property(property="company_name", type="string", example="Nihala Beauty Salon"),
     *              @OA\Property(property="address", type="string", example="16 Newgate Street, United Kingdom"),
     *              @OA\Property(property="postcode", type="string", example="1513151"),
     *              @OA\Property(property="city", type="string", example="Manchester"),
     *              @OA\Property(property="country", type="string", example="United Kingdom"),
     *              @OA\Property(property="fullname", type="string", example="Nihala Beauty"),
     *              @OA\Property(property="phone", type="string", example="+6289687058734"),
     *              @OA\Property(property="password", type="string", example="solikin"),
     *              @OA\Property(property="birth", type="string", example="1998-08-18"),
     *              @OA\Property(property="latitude", type="string", example="-7.9799754"),
     *              @OA\Property(property="longitude", type="string", example="112.6086745"),
     *              @OA\Property(property="soft_delete", type="int", example="0"),
     *              @OA\Property(property="profile_icon", type="string", example="0"),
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
            'id_partner',
            'email',
            'company_name',
            'address',
            'postcode',
            'city',
            'country',
            'fullname',
            'phone',
            'password',
            'birth',
            'latitude',
            'longitude',
            'soft_delete',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $email = $requestData['email'] ?? null;
        $company_name = $requestData['company_name'] ?? null;
        $address = $requestData['address'] ?? null;
        $postcode = $requestData['postcode'] ?? null;
        $city = $requestData['city'] ?? null;
        $country = $requestData['country'] ?? null;
        $fullname = $requestData['fullname'] ?? null;
        $phone = $requestData['phone'] ?? null;
        $password = $requestData['password'] ?? null;
        $birth = $requestData['birth'] ?? null;
        $latitude = $requestData['latitude'] ?? null;
        $longitude = $requestData['longitude'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_partner) $data = Partner::where('soft_delete', 0)->find($id_partner);
        else $data = Partner::where('email', $email)->first();

        if (!$data) return ResultHelpers::errors('Data partner not found, please request OTP first.', 400, false);
        if ($data->status < 1) return ResultHelpers::errors('Data partner not verified, please verify email first.', 400, false);

        !$data->uuid && $data->uuid = Str::uuid()->toString();
        $email && $data->email = $email;
        $company_name && $data->company_name = $company_name;
        $address && $data->address = $address;
        $postcode && $data->postcode = $postcode;
        $city && $data->city = $city;
        $country && $data->country = $country;
        $fullname && $data->fullname = $fullname;
        $phone && $data->phone = $phone;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $birth && $data->birth = $birth;
        $latitude && $data->latitude = $latitude;
        $longitude && $data->longitude = $longitude;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->token = null;
        $data->save();

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "partner-" . $data->id_partner;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $auth_token->save();

        $data['token'] = $str_token;

        if ($data->status <= 1) $data['new_user'] = true;
        else $data['new_user'] = false;
        if ($data->status >= 3) $data['fill_hear_about'] = true;
        else $data['fill_hear_about'] = false;

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/update-status",
     *      operationId="updateStatusPartner",
     *      tags={"Partner"},
     *      summary="Update Status active the partner",
     *      description="Returns message status",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - uuid is required",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_staff", type="int", example="123e4567-e89b-12d3-a456-426655440000")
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

        $partner = Partner::where('uuid', $uuid)->first();
        $message = '';
        if (!$partner) return ResultHelpers::errors('Partner data not found.', 400, false);
        if ($partner->soft_delete == 0) {
            $partner->soft_delete = 1;
            $message = 'Partner has been deactivated';
        } else if ($partner->soft_delete == 1) {
            $partner->soft_delete = 0;
            $message = 'Partner Success Activated.';
        }
        $partner->save();
        return ResultHelpers::success($message, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/category-store",
     *      operationId="storeCategoryPartner",
     *      tags={"Partner"},
     *      summary="Store new or update partner category",
     *      description="Returns partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_partner_category object for create new data Partner Category <b>or</b>
                    <br> - Fill in the id_partner_category object for update data Partner Category",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner_category", type="int", example="1"),
     *              @OA\Property(property="id_partner", type="int", example="1"),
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
            'id_partner_category',
            'id_partner',
            'id_category',
        ]);

        $id_partner_category = $requestData['id_partner_category'] ?? null;
        $id_partner = $requestData['id_partner'] ?? null;
        $id_category = $requestData['id_category'] ?? null;

        $data = Partner::where('soft_delete', 0)
            ->find($id_partner);
        if (!$data) return ResultHelpers::errors('Data partner not found, please request OTP and verify email first.', 400, false);

        if ($id_category) {
            foreach ($id_category as $key => $value) {
                $category = Categories::find($value);
                if (!$category) return ResultHelpers::errors('Data category not found.', 400, false);

                $category_stored = PartnerCategory::where('id_partner', $id_partner)
                    ->where('id_category', $value)
                    ->first();
                if (!$category_stored) {
                    $new_partner_category = new PartnerCategory();
                    $new_partner_category->id_partner = $id_partner;
                    $new_partner_category->id_category = $value;
                    $new_partner_category->color = '66c1ee';
                    $new_partner_category->save();
                } else {
                    if (!$category_stored->color) $category_stored->color = '66c1ee';
                    $category_stored->soft_delete = 0;
                    $category_stored->save();
                }
            }
        }

        $data->status = 2;
        $data->save();
        return ResultHelpers::success('Partner category saved.', 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/forgot-password/request",
     *      operationId="forgotPasswordRequestPartner",
     *      tags={"Partner"},
     *      summary="Request email sent for forgot password partner",
     *      description="Returns partner data",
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

        $data = Partner::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data partner not found, please register first.', 400, false);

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

                $mail->setFrom(env('MAIL_FROM_ADDRESS'), env('MAIL_FROM_NAME'));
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
     *      path="/partner/forgot-password/check-code",
     *      operationId="forgotPasswordCheckCodePartner",
     *      tags={"Partner"},
     *      summary="Check code forgot password partner",
     *      description="Returns forgot password partner data",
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

        $data = Partner::where('forgot_password', $code)->first();
        if (!$data) return ResultHelpers::errors('Partner with that code forgot password is not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/forgot-password/submit",
     *      operationId="forgotPasswordSubmitPartner",
     *      tags={"Partner"},
     *      summary="Submit forgot password with code partner",
     *      description="Returns partner data",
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

        $data = Partner::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data partner not found, please register first.', 400, false);

        if ($data->forgot_password == $code) {
            $password = Hash::make($new_password);
            $data->forgot_password = null;
            $data->password = $password;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);

        return ResultHelpers::success('Password has been changed.', 200, true);
    }




    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/hear-about/store",
     *      operationId="storeHearAboutPartner",
     *      tags={"Partner"},
     *      summary="Store hear about kyue for partner",
     *      description="Returns partner data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b>, and <b>hear_about_kyue</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="number", format="integer", example="1"),
     *              @OA\Property(
     *                  property="hear_about_kyue",
     *                  type="array",
     *                  example={"Recommended by a friend", "Social media"},
     *                  @OA\Items(type="string"),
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
    public function hearAboutStore(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
            'hear_about_kyue',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;
        $hear_about_kyue = $requestData['hear_about_kyue'] ?? null;
        if (!$id_partner) return ResultHelpers::errors('ID Partner must filled.', 400, false);
        if (!$hear_about_kyue) return ResultHelpers::errors('Hear About Kyue must filled.', 400, false);

        $data = Partner::find($id_partner);
        if (!$data) return ResultHelpers::errors('Data partner not found, please register first.', 400, false);

        if ($hear_about_kyue) {
            foreach ($hear_about_kyue as $key => $value) {
                $hear_about = PartnerHearAbout::where('id_partner', $id_partner)
                    ->where('hear_about_kyue', 'LIKE', $value)
                    ->first();

                if ($hear_about) {
                    $hear_about->soft_delete = 0;
                } else {
                    $hear_about = new PartnerHearAbout();
                    $hear_about->id_partner = $id_partner;
                    $hear_about->hear_about_kyue = $value;
                    $hear_about->save();
                }
            }
        }

        $data->status = 3;

        return ResultHelpers::success('Hear about kyue has been saved.', 200, true);
    }



    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/partner/login",
     *      operationId="loginPartner",
     *      tags={"Partner"},
     *      summary="Login of partner",
     *      description="Returns partner data",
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

        $data = Partner::where('email', $email)
            ->select([
                'id_partner AS id',
                'uuid',
                'email',
                'password',
                'status',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data partner not found, please register first.', 400, false);
        $decrypt = Hash::check($password, $data->password);
        if (!$decrypt) return ResultHelpers::errors('Wrong password.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "partner-" . $data->id_partner;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $auth_token->save();

        if ($data->status <= 1) $data['new_user'] = true;
        else $data['new_user'] = false;
        if ($data->status >= 3) $data['fill_hear_about'] = true;
        else $data['fill_hear_about'] = false;

        AuthenticationToken::where('expired', '<=', $expired->copy()->subDays(10))
            ->forceDelete();

        $data['token'] = $str_token;
        unset($data['password']);
        unset($data['status']);

        return ResultHelpers::success($data, 200, true);
    }
}
