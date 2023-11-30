<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\Models\Bot;
use App\Models\Server;
use App\Models\User;
use Telegram\Bot\Exceptions\TelegramSDKException;

class BotConnectToServerPage extends TelegramPage
{
    public string $callBackKey = "BCS";
    private ?string $id;

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            's' => 'selectServer'
        };
    }

    /**
     * @param User $user
     * @param $connectedBot
     * @param string|null $id
     * @param $callbackQueryId
     * @param $value
     * @return bool
     * @throws TelegramSDKException
     */
    public function selectServer(User $user, $connectedBot, ?string $id, $callbackQueryId, $value = null): bool
    {
        $selectedServer = Server::query()->where('id', $value)->first();
        if (is_null($selectedServer)) {
            return false;
        }
        $selectedBot = Bot::query()->where('username', $id)->first();
        if (is_null($selectedBot)) {
            return false;
        }
        $selectedBot->servers()->syncWithoutDetaching($selectedServer);
        TelegramPageManager::getPageClass((new BotConnectionPage())->callBackKey)
            ->process(
                user: $user,
                connectedBot: $connectedBot,
                pageDto: (new ChangePageDto())->setPage(BotConnectionPage::class)->setId($id),
                messageId: $connectedBot->pivot->menu_message_id);
        return false;
    }

    public function process(User $user, $connectedBot, PageDto $pageDto, string $messageId = null): void
    {
        $this->id = $pageDto->getId();
        $this->pageDto = $pageDto;
        $this->connectedBot = $connectedBot;
        $this->getWebhookUpdate($connectedBot->username);
        $this->reply($messageId);
    }

    protected function replyMessage(): string
    {
        $selectedBot = Bot::query()->with('servers')->withCount('users')->where('username', $this->id)->first();
        return (new BotShowPage())->botDetail($selectedBot) . "\n" . __('pages.bot_connect_to_server.main');
    }

    protected function keyboard()
    {
        $botUsername = $this->id;
        $allActiveServer = Server::query()
            ->where('is_active', true)
            ->whereDoesntHave('bots', function ($query) use ($botUsername) {
                return $query->where('username', $botUsername);
            })->simplePaginate(8, ['*'], 'page', $this->pageDto->getPageNumber());
        $numberOfButtonInRow = 2;
        $arrayIndex = 0;
        $buttonArray = [];
        $page = (new PageDto())->setPage(BotConnectToServerPage::class)->setId($this->id);
        /** @var Bot $bot */
        foreach ($allActiveServer as $index => $server) {
            $title = $server->name . ' ' . $server->ip_address;
            $buttonArray[$arrayIndex][] = (new ActionButton())
                ->setTitle($title)
                ->setPage($page)
                ->setActionName('s')
                ->setValue($server->id)
                ->render()[0];
            if (fmod($index + 1, $numberOfButtonInRow) == 0) {
                $arrayIndex++;
            }
        }
        ++$arrayIndex;
        $page = (new PageDto())->setPage(self::class)->setId($this->id);
        $paginationKey = $this->getPaginateKey($allActiveServer, $page);
        if (!empty($paginationKey)) {
            $buttonArray[$arrayIndex] = $paginationKey;
        }

        $page = (new PageDto())->setPage(BotConnectionPage::class)->setId($this->id);
        $buttonArray[++$arrayIndex] = [(new ChangePageButton())->setTitle(__('telegram.cancel_button'))->setPage($page)->render()];

        return $this->inlineKeyboard(array_values($buttonArray));
    }
}
