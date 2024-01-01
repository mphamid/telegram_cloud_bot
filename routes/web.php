<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
Route::post('/{bot:id}/webhook', [WebhookController::class, 'webhook'])->name('webhook')->middleware('telegram.check_ip');
Route::get('/', function () {
    \Illuminate\Support\Facades\Log::debug('call home page');

    return '1';
})->middleware('telegram.check_ip');
Route::get('/test', [WebhookController::class, 'test']);
Route::fallback(function () {
    return 'notfound';
})->middleware('telegram.check_ip');
