<?php

namespace App\Services\Account;

use App\Enums\OrderStatusEnum;
use App\Models\Account;
use App\Models\Order;
use App\Services\Server\SupportedPanel\Sanaei;
use App\Services\Wallet\WalletRepository;
use Exception;
use Illuminate\Support\Facades\DB;

class AccountService implements AccountRepository
{
    /**
     * @inheritDoc
     */
    public function createAccount(string $orderId): ?Account
    {
        $order = $this->getOrder($orderId);
        if ($order->bot->credit <= ($order->bot->create_price * ($order->bot->create_fee / 100))) {
            return null;
        }
        try {
            DB::beginTransaction();
            $sanaei = (new Sanaei())->setServer($order->server);
            $account = $sanaei->create($order->bot_id, $order->user_id);
            $order->account()->attach($account);
            $walletService = resolve(WalletRepository::class);
            //            $walletService->decreaseBotCredit($order->bot, $order->user, $order->server_id, SpentCreditTypeEnum::CreateAccount);
            //        $walletService->decreaseUserWallet($requestDto->getUser()->id, $this->getCreatePrice($requestDto->getReceiverBot()));
            $result = $order->save();
            $order->status = OrderStatusEnum::Paid;
            $order->save();
            DB::commit();

            return $account;
        } catch (Exception $exception) {
            DB::rollBack();
            throw $exception;
        }
    }

    /**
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
     *
     * @throws AccountException
     */
    public function changeOrderStatus(string $orderId, OrderStatusEnum $statusEnum): bool
    {
        $order = $this->getOrder($orderId);
        $order->status = $statusEnum;

        return $order->save();
    }

    /**
     * @inheritDoc
     */
    public function getBandwidth(string $accountId): bool
    {
        $account = Account::with('server')->find($accountId);
        $sanaei = (new Sanaei())->setServer($account->server);
        $accountUsageLog = $sanaei->getBandwidth($account);
        if(is_null($accountUsageLog)) {
            return false;
        }
        //TODO : check if excited bandwidth limitation reset account bandwidth and decrease wallet
        $account = $accountUsageLog->account;
        $account->unpaid_bandwidth = $accountUsageLog->upload_bandwidth + $accountUsageLog->download_bandwidth;
        return $account->save();
    }
}
