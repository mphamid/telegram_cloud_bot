<?php

namespace App\Exceptions;

use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Telegram\Bot\Laravel\Facades\Telegram;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $e)
    {
        if ($request->routeIs('telegram.webhook')) {
            $bot = Bot::query()->findOrFail($request->bot);
            $webhookUpdate = Telegram::bot($bot->username)->getWebhookUpdate();
            $message = Telegram::bot($bot->username)->sendMessage([
                'chat_id' => $webhookUpdate->getChat()->get('id'),
                'text' => __('telegram.exception_message')
            ]);
            dispatch(new TelegramDeleteMessageJob($bot->username, $webhookUpdate->getChat()->get('id'), $message->get('message_id')))
                ->delay(now()->addSeconds(5))->onQueue('telegram');
        }
    }
}
