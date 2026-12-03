<?php

namespace App\Console\Commands;

use App\Models\TgBot;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\RunningMode\Polling;

class MessageCommand extends Command
{
    /** author [@cody](https://t.me/cody0101)
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'message';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';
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
    public function handle()
    {
        $this->info('开始...');
        $botId = 1;
        $botInfo = TgBot::query()->where('id', $botId)->first();
        if(empty($botInfo)){
            return $this->responseData(400, '数据不存在');
        }
        $bot = new Nutgram($botInfo->bot_token,[
            'api_url'=>env('BASE_BOT_URL'),
            'timeout' => 86400
        ]);

        $bot->setRunningMode(Polling::class);
        TelegramService::handle($bot,$botInfo);
        Log::info('============MessageCommand================');
        $bot->run();
    }
}
