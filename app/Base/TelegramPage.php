<?php

namespace App\Base;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;
use Telegram\Bot\Objects\Update;

abstract class TelegramPage
{
    public string $callBackKey = "MainMenu";
    protected Update $update;
    protected User $user;
    protected $connectedBot;
    protected array $variables = [];

    /**
     * @param User $user
     * @param $connectedBot
     * @param array $extraCallParameter
     * @param string|null $messageId
     * @return void
     * @throws TelegramSDKException
     */
    public function process(User $user, $connectedBot, array $extraCallParameter, string $messageId = null): void
    {
        $this->user = $user;
        $this->connectedBot = $connectedBot;
        $this->getWebhookUpdate($connectedBot->username);
        $this->reply($messageId);
    }

    /**
     * @param $botUsername
     * @return void
     */
    protected function getWebhookUpdate($botUsername): void
    {
        $this->update = Telegram::bot($botUsername)->getWebhookUpdate();
    }

    /**
     * @param int|null $editMessage
     * @return void
     * @throws TelegramSDKException
     */
    public function reply(?int $editMessage = null)
    {
        $chatId = $this->update->getChat()->id ?? null;
        $params = [
            'chat_id' => $chatId,
            'text' => $this->replyMessage(),
            'parse_mode' => 'HTML'
        ];
        $keyboard = $this->keyboard();
        if (!empty($keyboard)) {
            $params['reply_markup'] = $keyboard;
        }
        if (!empty($editMessage)) {
            $params['message_id'] = $editMessage;
            Log::debug('reply edit message');
            try {
                Telegram::bot($this->connectedBot->username)->editMessageText($params);
                return;
            } catch (\Exception $exception) {
                if (str_contains($exception->getMessage(), 'markup are exactly the same')) {
                    return;
                }
                Log::debug('Exception in reply edit message :', [$exception]);
            }
        }
        Log::debug('reply send message');
        Telegram::bot($this->connectedBot->username)->sendMessage($params);
    }

    abstract protected function replyMessage(): string;

    abstract protected function keyboard();

    protected function inlineKeyboard(array $array): bool|string
    {
        return json_encode(['inline_keyboard' => $array]);
    }

    /**
     * @param string $variableName
     * @return string
     */
    public function getVariableMessage(string $variableName): string
    {
        return $this->variables[$variableName] ?? __('telegram.please_enter_value');
    }

    /**
     * @param User $user
     * @param $connectedBot
     * @param string $variableName
     * @param ?string $value
     * @return bool
     */
    public function setVariable(User $user, $connectedBot, string $variableName, ?string $value): bool
    {
        return true;
    }
}
