<?php

namespace App\Console\Commands;

use App\Enums\ServerStatusEnum;
use App\Models\Server;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RetryTimeoutServerCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:retry-timout-server';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retry timeout server';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $affected = Server::query()
            ->where('status', ServerStatusEnum::TimeOut->value)
            ->where('updated_at', '<', Carbon::now()->subMinutes(5))
            ->update(['status' => ServerStatusEnum::Active->value]);
        $this->info("Affected rows: " . $affected);
    }
}
