<?php

namespace App\Base;

use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;
use Telegram\Bot\Objects\Update;
use Telegram\Bot\Objects\Update as UpdateObject;

abstract class TelegramPage
{
    public string $callBackKey = "MainMenu";
    protected Update $update;
    protected User $user;
    protected PageDto $pageDto;
    protected Bot $receiverBot;
    protected array $variableMessage = [];

    /**
     * @param User $user
     * @param Bot $receiverBot
     * @param PageDto $pageDto
     * @param string|null $messageId
     * @return void
     * @throws TelegramSDKException
     */
    public function process(User $user, Bot $receiverBot, PageDto $pageDto, string $messageId = null): void
    {
        $this->user = $user;
        $this->pageDto = $pageDto;
        $this->receiverBot = $receiverBot;
        $this->getWebhookUpdate($receiverBot->username);
        $this->reply($messageId);
    }

    public function allowAccessLevel(): array
    {
        return AccessLevelEnum::cases();
    }
    /**
     * @param $botUsername
     * @return void
     */
    protected function getWebhookUpdate($botUsername): void
    {
        $this->update = new UpdateObject(request()->json());
    }

    /**
     * @param int|null $editMessage
     * @return void
     * @throws TelegramSDKException
     */
    public function reply(?int $editMessage = null): void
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
            try {
                Telegram::bot($this->receiverBot->username)->editMessageText($params);
                return;
            } catch (\Exception $exception) {
                if (str_contains($exception->getMessage(), 'markup are exactly the same')) {
                    return;
                }
            }
        }
        Telegram::bot($this->receiverBot->username)->sendMessage($params);
    }

    abstract protected function replyMessage(): string;

    abstract protected function keyboard();

    public function getActionMethodName(string $getActionName): string
    {
        return $getActionName;
    }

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
        return $this->variableMessage[$variableName] ?? __('telegram.please_enter_value');
    }

    /**
     * @param User $user
     * @param Bot $receiverBot
     * @param ?string $id
     * @param string $variableName
     * @param ?string $value
     * @return bool
     */
    public function setVariable(User $user,Bot $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        return true;
    }

    /**
     * @param Paginator $allActiveServer
     * @param PageDto $page
     * @return array
     */
    public function getPaginateKey(Paginator $allActiveServer, PageDto $page): array
    {
        $buttonArray = [];
        if (!$allActiveServer->onFirstPage()) {
            $page->setPageNumber($allActiveServer->currentPage() - 1);
            $buttonArray[] = (new ChangePageButton())->setTitle(__('pages.previous_page'))->setPage($page)->render();
        }
        if ($allActiveServer->hasMorePages()) {
            $page->setPageNumber($allActiveServer->currentPage() + 1);
            $buttonArray[] = (new ChangePageButton())->setTitle(__('pages.next_page'))->setPage($page)->render();
        }
        return $buttonArray;
    }
}
