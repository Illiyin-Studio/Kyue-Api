<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CategoriesController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::post('/customer/store', [CustomerController::class, 'store'])->name('customer--store');
Route::post('/customer/category-store', [CustomerController::class, 'categoryStore'])->name('customer--category-store');
Route::post('/customer/login', [CustomerController::class, 'login'])->name('customer--login');
Route::post('/customer/email-verification/request', [CustomerController::class, 'emailVerificationRequest'])->name('customer--email-verification-request');
Route::post('/customer/email-verification/verify', [CustomerController::class, 'emailVerificationVerify'])->name('customer--email-verification-verify');
Route::post('/customer/forgot-password/request', [CustomerController::class, 'forgotPasswordRequest'])->name('customer--forgot-password-request');
Route::post('/customer/forgot-password/submit', [CustomerController::class, 'forgotPasswordSubmit'])->name('customer--forgot-password-submit');



///////////////////////////////////////////////////////////////////////////////////////////
// GROUP OF JWT TOKEN
///////////////////////////////////////////////////////////////////////////////////////////
Route::group(['middleware' => 'jwt.authentication'], function () {

    Route::post('/categories/store', [CategoriesController::class, 'store'])->name('categories--store');
    Route::post('/categories/show', [CategoriesController::class, 'show'])->name('categories--show');

});
///////////////////////////////////////////////////////////////////////////////////////////
// END GROUP OF JTW TOKEN
///////////////////////////////////////////////////////////////////////////////////////////