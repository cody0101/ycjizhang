<?php

namespace App\Services;

use App\Models\ChatConfig;
use App\Models\ChatRate;
use App\Models\Config;
use App\Models\Operator;
use App\Models\TgGroup;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Attributes\ParseMode;

class OperatorService
{


    public static function setOperator(Nutgram $bot, array $usernames)
    {
        $userInfo = TgUserService::getUser($bot->user());
        if(strtotime($userInfo['expire_time']) < time()){
            return false;
        }
        $validUserId = TgGroup::query()->where('chat_id',$bot->chatId())->value('tg_id');
        if(!empty($validUserId) && $validUserId != $bot->userId()){
            return false;
        }
        $num = 0;
        $exist = [];
        foreach ($usernames as $username){
            $count = Operator::query()->where('chat_id',$bot->chatId())->where('tg_id',$bot->userId())->where('op_username',$username)->count();
            if($count==0){
                TgGroup::query()->where('chat_id',$bot->chatId())->whereNull('tg_id')->update(['tg_id'=>$bot->userId()]);
                $insert = [
                    'chat_id'=>$bot->chatId(),
                    'tg_id'=>$bot->userId(),
                    'op_username'=>$username,
                ];
                $rs = Operator::query()->create($insert);
                if($rs){
                    $num++;
                }
            }else{
                $exist[] = $username;
            }
        }
        $text = "<b>设置操作人完成</b>
共增加 <b>{$num}</b> 位操作人\n";
        if(count($exist)>0){
            foreach ($exist as $value){
                $text .= " @{$value} 已加过\n";
            }
        }
        try {
            $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }

    }
    public static function delAll(Nutgram $bot){
        $userInfo = TgUserService::getUser($bot->user());
        if(strtotime($userInfo['expire_time']) < time()){
            return false;
        }
        $validUserId = TgGroup::query()->where('chat_id',$bot->chatId())->value('tg_id');
        if(!empty($validUserId) && $validUserId != $bot->userId()){
            return false;
        }
        Operator::query()->where('chat_id',$bot->chatId())->where('tg_id',$bot->userId())->delete();
        try {
            $bot->sendMessage("已删除所有操作人",['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
    }

    public static function delOperator(Nutgram $bot, array $usernames)
    {
        $userInfo = TgUserService::getUser($bot->user());
        if(strtotime($userInfo['expire_time']) < time()){
            return false;
        }
        $validUserId = TgGroup::query()->where('chat_id',$bot->chatId())->value('tg_id');
        if(!empty($validUserId) && $validUserId != $bot->userId()){
            return false;
        }
        $num = 0;
        $noexist = [];
        foreach ($usernames as $username){
            $count = Operator::query()->where('chat_id',$bot->chatId())->where('tg_id',$bot->userId())->where('op_username',$username)->count();
            if($count==0){
                $noexist[] = $username;
            }else{
                $num++;
                Operator::query()->where('chat_id',$bot->chatId())->where('tg_id',$bot->userId())->where('op_username',$username)->delete();
            }
        }
        $text = "<b>删除操作人完成</b>
共删除 <b>{$num}</b> 位操作人\n";
        if(count($noexist)>0){
            foreach ($noexist as $value){
                $text .= " @{$value} 不存在\n";
            }
        }
        try {
            $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
    }

    public static function showAll(Nutgram $bot)
    {
        $list = Operator::query()->where('chat_id',$bot->chatId())->where('tg_id',$bot->userId())->get();
        $text = "当前操作人：\n";
        foreach ($list as $value){
            $text .= " @{$value['op_username']} \n";
        }
        try {
            $bot->sendMessage($text,['parse_mode' => ParseMode::HTML]);
        }catch (\Exception $e){
            Log::error($e);
        }
    }
}
