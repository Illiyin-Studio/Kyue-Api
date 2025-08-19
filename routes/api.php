<?php

use App\Http\Controllers\AdditionalPagesController;
use App\Http\Controllers\AdminDashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AdministratorController;
use App\Http\Controllers\AdminNotificationsController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\MyBookingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\CountriesCitiesController;
use App\Http\Controllers\CronJobController;
use App\Http\Controllers\PartnerHomepageController;
use App\Http\Controllers\PartnerClientController;
use App\Http\Controllers\PartnerServiceController;
use App\Http\Controllers\PartnerSettingsController;
use App\Http\Controllers\PartnerDashboardController;
use App\Http\Controllers\PartnerWalletController;
use App\Http\Controllers\PartnerStaffController;
use App\Http\Controllers\MollieController;
use App\Http\Controllers\RevenueController;
use App\Http\Controllers\WithdrawController;
use App\Models\AdminNotifications;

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

Route::post('/administrator/login', [AdministratorController::class, 'login'])->name('administrator--login');
Route::post('/administrator/forgot-password/request', [AdministratorController::class, 'forgotPasswordRequest'])->name('administrator--forgot-password-request');
Route::post('/administrator/forgot-password/check-code', [AdministratorController::class, 'forgotPasswordCheckCode'])->name('administrator--forgot-password-check-code');
Route::post('/administrator/forgot-password/submit', [AdministratorController::class, 'forgotPasswordSubmit'])->name('administrator--forgot-password-submit');

Route::get('/customer/show-all', [CustomerController::class, 'showAll'])->name('customer--show-all');
Route::post('/customer/update-status', [CustomerController::class, 'UpdateStatus'])->name('customer--update-status');
Route::post('/customer/store', [CustomerController::class, 'store'])->name('customer--store');
Route::post('/customer/check-token', [CustomerController::class, 'checkToken'])->name('customer--check-token');
Route::post('/customer/category-store', [CustomerController::class, 'categoryStore'])->name('customer--category-store');
Route::post('/customer/login', [CustomerController::class, 'login'])->name('customer--login');
Route::post('/customer/email-verification/resend', [CustomerController::class, 'emailVerificationResend'])->name('customer--email-verification-resend');
Route::post('/customer/email-verification/verify', [CustomerController::class, 'emailVerificationVerify'])->name('customer--email-verification-verify');
Route::post('/customer/forgot-password/request', [CustomerController::class, 'forgotPasswordRequest'])->name('customer--forgot-password-request');
Route::post('/customer/forgot-password/check-code', [CustomerController::class, 'forgotPasswordCheckCode'])->name('customer--forgot-password-check-code');
Route::post('/customer/forgot-password/submit', [CustomerController::class, 'forgotPasswordSubmit'])->name('customer--forgot-password-submit');

Route::get('/partner/show-all', [PartnerController::class, 'showAll'])->name('partner--show-all');
Route::post('/partner/show', [PartnerController::class, 'show'])->name('partner--show');
Route::post('/partner/reviews', [PartnerController::class, 'reviews'])->name('partner--reviews');
Route::post('/partner/store', [PartnerController::class, 'store'])->name('partner--store');
Route::post('/partner/update-status', [PartnerController::class, 'updateStatus'])->name('partner--update-status');
Route::post('/partner/check-token', [PartnerController::class, 'checkToken'])->name('partner--check-token');
Route::post('/partner/category-store', [PartnerController::class, 'categoryStore'])->name('partner--category-store');
Route::post('/partner/login', [PartnerController::class, 'login'])->name('partner--login');
Route::post('/partner/email-verification/request', [PartnerController::class, 'emailVerificationRequest'])->name('partner--email-verification-request');
Route::post('/partner/email-verification/resend', [PartnerController::class, 'emailVerificationResend'])->name('partner--email-verification-resend');
Route::post('/partner/email-verification/verify', [PartnerController::class, 'emailVerificationVerify'])->name('partner--email-verification-verify');
Route::post('/partner/forgot-password/request', [PartnerController::class, 'forgotPasswordRequest'])->name('partner--forgot-password-request');
Route::post('/partner/forgot-password/check-code', [PartnerController::class, 'forgotPasswordCheckCode'])->name('partner--forgot-password-check-code');
Route::post('/partner/forgot-password/submit', [PartnerController::class, 'forgotPasswordSubmit'])->name('partner--forgot-password-submit');
Route::post('/partner/hear-about/store', [PartnerController::class, 'hearAboutStore'])->name('partner--hear-about-store');
Route::post('/partner/check', [PartnerController::class, 'check'])->name('partner--check');

Route::post('/partner-staff/show-by-partner-category', [PartnerStaffController::class, 'showByPartnerCategory'])->name('partner-staff--show-by-partner-category');
Route::post('/partner-staff/details', [PartnerStaffController::class, 'details'])->name('partner-staff--details');

Route::post('/categories/show', [CategoriesController::class, 'show'])->name('categories--show');

Route::get('/homepage/list-categories', [HomepageController::class, 'listCategories'])->name('homepage--list-categories');
Route::post('/homepage/popular-near-you', [HomepageController::class, 'popularNearYou'])->name('homepage--popular-near-you');
Route::post('/homepage/top-rated', [HomepageController::class, 'topRated'])->name('homepage--top-rated');
Route::post('/homepage/recently-viewed', [HomepageController::class, 'recentlyViewed'])->name('homepage--recently-viewed');
Route::post('/homepage/salon-list', [HomepageController::class, 'salonList'])->name('homepage--salon-list');
Route::post('/homepage/salon-list-v2', [HomepageController::class, 'salonListV2'])->name('homepage--salon-list-v2');

Route::post('/search', [SearchController::class, 'search'])->name('search');
Route::post('/search/list', [SearchController::class, 'list'])->name('search--list');
Route::post('/search/detail-service', [SearchController::class, 'detailService'])->name('search--detail-service');

Route::post('/booking/show-service', [BookingController::class, 'showService'])->name('booking--show-service');
Route::get('/booking/webhook-mollie/accept', [BookingController::class, 'webhookMollieAccept'])->name('booking--webhook-mollie-accept');

Route::post('/countries-cities/search-country', [CountriesCitiesController::class, 'searchCountry'])->name('countries-cities--search-country');
Route::post('/countries-cities/search-city', [CountriesCitiesController::class, 'searchCity'])->name('countries-cities--search-city');

Route::post('/booking/staff-hour-booked', [BookingController::class, 'staffHourBooked'])->name('booking--staff-hour-booked');

Route::get('/cronjob/appointment-reminders', [CronJobController::class, 'appointmentReminders'])->name('cronjob--appointment-reminders');
Route::get('/cronjob/no-show', [CronJobController::class, 'noShow'])->name('cronjob--no-show');

Route::get('/additional-pages/terms-show', [AdditionalPagesController::class, 'termsShow'])->name('additional-pages--terms-show');
Route::get('/additional-pages/cookie-show', [AdditionalPagesController::class, 'cookieShow'])->name('additional-pages--cookie-show');
Route::get('/additional-pages/privacy-show', [AdditionalPagesController::class, 'privacyShow'])->name('additional-pages--privacy-show');
Route::get('/additional-pages/terms-use-show', [AdditionalPagesController::class, 'termsUseShow'])->name('additional-pages--terms-use-show');



///////////////////////////////////////////////////////////////////////////////////////////
// GROUP OF JWT TOKEN
///////////////////////////////////////////////////////////////////////////////////////////
Route::group(['middleware' => 'jwt.authentication'], function () {
    Route::post('/administrator/store', [AdministratorController::class, 'store'])->name('administrator--store');
    Route::get('/administrator/show', [AdministratorController::class, 'show'])->name('administrator--show');

    Route::get('/admin-dashboard/summary', [AdminDashboardController::class,  'summary'])->name('admin-dashboard--summary');
    Route::post('/admin-dashboard/booking-list-month', [AdminDashboardController::class,  'bookingListMonth'])->name('admin-dashboard--booking-list-month');
    Route::post('/admin-dashboard/revenue-list-month', [AdminDashboardController::class,  'revenueListMonth'])->name('admin-dashboard--revenue-list-month');
    Route::post('/admin-dashboard/customer-by-status', [AdminDashboardController::class,  'customerByStatus'])->name('admin-dashboard--customer-by-status');
    Route::get('/admin-dashboard/registered', [AdminDashboardController::class,  'registered'])->name('admin-dashboard--registered');
    Route::get('/admin-dashboard/loggedin', [AdminDashboardController::class,  'loggedin'])->name('admin-dashboard--loggedin');
    Route::get('/admin-dashboard/nonactive', [AdminDashboardController::class,  'nonactive'])->name('admin-dashboard--nonactive');

    Route::get('/admin-notifications/show-all', [AdminNotificationsController::class, 'showAll'])->name('admin-notifications--show-all');
    Route::get('/admin-notifications/read-all', [AdminNotificationsController::class, 'readAll'])->name('admin-notifications--read-all');
    Route::post('/admin-notifications/read', [AdminNotificationsController::class, 'read'])->name('admin-notifications--read');

    Route::post('/customer/show', [CustomerController::class, 'show'])->name('customer--show');
    Route::post('/customer/change-password', [CustomerController::class, 'changePassword'])->name('customer--change-password');
    Route::post('/customer/change-profile-icon', [CustomerController::class, 'changeProfileIcon'])->name('customer--change-profile-icon');

    Route::post('/categories/store', [CategoriesController::class, 'store'])->name('categories--store');

    Route::get('/countries-cities/retrieve-country-flags', [CountriesCitiesController::class, 'retrieveCountryFlags'])->name('countries-cities--retrieve-country-flags');
    // Route::get('/countries-cities/retrieve-all-cities', [CountriesCitiesController::class, 'retrieveAllCities'])->name('countries-cities--retrieve-all-cities');

    Route::post('/search/save-history', [SearchController::class, 'saveHistory'])->name('search--save-history');
    Route::post('/search/show-history', [SearchController::class, 'showHistory'])->name('search--show-history');
    Route::post('/search/delete-history', [SearchController::class, 'deleteHistory'])->name('search--delete-history');
    Route::post('/search/save-service', [SearchController::class, 'saveService'])->name('search--save-service');
    Route::post('/search/remove-service', [SearchController::class, 'removeService'])->name('search--remove-service');
    Route::post('/search/show-saved-service', [SearchController::class, 'showSavedService'])->name('search--show-saved-service');

    Route::get('/booking/show-all', [BookingController::class, 'showAll'])->name('booking--show-all');
    Route::post('/booking/show', [BookingController::class, 'show'])->name('booking--show');
    Route::post('/booking/delete', [BookingController::class, 'delete'])->name('booking--delete');
    Route::post('/booking/show-with-service', [BookingController::class, 'showWithService'])->name('booking--show-with-service');
    Route::post('/booking/show-with-customer', [BookingController::class, 'showWithCustomer'])->name('booking--show-with-customer');
    Route::post('/booking/store', [BookingController::class, 'store'])->name('booking--store');
    Route::post('/booking/request-payment', [BookingController::class, 'requestPayment'])->name('booking--request-payment');
    Route::post('/booking/accept-payment', [BookingController::class, 'acceptPayment'])->name('booking--accept-payment');
    Route::post('/booking/apply-discount', [BookingController::class, 'applyDiscount'])->name('booking--apply-discount');


    Route::post('/my-booking/show', [MyBookingController::class, 'show'])->name('my-booking--show');
    Route::post('/my-booking/leave-review', [MyBookingController::class, 'leaveReview'])->name('my-booking--leave-review');
    Route::post('/my-booking/reschedule', [MyBookingController::class, 'reschedule'])->name('my-booking--reschedule');
    Route::post('/my-booking/cancel', [MyBookingController::class, 'cancel'])->name('my-booking--cancel');

    Route::post('/partner-homepage/filters', [PartnerHomepageController::class, 'filters'])->name('partner-homepage--filters');
    Route::post('/partner-homepage/booking', [PartnerHomepageController::class, 'booking'])->name('partner-homepage--booking');
    Route::post('/partner-homepage/confirm', [PartnerHomepageController::class, 'confirm'])->name('partner-homepage--confirm');
    Route::post('/partner-homepage/reschedule', [PartnerHomepageController::class, 'reschedule'])->name('partner-homepage--reschedule');
    Route::post('/partner-homepage/completed', [PartnerHomepageController::class, 'completed'])->name('partner-homepage--completed');
    Route::post('/partner-homepage/cancel', [PartnerHomepageController::class, 'cancel'])->name('partner-homepage--cancel');
    Route::post('/partner-homepage/notification', [PartnerHomepageController::class, 'notification'])->name('partner-homepage--notification');
    Route::post('/partner-homepage/read-notification', [PartnerHomepageController::class, 'readNotification'])->name('partner-homepage--read-notification');
    Route::post('/partner-homepage/read-all-notification', [PartnerHomepageController::class, 'readAllNotification'])->name('partner-homepage--read-all-notification');
    Route::post('/partner-homepage/delete-notification', [PartnerHomepageController::class, 'deleteNotification']);
    Route::post('/partner-homepage/delete-all-notifications', [PartnerHomepageController::class, 'deleteAllNotifications']);

    Route::post('/partner-client/list', [PartnerClientController::class, 'list'])->name('partner-client--list');
    Route::post('/partner-client/details', [PartnerClientController::class, 'details'])->name('partner-client--details');

    Route::post('/partner-service/list', [PartnerServiceController::class, 'list'])->name('partner-service--list');
    Route::post('/partner-service/store-category', [PartnerServiceController::class, 'storeCategory'])->name('partner-service--store-category');
    Route::post('/partner-service/store-service', [PartnerServiceController::class, 'storeService'])->name('partner-service--store-service');

    Route::post('/partner-settings/show', [PartnerSettingsController::class, 'show'])->name('partner-settings--show');
    Route::post('/partner-settings/change-profile-icon', [PartnerSettingsController::class, 'changeProfileIcon'])->name('partner-settings--change-profile-icon');
    Route::post('/partner-settings/store-account', [PartnerSettingsController::class, 'storeAccount'])->name('partner-settings--store-account');
    Route::post('/partner-settings/store-business', [PartnerSettingsController::class, 'storeBusiness'])->name('partner-settings--store-business');
    Route::post('/partner-settings/change-password', [PartnerSettingsController::class, 'changePassword'])->name('partner-settings--change-password');
    Route::post('/partner-settings/store-images', [PartnerSettingsController::class, 'storeImages'])->name('partner-settings--store-images');
    Route::post('/partner-settings/delete-images', [PartnerSettingsController::class, 'deleteImages'])->name('partner-settings--delete-images');
    Route::post('/partner-settings/show-availability', [PartnerSettingsController::class, 'showAvailability'])->name('partner-settings--show-availability');
    Route::post('/partner-settings/update-availability', [PartnerSettingsController::class, 'updateAvailability'])->name('partner-settings--update-availability');
    Route::post('/partner-settings/show-terms-payment', [PartnerSettingsController::class, 'showTermsPayment'])->name('partner-settings--show-terms-payment');
    Route::post('/partner-settings/update-terms-payment', [PartnerSettingsController::class, 'updateTermsPayment'])->name('partner-settings--update-terms-payment');

    Route::post('/partner-dashboard/cashflow', [PartnerDashboardController::class, 'cashflow'])->name('partner-dashboard--cashflow');
    Route::post('/partner-dashboard/appointment', [PartnerDashboardController::class, 'appointment'])->name('partner-dashboard--appointment');
    Route::post('/partner-dashboard/popularity', [PartnerDashboardController::class, 'popularity'])->name('partner-dashboard--popularity');
    Route::post('/partner-dashboard/booking', [PartnerDashboardController::class, 'booking'])->name('partner-dashboard--booking');
    Route::post('/partner-dashboard/recent-transaction', [PartnerDashboardController::class, 'recentTransaction'])->name('partner-dashboard--recent-transaction');

    Route::post('/partner-wallet/show', [PartnerWalletController::class, 'show'])->name('partner-wallet--show');
    Route::post('/partner-wallet/cashflow', [PartnerWalletController::class, 'cashflow'])->name('partner-wallet--cashflow');
    Route::post('/partner-wallet/request-withdraw', [PartnerWalletController::class, 'requestWithdraw'])->name('partner-wallet--request-withdraw');
    Route::post('/partner-wallet/approve-withdraw', [PartnerWalletController::class, 'approveWithdraw'])->name('partner-wallet--approve-withdraw');
    Route::post('/partner-wallet/reject-withdraw', [PartnerWalletController::class, 'rejectWithdraw'])->name('partner-wallet--reject-withdraw');

    Route::get('/partner-staff/show-all', [PartnerStaffController::class, 'showAll'])->name('partner-staff--show-all');
    Route::post('/partner-staff/store', [PartnerStaffController::class, 'store'])->name('partner-staff--store');
    Route::post('/partner-staff/update-status', [PartnerStaffController::class, 'updateStatus'])->name('partner-staff--update-status');
    Route::post('/partner-staff/list', [PartnerStaffController::class, 'list'])->name('partner-staff--list');

    Route::get('/revenue/show-all', [RevenueController::class, 'showAll'])->name('revenue--show-all');
    Route::post('/revenue/show', [RevenueController::class, 'show'])->name('revenue--show');
    Route::get('/revenue/summary', [RevenueController::class, 'summary'])->name('revenue--summary');

    Route::post('/mollie/payment', [MollieController::class, 'payment'])->name('mollie--payment');

    Route::get('/withdraw/show-all', [WithdrawController::class, 'showAll'])->name('withdraw-show-all');

    Route::post('/additional-pages/terms-update', [AdditionalPagesController::class, 'termsUpdate'])->name('additional-pages--terms-update');
    Route::post('/additional-pages/cookie-update', [AdditionalPagesController::class, 'cookieUpdate'])->name('additional-pages--cookie-update');
    Route::post('/additional-pages/privacy-update', [AdditionalPagesController::class, 'privacyUpdate'])->name('additional-pages--privacy-update');
    Route::post('/additional-pages/terms-use-update', [AdditionalPagesController::class, 'termsUseUpdate'])->name('additional-pages--terms-use-update');
});
Route::get('/mollie/success', [MollieController::class, 'success'])->name('mollie--success');
///////////////////////////////////////////////////////////////////////////////////////////
// END GROUP OF JTW TOKEN
///////////////////////////////////////////////////////////////////////////////////////////
