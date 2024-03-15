<?php

namespace App\Telegram\Wallet;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Bot;
use App\Models\User;
use App\Services\Wallet\WalletRepository;
use App\Telegram\ClientMainMenuPage;
use App\Telegram\ResellerMainMenuPage;
use App\Telegram\UserManagement\UserShowPage;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Morilog\Jalali\Jalalian;
use Throwable;

class UserWalletPage extends TelegramPage
{
    public string $callBackKey = 'UW';
    protected User $senderUser;

    public function __construct()
    {
        $creditCurrency = __('currency.' . strtoupper(config('telegram.bot_credit_currency')));
        $this->variableMessage['i'] = __('client_pages.user_wallet.prompt.increase', ['currency' => $creditCurrency]);
        $this->variableMessage['d'] = __('client_pages.user_wallet.prompt.decrease', ['currency' => $creditCurrency]);
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    public function process(User $user, Bot $receiverBot, PageDto $pageDto, ?string $messageId = null): void
    {
        $this->senderUser = $user;
        if (!empty($pageDto->getId())) {
            $user = User::query()->where('id', $pageDto->getId())->first();
        }
        parent::process($user, $receiverBot, $pageDto, $messageId);

    }

    /**
     * @throws Exception
     * @throws Throwable
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $validator = Validator::make(['amount' => $value], [
            'amount' => 'required|numeric|min:1|max:100000000',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
        $this->senderUser = $user;
        if (!empty($id)) {
            $this->user = User::query()->where('id', $id)->first();
        }
        $this->receiverBot = $receiverBot;
        $this->id = $id;

        return match ($variableName) {
            'i' => $this->increaseCredit($value),
            'd' => $this->decreaseCredit($value),
            default => false
        };
    }

    /**
     * @throws Throwable
     */
    private function increaseCredit(int $value): bool
    {
        try {
            DB::connection('mysql')->beginTransaction();
            $walletService = resolve(WalletRepository::class);
            $walletService->increaseUserWallet(
                bot: $this->receiverBot,
                user: $this->user,
                amount: $value,
                morph: $this->senderUser
            );
            DB::connection('mysql')->commit();
        } catch (\Throwable $exception) {
            Log::critical('manual increase user wallet by reseller', [$exception]);
            DB::rollBack();
            return false;
        }
        return true;
    }

    /**
     * @throws Throwable
     */
    private function decreaseCredit(int $value): bool
    {
        try {
            DB::connection('mysql')->beginTransaction();
            $walletService = resolve(WalletRepository::class);
            $walletService->increaseUserWallet(
                bot: $this->receiverBot,
                user: $this->user,
                amount: $value * -1,
                morph: $this->senderUser
            );
            DB::connection('mysql')->commit();
        } catch (\Throwable $exception) {
            Log::critical('manual decrease user wallet by reseller', [$exception]);
            DB::rollBack();
            return false;
        }
        return true;
    }

    protected function replyMessage(): string
    {
        $wallet = resolve(WalletRepository::class)->getUserWallet($this->receiverBot, $this->user);
        $latestCharge = $wallet->transactions()->where('type', TransactionTypeEnum::chargeWallet)->latest()->first();
        $latestUsed = $wallet->transactions()->where('type', '!=', TransactionTypeEnum::chargeWallet)->latest()->first();
        $numberOfPayment = $wallet->transactions()->where('type', '!=', TransactionTypeEnum::chargeWallet)->count();
        $message = '<b>' . __('pages.user_management.field.username') . "</b> : <code>@" . $this->user->username . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.wallet_balance') . "</b> : <code>" . number_format($wallet->balance) . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.wallet_block_balance') . "</b> : <code>" . number_format($wallet->blocked_balance) . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.number_of_payment') . "</b> :\n <code>" . $numberOfPayment . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.last_used') . "</b> :\n <code>" . (is_null($latestUsed) ? 'بدون استفاده' : Jalalian::fromCarbon($latestUsed->created_at)->format('Y-m-d H:i:s')) . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.last_charge') . "</b> :\n <code>" . (is_null($latestCharge) ? 'بدون استفاده' : Jalalian::fromCarbon($latestCharge->created_at)->format('Y-m-d H:i:s')) . "</code>\n";

        return $message;
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'cw' => 'chargeWallet',
            default => $getActionName
        };
    }

    protected function keyboard()
    {
        $botButton = [];
        $changePageButton = (new ChangePageButton());
        if ($this->senderUser->accessLevel == AccessLevelEnum::Client) {
            $page = (new PageDto())->setPage(SelectPaymentMethodPage::class);
            $botButton[] = [$changePageButton->setTitle(__('client_pages.user_wallet.charge_wallet'))->setPage($page)->render()];
            $page = (new PageDto())->setPage(WalletTransactionListPage::class);
            $botButton[] = [$changePageButton->setTitle(__('client_pages.user_wallet.wallet_transactions'))->setPage($page)->render()];
            $page = (new PageDto())->setPage(ClientMainMenuPage::class);
            $botButton[] = [$changePageButton->setTitle(__('pages.back_to_main_menu'))->setPage($page)->render()];
        }
        if ($this->senderUser->accessLevel == AccessLevelEnum::Reseller) {
            $thisPage = (new PageDto())->setPage(self::class)->setId($this->pageDto->getId());
            $promptButton = (new PromptButton())->setPage($thisPage);

            $page = (new PageDto())->setPage(UserShowPage::class)->setId($this->pageDto->getId());
            $botButton[] = [$changePageButton->setTitle(__('pages.user_settings'))->setPage($page)->render()];
            if ($this->receiverBot->credit > 0) {
                $botButton[] = array_merge(
                    $promptButton->setTitle(__('client_pages.user_wallet.increase'))->setVariableName('i')->render(),
                    $promptButton->setTitle(__('client_pages.user_wallet.decrease'))->setVariableName('d')->render()
                );
            }
            $page = (new PageDto())->setPage(ResellerMainMenuPage::class);
            $botButton[] = [$changePageButton->setTitle(__('pages.back_to_main_menu'))->setPage($page)->render()];
        }
        return $this->inlineKeyboard(array_values($botButton));
    }
}
