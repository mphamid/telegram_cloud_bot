<?php

namespace App\Telegram\Buy;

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
use App\Models\Bot;
use App\Models\Order;
use App\Services\Account\AccountRepository;
use App\Telegram\Account\AccountShowPage;
use App\Telegram\ClientMainMenuPage;
use App\Telegram\Wallet\SelectPaymentMethodPage;
use Telegram\Bot\Exceptions\TelegramSDKException;

class ConfirmBuyAccountPage extends TelegramPage
{
    public string $callBackKey = 'CBA';

    private bool $insufficientBalance = false;

    private ?string $createPrice = null;

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'co' => 'completeOrder',
            'ro' => 'rejectOrder',
        };
    }

    public function completeOrder(RunActionRequestDto $requestDto): bool
    {
        $accountService = resolve(AccountRepository::class);
        $account = $accountService->createAccount($requestDto->getId());
        $bot = $requestDto->getReceiverBot();
        $user = $requestDto->getUser();
        if (is_null($account)) {
            alert(
                botUsername: $bot->username,
                accountId: $user->account_id,
                message: __('client_pages.select_server.credit_not_enough')
            );

            return false;
        }
        $pageClass = new AccountShowPage();
        $request = (new RunActionRequestDto())
            ->setUser($user)
            ->setReceiverBot($bot)
            ->setId($this->pageDto->getId());
        $result = $pageClass->getQrCode($request);
        if ($result) {
            $pageClass->process(
                user: $user,
                receiverBot: $bot,
                pageDto: (new ChangePageDto())->setPage(AccountShowPage::class)->setId($account->id),
                messageId: $bot->pivot->menu_message_id
            );
        }
        return false;
    }

    /**
     * @throws TelegramSDKException
     */
    public function rejectOrder(RunActionRequestDto $requestDto): bool
    {
        $order = Order::query()
            ->whereDoesntHave('account')
            ->where('user_id', $requestDto->getUser()->id)
            ->where('bot_id', $requestDto->getReceiverBot()->id)
            ->where('status', '!=', OrderStatusEnum::Paid->value)
            ->where('id', $requestDto->getId())->first();
        if (is_null($order)) {
            alert(
                botUsername: $requestDto->getReceiverBot()->username,
                accountId: $requestDto->getUser()->account_id,
                message: __('client_pages.confirm_buy_account.can_not_cancel')
            );

            return true;
        }
        $order->delete();
        TelegramPageManager::getPageClass((new ClientMainMenuPage())->callBackKey)
            ->process(
                user: $requestDto->getUser(),
                receiverBot: $requestDto->getReceiverBot(),
                pageDto: (new ChangePageDto())->setPage(ClientMainMenuPage::class),
                messageId: $requestDto->getReceiverBot()->pivot->menu_message_id
            );

        return false;
    }

    protected function replyMessage(): string
    {
        $order = Order::query()
            ->with(['server', 'user'])
            ->where('user_id', $this->user->id)
            ->where('bot_id', $this->receiverBot->id)
            ->where('id', $this->pageDto->getId())->first();
        $wallet = $order->user->wallets()
            ->where('bot_id', $this->receiverBot->id)
            ->where('currency', config('telegram.bot_credit_currency'))
            ->first();
        $totalBalance = $wallet?->balance - $wallet?->blocked_balance;
        $message = __('client_pages.confirm_buy_account.order_not_finished') . "\n";
        if ($this->receiverBot->server_selection != ServerSelectionType::RoundRobin) {
            $message .= __('client_pages.confirm_buy_account.selected_server') . ' : ' . $order->server->show_title . "\n";
        }
        $message .= __('client_pages.confirm_buy_account.your_credit') . ' : ' . number_format($totalBalance) . " تومان\n" .
            __('client_pages.confirm_buy_account.get_account_price') . ' : ' . number_format($this->getCreatePrice($this->receiverBot)) . " تومان\n" .
            __('client_pages.confirm_buy_account.status') . ' : ' . $order->status->title() . " \n";
        if ($totalBalance < $this->getCreatePrice($this->receiverBot)) {
            $this->insufficientBalance = true;
            $message .= __('client_pages.confirm_buy_account.need_to_charge') . "\n";
        }

        return $message;
    }

    public function getCreatePrice(Bot $receiverBot)
    {
        if (empty($this->createPrice)) {
            $this->createPrice = $receiverBot->create_price;
        }

        return $this->createPrice;
    }

    /**
     * @return bool|string
     */
    protected function keyboard()
    {
        $actionButton = (new ActionButton())->setPage($this->pageDto);
        if ($this->insufficientBalance) {
            $completedButton = [(new ChangePageButton())
                ->setTitle(__('client_pages.confirm_buy_account.increase_balance'))
                ->setPage((new PageDto())->setPage(SelectPaymentMethodPage::class))->render()];
        } else {
            $completedButton = $actionButton
                ->setTitle(__('client_pages.confirm_buy_account.confirm_order'))
                ->setActionName('co')->render();
        }
        $botButton[] = array_merge(
            $actionButton->setTitle(__('client_pages.confirm_buy_account.reject_order'))
                ->setActionName('ro')->render(),
            $completedButton
        );
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $botButton[] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()];

        return $this->inlineKeyboard(array_values($botButton));
    }
}
