<?php

namespace App\Base;

use Illuminate\Support\Facades\Log;
use Telegram\Bot\Laravel\Facades\Telegram;
use Telegram\Bot\Objects\Update;

abstract class TelegramPage
{
    public string $callBackKey = "MainMenu";
    protected Update $update;
    protected string $botUsername;

    public function process(string $botUsername, array $extraCallParameter): void
    {
        $this->botUsername = $botUsername;
        $this->getWebhookUpdate($botUsername);
        $this->reply();
    }

    protected function getWebhookUpdate($botUsername): void
    {
        $this->update = Telegram::bot($botUsername)->getWebhookUpdate();
    }

    protected function reply()
    {
        $chatId = $this->update->getChat()->id ?? null;
        $params = [
            'chat_id' => $chatId,
            'text' => $this->replyMessage()
        ];
        $keyboard = $this->keyboard();
        if (!empty($keyboard)) {
            $params['reply_markup'] = $keyboard;
        }
        Log::debug('message parameters ',$params);
        Telegram::bot($this->botUsername)->sendMessage($params);
    }

    abstract protected function replyMessage(): string;

    abstract protected function keyboard();

    protected function inlineKeyboard(array $array): bool|string
    {
        return json_encode(['inline_keyboard' => $array]);
    }
}
