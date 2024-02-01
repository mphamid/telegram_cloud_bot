<?php

namespace App\Telegram\BatchMessage;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\Enums\BulkMessageStatusEnum;
use App\Enums\BulkMessageTypeEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\BulkMessage;
use App\Models\User;
use App\Telegram\Account\AccountShowPage;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\ResellerMainMenuPage;
use Morilog\Jalali\Jalalian;
use Telegram\Bot\Exceptions\TelegramSDKException;

class BatchSelectTypePage extends TelegramPage
{
    public string $callBackKey = 'BST';


    public function __construct()
    {
        $this->variableMessage = [
            'au' => __('pages.batch_message.message_prompt.all_user'),
            'bu' => __('pages.batch_message.message_prompt.all_bot_user'),
            'su' => __('pages.batch_message.message_prompt.all_server_user'),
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
        $bulkMessage = BulkMessage::query()->create($createArray);
        TelegramPageManager::getPageClass((new BatchMessagePage())->callBackKey)
            ->process(
                user: $user,
                receiverBot: $receiverBot,
                pageDto: (new ChangePageDto())->setPage(BatchMessagePage::class)->setId($bulkMessage->id),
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
        $bulkMessages = BulkMessage::query()
            ->where('status', '!=', BulkMessageStatusEnum::Completed)
            ->orderBy('created_at', 'DESC')
            ->paginate(5, ['*'], 'page', $this->pageDto->getPageNumber());
        $page = (new PageDto())->setPage(BatchMessagePage::class);
        if (!$bulkMessages->isEmpty()) {
            $buttonArray[] = [
                (new TitleButton())->setTitle(__('pages.batch_message.send_date'))->render(),
                (new TitleButton())->setTitle(__('pages.batch_message.progress'))->render(),
                (new TitleButton())->setTitle(__('pages.batch_message.send_status'))->render(),
                (new TitleButton())->setTitle(__('pages.batch_message.sent_type'))->render(),
            ];
        }

        foreach ($bulkMessages as $bulkMessage) {
            $page->setId($bulkMessage->id);
            $bt = (new ChangePageButton())->setPage($page);
            $buttonArray[] = [
                $bt->setTitle(Jalalian::fromCarbon($bulkMessage->created_at)->format('m-d H:i'))->render(),
                $bt->setTitle($bulkMessage->progress . ' %')->render(),
                $bt->setTitle($bulkMessage->status->title())->render(),
                $bt->setTitle($bulkMessage->type->title())->render(),
            ];
        }
        $page = (new PageDto())->setPage(self::class);
        $paginationKey = $this->getPaginateKey($bulkMessages, $page);
        if (!empty($paginationKey)) {
            $buttonArray[] = $paginationKey;
        }

        $promptButton = (new PromptButton())->setPage($this->pageDto);
        $buttonArray[] = $promptButton->setTitle(__('pages.batch_message.user_group.all_user'))
            ->setVariableName('au')->render();
        $buttonArray[] = $promptButton->setTitle(__('pages.batch_message.user_group.all_bot_user'))
            ->setVariableName('bu')->render();
        $buttonArray[] = $promptButton->setTitle(__('pages.batch_message.user_group.all_server_user'))
            ->setVariableName('su')->render();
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
            (new ChangePageButton())->setTitle(__('pages.refresh'))->setPage($this->pageDto)->render(),
        ];
    }
}
