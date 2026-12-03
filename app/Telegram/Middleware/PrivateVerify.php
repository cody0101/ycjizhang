<?php

namespace App\Telegram\Middleware;

use SergiX44\Nutgram\Nutgram;

class PrivateVerify
{

    public function __invoke(Nutgram $bot, $next): void
    {
        //Log::info('消息日志4：'.json_encode($bot->update()));
        if($bot->chat()->type == 'private'){
            //$adminId = ConfigService::getConfig('admin_id');
//            if($adminId && $bot->user()->id != $adminId){
//                $text = "=====私聊机器人转发=====\n @".$bot->user()->username.'('.$bot->user()->first_name.')'.' : '.$bot->message()->text;
//                $bot->sendMessage($text,['chat_id'=>$adminId,'parse_mode' => ParseMode::HTML]);
//            }

            $next($bot);
        }else{

            return;
        }



    }
}
