<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\AdminNotifications;
use Illuminate\Http\Request;

class AdminNotificationsController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-notifications/show-all",
     *      operationId="showAllAdminNotifications",
     *      tags={"Admin Notifications"},
     *      summary="Show All admin notifications",
     *      description="<b>Note:</b><br> - <b>status</b> : 0 = unread, 1 = readed",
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
        $notifications = AdminNotifications::orderBy('updated_at', 'desc')->get();
        return ResultHelpers::success($notifications, 200, true);
    }

    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/admin-notifications/read-all",
     *      operationId="readAllAdminNotifications",
     *      tags={"Admin Notifications"},
     *      summary="Read All admin notifications",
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

    public function readAll()
    {
        $data = AdminNotifications::get();
        foreach ($data as $notification) {
            $notification->update(['status' => 1]);
        }

        return ResultHelpers::success('read all successfuly', 200, true);
    }
}
