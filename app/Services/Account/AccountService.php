<?php

namespace App\Services\Account;

use App\Enums\OrderStatusEnum;
use App\Models\Account;
use App\Models\Order;

class AccountService implements AccountRepository
{

    /**
     * @inheritDoc
     */
    public function createAccount(string $orderId): bool
    {
        $order = $this->getOrder($orderId);
        $account = Account::query()->create([
            'server_id' => $order->server_id,
            'bot_id' => $order->bot_id,
            'user_id' => $order->user_id,
            'link' => 'this is a mock data'
        ]);
        $order->account()->attach($account);
//        $walletService->decreaseUserWallet($requestDto->getUser()->id, $this->getCreatePrice($requestDto->getReceiverBot()));

        return $order->save();
    }

    public function getCreatePrice($botId)
    {

    }
    /**
     * @param string $orderId
     * @return Order
     * @throws AccountException
     */
    private function getOrder(string $orderId): Order
    {
        $order = Order::query()->find($orderId);
        if (is_null($order)) {
            throw new AccountException(AccountException::ORDER_NOT_FOUND);
        }
        if ($order->status == OrderStatusEnum::Paid) {
            throw new AccountException(AccountException::INVALID_ORDER_STATUS);
        }
        return $order;
    }

    /**
     * @inheritDoc
     * @throws AccountException
     */
    public function changeOrderStatus(string $orderId, OrderStatusEnum $statusEnum): bool
    {
        $order = $this->getOrder($orderId);
        $order->status = $statusEnum;
        return $order->save();
    }
}
