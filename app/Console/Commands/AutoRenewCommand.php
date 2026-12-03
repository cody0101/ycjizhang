<?php

namespace App\Console\Commands;

use App\Services\TgUserService;
use Illuminate\Console\Command;
use SergiX44\Nutgram\Nutgram;

class AutoRenewCommand extends Command
{
    /** author [@cody](https://t.me/cody0101)
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'autorenew';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '开奖';
    protected $telegram;

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle(Nutgram $bot)
    {
        $this->info('开始...');
        TgUserService::autoRenew();


    }
}
