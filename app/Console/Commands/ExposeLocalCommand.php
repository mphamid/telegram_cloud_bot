<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use VXM\Async\AsyncFacade;

class ExposeLocalCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:expose';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expose local host to temporal domain';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $process = new Process(['./loclx', 'tunnel', 'http', '--to', 'http://localhost:8000'],null,null,null,0);
        $process->wait(function ($type, $data) use ($process) {
            Log::debug('wait process', [$type, $data]);
            Log::debug('out', [$process->getOutput()]);
        });
        /*AsyncFacade::run(function () {
            $process = new Process(['./loclx', 'tunnel', 'http', '--to', 'http://localhost:8000'],null,null,null,0);
            $process->wait(function ($type, $data) {
                Log::debug('wait process', [$type, $data]);
            });
            $process->run(function ($type, $data) {
                Log::debug('run process', [$type, $data]);
            });
            Log::debug($process->getOutput());
            return true;
        });

        return AsyncFacade::wait();*/
    }
}
