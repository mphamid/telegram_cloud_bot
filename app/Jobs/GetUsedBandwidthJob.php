<?php

namespace App\Jobs;

use App\Services\Account\AccountRepository;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GetUsedBandwidthJob implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public string $accountId;
    public $uniqueFor = 600;
    /**
     * @var AccountRepository
     */
    private AccountRepository $accountService;


    /**
     * Create a new job instance.
     */
    public function __construct(string $accountId)
    {
        $this->accountId = $accountId;
        $this->accountService = resolve(AccountRepository::class);

    }

    public function uniqueId(): string
    {
        return $this->accountId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->accountService->getBandwidth($this->accountId);
    }
}
