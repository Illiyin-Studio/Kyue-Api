<?php

namespace App\Http\Controllers;

use App\Helpers\ResultHelpers;
use App\Models\AdditionalPages;
use Illuminate\Http\Request;

class AdditionalPagesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/additional-pages/terms-show",
     *      operationId="termsShowAdditionalPages",
     *      tags={"Additional Pages"},
     *      summary="Show terms additional pages",
     *      description="Returns terms additional pages",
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

    public function termsShow()
    {
        $data = AdditionalPages::where('page', 'terms')
            ->first();

        if (!$data) return ResultHelpers::errors('Terms page has not been setup.', 400, false);
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/additional-pages/terms-update",
     *      operationId="termsUpdateAdditionalPages",
     *      tags={"Additional Pages"},
     *      summary="Update terms additional pages",
     *      description="Returns terms additional pages",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - title and content is required for first update.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="title", type="string", example="Terms of Service"),
     *              @OA\Property(property="content", type="string", example="Lorem ipsum"),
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

    public function termsUpdate(Request $request)
    {
        $requestData = $request->only([
            'title',
            'content',
        ]);

        $title = $requestData['title'] ?? null;
        $content = $requestData['content'] ?? null;

        $data = AdditionalPages::where('page', 'terms')
            ->first();

        if (!$data) {
            if (!$title) return ResultHelpers::errors('Title is required.', 400, false);
            if (!$content) return ResultHelpers::errors('Content is required.', 400, false);

            $data = new AdditionalPages();
            $data->page = 'terms';
        }

        $title && $data->title = $title;
        $content && $data->content = $content;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/additional-pages/cookie-show",
     *      operationId="cookieShowAdditionalPages",
     *      tags={"Additional Pages"},
     *      summary="Show cookie additional pages",
     *      description="Returns cookie additional pages",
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

    public function cookieShow()
    {
        $data = AdditionalPages::where('page', 'cookie')
            ->first();

        if (!$data) return ResultHelpers::errors('Cookie page has not been setup.', 400, false);
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/additional-pages/cookie-update",
     *      operationId="cookieUpdateAdditionalPages",
     *      tags={"Additional Pages"},
     *      summary="Update cookie additional pages",
     *      description="Returns cookie additional pages",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - title and content is required for first update.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="title", type="string", example="Cookie Policy"),
     *              @OA\Property(property="content", type="string", example="Lorem ipsum"),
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

    public function cookieUpdate(Request $request)
    {
        $requestData = $request->only([
            'title',
            'content',
        ]);

        $title = $requestData['title'] ?? null;
        $content = $requestData['content'] ?? null;

        $data = AdditionalPages::where('page', 'cookie')
            ->first();

        if (!$data) {
            if (!$title) return ResultHelpers::errors('Title is required.', 400, false);
            if (!$content) return ResultHelpers::errors('Content is required.', 400, false);

            $data = new AdditionalPages();
            $data->page = 'cookie';
        }

        $title && $data->title = $title;
        $content && $data->content = $content;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/additional-pages/privacy-show",
     *      operationId="privacyShowAdditionalPages",
     *      tags={"Additional Pages"},
     *      summary="Show privacy additional pages",
     *      description="Returns privacy additional pages",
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

    public function privacyShow()
    {
        $data = AdditionalPages::where('page', 'privacy')
            ->first();

        if (!$data) return ResultHelpers::errors('Privacy page has not been setup.', 400, false);
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/additional-pages/privacy-update",
     *      operationId="privacyUpdateAdditionalPages",
     *      tags={"Additional Pages"},
     *      summary="Update privacy additional pages",
     *      description="Returns privacy additional pages",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - title and content is required for first update.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="title", type="string", example="Privacy Policy"),
     *              @OA\Property(property="content", type="string", example="Lorem ipsum"),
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

    public function privacyUpdate(Request $request)
    {
        $requestData = $request->only([
            'title',
            'content',
        ]);

        $title = $requestData['title'] ?? null;
        $content = $requestData['content'] ?? null;

        $data = AdditionalPages::where('page', 'privacy')
            ->first();

        if (!$data) {
            if (!$title) return ResultHelpers::errors('Title is required.', 400, false);
            if (!$content) return ResultHelpers::errors('Content is required.', 400, false);

            $data = new AdditionalPages();
            $data->page = 'privacy';
        }

        $title && $data->title = $title;
        $content && $data->content = $content;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/additional-pages/terms-use-show",
     *      operationId="termsUseShowAdditionalPages",
     *      tags={"Additional Pages"},
     *      summary="Show terms use additional pages",
     *      description="Returns terms use additional pages",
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

    public function termsUseShow()
    {
        $data = AdditionalPages::where('page', 'terms-use')
            ->first();

        if (!$data) return ResultHelpers::errors('Terms use page has not been setup.', 400, false);
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/additional-pages/terms-use-update",
     *      operationId="termsUseUpdateAdditionalPages",
     *      tags={"Additional Pages"},
     *      summary="Update terms use additional pages",
     *      description="Returns terms use additional pages",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - title and content is required for first update.",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="title", type="string", example="Terms of Service"),
     *              @OA\Property(property="content", type="string", example="Lorem ipsum"),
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

    public function termsUseUpdate(Request $request)
    {
        $requestData = $request->only([
            'title',
            'content',
        ]);

        $title = $requestData['title'] ?? null;
        $content = $requestData['content'] ?? null;

        $data = AdditionalPages::where('page', 'terms-use')
            ->first();

        if (!$data) {
            if (!$title) return ResultHelpers::errors('Title is required.', 400, false);
            if (!$content) return ResultHelpers::errors('Content is required.', 400, false);

            $data = new AdditionalPages();
            $data->page = 'terms-use';
        }

        $title && $data->title = $title;
        $content && $data->content = $content;
        $data->save();

        return ResultHelpers::success($data, 200, true);
    }
}
