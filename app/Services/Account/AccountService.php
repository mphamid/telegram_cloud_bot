<?php

namespace App\Services\Account;

use App\Enums\OrderStatusEnum;
use App\Models\Account;
use App\Models\Order;
use App\Models\Server;
use App\Services\Server\ServerException;
use App\Services\Server\SupportedPanel\Sanaei;
use App\Services\Wallet\WalletRepository;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Throwable;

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
            $walletService->createAccount($order->bot, $order->user, $account, $order->server_id);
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
     * @throws Throwable
     */
    public function getBandwidth(string $accountId): bool
    {
        $account = Account::with('server')->find($accountId);
        $sanaei = (new Sanaei())->setServer($account->server);
        $accountUsageLog = $sanaei->getBandwidth($account);
        if (is_null($accountUsageLog)) {
            return false;
        }
        $usedBandwidth = $accountUsageLog->upload_bandwidth + $accountUsageLog->download_bandwidth;
        $checkUsedBandwidth = $usedBandwidth + ($usedBandwidth * (config('telegram.charge_tolerance_percentage') / 100));
        $account = $accountUsageLog->account;
        try {
            DB::beginTransaction();
            if ($account->payment_cycle <= $checkUsedBandwidth) {
                $walletService = resolve(WalletRepository::class);
                $walletService->chargeAccount(
                    bot: $account->bot,
                    user: $account->user,
                    serverId: $account->server_id,
                    account: $account,
                    amount: (($usedBandwidth / $account->payment_cycle) * $account->server->payment_price)
                );
                if ($this->restartBandwidth($account)) {
                    $usedBandwidth = 0;
                }
            }
            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }
        $account->unpaid_bandwidth = $usedBandwidth;
        return $account->save();
    }

    /**
     * @param string|Account $account
     * @return bool
     * @throws ServerException
     * @throws RequestException
     */
    public function restartBandwidth(string|Account $account): bool
    {
        if (is_string($account)) {
            $account = Account::with('server')->find($account);
        }
        $sanaei = (new Sanaei())->setServer($account->server);
        if ($sanaei->resetBandwidth($account)) {
            $account->paid_bandwidth = $account->unpaid_bandwidth;
            $account->unpaid_bandwidth = 0;

            return $account->save();
        }

        return false;
    }

    /**
     * @param string $serverId
     * @return Model|null
     * @throws ServerException
     */
    public function getInbound(string $serverId): ?Model
    {
        $server = Server::query()->where('id', $serverId)->first();
        return (new Sanaei())->setServer($server)->getInboundData($server->inbound_id);
    }
}
