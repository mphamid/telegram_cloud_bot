<?php

namespace App\Telegram\BatchMessage;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Enums\BulkMessageStatusEnum;
use App\Enums\BulkMessageTypeEnum;
use App\Enums\ServerStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\BulkMessage;
use App\Models\Server;
use App\Models\SpentBotCredit;
use App\Models\User;
use App\Telegram\BotManagement\BotListPage;
use App\Telegram\ReportListPage;
use App\Telegram\ServerManagement\ServerListPage;
use App\Telegram\UserManagement\UserManagementPage;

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

        return false;
    }

    protected function replyMessage(): string
    {
        return __('pages.batch_message.select_user_message');
    }

    protected function keyboard()
    {
        $promptButton = (new PromptButton())->setPage($this->pageDto);
        return $this->inlineKeyboard([
            [$promptButton->setTitle(__('pages.batch_message.user_group.all_user'))
                ->setVariableName('au')->render()],
        ]);
    }
}
