<?php

namespace App\Services\Account;

use App\Enums\OrderStatusEnum;
use App\Enums\ServerStatusEnum;
use App\Models\Account;
use App\Models\Order;
use App\Models\Server;
use App\Services\Server\SupportedPanel\Sanaei;
use App\Services\Wallet\WalletRepository;
use Exception;
use Illuminate\Database\Eloquent\Model;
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
        $account = Account::with(['bot', 'user', 'server'])->find($accountId);
        if ($account->server->status != ServerStatusEnum::Active) {
            return false;
        }
        $sanaei = (new Sanaei())->setServer($account->server);
        $accountUsageLog = $sanaei->getBandwidth($account);
        if (is_null($accountUsageLog)) {
            return false;
        }
        $usedBandwidth = $accountUsageLog->upload_bandwidth + $accountUsageLog->download_bandwidth;
        $bandwidthLimitSize = (config('telegram.account_bandwidth') * (config('telegram.account_reset_percentage') / 100));
        $walletService = resolve(WalletRepository::class);
        $userWallet = $walletService->getUserWallet($account->bot, $account->user);
        if ($bandwidthLimitSize <= $usedBandwidth) {
            try {
                DB::beginTransaction();
                $blockAccount = false;
                $decreaseAmount = (($usedBandwidth / $account->payment_cycle) * $account->server->payment_price);
                if ($decreaseAmount > $userWallet->balance) {
                    $decreaseAmount = $userWallet->balance;
                    $blockAccount = true;
                }
                $walletService->chargeAccount(
                    bot: $account->bot,
                    user: $account->user,
                    serverId: $account->server_id,
                    account: $account,
                    amount: $decreaseAmount
                );
                if ($blockAccount) {
                    if ($this->changeAccountStatus($account, false)) {
                        alert($account->bot->username, $account->user->account_id, __('telegram.block_alert'), 0);
                        $usedBandwidth = 0;
                    }
                } else {
                    if ($this->restartBandwidth($account)) {
                        $usedBandwidth = 0;
                    }
                }
                DB::commit();
            } catch (Throwable $exception) {
                DB::rollBack();
                throw $exception;
            }
        } elseif (empty($account->last_alert_time) || $account->last_alert_time + 86400 < time()) {
            if ($account->server->payment_price > $userWallet->balance) {
                alert($account->bot->username, $account->user->account_id, __('telegram.bandwidth_alert'), 0);
                $account->last_alert_time = time();
            }
        }
        $account->unpaid_bandwidth = $usedBandwidth;
        return $account->save();
    }

    /**
     * @param string|Account $account
     * @return bool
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
     * @param string|Account $account
     * @param bool $status
     * @return bool
     */
    public function changeAccountStatus(string|Account $account, bool $status = false): bool
    {
        if (is_string($account)) {
            $account = Account::with('server')->find($account);
        }
        $sanaei = (new Sanaei())->setServer($account->server);
        if ($sanaei->changeStatus($account, $status)) {
            $account->is_active = 0;
            return $account->save();
        }

        return false;
    }

    /**
     * @param string $serverId
     * @return Model|null
     * @throws Exception
     */
    public function getInbound(string $serverId): ?Model
    {
        $server = Server::query()->where('id', $serverId)->first();
        return (new Sanaei())->setServer($server)->getInboundData($server->inbound_id);
    }
}
