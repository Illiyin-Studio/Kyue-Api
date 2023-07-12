<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResultHelpers;
use Illuminate\Support\Facades\Http;

use App\Models\Countries;
use App\Models\Cities;

class CountriesCitiesController extends Controller
{
    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/countries-cities/retrieve-country-flags",
     *      operationId="retrieveCountryFlagsCountriesCities",
     *      tags={"Countries Cities"},
     *      summary="Retrieve country flags",
     *      description="Returns country flags data",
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
    public function retrieveCountryFlags(Request $request)
    {
        try {
            $response = Http::get('https://countriesnow.space/api/v0.1/countries/flag/unicode');
            $result = json_decode($response)->data;
    
            foreach ($result as $key => $value) {
                Countries::where('short', $value->iso2)
                    ->update([
                        'icon' => $value->unicodeFlag
                    ]);
            }

        } catch (\Throwable $th) {
            //throw $th;
        }

        return ResultHelpers::success('Country flags retrieved.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Get(
     *      path="/countries-cities/retrieve-all-cities",
     *      operationId="retrieveAllCitiesCountriesCities",
     *      tags={"Countries Cities"},
     *      summary="Retrieve all cities",
     *      description="Returns all cities data",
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
    public function retrieveAllCities(Request $request)
    {
        ini_set('max_execution_time', 300);
        $data = Countries::where('soft_delete', 0)
            ->get();

        foreach ($data as $key => $value) {
            try {
                $response = Http::post('https://countriesnow.space/api/v0.1/countries/cities', [
                    'iso2' => $value->short
                ]);
                $result = json_decode($response);
    
                if(!$result->error){
                    foreach ($result->data as $key2 => $value2) {
                        $city = Cities::where('id_country', $value->id_country)
                            ->where('city', $value2)
                            ->first();
        
                        if(!$city) {
                            $city = new Cities();
                            $city->id_country = $value->id_country;
                            $city->city = $value2;
                            $city->save();
                        }
                    }
                }

            } catch (\Throwable $th) {
                //throw $th;
            }
        }

        return ResultHelpers::success('All cities retrieved.', 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/countries-cities/search-country",
     *      operationId="searchCountryCountriesCities",
     *      tags={"Countries Cities"},
     *      summary="Search country",
     *      description="Returns country data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - Default limit: 10, fill with (-1) for disable limitation",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="search", type="string", example="id"),
     *              @OA\Property(property="limit", type="number", format="integer", example="10"),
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
    public function searchCountry(Request $request)
    {
        $requestData = $request->only([
            'search',
            'limit',
        ]);

        $search = $requestData['search'] ?? null;
        $limit = $requestData['limit'] ?? 10;

        $data = Countries::where('soft_delete', 0)
            ->where(function ($q) use ($search){
                $search && $q->orWhere('country', 'LIKE', "%$search%");
                $search && $q->orWhere('short', $search);
            })
            ->select([
                'id_country',
                'country',
                'phone_code',
                'icon',
            ])
            ->get();

        return ResultHelpers::success($data, 200, true);
    }


    /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
    /**
     * @OA\Post(
     *      path="/countries-cities/search-city",
     *      operationId="searchCityCountriesCities",
     *      tags={"Countries Cities"},
     *      summary="Search city",
     *      description="Returns city data",
     *      @OA\RequestBody(
     *          description="<b>Note:</b><br> - <b>Remove the object or fill with null value</b> if the filter is not used
                    <br> - Default limit: 10, fill with (-1) for disable limitation",
     *          required=true,
     *          @OA\JsonContent(
     *              type="object",
     *              @OA\Property(property="search", type="string", example="ma"),
     *              @OA\Property(property="id_country", type="number", format="integer", example="100"),
     *              @OA\Property(property="limit", type="number", format="integer", example="10"),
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
    public function searchCity(Request $request)
    {
        $requestData = $request->only([
            'search',
            'id_country',
            'limit',
        ]);

        $search = $requestData['search'] ?? null;
        $id_country = $requestData['id_country'] ?? null;
        $limit = $requestData['limit'] ?? 10;

        $data = Cities::where('soft_delete', 0)
            ->where(function ($q) use ($search, $id_country){
                $search && $q->where('city', 'LIKE', "%$search%");
                $id_country && $q->where('id_country', $id_country);
            })
            ->select([
                'id_city',
                'city',
                'id_country',
            ])
            ->with('Country')
            ->get();

        return ResultHelpers::success($data, 200, true);
    }
}
