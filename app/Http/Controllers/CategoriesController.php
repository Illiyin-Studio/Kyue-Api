<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;

use App\Models\Categories;

class CategoriesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/categories/store",
     *      operationId="storeCategories",
     *      tags={"Categories"},
     *      summary="Store new or update category",
     *      description="Returns category data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Remove the id_category object for create new data Category <b>or</b>
                    <br> - Fill in the id_category object for update data Category
                    <br> - Empty object if you don't want to change data
                    <br> - Icon must be base64 string
                    <br> - soft_delete (0 = active, 1 = deleted)",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_category", type="int", example="1"),
     *              @OA\Property(property="category", type="string", example="Hair"),
     *              @OA\Property(property="soft_delete", type="int", example="0"),
     *              @OA\Property(property="icon", type="string", example="data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzIiIGhlaWdodD0iMzIiIHZpZXdCb3g9IjAgMCAzMiAzMiIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPHBhdGggZD0iTTcuNTUzMDMgMjYuNjkyM0MxMy4zNTA4IDI2LjY5MjMgMTcuMzMyMiAyOS4wNDE2IDIwLjEyNTkgMjkuMDQxNkMyMi45MTk2IDI5LjA0MTYgMjguNzg3OCAyNy43ODUzIDI4Ljc4NzggMTcuNzMyQzI4Ljc4NzggNy42Nzg2NiAyMC44OTQ2IDYuMjAyNzYgMTcuODIwOSA2LjIwMjc2QzMuNDMyNDcgNi4yMDI3NiAtMi43MTQ4NCAyNi42OTIzIDcuNTUzMDMgMjYuNjkyM1oiIGZpbGw9IndoaXRlIi8+CjxwYXRoIGQ9Ik0xNS4zOTk2IDMwLjczNTNDMTUuNTExMiAzMC40NDE1IDE1LjM2MzUgMzAuMTEyNyAxNS4wNjk5IDMwLjAwMTFDMTQuNDQxMSAyOS43NjIgMTQuMDc2MiAyOS4wNzAxIDE0LjE0MTUgMjguMzU3N0MxNC43NDc4IDI4LjQxNzggMTUuMzgyMyAyOC4yNTIgMTUuOTc5NyAyNy44NjgzQzE2LjczMjYgMjcuMzg0NyAxNy4zNDMyIDI2LjYwMzEgMTcuNjk4OSAyNS42Njc1QzE4LjM1MzQgMjMuOTQ2MiAxNy45OTc2IDIyLjE1NDYgMTYuODM0OSAyMS4yOTk3QzE3LjM0NDUgMjAuMjEyMSAxNy4yMzY5IDE4Ljg3OSAxNi41MTYyIDE3LjQ2NDZMMTYuODkwNyAxNi4xODZDMTguMjI3IDE1LjE2IDIyLjEwNDkgMTIuMTc3IDI1LjA5MjggOS44MjM4NUMyNS42NjQxIDkuMzczOTkgMjUuOTk5NCA4LjgzNDExIDI2LjA2MjUgOC4yNjI2OUMyNi4xMjA5IDcuNzMzNjkgMjUuOTQyNiA3LjE5NzQ5IDI1LjU0NjkgNi43MTIwNUMyNS41NDU2IDYuNzEwMzkgMjUuNTQ0MSA2LjcwOTA0IDI1LjU0MjggNi43MDc0MkMyNS41MzU4IDYuNjk5MDEgMjUuNTI4MyA2LjY5MTA5IDI1LjUyMDkgNi42ODMyQzI1LjUxNTIgNi42NzcxMSAyNS41MDk2IDYuNjcwNzkgMjUuNTAzOCA2LjY2NTAyQzI1LjQ5NjIgNi42NTc2IDI1LjQ4ODMgNi42NTA4IDI1LjQ4MDQgNi42NDM4OEMyNS40NzQgNi42MzgyOCAyNS40Njc3IDYuNjMyNDUgMjUuNDYxMSA2LjYyNzEyQzI1LjQ1MzUgNi42MjEwMSAyNS40NDU1IDYuNjE1NTMgMjUuNDM3NyA2LjYwOTg3QzI1LjQzMDMgNi42MDQ1NCAyNS40MjI5IDYuNTk5MDQgMjUuNDE1MyA2LjU5NDExQzI1LjQwNzkgNi41ODkyOSAyNS40MDAxIDYuNTg0OTYgMjUuMzkyNCA2LjU4MDVDMjUuMzg0IDYuNTc1NTggMjUuMzc1NyA2LjU3MDU2IDI1LjM2NzEgNi41NjYxMkMyNS4zNTk2IDYuNTYyMjcgMjUuMzUxOSA2LjU1ODk1IDI1LjM0NDQgNi41NTU0NUMyNS4zMzUzIDYuNTUxMjkgMjUuMzI2MyA2LjU0Njk2IDI1LjMxNyA2LjU0MzIzQzI1LjMwOTIgNi41NDAxMyAyNS4zMDEyIDYuNTM3NTkgMjUuMjkzNCA2LjUzNDg3QzI1LjI4NDEgNi41MzE2NSAyNS4yNzQ4IDYuNTI4MjEgMjUuMjY1NCA2LjUyNTQ5QzI1LjI1NyA2LjUyMzA2IDI1LjI0ODQgNi41MjExOCAyNS4yNCA2LjUxOTEzQzI1LjIzMDkgNi41MTY5MiAyNS4yMjE5IDYuNTE0NTUgMjUuMjEyNyA2LjUxMjc3QzI1LjIwMzQgNi41MTA5NyAyNS4xOTQgNi41MDk4OCAyNS4xODQ2IDYuNTA4NTRDMjUuMTc2MSA2LjUwNzM1IDI1LjE2NzYgNi41MDU5MiAyNS4xNTkgNi41MDUxNEMyNS4xNDg5IDYuNTA0MTYgMjUuMTM4OCA2LjUwMzg4IDI1LjEyODcgNi41MDM1MkMyNS4xMjA3IDYuNTAzMTggMjUuMTEyOCA2LjUwMjYzIDI1LjEwNDggNi41MDI2MkMyNS4wOTQyIDYuNTAyNjUgMjUuMDgzNyA2LjUwMzMzIDI1LjA3MzIgNi41MDM5NEMyNS4wNjU1IDYuNTA0MzYgMjUuMDU3OCA2LjUwNDU0IDI1LjA1MDIgNi41MDUzM0MyNS4wMzk3IDYuNTA2MzMgMjUuMDI5MyA2LjUwODA0IDI1LjAxODkgNi41MDk2NUMyNS4wMTExIDYuNTEwODIgMjUuMDAzMyA2LjUxMTggMjQuOTk1NiA2LjUxMzMzQzI0Ljk4NTggNi41MTUyNSAyNC45NzYgNi41MTc4OSAyNC45NjYyIDYuNTIwMzdDMjQuOTU3OSA2LjUyMjQ4IDI0Ljk0OTYgNi41MjQzNSAyNC45NDE1IDYuNTI2ODFDMjQuOTMyNSA2LjUyOTUyIDI0LjkyMzcgNi41MzI4NiAyNC45MTQ4IDYuNTM2MDVDMjQuOTA1OSA2LjUzOTIgMjQuODk3IDYuNTQyMTggMjQuODg4MyA2LjU0NTg0QzI0Ljg4MDIgNi41NDkxOSAyNC44NzIzIDYuNTUzMTEgMjQuODY0MyA2LjU1Njg5QzI0Ljg1NTEgNi41NjEyNCAyNC44NDU5IDYuNTY1NDYgMjQuODM2OCA2LjU3MDNDMjQuODI5MiA2LjU3NDM5IDI0LjgyMTggNi41NzkwOSAyNC44MTQyIDYuNTgzNjJDMjQuODA1MyA2LjU4ODk3IDI0Ljc5NjQgNi41OTQxNiAyNC43ODc3IDYuNjAwMUMyNC43ODU4IDYuNjAxMzcgMjQuNzgzOSA2LjYwMjM0IDI0Ljc4MiA2LjYwMzYxTDE4LjQwMzIgMTEuMDE3NUMxOC40ODM1IDEwLjczMDkgMTguMzI4OCAxMC40Mjc0IDE4LjA0NCAxMC4zMjc2TDE2LjY2MiA5Ljg0MzEyQzE2LjcwNzEgOS43MTQ4OSAxNi43NTI2IDkuNTg1NjkgMTYuNzk4NSA5LjQ1NTYyTDE4LjEwMDcgOS45MTIxNUMxOC4zOTc0IDEwLjAxNjEgMTguNzIyMSA5Ljg1OTk4IDE4LjgyNiA5LjU2MzM5QzE4LjkzMDEgOS4yNjY4MSAxOC43NzM4IDguOTQyIDE4LjQ3NzMgOC44MzgwOUwxNy4xNzc0IDguMzgyNDFDMTcuMjIyOSA4LjI1MzU4IDE3LjI2ODYgOC4xMjQ0NyAxNy4zMTQ1IDcuOTk1MTRMMTguNTM0IDguNDIyNjlDMTguODMwNiA4LjUyNjY2IDE5LjE1NTMgOC4zNzA1MiAxOS4yNTkzIDguMDczOTNDMTkuMzYzMiA3Ljc3NzMzIDE5LjIwNyA3LjQ1MjUxIDE4LjkxMDUgNy4zNDg2M0wxNy42OTUzIDYuOTIyNjRDMTcuNzQxMyA2Ljc5MzI3IDE3Ljc4NzMgNi42NjQyNSAxNy44MzMyIDYuNTM1NjVMMTguOTY3MSA2LjkzMzE2QzE5LjI2MzcgNy4wMzcxNCAxOS41ODg1IDYuODgxIDE5LjY5MjQgNi41ODQ0QzE5Ljc5NjQgNi4yODc3OSAxOS42NDAyIDUuOTYyOTQgMTkuMzQzNiA1Ljg1OTExTDE4LjIxNjYgNS40NjM5OEMxOC4yNjMzIDUuMzM0MDcgMTguMzA5NiA1LjIwNTExIDE4LjM1NTYgNS4wNzczOEwxOS40MDA0IDUuNDQzNjZDMTkuNjk3IDUuNTQ3NjMgMjAuMDIxNyA1LjM5MTQ5IDIwLjEyNTcgNS4wOTQ5QzIwLjIyOTcgNC43OTgzMiAyMC4wNzM0IDQuNDczNDQgMTkuNzc2OSA0LjM2OTZMMTguODgxMiA0LjA1NTYyQzE4LjkzOTkgNC4wMDIyNCAxOS4wMDQ3IDMuOTU2NzEgMTkuMDc2NiAzLjkyMzY5QzE5LjI3OTYgMy44MzA1NiAxOS41MzM0IDMuODQwNzIgMTkuODMxMiAzLjk1Mzk3QzIwLjEyNTEgNC4wNjU2NiAyMC40NTM4IDMuOTE4MDggMjAuNTY1NCAzLjYyNDMyQzIwLjY3NzEgMy4zMzA1MSAyMC41Mjk2IDMuMDAxNzYgMjAuMjM1OCAyLjg5MDE0QzE5LjY1MDQgMi42Njc1NCAxOS4wODUzIDIuNjY3MjggMTguNjAxNyAyLjg4OTI5QzE4LjA3OTIgMy4xMjkxNyAxNy42NzI1IDMuNjE3NDUgMTcuNDI1NSA0LjMwMTM4QzE2LjU4NjcgNi42MjMzOCAxNS42MDA2IDkuNDI0MzggMTQuODcxNiAxMS41MDgxTDE0Ljg3MDcgMTEuNTEwMUwxNC44NzAxIDExLjUxMjNDMTQuNDczNiAxMi42NDU2IDE0LjE1MzQgMTMuNTY1OSAxMy45NzQ1IDE0LjA4MDlMMTIuODgzNiAxNC44MzU2QzExLjMxNjMgMTQuNTk2OSAxMC4wMTc3IDE0LjkxMzggOS4xNDQyNiAxNS43MzgyQzcuOTY2NiAxNC45MDU1IDYuMTU1MTkgMTUuMTMyNSA0LjcyODUyIDE2LjI5NTNDMy45NTI1NSAxNi45Mjc3IDMuNDAzMSAxNy43NTM0IDMuMTgxMzMgMTguNjIwM0MyLjk0MzYzIDE5LjU0OTQgMy4xMDM1MSAyMC40MTc3IDMuNjMxNDUgMjEuMDY1NUMzLjc2NCAyMS4yMjgxIDMuOTE3ODggMjEuMzczMiA0LjA4ODg1IDIxLjQ5NjZDNS4xNDI5NSAyMi4yNTczIDYuNzE1ODIgMjIuMTU3IDguMDYzNDQgMjEuMjg3OUw4LjE4NTM3IDIxLjQzNzVDOC4yMTc2NSAyMS40NzcxIDguMjU0MSAyMS41MTEyIDguMjkzNjUgMjEuNTM5OEM4LjQ5NzM4IDIxLjY4NjggOC43ODIgMjEuNjg1NCA4Ljk4NjA0IDIxLjUxOTFDOS4yMjk2OCAyMS4zMjA2IDkuMjY2MjIgMjAuOTYyMSA5LjA2NzYzIDIwLjcxODRMOC45NDU1NiAyMC41Njg3QzkuNDk5MzEgMjAuMDAyMyA5Ljg5MjY5IDE5LjMyODcgMTAuMDcxOSAxOC42MjgyQzEwLjI2MjIgMTcuODg0NSAxMC4xOTcgMTcuMTgwMSA5Ljg5Mjk5IDE2LjU5NjJDMTAuNzAzOSAxNS43OTY1IDExLjk2MDUgMTUuODE3OSAxMi45MTY4IDE1Ljk5NDlDMTIuOTIwNiAxNS45OTU1IDEyLjkyNDQgMTUuOTk1OCAxMi45MjgxIDE1Ljk5NjRMMTQuNTc5MiAxNi4zMDE5TDE1LjQwNiAxNy44MDNDMTUuNDA3MiAxNy44MDUyIDE1LjQwODcgMTcuODA3MSAxNS40MSAxNy44MDkzQzE1LjQxNTQgMTcuODE4OCAxNS40MjA5IDE3LjgyODIgMTUuNDI2OCAxNy44Mzc0QzE1Ljg4NzggMTguNjg4MyAxNi4yODQyIDE5Ljg1NTggMTUuNzg0IDIwLjg2MDRDMTUuMTM0OCAyMC43NTY1IDE0LjQ0NjUgMjAuOTE2NyAxMy44MDE0IDIxLjMzMUMxMy4wNDg2IDIxLjgxNDYgMTIuNDM4IDIyLjU5NjIgMTIuMDgyMiAyMy41MzE4QzExLjQyNDQgMjUuMjYxOCAxMS43ODcgMjcuMDYzNSAxMi45NjQgMjcuOTEzMUMxMi45OTExIDI3LjkzMjcgMTMuMDE5MyAyNy45NTA3IDEzLjA0NzEgMjcuOTY5MUMxMi44MzQ0IDI5LjA1NTQgMTMuMjQ5NSAzMC4xNDg3IDE0LjA4OTggMzAuNzU1MUMxNC4yNjM5IDMwLjg4MDggMTQuNDU2NSAzMC45ODU3IDE0LjY2NTQgMzEuMDY1MUMxNC45NTkxIDMxLjE3NjcgMTUuMjg3OSAzMS4wMjkgMTUuMzk5NiAzMC43MzUzWk03LjgwNTc0IDIwLjA3MDhDNi44MDI0MiAyMC44ODg1IDUuNDkwODggMjEuMTA0NyA0Ljc1NDkxIDIwLjU3MzVDNC42NjQ1NSAyMC41MDgzIDQuNTgzMzUgMjAuNDMxOSA0LjUxMzY0IDIwLjM0NjNDNC4yMTk2NCAxOS45ODU1IDQuMTM4MDIgMTkuNDcyNyA0LjI4Mzk2IDE4LjkwMjNDNC40NDU3OCAxOC4yNjk3IDQuODU5MDQgMTcuNjU3MSA1LjQ0NzU0IDE3LjE3NzVDNi40NTA4NiAxNi4zNTk4IDcuNzYyNDQgMTYuMTQzNyA4LjQ5ODQyIDE2LjY3NDlDOC41ODg3MiAxNi43NCA4LjY2OTkyIDE2LjgxNjUgOC43Mzk2IDE2LjkwMjFDOS4wMzM2IDE3LjI2MjggOS4xMTUyMyAxNy43NzU3IDguOTY5MjggMTguMzQ2MUM4LjgwNzUgMTguOTc4NiA4LjM5NDI0IDE5LjU5MTIgNy44MDU3NCAyMC4wNzA4Wk0xNS40NDUzIDE1LjUxNTJMMTQuOTc2NiAxNC42NjQzQzE1LjEwODggMTQuMjgzNCAxNS4zOTAzIDEzLjQ3MzYgMTUuNzU3MSAxMi40MjM4TDE2LjcwODggMTIuNzU3NUwxNS43NDMgMTYuMDU1NEwxNS40NDUzIDE1LjUxNTJaTTI0LjM4ODcgOC45Mjk3MkMyMi4wNzIgMTAuNzU0MyAxOS4yMTggMTIuOTU5MSAxNy40MzMzIDE0LjMzM0wxNy44OTYyIDEyLjc1MjRMMjQuOTEzNiA3Ljg5NjYxQzI0LjkzMzUgNy45Nzg3NyAyNC45Mzk4IDguMDU5MzUgMjQuOTMxMiA4LjEzNzgzQzI0Ljg5NDcgOC40Njc4NiAyNC42MTYxIDguNzUwNjMgMjQuMzg4NyA4LjkyOTcyWk0xNy42Njc0IDExLjQwMTdDMTcuNzEzMSAxMS40MTc3IDE3Ljc1OTUgMTEuNDI2OCAxNy44MDU3IDExLjQzMUwxNy4zMjEzIDExLjc2NjFMMTYuMTMzIDExLjM0OTVDMTYuMTgyNiAxMS4yMDc4IDE2LjIzMzIgMTEuMDYzNCAxNi4yODQ2IDEwLjkxNjlMMTcuNjY3NCAxMS40MDE3Wk0xMy4xNDYxIDIzLjkzNjJDMTMuNDE1OSAyMy4yMjY2IDEzLjg2NzEgMjIuNjQxNCAxNC40MTY1IDIyLjI4ODVDMTQuOTExOSAyMS45NzAzIDE1LjQyNDMgMjEuODg2MyAxNS44NTkzIDIyLjA1MTZDMTUuOTYyNSAyMi4wOTA5IDE2LjA2MDYgMjIuMTQzOCAxNi4xNTA5IDIyLjIwOUMxNi44ODY5IDIyLjc0MDIgMTcuMDk1IDI0LjA1MzEgMTYuNjM1IDI1LjI2MjlDMTYuMTA5OCAyNi42NDQgMTQuODY3MyAyNy41MDcxIDEzLjkyMTcgMjcuMTQ3NUMxMy44MTg1IDI3LjEwODMgMTMuNzIwNSAyNy4wNTU0IDEzLjYzMDEgMjYuOTkwMkMxMi44OTQzIDI2LjQ1OSAxMi42ODYxIDI1LjE0NiAxMy4xNDYxIDIzLjkzNjJaIiBmaWxsPSIjMTYyMjM4Ii8+CjxwYXRoIGQ9Ik03LjgwNTc0IDIwLjA3MDhDNi44MDI0MiAyMC44ODg1IDUuNDkwODggMjEuMTA0NyA0Ljc1NDkxIDIwLjU3MzVDNC42NjQ1NSAyMC41MDgzIDQuNTgzMzUgMjAuNDMxOSA0LjUxMzY0IDIwLjM0NjNDNC4yMTk2NCAxOS45ODU1IDQuMTM4MDIgMTkuNDcyNyA0LjI4Mzk2IDE4LjkwMjNDNC40NDU3OCAxOC4yNjk3IDQuODU5MDQgMTcuNjU3MSA1LjQ0NzU0IDE3LjE3NzVDNi40NTA4NiAxNi4zNTk4IDcuNzYyNDQgMTYuMTQzNyA4LjQ5ODQyIDE2LjY3NDlDOC41ODg3MiAxNi43NCA4LjY2OTkyIDE2LjgxNjUgOC43Mzk2IDE2LjkwMjFDOS4wMzM2IDE3LjI2MjggOS4xMTUyMyAxNy43NzU3IDguOTY5MjggMTguMzQ2MUM4LjgwNzUgMTguOTc4NiA4LjM5NDI0IDE5LjU5MTIgNy44MDU3NCAyMC4wNzA4WiIgZmlsbD0iI0MwRUNFMiIvPgo8cGF0aCBkPSJNMTMuMTQ2MSAyMy45MzYyQzEzLjQxNTkgMjMuMjI2NiAxMy44NjcxIDIyLjY0MTQgMTQuNDE2NSAyMi4yODg1QzE0LjkxMTkgMjEuOTcwMyAxNS40MjQzIDIxLjg4NjMgMTUuODU5MyAyMi4wNTE2QzE1Ljk2MjUgMjIuMDkwOSAxNi4wNjA2IDIyLjE0MzggMTYuMTUwOSAyMi4yMDlDMTYuODg2OSAyMi43NDAyIDE3LjA5NSAyNC4wNTMxIDE2LjYzNSAyNS4yNjI5QzE2LjEwOTggMjYuNjQ0IDE0Ljg2NzMgMjcuNTA3MSAxMy45MjE3IDI3LjE0NzVDMTMuODE4NSAyNy4xMDgzIDEzLjcyMDUgMjcuMDU1NCAxMy42MzAxIDI2Ljk5MDJDMTIuODk0MyAyNi40NTkgMTIuNjg2MSAyNS4xNDYgMTMuMTQ2MSAyMy45MzYyWiIgZmlsbD0iI0MwRUNFMiIvPgo8cGF0aCBkPSJNNy44MDY5IDIwLjA3MDhDNi44MDM1OCAyMC44ODg1IDUuNDkyMDQgMjEuMTA0NiA0Ljc1NjA2IDIwLjU3MzVDNC42NjU3MSAyMC41MDgyIDQuNTg0NTEgMjAuNDMxOCA0LjUxNDggMjAuMzQ2M0M0LjIyMDggMTkuOTg1NSA0LjEzOTE3IDE5LjQ3MjcgNC4yODUxMiAxOC45MDIzQzQuNDQ2OTMgMTguMjY5NyA0Ljg2MDE5IDE3LjY1NzEgNS40NDg2OSAxNy4xNzc1QzYuNDUyMDEgMTYuMzU5OCA3Ljc2MzYgMTYuMTQzNyA4LjQ5OTU3IDE2LjY3NDhDOC41ODk4OCAxNi43NCA4LjY3MTA4IDE2LjgxNjQgOC43NDA3NiAxNi45MDJDOS4wMzQ3NSAxNy4yNjI4IDkuMTE2MzggMTcuNzc1NiA4Ljk3MDQzIDE4LjM0NkM4LjgwODY1IDE4Ljk3ODYgOC4zOTU0IDE5LjU5MTEgNy44MDY5IDIwLjA3MDhaIiBmaWxsPSIjNjZDMUVFIi8+CjxwYXRoIGQ9Ik0xMy4xNDcyIDIzLjkzNjJDMTMuNDE3MSAyMy4yMjY2IDEzLjg2ODIgMjIuNjQxNCAxNC40MTc3IDIyLjI4ODVDMTQuOTEzIDIxLjk3MDMgMTUuNDI1NSAyMS44ODYyIDE1Ljg2MDUgMjIuMDUxNkMxNS45NjM2IDIyLjA5MDggMTYuMDYxNyAyMi4xNDM4IDE2LjE1MjEgMjIuMjA5QzE2Ljg4ODEgMjIuNzQwMiAxNy4wOTYxIDI0LjA1MyAxNi42MzYxIDI1LjI2MjlDMTYuMTExIDI2LjY0NCAxNC44Njg0IDI3LjUwNzEgMTMuOTIyOCAyNy4xNDc1QzEzLjgxOTcgMjcuMTA4MyAxMy43MjE2IDI3LjA1NTMgMTMuNjMxMyAyNi45OTAyQzEyLjg5NTQgMjYuNDU4OSAxMi42ODczIDI1LjE0NiAxMy4xNDcyIDIzLjkzNjJaIiBmaWxsPSIjNjZDMUVFIi8+CjxwYXRoIGQ9Ik0yMy45NTA3IDIwLjEyOTFDMjMuMjU5NiAyMC4xMjkxIDIyLjY5NzMgMTkuNTY2NyAyMi42OTczIDE4Ljg3NTZDMjIuNjk3MyAxOC4xODQ2IDIzLjI1OTYgMTcuNjIyMiAyMy45NTA3IDE3LjYyMjJDMjQuNjQxOCAxNy42MjIyIDI1LjIwNDIgMTguMTg0NiAyNS4yMDQyIDE4Ljg3NTZDMjUuMjA0MiAxOS41NjY3IDI0LjY0MTggMjAuMTI5MSAyMy45NTA3IDIwLjEyOTFaTTIzLjk1MDcgMTguNDU3OEMyMy43MjA5IDE4LjQ1NzggMjMuNTMyOSAxOC42NDUgMjMuNTMyOSAxOC44NzU2QzIzLjUzMjkgMTkuMTA2MyAyMy43MjA5IDE5LjI5MzUgMjMuOTUwNyAxOS4yOTM1QzI0LjE4MDUgMTkuMjkzNSAyNC4zNjg1IDE5LjEwNjMgMjQuMzY4NSAxOC44NzU2QzI0LjM2ODUgMTguNjQ1IDI0LjE4MDUgMTguNDU3OCAyMy45NTA3IDE4LjQ1NzhaIiBmaWxsPSIjMTYyMjM4Ii8+Cjwvc3ZnPgo="),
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
            'id_category',
            'category',
            'icon',
            'soft_delete',
        ]);

        $id_category = $requestData['id_category'] ?? null;
        $category = $requestData['category'] ?? null;
        $icon = $requestData['icon'] ?? null;
        $soft_delete = $requestData['soft_delete'] ?? null;

        if ($id_category != null) {
            $data = Categories::find($id_category);
            if (!$data) return ResultHelpers::errors('Data category not found.', 400, false);
        } else {
            $data = Categories::where('category', $category)
                ->first();

            if (!$data) {
                $data = new Categories();
                $data->soft_delete = 0;
                $data->uuid = Str::uuid()->toString();
            }
        }

        !$data->uuid && $data->uuid = Str::uuid()->toString();
        $category && $data->category = $category;
        $soft_delete != null && $data->soft_delete = $soft_delete;

        if ($icon != null) {
            try {
                if ($data->icon) Storage::disk('public')->delete($data->icon);
                $image_64 = $icon; //your base64 encoded data

                $extension = explode('/', explode(':', substr($image_64, 0, strpos($image_64, ';')))[1])[1];   // .jpg .png .pdf

                $replace = substr($image_64, 0, strpos($image_64, ',') + 1);

                // find substring fro replace here eg: data:image/png;base64,

                $image = str_replace($replace, '', $image_64);

                $image = str_replace(' ', '+', $image);
                $image = str_replace('svg+xml', 'svg', $image);

                $image_name = Carbon::now()->timestamp . '-' . Str::random(10) . '.' . $extension;
                $image_path = 'categories/' . $image_name;
                $image_path = str_replace('svg+xml', 'svg', $image_path);
                $image_path = str_replace('quicktime', 'mov', $image_path);

                Storage::disk('public')->put($image_path, base64_decode($image));
                $data->icon = $image_path;
            } catch (\Throwable $th) {
                throw $th;
            }
        }

        $data->save();
        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/categories/show",
     *      operationId="showCategories",
     *      tags={"Categories"},
     *      summary="Show category",
     *      description="Returns category data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Remove the object or fill with null value</b> if the filter is not used",
     *          required=false,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="id_category", type="string", example="1"),
     *              @OA\Property(property="uuid", type="string", example="9217509a-559a-43ac-96cd-58127f002046"),
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Successful Operation",
     *       ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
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
            'id_category',
            'uuid',
        ]);

        $id_category = $requestData['id_category'] ?? null;
        $uuid = $requestData['uuid'] ?? null;

        if ($id_category || $uuid) {
            $data = Categories::where(function ($query) use ($id_category, $uuid) {
                $id_category && $query->where('id_category', $id_category);
                $uuid && $query->where('uuid', $uuid);
            })->first();

            if ($data) {
                if ($data && $data->icon) {
                    $url_icon = Storage::disk('public')->url($data->icon);
                    $data['icon'] = $url_icon;
                }
            }
        } else {
            $data = Categories::where('soft_delete', 0)
                ->get();
        }

        return ResultHelpers::success($data, 200, true);
    }
}
