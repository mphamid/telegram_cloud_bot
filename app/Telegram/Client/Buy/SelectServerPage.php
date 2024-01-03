<?php

namespace App\Telegram\Client\Buy;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\OrderStatusEnum;
use App\Enums\ServerSelectionType;
use App\Enums\Telegram\AccessLevelEnum;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Models\Order;
use App\Models\Server;
use App\Models\User;
use App\Telegram\Client\ClientMainMenuPage;
use Illuminate\Support\Facades\Log;
use Telegram\Bot\Laravel\Facades\Telegram;

class SelectServerPage extends TelegramPage
{
    public string $callBackKey = 'SS';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }
    public function process(User $user, Bot $receiverBot, PageDto $pageDto, ?string $messageId = null): void
    {
        if ($receiverBot->credit <= ($receiverBot->create_price * ($receiverBot->create_fee / 100))) {
            $message = Telegram::bot($receiverBot->username)->sendMessage([
                'chat_id' => $user->account_id,
                'parse_mode' => 'HTML',
                'text' => __('client_pages.select_server.credit_not_enough'),
            ]);
            dispatch(new TelegramDeleteMessageJob(
                $receiverBot->username,
                $user->account_id,
                $message->get('message_id')
            ))->delay(now()->addSeconds(15))->onQueue('telegram');

            return;
        }
        if ($receiverBot->server_selection == ServerSelectionType::RoundRobin) {
            $nextServer = $this->selectNextServer($receiverBot);
            Log::debug('next server', [$nextServer]);
            if (is_null($nextServer)) {
                $message = Telegram::bot($receiverBot->username)->sendMessage([
                    'chat_id' => $user->account_id,
                    'parse_mode' => 'HTML',
                    'text' => __('client_pages.select_server.unavailable_server'),
                ]);
                dispatch(new TelegramDeleteMessageJob(
                    $receiverBot->username,
                    $user->account_id,
                    $message->get('message_id')
                ))->delay(now()->addSeconds(15))->onQueue('telegram');

                return;
            }
            $requestDto = (new RunActionRequestDto())->setReceiverBot($receiverBot)
                ->setUser($user)
                ->setValue($nextServer->id)
                ->setId($pageDto->getId());
            $this->storeOrder($requestDto);

            return;
        } else {
            parent::process($user, $receiverBot, $pageDto, $messageId);
        }
    }

    /**
     * @param Bot $receiverBot
     * @return Server|null
     */
    public function selectNextServer(Bot $receiverBot): ?Server
    {
        $serverQuery = $receiverBot->servers()->where('is_active', true)->orderBy('id');
        if ($serverQuery->count() == 1) {
            return $serverQuery->first();
        }
        $latestOrder = Order::query()->whereIn('server_id', $serverQuery->get()->pluck('id'))->latest()->first();
        $nextSever = (clone $serverQuery);
        if (!is_null($latestOrder)) {
            $nextSever->where('id', '>', $latestOrder->server_id);
        }

        return is_null($nextSever) ? $serverQuery->first() : $nextSever->first();
    }

    public function storeOrder(RunActionRequestDto $requestDto)
    {
        $serverId = $requestDto->getValue();
        $server = $requestDto->getReceiverBot()->servers()
            ->where('is_active', true)
            ->where('id', $serverId)
            ->first();
        if (is_null($server)) {
            $message = Telegram::bot($requestDto->getReceiverBot()->username)->sendMessage([
                'chat_id' => $requestDto->getUser()->account_id,
                'parse_mode' => 'HTML',
                'text' => __('client_pages.select_server.can_not_select_server') . $serverId,
            ]);
            dispatch(new TelegramDeleteMessageJob(
                $requestDto->getReceiverBot()->username,
                $requestDto->getUser()->account_id,
                $message->get('message_id')
            ))->delay(now()->addSeconds(15))->onQueue('telegram');

            return true;
        }
        $order = Order::query()->create([
            'server_id' => $serverId,
            'bot_id' => $requestDto->getReceiverBot()->id,
            'user_id' => $requestDto->getUser()->id,
            'status' => OrderStatusEnum::Pending,
        ]);
        TelegramPageManager::getPageClass((new ConfirmBuyAccountPage())->callBackKey)
            ->process(
                user: $requestDto->getUser(),
                receiverBot: $requestDto->getReceiverBot(),
                pageDto: (new ChangePageDto())->setPage(ConfirmBuyAccountPage::class)->setId($order->id),
                messageId: $requestDto->getReceiverBot()->pivot->menu_message_id
            );

        return false;
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'so' => 'storeOrder'
        };
    }

    protected function replyMessage(): string
    {
        $serverCount = $this->receiverBot->servers()->where('is_active', true)->count();
        if ($serverCount == 0) {
            return __('client_pages.select_server.no_server');
        }

        return __('client_pages.select_server.please_select_server') . "\n" .
            __('client_pages.select_server.server_count', ['num' => $serverCount]);
    }

    protected function keyboard()
    {
        $allServer = $this->receiverBot->servers()->where('is_active', true)->get();
        $numberOfBotInRow = 2;
        $arrayIndex = 0;
        $botButton = [];
        /** @var Server $server */
        foreach ($allServer as $index => $server) {
            $botButton[$arrayIndex][] = (new ActionButton())
                ->setTitle($server->show_title)
                ->setPage($this->pageDto)
                ->setActionName('so')
                ->setValue($server->id)
                ->render()[0];
            if (fmod($index + 1, $numberOfBotInRow) == 0) {
                $arrayIndex++;
            }
        }
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $botButton[++$arrayIndex] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()];

        return $this->inlineKeyboard(array_values($botButton));
    }
}
