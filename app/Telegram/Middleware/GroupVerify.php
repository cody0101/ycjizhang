<?php

namespace App\Telegram\Middleware;

use App\Models\TgGroup;
use App\Services\TgUserService;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;

class GroupVerify
{

    public function __invoke(Nutgram $bot, $next): void
    {
        //Log::info('消息日志GroupVerify：'.json_encode($bot->update()));
        if($bot->chat()->type == 'supergroup' || $bot->chat()->type == 'group'){

            $next($bot);
        }
//        elseif($bot->chat()->type == 'group'){
//            $bot->sendMessage('请先将群设置为超级群|公开群');
//        }

    }
}
