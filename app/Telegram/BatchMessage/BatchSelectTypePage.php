<?php

namespace App\Telegram\BatchMessage;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\Enums\BulkMessageStatusEnum;
use App\Enums\BulkMessageTypeEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\BulkMessage;
use App\Models\User;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\ResellerMainMenuPage;
use Telegram\Bot\Exceptions\TelegramSDKException;

class BatchSelectTypePage extends TelegramPage
{
    public string $callBackKey = 'BST';


    public function __construct()
    {
        $this->variableMessage = [
            'au' => __('pages.batch_message.message_prompt.all_user'),
        ];
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin];
    }

    /**
     * @param User $user
     * @param $receiverBot
     * @param string|null $id
     * @param string $variableName
     * @param string|null $value
     * @return bool
     * @throws TelegramSDKException
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $createArray = [
            'text' => $value,
            'status' => BulkMessageStatusEnum::Init->value,
            'progress' => 0,
            'send_date' => null,
        ];
        $createArray['type'] = match ($variableName) {
            'au' => BulkMessageTypeEnum::All->value,
            'bu' => BulkMessageTypeEnum::BotUsers->value,
            'su' => BulkMessageTypeEnum::ServerUsers->value
        };
        $bulkMessage = BulkMessage::query()->create(['send_date' => $createArray]);
        TelegramPageManager::getPageClass((new BulkMessage())->callBackKey)
            ->process(
                user: $user,
                receiverBot: $receiverBot,
                pageDto: (new ChangePageDto())->setPage(BulkMessage::class)->setId($bulkMessage->id),
                messageId: $receiverBot->pivot->menu_message_id
            );
        return false;
    }

    protected function replyMessage(): string
    {
        return __('pages.batch_message.select_user_message');
    }

    protected function keyboard()
    {
        $promptButton = (new PromptButton())->setPage($this->pageDto);
        $buttonArray[] = [
            $promptButton->setTitle(__('pages.batch_message.user_group.all_user'))
            ->setVariableName('au')->render()
        ];
        $buttonArray[] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));

    }

    private function navigationButton(): array
    {
        $mainPage = ($this->user->accessLevel == AccessLevelEnum::Admin)
            ? (new PageDto())->setPage(AdminMainMenuPage::class)
            : (new PageDto())->setPage(ResellerMainMenuPage::class);

        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render(),
        ];
    }
}
