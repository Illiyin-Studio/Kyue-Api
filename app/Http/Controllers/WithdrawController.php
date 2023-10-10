<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\WithdrawRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WithdrawController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/withdraw/show-all",
     *      operationId="withdrawShowAll",
     *      tags={"Withdraw"},
     *      summary="Show withdraw data",
     *      description="Returns withdraw data",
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
            $withdraw = WithdrawRequest::get();;

            if (count($withdraw) === 0) {
                throw ValidationException::withMessages([
                    'error' => 'withdraw data is null',
                ]);
            }
            return ResultHelpers::success($withdraw, 200, true);
        } catch (ValidationException $e) {
            return ResultHelpers::errors($e->getMessage(), 400, false);
        }
    }
}
