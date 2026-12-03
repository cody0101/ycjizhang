<?php

namespace App\Http\Controllers;
use App\Models\TgBot;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\RunningMode\Polling;
use SergiX44\Nutgram\RunningMode\Webhook;

class TelegramController extends Controller
{

    public function webhook(Request $request){
        Log::info('=============TelegramController===============');
        $botId = $request->get('bot_id');

        $botInfo = TgBot::query()->where('id', $botId)->first();
        if(empty($botInfo)){
            return $this->responseData(400, '数据不存在');
        }
        $bot = new Nutgram($botInfo->bot_token,[
            'api_url'=>env('BASE_BOT_URL'),
            'timeout' => 86400
        ]);
        $bot->setRunningMode(Webhook::class);
        TelegramService::handle($bot,$botInfo);

        $bot->run();
    }

    /**
     * Handle the request.
     */
//    public function __invoke(Nutgram $bot)
//    {
//
//        TelegramService::handle($bot);
//
//        $bot->run();
//         // start to listen to updates, until stopped
//    }
}
