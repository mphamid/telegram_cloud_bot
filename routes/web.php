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
    return (new \App\DTO\Telegram\Callback\RunActionDto())
        ->setPage(\App\Telegram\Admin\AdminMainMenuPage::class)
        ->setActionName('setWebhook')
        ->toJson();
//    return \App\Base\TelegramPageManager::process('cp {"pk":"AdminMainMenu"}');
//    return \App\Base\TelegramPageManager::process('pq {"pk":"AdminMainMenu","an":"setWebhook"}');
//    return \App\Base\TelegramPageManager::process('pq {"pk":"AdminMainMenu","vn":"botStatus"}');
//    return \App\Base\TelegramPageManager::process('cs {"pk":"AdminMainMenu","vn":"botStatus"}');
//    return (new \App\DTO\Telegram\Callback\ChangePageDto(json_decode('{"t":"cp","pk":"AdminMainMenu"}',true)))->getPageKey();
    /*return (new \App\DTO\Telegram\Callback\ChangePageDto())
        ->setPage(\App\Telegram\Admin\AdminMainMenuPage::class)
//        ->setId('25235')
        ->toJson();*/
});
