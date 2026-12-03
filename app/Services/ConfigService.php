<?php

namespace App\Services;

use App\Models\Book;
use App\Models\ChatConfig;
use App\Models\ChatRate;
use App\Models\Config;
use App\Models\TgGroup;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;

class ConfigService
{

    public function __construct()
    {

    }

    public static function getChatConfig($chatId,$key,$cacheTime = 60){
        $value = Redis::get('config_'.$chatId.'_'.$key);
        if(!$value){
            $info =  ChatConfig::query()->where('chat_id', $chatId)->where('key', $key)->first();
            if(!$info){
                return '';
            }else{
                $value = $info['value'];
                Redis::setex('config_'.$chatId.'_'.$key,$cacheTime,$value);
                return $value;
            }

        }else{
            return $value;
        }

    }
    public static function getConfig($name,$cacheTime = 10,$lang='zh_CN'){
        $value = Redis::get('config_'.$name);
        if(!$value){
            $info =  Config::query()->where('name', $name)->first();
            if(!$info){
                if(config('tgbot.'.$name) >0){
                    return config('tgbot.'.$name);
                }
                return '';
            }else{
                $value = $info['value'];
                if($lang=='en'){
                    $value = $info['en_value'];
                }

                Redis::setex('config_'.$name,$cacheTime,$value);
                return $value;
            }

        }else{
            return $value;
        }

    }

    public static function setRate(Nutgram $bot,$type, $rate)
    {
        Redis::del('rate_'.$bot->chatId());
        $info = ChatRate::query()->where('chat_id',$bot->chatId())->where('type',$type)->first();
        if(!$info){
            if(ChatRate::query()->where('chat_id',$bot->chatId())->count() == 0){
                TgGroup::query()->where('chat_id',$bot->chatId())->whereNull('tg_id')->update(['tg_id'=>$bot->userId()]);
            }
            $insert = [
                'chat_id'=>$bot->chatId(),
                'type'=>$type,
                'rate'=>$rate
            ];
            $rs = ChatRate::query()->create($insert);
            try {

                if($type==1){
                    $text = '✅入金费率设置成功';
                }elseif($type==2){
                    $text = '✅出金费率设置成功';
                }else{
                    $text = '✅U费率设置成功';
                }
                $bot->sendMessage($text);
            }catch (\Exception $e){
                Log::error($e);
            }

        }else{
            $info->rate = $rate;
            $info->save();
            if($type==1){
                $typeText = '入金费率';
            }elseif($type==2){
                $typeText = '出金费率';
            }else{
                $typeText = 'U费率';
            }
            $text = '✅更改成功，当前'.$typeText.$rate;
            try {
                $bot->sendMessage($text);
            }catch (\Exception $e){
                Log::error($e);
            }
        }

    }
}
