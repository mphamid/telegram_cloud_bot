<?php

namespace App\Base;

use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Models\User;
use Exception;
use Illuminate\Pagination\Paginator;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;
use Telegram\Bot\Objects\Update;

abstract class TelegramPage
{
    public string $callBackKey = "MainMenu";
    protected Update $update;
    protected User $user;
    protected PageDto $pageDto;
    protected $connectedBot;
    protected array $variableMessage = [];

    /**
     * @param User $user
     * @param $connectedBot
     * @param PageDto $pageDto
     * @param string|null $messageId
     * @return void
     * @throws TelegramSDKException
     */
    public function process(User $user, $connectedBot, PageDto $pageDto, string $messageId = null): void
    {
        $this->user = $user;
        $this->pageDto = $pageDto;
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
                Telegram::bot($this->connectedBot->username)->editMessageText($params);
                return;
            } catch (\Exception $exception) {
                if (str_contains($exception->getMessage(), 'markup are exactly the same')) {
                    return;
                }
            }
        }
        Telegram::bot($this->connectedBot->username)->sendMessage($params);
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
     * @param $connectedBot
     * @param ?string $id
     * @param string $variableName
     * @param ?string $value
     * @return bool
     * @throws Exception
     */
    public function setVariable(User $user, $connectedBot, ?string $id, string $variableName, ?string $value): bool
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
