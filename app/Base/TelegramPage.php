<?php

namespace App\Base;

use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\SendPhotoRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Jobs\ReloadPageJob;
use App\Models\Bot;
use App\Models\User;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Telegram\Bot\Exceptions\TelegramSDKException;
use Telegram\Bot\Laravel\Facades\Telegram;
use Telegram\Bot\Objects\Update;
use Telegram\Bot\Objects\Update as UpdateObject;

abstract class TelegramPage
{
    public string $callBackKey = 'MainMenu';

    protected Update $update;

    public User $user;

    public PageDto $pageDto;

    public Bot $receiverBot;
    public int $progressPercentage = 0;
    private bool $replyToSender = true;
    protected array $variableMessage = [];

    /**
     * @throws TelegramSDKException
     */
    public function process(User $user, Bot $receiverBot, PageDto $pageDto, ?string $messageId = null): void
    {
        $this->user = $user;
        $this->pageDto = $pageDto;
        $this->receiverBot = $receiverBot;
        $this->getWebhookUpdate($receiverBot->username);
        $this->reply($messageId);
    }

    protected function getWebhookUpdate($botUsername): void
    {
        $this->update = new UpdateObject(request()->json());
    }

    public function setProgressPercentage(int $progressPercentage): static
    {
        $this->progressPercentage = $progressPercentage;

        return $this;
    }

    public function replyToSender(bool $replyFlag): static
    {
        $this->replyToSender = $replyFlag;

        return $this;
    }

    /**
     * @throws TelegramSDKException
     */
    public function reply(?int $editMessage = null): void
    {
        $replyMessage = $this->replyMessage();
        if (empty($replyMessage)) {
            return;
        }
        $chatId = $this->replyToSender ? ($this->update->getChat()->id ?? null) : $this->user->account_id;
        $params = [
            'chat_id' => $chatId,
            'text' => $replyMessage . "\n‌",
            'parse_mode' => 'HTML',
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
            } catch (Exception $exception) {
                if (str_contains($exception->getMessage(), 'markup are exactly the same')) {
                    return;
                }
            }
        }
        Telegram::bot($this->receiverBot->username)->sendMessage($params);
    }

    abstract protected function replyMessage(): string;

    abstract protected function keyboard();

    public function allowAccessLevel(): array
    {
        return AccessLevelEnum::cases();
    }

    public function getActionMethodName(string $getActionName): string
    {
        return $getActionName;
    }

    public function getVariableMessage(string $variableName): string
    {
        return $this->variableMessage[$variableName] ?? __('telegram.please_enter_value');
    }

    /**
     * @param  ?string $id
     * @param  ?string $value
     */
    public function setVariable(User $user, Bot $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        return true;
    }

    public function receivePhoto(SendPhotoRequestDto $requestDto): bool
    {
        return true;
    }

    public function getPaginateKey(Paginator|LengthAwarePaginator $allActiveServer, PageDto $page): array
    {
        $buttonArray = [];
        if ($allActiveServer->onFirstPage() && !$allActiveServer->hasMorePages()) {
            return $buttonArray;
        }
        if ($allActiveServer->count() == 0) {
            $buttonArray [] = (new ChangePageButton())->setTitle(__('pages.empty_result'))->setPage($page)->render();
            return $buttonArray;
        }
        if (!$allActiveServer->onFirstPage()) {
            $page->setPageNumber($allActiveServer->currentPage() - 1);
            $buttonArray[] = (new ChangePageButton())->setTitle(__('pages.previous_page'))->setPage($page)->render();
        } else {
            $buttonArray[] = (new TitleButton())->setTitle('---')->setMessage(__('pages.on_first_page'))->render();
        }
        if ($allActiveServer instanceof LengthAwarePaginator) {
            $buttonArray[] = (new TitleButton())->setTitle($allActiveServer->total() . ' Record  Page' . $allActiveServer->currentPage() . '/' . $allActiveServer->lastPage())->render();
        }
        if ($allActiveServer->hasMorePages()) {
            $page->setPageNumber($allActiveServer->currentPage() + 1);
            $buttonArray[] = (new ChangePageButton())->setTitle(__('pages.next_page'))->setPage($page)->render();
        } elseif (!$allActiveServer->onFirstPage()) {
            $buttonArray[] = (new TitleButton())->setTitle('---')->setMessage(__('pages.on_last_page'))->render();
        }

        return $buttonArray;
    }

    protected function inlineKeyboard(array $array): bool|string
    {
        return json_encode(['inline_keyboard' => $array]);
    }

    /**
     * @param int $totalCharacters
     * @param int $refreshSec
     * @return string
     */
    public function showProgressBar(int $refreshSec = 3, int $totalCharacters = 20): string
    {
        if ($this->progressPercentage >= 100) {
            return '';
        }
        $result = createProgressBar($this->progressPercentage, $totalCharacters);
        $job = new ReloadPageJob(
            callBackKey: $this->callBackKey,
            user: $this->user,
            bot: $this->receiverBot,
            progressPercentage: $this->progressPercentage,
        );
        dispatch($job)->delay(now()->addSeconds($refreshSec))->onQueue('telegram');
        return "\n" . $result . "\n";
    }
}
