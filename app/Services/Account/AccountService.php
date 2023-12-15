<?php

namespace App\Services\Account;

use App\Enums\OrderStatusEnum;
use App\Enums\SpentCreditTypeEnum;
use App\Models\Account;
use App\Models\Order;
use App\Services\Wallet\WalletRepository;
use Exception;
use Illuminate\Support\Facades\DB;
use mphamid\ServiceRepository\ServiceException;

class AccountService implements AccountRepository
{

    /**
     * @inheritDoc
     * @throws AccountException
     */
    public function createAccount(string $orderId): bool
    {
        try {
            DB::beginTransaction();
            $order = $this->getOrder($orderId);
            $account = Account::query()->create([
                'server_id' => $order->server_id,
                'bot_id' => $order->bot_id,
                'user_id' => $order->user_id,
                'link' => 'this is a mock data'
            ]);
            $order->account()->attach($account);
            $walletService = resolve(WalletRepository::class);
            $walletService->decreaseBotCredit($order->bot, $order->user, $order->server_id, SpentCreditTypeEnum::CreateAccount);
//        $walletService->decreaseUserWallet($requestDto->getUser()->id, $this->getCreatePrice($requestDto->getReceiverBot()));
            $result = $order->save();
            $order->status = OrderStatusEnum::Paid;
            $order->save();
            DB::commit();
            return $result;
        } catch (Exception $exception) {
            DB::rollBack();
            throw $exception;
        }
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
