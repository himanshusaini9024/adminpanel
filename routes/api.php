<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\HomepageController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\CheckoutController;
use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\Api\CustomerAddressController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\ReturnController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Http\Controllers\Api\PushTokenController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::get('/justproduct', [HomepageController::class, 'index']);
Route::get('/search', [HomepageController::class, 'search']);

Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/category/{slug}', [CategoryController::class, 'show']);
Route::get('/page-seo', [App\Http\Controllers\Api\PageSeoController::class, 'index']);
Route::get('/page-seo/{key}', [App\Http\Controllers\Api\PageSeoController::class, 'show']);

// Google Merchant Center product feed (token-protected)
Route::get('/merchant/feed.xml', [App\Http\Controllers\Api\MerchantFeedController::class, 'xml']);
Route::get('/merchant/feed.tsv', [App\Http\Controllers\Api\MerchantFeedController::class, 'tsv']);
Route::get('/merchant/products.json', [App\Http\Controllers\Api\MerchantFeedController::class, 'json']);
Route::get('/product/{pid}', [ProductController::class, 'show']);
Route::post('/cart/stock', [ProductController::class, 'cartStock']);
Route::post('/contact', [ContactController::class, 'store']);
Route::get('/products', [ProductController::class, 'index']);

Route::post('/send-otp', [AuthController::class, 'sendOtp']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/firebase-login', [AuthController::class, 'firebaseLogin']);
Route::any('/order-track/webhook', [WebhookController::class, 'handle']);
Route::post('/razorpay/webhook', [\App\Http\Controllers\Api\RazorpayWebhookController::class, 'handle']);
Route::post('/orders/track', [OrderController::class, 'track']);


Route::get('/webhook/whatsapp', [WhatsAppWebhookController::class, 'verify']);
Route::post('/webhook/whatsapp', [WhatsAppWebhookController::class, 'handle']);
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe']);

// Web Push subscription (works for guests + logged-in customers)
Route::post('/push-tokens', [PushTokenController::class, 'store']);

Route::middleware('auth:customer')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [UserController::class, 'getProfile']);
    Route::post('/user/update-profile', [UserController::class, 'updateProfile']);
    Route::post('/user/update-password', [UserController::class, 'updatePassword']);
    Route::post('/user/update-address', [UserController::class, 'updateAddress']);
    Route::post('/save-cart', [UserController::class, 'saveCart']);
    Route::get('/get-cart', [UserController::class, 'getCart']);
    Route::get('/addresses', [CustomerAddressController::class, 'index']);
    Route::post('/addresses', [CustomerAddressController::class, 'store']);
    Route::put('/addresses/{id}/default', [CustomerAddressController::class, 'setDefault']);
    Route::match(['put', 'patch'], '/addresses/{id}', [CustomerAddressController::class, 'update']);
    Route::post('/checkout/quote', [CheckoutController::class, 'quote']);
    Route::post('/razorpay/create-order', [PaymentController::class, 'createRazorpayOrder']);
    Route::post('/razorpay/verify', [PaymentController::class, 'verifyPayment']);
    Route::delete('/addresses/{id}', [CustomerAddressController::class, 'destroy']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/latest', [OrderController::class, 'latest']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::put('/orders/{orderNumber}/address', [OrderController::class, 'updateAddress']);
    Route::post('/returns/create', [ReturnController::class, 'create']);
    Route::post('/webhooks/orders/{orderNumber}/delivered', [OrderController::class, 'markDelivered']);
});
