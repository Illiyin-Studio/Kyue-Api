<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Mollie\Laravel\Facades\Mollie;

class MollieController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/mollie/payment",
     *      operationId="paymentPartnerSettings",
     *      tags={"Mollie"},
     *      summary="Prepare payment",
     *      description="Returns prepare payment data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="int", example="1"),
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
    public function payment(Request $request)
    {
        $requestData = $request->only([
            'id_partner',
        ]);

        $id_partner = $requestData['id_partner'] ?? null;

        try {
            $payment = Mollie::api()->payments()->create([
                'amount' => [
                    'currency' => 'EUR', // Type of currency you want to send
                    'value' => '10.00', // You must send the correct number of decimals, thus we enforce the use of strings
                ],
                'description' => 'Payment By codehunger', 
                'redirectUrl' => route('mollie--success'), // after the payment completion where you to redirect
            ]);
            
            $data = Mollie::api()->payments()->get($payment->id);

        } catch (\Throwable $th) {
            throw $th;
        }
        
        // if($data)
        return ResultHelpers::success($data, 200, true);
        return ResultHelpers::success($data->getCheckoutUrl(), 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/mollie/success",
     *      operationId="successPartnerSettings",
     *      tags={"Mollie"},
     *      summary="Prepare success",
     *      description="Returns prepare success data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>id_partner</b> is required.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_partner", type="int", example="1"),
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
    public function success(Request $request)
    {
        $data = "payment has been received";
        return ResultHelpers::success($data, 200, true);
    }
    
}
