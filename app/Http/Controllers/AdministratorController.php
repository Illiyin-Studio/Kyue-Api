<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

use App\Models\Admin;
use App\Models\AuthenticationToken;
use Exception;
use PHPMailer\PHPMailer\PHPMailer;

class AdministratorController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/administrator/store",
     *      operationId="storeAdministrator",
     *      tags={"Administrator"},
     *      summary="Store new or update administrator",
     *      description="Returns administrator data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_admin object for create new data Administrator <b>or</b>
                    <br> - Fill in the id_admin object for update data Administrator
                    <br> - Empty object if you don't want to change data
                    <br> - level ( 1 = superadmin, 2, admin viewer, 3 = admin editor )
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_admin", type="int", example="1"),
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
     *              @OA\Property(property="username", type="string", example="solikin"),
     *              @OA\Property(property="level", type="int", example="2"),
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
            'id_admin',
            'email',
            'username',
            'password',
            'level',
            'soft_delete',
        ]);

        $id_admin = $requestData['id_admin'] ?? null;
        $email = $requestData['email'] ?? null;
        $username = $requestData['username'] ?? null;
        $level = $requestData['level'] ?? null;
        $password = $requestData['password'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_admin != null) {
            $data = Admin::find($id_admin);
            if (!$data) return ResultHelpers::errors('Data administrator not found.', 400, false);
        } else {
            if (!$email) return ResultHelpers::errors('Email must filled for new data.', 400, false);
            if (!$username) return ResultHelpers::errors('Username must filled for new data.', 400, false);
            if (!$password) return ResultHelpers::errors('Password must filled for new data', 400, false);

            $usedData = Admin::where('email', $email)
                ->orWhere('username', $username)
                ->first();

            if ($usedData) return ResultHelpers::errors('Email or Username is already in use.', 400, false);

            $data = new Admin();
        }

        $email && $data->email = $email;
        $username && $data->username = $username;
        $username && $data->level = $level;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/administrator/login",
     *      operationId="loginAdministrator",
     *      tags={"Administrator"},
     *      summary="Login administrator",
     *      description="Returns administrator data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Email</b> can be filled by email or username",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="email", example="solikin@test.co"),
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

        $data = Admin::where('email', $email)
            ->orWhere('username', $email)
            ->select([
                'id_admin AS id',
                'username',
                'level',
                'email',
                'password',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data administrator not found.', 400, false);
        if ($data->soft_delete == 1) return ResultHelpers::errors('Data administrator was deleted.', 400, false);

        $decrypt = Hash::check($password, $data->password);
        if (!$decrypt) return ResultHelpers::errors('Wrong password.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "administrator-" . $data->id_admin;
        $auth_token->token = $str_token;
        $auth_token->expired = $expired;
        $auth_token->save();

        $data['token'] = $str_token;
        unset($data['password']);

        AuthenticationToken::where('expired', '<=', $expired->copy()->subDays(10))
            ->forceDelete();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/administrator/show",
     *      operationId="showAdministrator",
     *      tags={"Administrator"},
     *      summary="Show administrator",
     *      description="Returns administrator data",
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
        $data = Admin::where('soft_delete', 0)
            ->orderBy('id_admin', 'DESC')
            ->select([
                'id_admin',
                'email',
                'username',
                'level',
                'created_at',
            ])
            ->get();

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/administrator/forgot-password/request",
     *      operationId="forgotPasswordRequestAdmin",
     *      tags={"Administrator"},
     *      summary="Request email sent for forgot password Admin",
     *      description="Returns admin data",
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

        $data = Admin::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data Administrator not found, please register first.', 400, false);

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
                                <a type="button" href="' . env("ADMINISTRATOR_URL") . '/reset-password/' . $forgot_code . '"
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
     *      path="/administrator/forgot-password/check-code",
     *      operationId="forgotPasswordCheckCodeAdmin",
     *      tags={"Administrator"},
     *      summary="Check code forgot password administrator",
     *      description="Returns forgot password administrator data",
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

        $data = Admin::where('forgot_password', $code)->first();
        if (!$data) return ResultHelpers::errors('Partner with that code forgot password is not found.', 400, false);

        return ResultHelpers::success($data, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/administrator/forgot-password/submit",
     *      operationId="forgotPasswordSubmitAdministrator",
     *      tags={"Administrator"},
     *      summary="Submit forgot password with code administrator",
     *      description="Returns administrator data",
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

        $data = Admin::where('email', $email)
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
}
