<?php

namespace App\Console\Commands;

use App\Enums\ServerStatusEnum;
use App\Jobs\GetUsedBandwidthJob;
use App\Models\Server;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PrepareCheckUsedBandwidthCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:prepare-get-bandwidth';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prepare Check Used Bandwidth Command';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $defaultGapTime = 10;
        $executeCycle = 300;
        $serverQuery = Server::where('status', ServerStatusEnum::Active->value);
        $progressBar = $this->output->createProgressBar($serverQuery->count());
        $progressBar->setFormat("%current%/%max% [%bar%] %percent:3s%%\n%message%");
        $progressBar->setMessage("Prepare Server Query");
        foreach ($serverQuery->get() as $server) {
            $progressBar->setMessage("Calculate Gap Between Job Dispatch");
            $accountQuery = $server->accounts()->where('is_active', true)->where('unpaid_bandwidth', '<', DB::raw('`payment_cycle`'));
            $accountCount = $accountQuery->count();
            $gapTime = ($accountCount > $executeCycle / $defaultGapTime)
                ? $executeCycle / $accountCount
                : $defaultGapTime;
            $incremental = 0;
            $progressBar->setMessage("Prepare Account Query of Server id " . $server->id);
            foreach ($accountQuery->inRandomOrder()->get() as $account) {
                $progressBar->setMessage("Dispatch Account " . $account->title);
                dispatch(new GetUsedBandwidthJob($account->id))
                    ->delay(now()->addSeconds($gapTime * $incremental))
                    ->onQueue('getBandwidth');
                $incremental++;
            }
            $progressBar->advance();
        }
        $progressBar->setMessage("Finished");
        $progressBar->finish();
    }
}
