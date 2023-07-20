<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;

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
     * @OA\Post(
     *      path="/customer/email-verification/request",
     *      operationId="emailVerificationRequestCustomer",
     *      tags={"Customer"},
     *      summary="Request email verification customer",
     *      description="Returns customer data",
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

        $data = Customer::where('email', $email)
            ->first();
        if (!$data) {
            $data = new Customer();
            $data->email = $email;
        }

        $email_code = mt_rand(1111, 9999);
        if(Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5 || $data->updated_at == null){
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
    
                $mail->Subject = 'Kyue Mailer';
                $mail->Body = '  
                    <body>
                    <h1>Below is your verification code</h1>
                    <p>--------------------------------------------------------------</p>
                    <h3>'.$email_code.'</h3>
                    </body>
                ';
    
                // $mail->AltBody = plain text version of email body;
    
                if( !$mail->send() ) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else  {
                    $data->email_code = $email_code;
                    $data->save();
                    return ResultHelpers::success('Email has been sent.', 200, true);
                }
    
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }

        }else{
            $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
            return ResultHelpers::errors('Please wait '.$timeToWaiting.' minutes to resend code verification again.', 400, false);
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
     *          description="<b>Note:</b><br> - <b>Email</b> and <b>Code</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="email", type="string", example="solikin@test.co"),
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
            'email',
            'code',
        ]);

        $email = $requestData['email'] ?? null;
        $code = $requestData['code'] ?? null;
        if (!$email) return ResultHelpers::errors('Email must filled.', 400, false);
        if (!$code) return ResultHelpers::errors('Code must filled.', 400, false);

        $data = Customer::where('email', $email)
            ->first();
        if (!$data) return ResultHelpers::errors('Data customer not found, please request OTP first.', 400, false);

        if($data->email_code == $code) {
            $data->email_code = null;
            $data->status = 1;
            $data->save();
        } else return ResultHelpers::errors('Code was invalid.', 400, false);
            
        return ResultHelpers::success('Account has been confirmed.', 200, true);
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

        if($id_customer) $data = Customer::where('soft_delete', 0)->find($id_customer);
        else $data = Customer::where('email', $email)->first();

        if (!$data) return ResultHelpers::errors('Data customer not found, please request OTP first.', 400, false);
        if ($data->status < 1) return ResultHelpers::errors('Data customer not verified, please verify email first.', 400, false);

        $fullname && $data->fullname = $fullname;
        $email && $data->email = $email;
        $phone && $data->phone = $phone;
        $birth && $data->birth = $birth;
        $password && $password = Hash::make($password);
        $password && $data->password = $password;
        $soft_delete != null && $data->soft_delete = $soft_delete;
        $data->save();

        if ($data->status == 1) $data['new_user'] = true;
        else $data['new_user'] = false;
        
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

        if($id_category){
            CustomerCategory::where('id_customer', $id_customer)->forceDelete();
            foreach ($id_category as $key => $value) {
                $category = Categories::find($value);
                if(!$category) return ResultHelpers::errors('Data category not found.', 400, false);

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
        
        if(Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at)) >= 5){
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
    
                $mail->Subject = 'Kyue Mailer';
                $mail->Body = '  
                    <body>
                    <h1>Click link below to change your password account</h1>
                    <p>--------------------------------------------------------------</p>
                    <p>'.env("CUSTOMER_URL").'/forgot-password?u='.$data->email.'&c='.$forgot_code.'</p>
                    </body>
                ';
    
                // $mail->AltBody = plain text version of email body;
    
                if( !$mail->send() ) return ResultHelpers::errors($mail->ErrorInfo, 400, false);
                else  {
                    $data->save();
                    return ResultHelpers::success('Email has been sent.', 200, true);
                }
    
            } catch (Exception $e) {
                return ResultHelpers::errors('Message could not be sent.', 400, false);
            }

        }else{
            $timeToWaiting = 5 - (int)Carbon::now()->diffInMinutes(Carbon::parse($data->updated_at));
            return ResultHelpers::errors('Please wait '.$timeToWaiting.' minutes to resend forgot password email again.', 400, false);
        }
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

        if($data->forgot_password == $code) {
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
                'id_customer',
                'email',
                'password',
                'status',
            ])
            ->first();

        if (!$data) return ResultHelpers::errors('Data customer not found, please register first.', 400, false);
        $decrypt = Hash::check($password, $data->password);
        if (!$decrypt) return ResultHelpers::errors('Wrong password.', 400, false);

        $str_token = Str::random(100);
        $expired = Carbon::now()->endOfDay();

        $auth_token = new AuthenticationToken();
        $auth_token->user_auth = "customer-".$data->id_customer;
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
                'email',
                'password',
                'status',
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

}