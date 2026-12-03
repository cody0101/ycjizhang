<?php

namespace App\Services;

use App\Models\JoinGroups;
use App\Models\MessageRecord;
use App\Models\Operator;
use App\Models\RenewLog;
use App\Models\TgBot;
use App\Models\TgGroup;
use App\Models\TgUser;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Attributes\ParseMode;

/**
 * author [@cody](https://t.me/cody0101)
 */
class TgUserService
{


    public static function addJoinGroup(Nutgram $bot)
    {
        if($bot->chatMember()->new_chat_member->status == 'administrator' || $bot->chatMember()->new_chat_member->status == 'member'){
            $chatId = $bot->chatMember()->chat->id;
            $type = $bot->chatMember()->chat->type;
            $title = $bot->chatMember()->chat->title;
            $username = $bot->chatMember()->chat->username;
            $info = TgGroup::query()->where('chat_id', $chatId)->first();
            if (!$info) {
                $insert = [
                    'type' => $type,
                    'tg_id' => $bot->userId(),
                    'chat_id' => $chatId,
                    'username' => $username,
                    'title' => $title,
                    'status' => 1, //当前状态:1使用中,2已停用
                ];
                TgGroup::query()->create($insert);
            }else{
                $isUpdate = false;
                if($info->title != $title){
                    $info->title = $title;
                    $isUpdate = true;
                }
                if($isUpdate){
                    $info->save();
                }
            }
        }elseif($bot->chatMember()->new_chat_member->status == 'left'){
            $chatId = $bot->chatMember()->chat->id;
            $info = TgGroup::query()->where('chat_id', $chatId)->first();
            if ($info) {
                $info->status = 0;
                $info->save();
            }
        }
    }
    public static function groupAdd(Nutgram $bot){
        //群组
        if($bot->chat()->type == 'supergroup' || $bot->chat()->type == 'group' ){
            $groupInfo = TgGroup::query()->where('chat_id',$bot->chatId())->first();
            //不存在,且新关注
            if(empty($groupInfo)){
                TgGroup::create([
                    'type' => $bot->chat()->type,
                    'tg_id' => $bot->userId(),
                    'chat_id' => $bot->chatId(),
                    'username' => $bot->chat()->username,
                    'title' => $bot->chat()->title,
                    'status' => 1, //当前状态:1使用中,2已停用
                ]);
            }
        }
    }
    public static function OperatorAdd(Nutgram $bot){
        //群组
        if($bot->chat()->type == 'supergroup' || $bot->chat()->type == 'group' ){
            $count = Operator::query()->where('chat_id',$bot->chatId())->where('tg_id',$bot->userId())->count();
            if($count==0){
                $insert = [
                    'chat_id'=>$bot->chatId(),
                    'tg_id'=>$bot->userId(),
                    'op_username'=>$bot->user()->username,
                ];
                Operator::query()->create($insert);
            }
        }
    }

    public static function leftUser($memberInfo)
    {
        $info = TgUser::query()->where('tg_id', $memberInfo->id)->first();
        if ($info && $info['status'] == 1) {
            $info->status = 0;
            $info->save();
        }
    }


    public static function getUser($user)
    {
        if(empty($user->id)){
            return false;
        }
        $info = TgUser::query()->where('tg_id', $user->id)->first();
        if (!$info) {
            $first_name = $user->first_name.$user->last_name;
            $insert = [
                'username' => $user->username,
                'first_name' => $first_name,
                'tg_id' => $user->id,
                'balance' => 0,
                'status' => 1,
                'expire_time' => null,
                'is_trial' => 0,
            ];
            $rs = TgUser::query()->create($insert);
            $insert['id'] = $rs->id;
            return $insert;
        }else{
            $info = $info->toArray();
        }
        return $info;
    }
    public static function getUserById($id, $groupId='')
    {
        return TgUser::query()->where('tg_id', $id)->orderBy('id','desc')->first();

    }
    public static function checkPms(Nutgram $bot){
        $userInfo = self::getUser($bot->user());
        if(strtotime($userInfo['expire_time']) >= time()){
            return true;
        }else{
            $operatorInfo = Operator::query()->with('tguser')->where('chat_id',$bot->chatId())->where('op_username',$bot->user()->username)->first();
            if($operatorInfo && strtotime($operatorInfo['tguser']['expire_time']) >= time()){
                return true;
            }
            return false;
        }
    }

    public static function autoRenew()
    {
        $botInfo = TgBot::query()->where('id', 1)->first();
        if(empty($botInfo)){
            return false;
        }
        $bot = new Nutgram($botInfo->bot_token,[
            'api_url'=>env('BASE_BOT_URL'),
            'timeout' => 86400
        ]);
        $price = ConfigService::getConfig('price');
        $list = TgUser::query()->where('auto_renew',1)->where('balance','>=',$price)->where('expire_time','<=',now()->toDateTimeString())->get();
        foreach ($list as $userInfo){
            if(strtotime($userInfo['expire_time']) < time()){
                $oldTime = now()->toDateTimeString();
            }else{
                $oldTime = $userInfo['expire_time'];
            }
            $newTime = date('Y-m-d H:i:s',strtotime('+1month',strtotime($oldTime)));

            $update = [
                'expire_time' => $newTime,
                'balance'=>round((float)$userInfo['balance'] - (float)$price,2)
            ];
            TgUser::query()->where(['tg_id' => $userInfo['tg_id']])->update($update);
            $insert = [
                'tg_id'=>$userInfo['tg_id'],
                'old_time'=>$oldTime,
                'new_time'=>$newTime,
                'amount'=>$price,
                'remark'=>'自动续费',
            ];
            RenewLog::query()->create($insert);

            try {
                $opt = [
                    'parse_mode' => ParseMode::HTML,
                    'chat_id'=>$userInfo['tg_id']
                ];
                $text = "✅自动续费成功\n\n当前到期时间：<b>{$newTime}</b>\n";
                if($userInfo['auto_renew']==1){
                    $text.="\n♻️您已开启自动续费";
                }else{
                    $text.="\n🚫您已关闭自动续费";
                }
                $bot->sendMessage($text, $opt);
            } catch (\Exception $e) {
                if ($e->getCode() == 429) {
                    $retry_after = $e->getParameter('retry_after');
                    sleep($retry_after);
                }else{
                    Log::error($e);
                }
            }
        }
    }
    public static function addMsg(Nutgram $bot) {
        $text = $bot->message()->text ? $bot->message()->text : ($bot->message()->caption ?? '');
        if (empty($text) && empty($bot->message()->photo)) {
            return;
        }
        $photoPath = '';
        $fileName = '';
        if (!empty($bot->message()->photo)) {
            try {
                $photoArr = $bot->message()->photo;
                $fileId = $photoArr[count($photoArr) - 1]->file_id;
                $fileRs = $bot->getFile($fileId);
                $photoPath = $fileRs->file_path;
                $ext = pathinfo($photoPath, PATHINFO_EXTENSION);
                $token = getBotToken();
                $url = env('BASE_BOT_URL').'/file/bot' . $token . '/' . $photoPath;
                $fileName = 'botimages/' . time().mt_rand(1000,9999) . '.' . $ext;
                // 下载图片并保存到指定路径
                $path = public_path($fileName);

                // 使用 file_get_contents 下载图片
                $imageContent = file_get_contents($url);

                if ($imageContent !== false) {
                    // 如果目录不存在，则创建目录
                    if (!file_exists(public_path('botimages'))) {
                        mkdir(public_path('botimages'), 0755, true);
                    }
                    // 将下载的内容写入文件
                    file_put_contents($path, $imageContent);
                } else {
                    // 下载失败的处理
                    // 可以记录日志或抛出异常
                    Log::error("Failed to download image from URL: {$url}");
                }
            }catch (\Exception $e){
                Log::error($e);
            }

        }

        $insert = [
            'message_id' => $bot->messageId(),
            'chat_id' => $bot->chatId(),
            'photo' => $fileName,
            'content' => $text,
            'tg_id' => $bot->userId(),
            'status' => 1,
        ];
        MessageRecord::query()->create($insert);
    }



}
